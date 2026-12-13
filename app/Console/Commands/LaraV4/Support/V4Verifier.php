<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\ImportCommand;
use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Checks a finished v4 import; changes nothing.
 *
 * - counts: records and published records per module, v4 (minus what v4-site.php leaves out
 *   or unpublishes, plus what it publishes) against v10. For dated records (events): the upcoming ones v4 shows
 *   (published, start date from today) against those the v10 front shows (also publish_from).
 * - sync: every import step as a dry run; anything it would change means v10 differs from v4.
 * - albums: per album the photos (v4 rows with a file) against the v10 gallery, in the order
 *   v4 shows them (its own query: media_date in the album's direction, then media id), and a
 *   featured image for every album with photos.
 * - media: every Curator file on its disk, every image link to an existing item and record.
 * - files: per record with v4 files (filetype doc, e.g. audio tracks) the v10 file list in the
 *   order v4 shows them (V4MediaImporter::fileOrder()), and every listed file on its disk.
 * - links: v4 URLs left in the text (V4UrlRewriter, dry run).
 * - urls: every v4 URL (main menu items, the records below published module items except
 *   list_only modules, the
 *   redirects of v4-site.php) requested from the site (base URL, default APP_URL), redirects
 *   followed: it must end in a 200.
 *
 * Levels: ok, warning, error. Missing content, files or URLs are errors; differences an
 * import would resolve are warnings.
 */
class V4Verifier
{
    use ReportsLines;

    public const CHECKS = ['counts', 'sync', 'albums', 'media', 'files', 'links', 'urls'];

    /** Import report levels that mean "v10 is not what an import of v4 gives". */
    private const OUT_OF_SYNC = ['create', 'update', 'differs', 'error'];

    private const CONCURRENCY = 8;

    public function __construct(
        private readonly V4Source $source,
        private readonly V4Targets $targets,
        private readonly V4Site $site,
    ) {}

    /**
     * @param  list<string>  $checks  empty for all
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(array $checks = [], ?string $baseUrl = null): array
    {
        $this->report = [];

        foreach (self::CHECKS as $check) {
            if ($checks !== [] && ! in_array($check, $checks, true)) {
                continue;
            }

            match ($check) {
                'counts' => $this->counts(),
                'sync' => $this->sync(),
                'albums' => $this->albums(),
                'media' => $this->media(),
                'files' => $this->files(),
                'links' => $this->links(),
                'urls' => $this->urls($baseUrl ?? (string) config('app.url')),
            };
        }

        return $this->report;
    }

    private function counts(): void
    {
        foreach (V4Map::objectModules() as $module) {
            $objects = $this->source->objects($module);
            $table = $this->targets->table($module);

            if ($objects->isEmpty() || $table === null || $this->site->skipsModule($module)) {
                continue;
            }

            $kept = $objects->reject(fn (object $o): bool => $this->site->skips($module, (int) $o->id));
            $published = $kept->filter(fn (object $o): bool => ((int) $o->publish === 1 || $this->site->publishes($module, (int) $o->id)) && ! $this->site->unpublishes($module, (int) $o->id))->count();
            $query = fn () => DB::table($table)->whereIn('id', $kept->pluck('id')->map(fn ($id): int => (int) $id)->all());
            $v10 = $query()->count();
            $v10Published = $query()->where('publish', 1)->count();

            $same = $v10 === $kept->count() && $v10Published === $published;
            $this->add($same ? 'ok' : 'error', $module, "v4 {$kept->count()} record(s), {$published} published; v10 {$v10}, {$v10Published} published.");

            if ($kept->isNotEmpty() && property_exists($kept->first(), 'startdate')) {
                $this->upcoming($module, $kept, $query);
            }
        }
    }

    /**
     * Dated records: the upcoming ones v4 shows against those the v10 front shows.
     *
     * @param  Collection<int, object>  $kept
     */
    private function upcoming(string $module, Collection $kept, \Closure $query): void
    {
        $today = now()->toDateString();
        $v4 = $kept->filter(fn (object $o): bool => ((int) $o->publish === 1 || $this->site->publishes($module, (int) $o->id)) && ! $this->site->unpublishes($module, (int) $o->id)
            && ! V4Source::isEmpty($o->startdate ?? null) && substr((string) $o->startdate, 0, 10) >= $today)->count();
        $v10 = $query()->where('publish', 1)->where('startdate', '>=', $today)
            ->where(fn ($q) => $q->whereNull('publish_from')->orWhere('publish_from', '<=', now()))->count();

        $this->add($v4 === $v10 ? 'ok' : 'error', $module, "upcoming (from {$today}): v4 shows {$v4}, the v10 front {$v10}.");
    }

    private function files(): void
    {
        $wrong = collect();
        $checked = 0;

        foreach (V4Map::objectModules() as $module) {
            $docs = $this->source->media($module)->filter(fn (object $m): bool => ($m->filetype ?? 'img') === 'doc');
            $entity = $docs->isEmpty() ? null : $this->targets->entity($module);

            if ($entity === null || ! $entity->media_has_files) {
                continue;
            }

            $records = $this->recordIds($this->targets->modelClass($module));
            $lists = DB::table('lara_object_files')->where('entity_type', $this->targets->modelClass($module))->pluck('entity_files', 'entity_id');

            foreach ($docs->groupBy('object_id') as $recordId => $files) {
                if (! isset($records[(int) $recordId])) {
                    continue;
                }

                $checked++;
                $expected = V4MediaImporter::fileOrder($module, $files)
                    ->filter(fn (object $doc): bool => $this->source->mediaFile($module, (string) $doc->image) !== null)
                    ->map(fn (object $doc): string => $entity->resource_slug.'/file/'.$doc->image)->values()->all();
                $actual = array_column(json_decode((string) ($lists[$recordId] ?? '[]'), true) ?: [], 'doc_filename');

                if ($actual !== $expected) {
                    $wrong->push("{$module} {$recordId}: ".count($actual).' file(s), v4 '.count($expected).($actual !== [] && count($actual) === count($expected) ? ' (order)' : ''));
                }
            }
        }

        $this->result('file lists', "{$checked} record(s) with v4 files", $wrong);

        $missing = collect();
        $count = 0;

        foreach (DB::table('lara_object_files')->get() as $row) {
            $entity = DB::table('lara_resource_entities')->where('model_class', $row->entity_type)->first();

            foreach (json_decode((string) $row->entity_files, true) ?: [] as $file) {
                $count++;

                if (! $this->exists($entity->media_disk_files ?? null, (string) ($file['doc_filename'] ?? ''))) {
                    $missing->push(class_basename($row->entity_type)." {$row->entity_id}: {$file['doc_filename']}");
                }
            }
        }

        $this->result('files', "{$count} file(s)", $missing);
    }

    private function sync(): void
    {
        $outOfSync = 0;

        foreach (ImportCommand::STEPS as $step => $class) {
            try {
                $lines = app()->make($class, ['site' => $this->site])->run(true);
            } catch (Throwable $e) {
                $this->add('error', 'sync', "Step {$step} (dry run) stopped: ".$e->getMessage());

                continue;
            }

            foreach ($lines as $line) {
                if (in_array($line['level'], self::OUT_OF_SYNC, true)) {
                    $outOfSync++;
                    $this->add('warning', 'sync', "{$step}: {$line['message']}");
                }
            }
        }

        if ($outOfSync === 0) {
            $this->add('ok', 'sync', 'Every import step is in sync with v4.');
        }
    }

    private function albums(): void
    {
        $modelClass = $this->targets->modelClass('gallery');
        $table = $this->targets->table('gallery');

        if ($modelClass === null || $table === null) {
            return;
        }

        $v10 = DB::table('lara_object_images')
            ->join('curator', 'curator.id', '=', 'lara_object_images.media_id')
            ->where('mediable_type', $modelClass)
            ->orderBy('mediable_id')->orderBy('order')
            ->get(['mediable_id', 'lara_object_images.type', 'curator.name'])
            ->groupBy(fn (object $row): string => $row->mediable_id.'#'.$row->type);
        $media = $this->source->contentTable('media');
        $meta = $this->source->contentTable('gallery_meta');
        $moduleId = $this->source->moduleId('gallery');
        $albums = DB::table($table)->orderBy('id')->get(['id', 'title', 'publish']);
        $problems = collect();
        $photos = 0;

        foreach ($albums as $album) {
            $direction = strtoupper((string) $this->source->connection()->table($meta)->where('object_id', $album->id)->value('sortalbum')) === 'ASC' ? 'asc' : 'desc';
            $expected = $this->source->connection()->table($media)
                ->where('module_id', $moduleId)->where('object_id', $album->id)
                ->orderBy('media_date', $direction)->orderBy('media_id')
                ->pluck('image')
                ->filter(fn (string $image): bool => $this->source->mediaFile('gallery', $image) !== null)
                ->map(fn (string $image): string => pathinfo($image, PATHINFO_FILENAME))
                ->values()->all();
            $actual = ($v10->get($album->id.'#gallery') ?? collect())->pluck('name')->all();
            $photos += count($expected);

            if ($expected !== $actual) {
                $problems->push(count($expected) === count($actual)
                    ? "album {$album->id}: same photos, other order"
                    : "album {$album->id}: v4 ".count($expected).' photo(s), v10 '.count($actual));
            }

            if ($expected !== [] && ! $v10->has($album->id.'#featured')) {
                $problems->push("album {$album->id}: no featured image");
            }
        }

        $what = "{$albums->count()} album(s), {$photos} photo(s)";
        $problems->isEmpty()
            ? $this->add('ok', 'albums', "{$what}: count, order and featured image as v4.")
            : $this->add('error', 'albums', "{$what}: {$problems->count()} problem(s) (".$problems->take(5)->implode('; ').($problems->count() > 5 ? '; …' : '').').');
    }

    private function media(): void
    {
        $missing = DB::table('curator')->get(['id', 'disk', 'path'])
            ->reject(fn (object $item): bool => $this->exists($item->disk, $item->path))
            ->map(fn (object $item): string => "#{$item->id} {$item->disk}:{$item->path}");
        $this->result('curator', DB::table('curator')->count().' media item(s)', $missing);

        $mediaIds = DB::table('curator')->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
        $records = [];
        $links = DB::table('lara_object_images')->get();
        $broken = $links->reject(function (object $link) use ($mediaIds, &$records): bool {
            $records[$link->mediable_type] ??= $this->recordIds($link->mediable_type);

            return isset($mediaIds[(int) $link->media_id], $records[$link->mediable_type][(int) $link->mediable_id]);
        })->map(fn (object $link): string => "#{$link->id} media {$link->media_id} → ".class_basename($link->mediable_type)." {$link->mediable_id}");
        $this->result('image links', $links->count().' image link(s)', $broken);
    }

    private function links(): void
    {
        $problems = 0;

        foreach (app(V4UrlRewriter::class)->run(true) as $line) {
            if (in_array($line['level'], ['update', 'create', 'warning'], true)) {
                $problems++;
                $this->add('warning', 'links', $line['message'].($line['level'] === 'warning' ? '' : ' Run lara:v4:import urls.'));
            }
        }

        if ($problems === 0) {
            $this->add('ok', 'links', 'No v4 URL left in the text.');
        }
    }

    private function urls(string $baseUrl): void
    {
        $baseUrl = rtrim($baseUrl, '/');
        $paths = $this->oldUrls();
        $failed = collect();

        foreach ($paths->chunk(self::CONCURRENCY) as $chunk) {
            $verify = ! str_ends_with((string) parse_url($baseUrl, PHP_URL_HOST), '.test');
            $responses = Http::pool(fn (Pool $pool): array => $chunk->map(
                fn (string $path) => $pool->as($path)->withOptions(['verify' => $verify, 'allow_redirects' => ['max' => 5, 'track_redirects' => true]])->timeout(30)->get($baseUrl.$path)
            )->all());

            foreach ($chunk as $path) {
                $response = $responses[$path];
                $status = $response instanceof Throwable ? $response->getMessage() : $response->status();

                if ($status !== 200) {
                    $failed->push("{$path} → {$status}");
                }
            }
        }

        $what = "{$paths->count()} v4 URL(s) on {$baseUrl}";
        $failed->isEmpty()
            ? $this->add('ok', 'urls', "{$what}: all end in a 200.")
            : $this->add('error', 'urls', "{$what}: {$failed->count()} do not end in a 200 (".$failed->take(8)->implode('; ').($failed->count() > 8 ? '; …' : '').').');
    }

    /**
     * The v4 URLs that should still work: imported main menu items, the published records
     * below published module items, and the redirects of v4-site.php.
     *
     * @return Collection<int, string>
     */
    private function oldUrls(): Collection
    {
        $imported = DB::table('lara_menu_menu_items')->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
        $paths = collect();

        foreach ($this->source->menuItems() as $item) {
            if (! isset($imported[(int) $item->id]) || $item->class === 'folder') {
                continue;
            }

            $paths->push((string) $item->full_url);
            $module = $item->class === 'module' ? $this->source->moduleName((int) $item->module_id) : null;
            $table = $module === null ? null : $this->targets->table($module);

            if ($table === null || ! $item->publish || V4Map::isForm($module) || $this->site->listsOnly($module)) {
                continue;
            }

            $published = DB::table($table)->where('publish', 1)->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
            $base = preg_replace('/\.html$/', '', (string) $item->full_url);

            foreach ($this->source->objects($module) as $object) {
                if (isset($published[(int) $object->id])) {
                    $paths->push("{$base}/{$object->object_slug}.html");
                }
            }
        }

        return $paths->merge(array_keys($this->site->redirects()))->unique()->values();
    }

    /**
     * @param  Collection<int, string>  $missing
     */
    private function result(string $object, string $what, Collection $missing): void
    {
        $missing->isEmpty()
            ? $this->add('ok', $object, "{$what}: all present.")
            : $this->add('error', $object, "{$what}: {$missing->count()} missing (".$missing->take(5)->implode('; ').($missing->count() > 5 ? '; …' : '').').');
    }

    private function exists(?string $disk, string $path): bool
    {
        try {
            return Storage::disk($disk ?: 'public')->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array<int, int>
     */
    private function recordIds(string $modelClass): array
    {
        try {
            return DB::table($modelClass::getTableName())->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
        } catch (Throwable) {
            return [];
        }
    }
}
