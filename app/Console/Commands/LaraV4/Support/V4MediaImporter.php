<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Imports the v4 media of the imported records: images (→ Curator items + lara_object_images
 * links, files copied) and YouTube codes (→ lara_object_videos).
 *
 * - Files keep their v4 name ({media id}_{name}); source {media_path}/{module}/{language}/{file},
 *   target the entity's image disk in {resource slug}/ (the folder the v10 admin uploads to).
 * - Image types as v4 shows them (feat_img.php): the featured photo (featured = 1) is the
 *   featured image; the gallery is every photo of the record, the featured one included, in
 *   v4 order: albums on media_date in the album's direction (sortalbum), other modules
 *   media_date desc, equal dates by media id. An album with photos but no featured photo
 *   gets its first photo as featured image (the v10 overview requires an image; reported). A
 *   record of another module with a single photo has no gallery (v4 shows none).
 *   Sliders have a featured image only.
 * - Alt and title from v4; the caption only when an editor typed one (V4Source::isRealCaption()).
 * - Files (filetype doc, e.g. the mp3 tracks of an audio record on erwinnyhoff.nl): copied to
 *   {resource slug}/file/{v4 file} on the entity's file disk (where the admin uploads them) and
 *   listed in lara_object_files with the caption as title, in v4 order (audio: by caption, as
 *   modules/audio.php plays them; otherwise by media id). A type without files is reported.
 * - Rerunnable: a file is copied when it is missing or its size differs; only rows that differ
 *   are written. Curator items are never removed; $fresh removes the links v4 does not have.
 */
class V4MediaImporter
{
    use ReportsLines;
    use SyncsRows;

    /** Modules whose records have a gallery next to their featured image. */
    private const GALLERY_MODULES = ['gallery', 'pages', 'news', 'docs'];

    private int $copied = 0;

    private int $missing = 0;

    /** @var array<string, object> disk#path => existing curator row */
    private array $curatorRows = [];

    public function __construct(
        private readonly V4Source $source,
        private readonly V4Targets $targets,
        private readonly V4Site $site,
    ) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];
        $this->copied = 0;
        $this->missing = 0;
        $this->curatorRows = DB::table('curator')->get(['disk', 'path', 'width', 'height', 'size', 'type'])
            ->keyBy(fn (object $row): string => $row->disk.'#'.$row->path)->all();

        $curator = collect();
        $links = [];
        $files = [];

        foreach (V4Map::objectModules() as $module) {
            $media = $this->source->media($module);

            if ($media->isEmpty()) {
                continue;
            }

            $table = $this->targets->table($module);
            $records = $table === null ? [] : DB::table($table)->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
            $owned = $media->filter(fn (object $m): bool => isset($records[(int) $m->object_id]));

            if ($owned->count() < $media->count()) {
                $this->add('info', $module, ($media->count() - $owned->count()).' v4 media row(s) of records not imported (left out or no v10 type); not imported.');
            }

            if ($owned->isEmpty()) {
                continue;
            }

            $entity = $this->targets->entity($module);
            $disk = $entity->media_disk_images ?: 'public';
            $modelClass = $this->targets->modelClass($module);
            $docs = $owned->filter(fn (object $m): bool => ($m->filetype ?? 'img') === 'doc');
            $owned = $owned->reject(fn (object $m): bool => ($m->filetype ?? 'img') === 'doc');

            if ($docs->isNotEmpty()) {
                $files[$module] = $this->files($module, $entity, $modelClass, $docs, $dryRun);
            }

            foreach ($this->ordered($module, $owned)->groupBy('object_id') as $recordId => $photos) {
                $paths = [];

                foreach ($photos as $photo) {
                    $path = $entity->resource_slug.'/'.$photo->image;
                    $file = $this->copy($module, (string) $photo->image, $disk, $path, $dryRun);

                    if ($file !== null) {
                        $curator->push($this->curatorRow($photo, $file, $disk, $entity->resource_slug, $path));
                        $paths[] = ['path' => $disk.'#'.$path, 'v4' => $photo];
                    }
                }

                foreach ($this->types($module, (int) $recordId, $paths) as $type => $list) {
                    $links[$modelClass.'#'.$recordId.'#'.$type] = $list;
                }
            }
        }

        $this->emptyAlbums();

        if ($this->missing > 0) {
            $this->add('warning', 'images', "{$this->missing} v4 media file(s) not found; their rows are not imported.");
        }

        $this->add($this->copied > 0 ? 'create' : 'same', 'files', $this->copied.' file(s) '.($dryRun ? 'would be ' : '').'copied (missing or changed); the others are in place.');

        $this->sync('curator', 'curator', ['disk', 'path'], $curator, $dryRun, false, reportExtra: false);
        $this->links($links, $dryRun, $fresh);
        $this->videos($dryRun, $fresh);

        $fileRows = collect($files)->flatten(1)->values();
        if ($fileRows->isNotEmpty() || $fresh) {
            $this->sync('files', 'lara_object_files', ['entity_type', 'entity_id'], $fileRows, $dryRun, $fresh);
        }

        return $this->report;
    }

    /**
     * Published albums without photos: the v10 overview leaves out records without an image.
     */
    private function emptyAlbums(): void
    {
        $table = $this->targets->table('gallery');

        if ($table === null) {
            return;
        }

        $withPhotos = $this->source->media('gallery')->pluck('object_id')->map(fn ($id): int => (int) $id)->flip()->all();
        $empty = DB::table($table)->where('publish', 1)->orderBy('id')->get(['id', 'title'])
            ->reject(fn (object $album): bool => isset($withPhotos[(int) $album->id]));

        foreach ($empty as $album) {
            $this->add('warning', 'gallery', "Album {$album->id} '{$album->title}' is published but has no photos; the v10 overview does not show it.");
        }
    }

    /**
     * The media of a module in v4 order (feat_img.php).
     *
     * @param  Collection<int, object>  $media
     * @return Collection<int, object>
     */
    private function ordered(string $module, Collection $media): Collection
    {
        $directions = $module === 'gallery'
            ? $this->source->objects('gallery')->mapWithKeys(fn (object $o): array => [(int) $o->id => strtoupper((string) ($o->sortalbum ?? 'DESC')) === 'ASC' ? 1 : -1])->all()
            : [];

        return $media->sort(function (object $a, object $b) use ($directions): int {
            $byRecord = (int) $a->object_id <=> (int) $b->object_id;

            if ($byRecord !== 0) {
                return $byRecord;
            }

            $byDate = strcmp((string) $a->media_date, (string) $b->media_date) * ($directions[(int) $a->object_id] ?? -1);

            return $byDate !== 0 ? $byDate : (int) $a->media_id <=> (int) $b->media_id;
        })->values();
    }

    /**
     * @param  list<array{path: string, v4: object}>  $paths  the record's photos in v4 order
     * @return array<string, list<array{path: string, v4: object}>> type => photos
     */
    private function types(string $module, int $recordId, array $paths): array
    {
        if ($paths === []) {
            return [];
        }

        $featured = array_values(array_filter($paths, fn (array $p): bool => (int) $p['v4']->featured === 1));

        // an album needs a cover; v4's slider.php shows a slide's photo whether it is flagged or not
        if ($featured === [] && in_array($module, ['gallery', 'sliders'], true)) {
            $featured = [$paths[0]];
            $this->add('info', $module, "Record {$recordId} has no featured photo; its first photo ({$paths[0]['v4']->image}) is the featured image.");
        }

        if (count($featured) > 1) {
            $this->add('warning', $module, "Record {$recordId} has ".count($featured).' featured photos; the first is used.');
        }

        $types = $featured === [] ? [] : ['featured' => [$featured[0]]];

        // feat_img.php: an album always shows its gallery, another record only from two photos on
        // (a single photo is its featured image only)
        if (in_array($module, self::GALLERY_MODULES, true) && ($module === 'gallery' || count($paths) > 1)) {
            $types['gallery'] = $paths;
        }

        return $types;
    }

    /**
     * @param  array<string, list<array{path: string, v4: object}>>  $links
     */
    private function links(array $links, bool $dryRun, bool $fresh): void
    {
        if ($dryRun) {
            $this->add('info', 'images', array_sum(array_map('count', $links)).' image link(s) would be written (lara_object_images).');

            return;
        }

        $mediaIds = DB::table('curator')->get(['id', 'disk', 'path'])->mapWithKeys(fn (object $row): array => [$row->disk.'#'.$row->path => (int) $row->id]);
        $rows = collect();

        foreach ($links as $key => $photos) {
            [$modelClass, $recordId, $type] = explode('#', $key);

            foreach ($photos as $index => $photo) {
                $rows->push([
                    'mediable_type' => $modelClass,
                    'mediable_id' => (int) $recordId,
                    'media_id' => $mediaIds[$photo['path']],
                    'order' => $index + 1,
                    'type' => $type,
                    'created_at' => V4Source::date($photo['v4']->media_date),
                    'updated_at' => V4Source::date($photo['v4']->media_date),
                ]);
            }
        }

        $this->sync('image links', 'lara_object_images', ['mediable_type', 'mediable_id', 'media_id', 'type'], $rows, false, $fresh);
    }

    /**
     * The files (filetype doc) of one record in the order v4 shows them: audio by caption
     * (natural order, as modules/audio.php plays them), others by media id.
     *
     * @param  Collection<int, object>  $docs
     * @return Collection<int, object>
     */
    public static function fileOrder(string $module, Collection $docs): Collection
    {
        return ($module === 'audio'
            ? $docs->sortBy([fn (object $a, object $b): int => strnatcasecmp((string) $a->caption, (string) $b->caption), fn (object $a, object $b): int => (int) $a->media_id <=> (int) $b->media_id])
            : $docs->sortBy(fn (object $m): int => (int) $m->media_id))->values();
    }

    /**
     * The file list (lara_object_files) of every record with v4 files, the files copied.
     *
     * @param  Collection<int, object>  $docs
     * @return list<array{entity_type: string, entity_id: int, entity_files: string}>
     */
    private function files(string $module, object $entity, string $modelClass, Collection $docs, bool $dryRun): array
    {
        if (! $entity->media_has_files) {
            $this->add('warning', $module, "{$docs->count()} v4 file(s) not imported: the v10 type {$entity->resource_slug} has no files.");

            return [];
        }

        $disk = $entity->media_disk_files ?: 'public';
        $rows = [];

        foreach ($docs->groupBy('object_id') as $recordId => $records) {
            $list = [];

            foreach (self::fileOrder($module, $records) as $doc) {
                $path = $entity->resource_slug.'/file/'.$doc->image;

                if ($this->copy($module, (string) $doc->image, $disk, $path, $dryRun) === null) {
                    continue;
                }

                $list[] = [
                    'doc_filename' => $path,
                    'doc_original' => V4Source::isEmpty($doc->caption) ? (string) $doc->image : trim((string) $doc->caption),
                    'doc_date' => V4Source::date($doc->media_date),
                ];
            }

            if ($list !== []) {
                $rows[] = [
                    'entity_type' => $modelClass,
                    'entity_id' => (int) $recordId,
                    'entity_files' => json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            }
        }

        if ((int) $entity->media_max_files > 0 && ($largest = max(array_map(fn (array $row): int => count(json_decode($row['entity_files'], true)), $rows ?: [['entity_files' => '[]']]))) > (int) $entity->media_max_files) {
            $this->add('warning', $module, "A record has {$largest} files; the type {$entity->resource_slug} holds {$entity->media_max_files}.");
        }

        return $rows;
    }

    /**
     * v4 video records keep a YouTube code (ytcode); v10 a JSON list per record.
     */
    private function videos(bool $dryRun, bool $fresh): void
    {
        $table = $this->targets->table('video');

        if ($table === null) {
            return;
        }

        $records = DB::table($table)->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
        $rows = $this->source->objects('video')
            ->filter(fn (object $o): bool => isset($records[(int) $o->id]) && ! V4Source::isEmpty($o->ytcode ?? null))
            ->map(fn (object $o): array => [
                'entity_type' => $this->targets->modelClass('video'),
                'entity_id' => (int) $o->id,
                'entity_videos' => json_encode([['video_title' => (string) $o->object_title, 'youtubecode' => trim((string) $o->ytcode)]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ])
            ->values();

        if ($rows->isNotEmpty() || $fresh) {
            $this->sync('videos', 'lara_object_videos', ['entity_type', 'entity_id'], $rows, $dryRun, $fresh);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function curatorRow(object $photo, string $file, string $disk, string $directory, string $path): array
    {
        $size = (int) filesize($file);
        $existing = $this->curatorRows[$disk.'#'.$path] ?? null;
        $known = $existing !== null && (int) $existing->size === $size && $existing->width !== null;
        $dimensions = $known ? [(int) $existing->width, (int) $existing->height] : @getimagesize($file);
        $date = V4Source::date($photo->media_date);

        return [
            'disk' => $disk,
            'directory' => $directory,
            'visibility' => 'public',
            'name' => pathinfo((string) $photo->image, PATHINFO_FILENAME),
            'path' => $path,
            'width' => $dimensions ? $dimensions[0] : null,
            'height' => $dimensions ? $dimensions[1] : null,
            'size' => $size,
            'type' => $known && $existing->type ? $existing->type : (mime_content_type($file) ?: 'application/octet-stream'),
            'ext' => strtolower(pathinfo((string) $photo->image, PATHINFO_EXTENSION)),
            'alt' => V4Source::isEmpty($photo->image_alt) ? null : trim((string) $photo->image_alt),
            'title' => V4Source::isEmpty($photo->image_title) ? null : trim((string) $photo->image_title),
            'caption' => V4Source::isRealCaption($photo) ? trim((string) $photo->caption) : null,
            'in_use' => 1,
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }

    private function copy(string $module, string $filename, string $disk, string $path, bool $dryRun): ?string
    {
        $file = $this->source->mediaFile($module, $filename);

        if ($file === null) {
            $this->missing++;

            return null;
        }

        $storage = Storage::disk($disk);

        if ($storage->exists($path) && $storage->size($path) === filesize($file)) {
            return $file;
        }

        $this->copied++;

        if (! $dryRun) {
            $stream = fopen($file, 'rb');
            $storage->writeStream($path, $stream, ['visibility' => 'public']);
            is_resource($stream) && fclose($stream);
        }

        return $file;
    }
}
