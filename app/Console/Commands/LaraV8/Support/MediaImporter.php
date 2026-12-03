<?php

namespace App\Console\Commands\LaraV8\Support;

use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Lara\Common\Models\Entity;
use Lara\Common\Models\Tag;
use Throwable;

/**
 * Imports the v8 media: images (→ Curator items + lara_object_images links), files, videos
 * and video files (→ one JSON list per record), and copies the files.
 *
 * - Files keep their v8 name (user decision 2026-11-16); source: the v8 media path
 *   ({entity key}/{file}, or its _archive, V8Source::mediaFile()); target: the entity's v10
 *   disk, images in {resource slug}/, files in {resource slug}/file/, video files in
 *   {resource slug}/video/ (the folders the v10 admin uploads to).
 * - Multi-tenant sites (v8-migration.owner_media_prefix, e.g. "lokaal-" for the bfvw sub app): an image of a
 *   record whose owner's user name starts with the prefix goes to {user name}/{resource slug}/, so each
 *   owner's media are a Curator folder of their own (the admin shows a lokale webmaster only that folder).
 * - Image types: featured, hero, icon from the v8 flags; gallery as v8 showed it: an image without a flag,
 *   and a featured or hero image v8 did not hide from the gallery, but only on a record that has an image
 *   without a flag (v8 hasGallery()), and never an icon (v8 getGalleryAttribute()). Order from the v8 position.
 * - v8 prevent_cropping (show uncropped): Curator exif {"lara_v8": {"prevent_cropping": true}} (nsd); the theme reads it.
 * - Rerunnable: a file is copied when it is missing or its size differs; only rows that differ
 *   are written. Curator items are never removed; $fresh removes the links v8 does not have.
 */
class MediaImporter
{
    use SyncsRows;

    /** @var list<array{level: string, entity: string, message: string}> */
    private array $report = [];

    /** @var array<string, object> v8 model class => v8 entity */
    private array $entities = [];

    /** @var array<string, string> v8 model class => entity key of the skipped content types */
    private array $skippedClasses = [];

    /** @var array<string, ?Entity> v8 entity key => v10 entity */
    private array $targets = [];

    /** @var array<string, array<int, true>> v10 table => record ids (read once per table) */
    private array $recordIds = [];

    /** @var array<string, array<int, string>> v10 table => record id => its owner's user name (read once per table) */
    private array $recordOwners = [];

    /** @var array<string, object> disk#path => the existing curator row (width, height, size, type) */
    private array $curatorRows = [];

    private int $copied = 0;

    private int $missing = 0;

    public function __construct(private readonly V8Source $source) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];
        $this->copied = 0;
        $this->missing = 0;
        $this->recordIds = [];
        $this->recordOwners = [];
        $this->targets = [];
        $this->entities = $this->source->contentEntities()->keyBy('entity_model_class')->all();
        $this->skippedClasses = $this->source->skippedClasses();
        $this->curatorRows = DB::table('curator')->get(['disk', 'path', 'width', 'height', 'size', 'type'])
            ->keyBy(fn (object $row): string => $row->disk.'#'.$row->path)->all();

        $this->images($dryRun, $fresh);
        $this->imageFields($dryRun);
        $this->files($dryRun, $fresh);
        $this->videos($dryRun, $fresh);
        $this->videofiles($dryRun, $fresh);

        $this->add($this->copied > 0 ? 'create' : 'same', 'files', ($dryRun ? 'Would copy ' : 'Copied ')."{$this->copied} file(s) to the v10 disks.");

        if ($this->missing > 0) {
            $this->add('warning', 'files', "{$this->missing} v8 media row(s) point to a file that is missing in the v8 media path (also not in _archive); skipped.");
        }

        return $this->report;
    }

    private function images(bool $dryRun, bool $fresh): void
    {
        $v8Images = $this->source->connection()->table('lara_object_images')->orderBy('position')->orderBy('id')->get();
        // v8 hasGallery(): the record has an image without a flag
        $withGallery = $v8Images->filter(fn (object $i): bool => ! (int) $i->featured && ! (int) $i->ishero && ! (int) $i->isicon)
            ->mapWithKeys(fn (object $i): array => [$i->entity_type.'#'.$i->entity_id => true])->all();
        $curator = collect();
        $links = [];
        $unsupported = 0;

        foreach ($v8Images as $image) {
            [$entity, $target, $recordId] = $this->owner($image) ?? [null, null, null];

            if ($target === null) {
                continue;
            }

            if ((int) $image->herosize > 0) {
                $unsupported++;
            }

            $disk = $target->media_disk_images ?: 'public';
            $directory = $this->ownerDirectory($target, $recordId).$target->resource_slug;
            $path = $directory.'/'.$image->filename;

            $source = $this->copy($entity->entity_key, $image->filename, $disk, $path, $dryRun);

            if ($source === null) {
                continue;
            }

            $curator->push($this->curatorRow($image, $source, $disk, $directory, $path));

            foreach ($this->imageTypes($image, isset($withGallery[$image->entity_type.'#'.$image->entity_id])) as $type) {
                $links[$target->model_class.'#'.$recordId.'#'.$type][] = ['path' => $disk.'#'.$path, 'v8' => $image];
            }
        }

        if ($unsupported > 0) {
            $this->add('warning', 'images', "{$unsupported} v8 image(s) use herosize, which v10 does not have.");
        }

        $this->sync('curator', 'curator', ['disk', 'path'], $curator, $dryRun, false, reportExtra: false);

        if ($dryRun) {
            $this->add('info', 'images', array_sum(array_map('count', $links)).' image link(s) would be written (lara_object_images).');

            return;
        }

        $mediaIds = DB::table('curator')->get(['id', 'disk', 'path'])->mapWithKeys(fn (object $row): array => [$row->disk.'#'.$row->path => (int) $row->id]);
        $rows = collect();

        foreach ($links as $key => $images) {
            [$modelClass, $recordId, $type] = explode('#', $key);

            foreach (array_values($images) as $index => $image) {
                $rows->push([
                    'mediable_type' => $modelClass,
                    'mediable_id' => (int) $recordId,
                    'media_id' => $mediaIds[$image['path']],
                    'order' => $index + 1,
                    'type' => $type,
                    'created_at' => $image['v8']->created_at,
                    'updated_at' => $image['v8']->updated_at,
                ]);
            }
        }

        $this->sync('image links', 'lara_object_images', ['mediable_type', 'mediable_id', 'media_id', 'type'], $rows, false, $fresh);
    }

    /**
     * Custom fields whose value is a v8 image id (SiteFields, v8-fields.php): the v10 media id of
     * that image, once the images exist. import-content writes the same value when the media
     * already exist, so a rerun of either changes nothing.
     */
    private function imageFields(bool $dryRun): void
    {
        foreach ($this->entities as $v8) {
            $key = $v8->entity_key;
            $fields = SiteFields::imageFields($key);
            $target = $fields === [] ? null : Entity::where('resource_slug', V8Map::resourceSlug($key))->first();
            $v8Table = $this->source->contentTable($key, $v8->group_key);

            if ($target === null || $v8Table === null) {
                continue;
            }

            $table = $target->model_class::getTableName();
            $fields = array_values(array_filter($fields, fn (string $field): bool => Schema::hasColumn($table, $field)));
            $changed = 0;
            $same = 0;

            foreach ($this->source->connection()->table($v8Table)->get(['id', ...$fields]) as $v8Row) {
                foreach ($fields as $field) {
                    [$mediaId] = SiteFields::mediaId($this->source, $v8, $target, (int) $v8Row->id, $v8Row->{$field});

                    if ($mediaId === null) {
                        continue;
                    }

                    $current = DB::table($table)->where('id', $v8Row->id)->value($field);

                    if ((string) $current === (string) $mediaId) {
                        $same++;

                        continue;
                    }

                    if (! $dryRun) {
                        DB::table($table)->where('id', $v8Row->id)->update([$field => $mediaId]);
                    }

                    $changed++;
                }
            }

            if ($changed > 0) {
                $this->add('update', $key, ($dryRun ? 'Would set ' : 'Set ')."{$changed} image field value(s) to the v10 media id (".implode(', ', $fields).').');
            } elseif ($same > 0) {
                $this->add('same', $key, "{$same} image field value(s) hold the v10 media id (".implode(', ', $fields).').');
            }
        }
    }

    /**
     * @return list<string>
     */
    public static function imageTypes(object $image, bool $recordHasGallery = true): array
    {
        $types = array_keys(array_filter([
            'featured' => (int) $image->featured === 1,
            'hero' => (int) $image->ishero === 1,
            'icon' => (int) $image->isicon === 1,
        ]));

        // v8: an icon is never in the gallery, and a record without an unflagged image shows none
        if ($types === [] || ((int) $image->hide_in_gallery === 0 && ! in_array('icon', $types, true) && $recordHasGallery)) {
            $types[] = 'gallery';
        }

        return $types;
    }

    /**
     * The curator row of a v8 image. Width, height and type come from the existing row when the
     * file size is unchanged, so a rerun does not read every image again.
     *
     * @param  string  $source  the v8 file (found by copy())
     * @return array<string, mixed>
     */
    private function curatorRow(object $image, string $source, string $disk, string $directory, string $path): array
    {
        $ext = strtolower(pathinfo($image->filename, PATHINFO_EXTENSION));
        $size = filesize($source);
        $existing = $this->curatorRows[$disk.'#'.$path] ?? null;
        $known = $existing !== null && (int) $existing->size === $size && $existing->width !== null;
        $dimensions = $known ? [(int) $existing->width, (int) $existing->height] : @getimagesize($source);
        $type = V8Source::isEmpty($image->mimetype)
            ? ($known && ! V8Source::isEmpty($existing->type) ? $existing->type : (mime_content_type($source) ?: 'application/octet-stream'))
            : $image->mimetype;

        return [
            'disk' => $disk,
            'directory' => $directory,
            'visibility' => 'public',
            'name' => pathinfo($image->filename, PATHINFO_FILENAME),
            'path' => $path,
            'width' => $dimensions ? $dimensions[0] : null,
            'height' => $dimensions ? $dimensions[1] : null,
            'size' => $size,
            'type' => $type,
            'ext' => $ext,
            'alt' => V8Source::isEmpty($image->image_alt) ? null : $image->image_alt,
            'title' => V8Source::isEmpty($image->image_title) ? null : $image->image_title,
            'caption' => V8Source::isEmpty($image->caption) ? null : $image->caption,
            'in_use' => 1,
            // v8 prevent_cropping (show the image uncropped) has no Curator field: kept in exif, which only an upload writes
            'exif' => (int) $image->prevent_cropping === 1 ? json_encode(['lara_v8' => ['prevent_cropping' => true]]) : null,
            'created_at' => $image->created_at,
            'updated_at' => $image->updated_at,
        ];
    }

    private function files(bool $dryRun, bool $fresh): void
    {
        $this->jsonLists('files', 'lara_object_files', 'entity_files', 'media_disk_files', $dryRun, $fresh, function (object $file, Entity $target, string $entityKey, string $disk) use ($dryRun): ?array {
            $path = $target->resource_slug.'/file/'.$file->filename;

            if ($this->copy($entityKey, $file->filename, $disk, $path, $dryRun) === null) {
                return null;
            }

            return [
                'doc_date' => $this->minutes($file->docdate ?: $file->created_at),
                'doc_filename' => $path,
                'doc_original' => V8Source::isEmpty($file->title) ? $file->filename : $file->title,
            ];
        });
    }

    private function videos(bool $dryRun, bool $fresh): void
    {
        $this->jsonLists('videos', 'lara_object_videos', 'entity_videos', null, $dryRun, $fresh, fn (object $video): ?array => V8Source::isEmpty($video->youtubecode) ? null : [
            'video_title' => $video->title,
            'youtubecode' => $video->youtubecode,
        ]);
    }

    private function videofiles(bool $dryRun, bool $fresh): void
    {
        $cloud = $this->source->connection()->table('lara_object_videofiles')->whereNotNull('cfs_uid')->where('cfs_uid', '!=', '')->count();

        if ($cloud > 0) {
            $this->add('warning', 'video files', "{$cloud} v8 video file(s) are stored in a cloud file service (cfs_uid); only local files are imported.");
        }

        $this->jsonLists('video files', 'lara_object_videofiles', 'entity_videofiles', 'media_disk_videos', $dryRun, $fresh, function (object $video, Entity $target, string $entityKey, string $disk) use ($dryRun): ?array {
            if (V8Source::isEmpty($video->filename)) {
                return null;
            }

            $path = $target->resource_slug.'/video/'.$video->filename;

            if ($this->copy($entityKey, $video->filename, $disk, $path, $dryRun) === null) {
                return null;
            }

            return [
                'vidfile_filename' => $path,
                'vidfile_original' => V8Source::isEmpty($video->title) ? $video->filename : $video->title,
                'vidfile_date' => $this->minutes($video->created_at),
            ];
        });
    }

    /**
     * v8 keeps one row per file/video; v10 one row per record with a JSON list.
     *
     * @param  callable(object, Entity, string, string): ?array<string, mixed>  $item
     */
    private function jsonLists(string $label, string $table, string $column, ?string $diskSetting, bool $dryRun, bool $fresh, callable $item): void
    {
        $lists = [];

        foreach ($this->source->connection()->table($table)->orderBy('id')->get() as $row) {
            [$entity, $target, $recordId] = $this->owner($row) ?? [null, null, null];

            if ($target === null) {
                continue;
            }

            $disk = $diskSetting ? ($target->{$diskSetting} ?: 'public') : 'public';
            $value = $item($row, $target, $entity->entity_key, $disk);

            if ($value !== null) {
                $lists[$target->model_class.'#'.$recordId][] = $value;
            }
        }

        $rows = collect($lists)->map(function (array $items, string $key) use ($column): array {
            [$modelClass, $recordId] = explode('#', $key);

            return ['entity_type' => $modelClass, 'entity_id' => (int) $recordId, $column => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        })->values();

        $this->sync($label, $table, ['entity_type', 'entity_id'], $rows, $dryRun, $fresh);
    }

    /**
     * The v8 entity, the v10 entity and the record id of a v8 media row, or null when the
     * content type or the record does not exist in v10 (reported once per content type).
     *
     * @return array{0: object, 1: Entity, 2: int}|null
     */
    private function owner(object $row): ?array
    {
        $entity = $this->entities[$row->entity_type] ?? null;

        // a tag's images (v8 Lara\Common\Models\Tag, folder "tag"; nsd: the download categories' pictures): v10 tags have
        // media too (HasLaraMedia) and keep their v8 ids
        if ($entity === null && str_ends_with($row->entity_type, 'Models\\Tag')) {
            $entity = (object) ['entity_key' => 'tag'];
            $this->targets['tag'] ??= (new Entity)->forceFill(['resource_slug' => 'tags', 'model_class' => Tag::class, 'media_disk_images' => 'public']);
        }

        if (isset($this->skippedClasses[$row->entity_type])) {
            $this->addOnce('info', 'media', "Media of '{$this->skippedClasses[$row->entity_type]}', a skipped content type (v8-migration.skip_entities); not imported.");

            return null;
        }

        if ($entity === null) {
            $this->addOnce('warning', 'media', "Media of '{$row->entity_type}', which is not a v8 content type; skipped.");

            return null;
        }

        // cached, also when there is no v10 entity (null)
        if (! array_key_exists($entity->entity_key, $this->targets)) {
            $this->targets[$entity->entity_key] = Entity::where('resource_slug', V8Map::resourceSlug($entity->entity_key))->first();
        }

        $target = $this->targets[$entity->entity_key];

        if ($target === null) {
            $this->addOnce('warning', 'media', "Media of '{$entity->entity_key}', which has no v10 entity; skipped.");

            return null;
        }

        if (! isset($this->recordIds($target)[(int) $row->entity_id])) {
            $this->addOnce('warning', 'media', "Media of {$entity->entity_key} records that do not exist in v10; skipped.");

            return null;
        }

        return [$entity, $target, (int) $row->entity_id];
    }

    /**
     * The ids of the records of a v10 entity, read with one query per table.
     *
     * @return array<int, true>
     */
    private function recordIds(Entity $target): array
    {
        try {
            $table = $target->model_class::getTableName();
        } catch (Throwable) {
            return [];
        }

        if (! array_key_exists($table, $this->recordIds)) {
            try {
                $this->recordIds[$table] = DB::table($table)->pluck('id')->mapWithKeys(fn ($id): array => [(int) $id => true])->all();
            } catch (Throwable) {
                $this->recordIds[$table] = [];
            }
        }

        return $this->recordIds[$table];
    }

    /**
     * The owner's folder before the resource folder ("lokaal-005/") when the record's owner has a
     * user name with the site's prefix (v8-migration.owner_media_prefix), otherwise "".
     */
    private function ownerDirectory(Entity $target, int $recordId): string
    {
        $prefix = (string) config('v8-migration.owner_media_prefix');

        if ($prefix === '') {
            return '';
        }

        $owner = $this->recordOwners($target)[$recordId] ?? null;

        return $owner !== null && str_starts_with($owner, $prefix) ? $owner.'/' : '';
    }

    /**
     * The owners' user names of the records of a v10 entity (imported users keep their v8 user
     * name in name), read with one query per table; empty for a table without owners.
     *
     * @return array<int, string>
     */
    private function recordOwners(Entity $target): array
    {
        try {
            $table = $target->model_class::getTableName();
        } catch (Throwable) {
            return [];
        }

        if (! array_key_exists($table, $this->recordOwners)) {
            $this->recordOwners[$table] = Schema::hasColumn($table, 'user_id')
                ? DB::table($table.' as r')->join('lara_auth_users as u', 'u.id', '=', 'r.user_id')->pluck('u.name', 'r.id')
                    ->mapWithKeys(fn ($name, $id): array => [(int) $id => (string) $name])->all()
                : [];
        }

        return $this->recordOwners[$table];
    }

    /**
     * Copy a v8 media file to the v10 disk when it is missing there or its size differs.
     *
     * @return string|null the v8 file, or null when it is missing
     */
    private function copy(string $entityKey, string $filename, string $disk, string $path, bool $dryRun): ?string
    {
        $source = $this->source->mediaFile($entityKey, $filename);

        if ($source === null) {
            $this->missing++;

            return null;
        }

        $storage = Storage::disk($disk);

        if ($storage->exists($path) && $storage->size($path) === filesize($source)) {
            return $source;
        }

        $this->copied++;

        if (! $dryRun) {
            $stream = fopen($source, 'rb');
            $storage->writeStream($path, $stream, ['visibility' => 'public']);
            is_resource($stream) && fclose($stream);
        }

        return $source;
    }

    private function minutes(?string $date): ?string
    {
        // the v10 date-time field stores 'Y-m-d H:i'; v8 dates can be a date or a timestamp
        return V8Source::isEmpty($date) ? null : Carbon::parse($date)->format('Y-m-d H:i');
    }

    private function addOnce(string $level, string $entity, string $message): void
    {
        foreach ($this->report as $line) {
            if ($line['message'] === $message) {
                return;
            }
        }

        $this->add($level, $entity, $message);
    }

    private function add(string $level, string $entity, string $message): void
    {
        $this->report[] = ['level' => $level, 'entity' => $entity, 'message' => $message];
    }
}
