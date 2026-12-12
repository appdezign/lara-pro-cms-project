<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Rewrites the v4 URLs in the imported text (lead and body of every imported record):
 *
 * - Media: /cms/media/{path} and the resized /cms/image/?src=…/cms/media/{path}&w=… →
 *   /storage/{path the media import gave the file} when it is a Curator item
 *   ({resource slug}/{file}), else the file is copied to the same {path} on the public disk
 *   (editor uploads such as images/logo.png) → /storage/{path}.
 * - Files in the v4 site root outside cms/ (e.g. a press kit in /downloads/…, v4-migration.site_path):
 *   copied to the same path on the public disk → /storage/{path}. Redirects for the old file URLs
 *   belong in v4-site.php (other sites may link them).
 * - Links to v4 pages (/nl/….html, /nl/) → the v10 URL of the redirect the menu import wrote,
 *   or kept when v10 serves the same URL (a record below its module item); another link is
 *   reported and left as it is.
 * - Absolute URLs to the site itself (v4-migration.site_hosts, with or without www.) become
 *   root-relative.
 *
 * Run after the menus (the redirects). Rerunnable: rewritten text has no v4 URL left.
 */
class V4UrlRewriter
{
    use ReportsLines;

    /** @var array<string, string> lower-case v4 path => v10 path (the redirects and the unchanged record URLs) */
    private array $redirects = [];

    /** @var array<string, list<string>> unresolved link => where */
    private array $unresolved = [];

    private int $copied = 0;

    private bool $loaded = false;

    private int $missing = 0;

    public function __construct(private readonly V4Source $source, private readonly V4Targets $targets) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];
        $this->unresolved = [];
        $this->copied = 0;
        $this->missing = 0;
        $this->loaded = false;
        $this->load();

        foreach (V4Map::objectModules() as $module) {
            $table = $this->targets->table($module);

            if ($table === null) {
                continue;
            }

            $columns = array_values(array_intersect(['lead', 'body', 'caption', 'linkurl'], DB::getSchemaBuilder()->getColumnListing($table)));
            $changed = 0;

            foreach (DB::table($table)->orderBy('id')->get(['id', ...$columns]) as $row) {
                $set = [];

                foreach ($columns as $column) {
                    $html = (string) $row->{$column};

                    if ($html === '') {
                        continue;
                    }

                    $new = $column === 'linkurl'
                        ? $this->rewriteUrl($html, "{$table} {$row->id} {$column}", $dryRun)
                        : $this->rewrite($html, "{$table} {$row->id} {$column}", $dryRun);

                    if ($new !== $html) {
                        $set[$column] = $new;
                    }
                }

                if ($set !== []) {
                    $changed++;
                    $dryRun || DB::table($table)->where('id', $row->id)->update($set);
                }
            }

            if ($changed > 0) {
                $this->add('update', $module, "{$table}: URLs ".($dryRun ? 'would be ' : '')."rewritten in {$changed} record(s).");
            }
        }

        if ($this->copied > 0) {
            $this->add('create', 'files', "{$this->copied} file(s) linked in the text ".($dryRun ? 'would be ' : '').'copied to the public disk.');
        }

        if ($this->missing > 0) {
            $this->add('warning', 'files', "{$this->missing} file(s) linked in the text not found in the v4 media; left as they are.");
        }

        foreach ($this->unresolved as $url => $where) {
            $this->add('warning', 'links', "Link {$url} has no v10 redirect; left as it is (".implode(', ', array_slice($where, 0, 3)).').');
        }

        if ($this->report === []) {
            $this->add('same', 'urls', 'No v4 URL left in the text.');
        }

        return $this->report;
    }

    /**
     * Reads the redirects (once per run).
     */
    public function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->redirects = DB::table('seo_redirects')->pluck('to_path', 'from_path')
            ->mapWithKeys(fn ($to, $from): array => [mb_strtolower((string) $from) => (string) $to])->all();

        // record URLs that v10 serves as v4 did ({route}/{slug}.html): no redirect, the link stays
        $language = $this->source->language();
        foreach (V4Map::objectModules() as $module) {
            $entity = $this->targets->entity($module);
            $table = $this->targets->table($module);

            // a type without tags has detail URLs without .html: its records have redirects
            if ($entity === null || $table === null || V4Map::kind($module) === V4Map::KIND_FORM || V4Targets::detailSuffix($entity) === '') {
                continue;
            }

            $routes = DB::table('lara_menu_menu_items')->where('type', 'entity')->where('entity_id', $entity->id)->whereNotNull('route')->pluck('route');
            $slugs = DB::table($table)->where('publish', 1)->pluck('slug');

            foreach ($routes as $route) {
                foreach ($slugs as $slug) {
                    $path = "/{$language}/{$route}/{$slug}.html";
                    $this->redirects[mb_strtolower($path)] ??= $path;
                }
            }
        }

        $this->loaded = true;
    }

    /**
     * @param  bool  $settled  only what the urls step has settled: a media file in Curator or
     *                         already copied, a link with a redirect; the rest is left for it
     */
    public function rewrite(string $html, string $where, bool $dryRun, bool $settled = false): string
    {
        $self = $this->hostPattern();
        $prefix = '(?:https?://'.$self.')?';

        // media, also resized through /cms/image/?src=<absolute media URL>&w=…
        $html = preg_replace_callback(
            '#(\b(?:src|href)\s*=\s*["\'])'.$prefix.'/cms/(?:image/\?src=[^"\']*?/cms/media/+|media/+)([^"\'?&\#]+)[^"\']*#i',
            fn (array $m): string => ($url = $this->media(rawurldecode($m[2]), $dryRun, $settled)) === null ? $m[0] : $m[1].$url,
            $html,
        );

        // files in the v4 site root (not the v4 pages, cms/ or what is already v10's /storage/)
        $language = preg_quote($this->source->language(), '#');
        $html = preg_replace_callback(
            '#(\b(?:src|href)\s*=\s*["\'])'.$prefix.'/(?!'.$language.'/|cms/|storage/)([^"\'?\#]+\.(?!html\b)[a-z0-9]{2,5})(?=["\'?\#])#i',
            fn (array $m): string => ($url = $this->siteFile(rawurldecode($m[2]), $dryRun, $settled)) === null ? $m[0] : $m[1].$url,
            $html,
        );

        // links to v4 pages
        $html = preg_replace_callback(
            '#(\bhref\s*=\s*["\'])'.$prefix.'(/'.$language.'/(?:[^"\'?\#]*\.html|))(?=["\'?\#])#i',
            function (array $m) use ($where, $settled): string {
                $to = $this->redirects[mb_strtolower($m[2])] ?? ($m[2] === '/'.$this->source->language().'/' ? '/'.$this->source->language() : null);

                if ($to === null) {
                    $settled || $this->unresolved[$m[2]][] = $where;

                    return $m[0];
                }

                return $m[1].$to;
            },
            $html,
        );

        // other absolute URLs to the site itself
        return preg_replace('#(\b(?:src|href)\s*=\s*["\'])https?://'.$self.'(/[^"\']*)?(?=["\'])#i', '$1$2', $html) ?? $html;
    }

    /**
     * A single URL (a widget's link) as rewrite() treats the same URL in a link.
     */
    public function rewriteUrl(string $url, string $where, bool $dryRun, bool $settled = false): string
    {
        $html = '<a href="'.str_replace('"', '%22', $url).'">';
        $new = $this->rewrite($html, $where, $dryRun, $settled);

        return $new === $html ? $url : (string) preg_replace('#^<a href="(.*)">$#s', '$1', $new);
    }

    /**
     * The v10 URL of a v4 media path ({module}/{language}/{file} or another folder), or null
     * when the file is missing.
     */
    private function media(string $path, bool $dryRun, bool $settled = false): ?string
    {
        $parts = explode('/', $path);

        if (count($parts) === 3 && $parts[1] === $this->source->language()) {
            $entity = $this->targets->entity($parts[0]);

            if ($entity !== null && DB::table('curator')->where('path', $entity->resource_slug.'/'.$parts[2])->exists()) {
                return '/storage/'.$entity->resource_slug.'/'.$parts[2];
            }
        }

        $disk = Storage::disk('public');

        if ($settled) {
            return $disk->exists($path) ? '/storage/'.$path : null;
        }

        $file = rtrim((string) config('v4-migration.media_path'), '/').'/'.$path;

        if (self::leavesRoot($path) || ! is_file($file)) {
            $this->missing++;

            return null;
        }

        if (! $disk->exists($path) || $disk->size($path) !== filesize($file)) {
            $this->copied++;

            if (! $dryRun) {
                $stream = fopen($file, 'rb');
                $disk->writeStream($path, $stream, ['visibility' => 'public']);
                is_resource($stream) && fclose($stream);
            }
        }

        return '/storage/'.$path;
    }

    /**
     * The v10 URL of a file in the v4 site root (v4-migration.site_path), copied to the same path
     * on the public disk, or null when there is no site path or no such file.
     */
    private function siteFile(string $path, bool $dryRun, bool $settled = false): ?string
    {
        $root = rtrim((string) config('v4-migration.site_path'), '/');
        $disk = Storage::disk('public');

        if ($settled) {
            return $disk->exists($path) ? '/storage/'.$path : null;
        }

        $file = $root.'/'.$path;

        if ($root === '' || self::leavesRoot($path) || ! is_file($file)) {
            return null;
        }

        if (! $disk->exists($path) || $disk->size($path) !== filesize($file)) {
            $this->copied++;

            if (! $dryRun) {
                $stream = fopen($file, 'rb');
                $disk->writeStream($path, $stream, ['visibility' => 'public']);
                is_resource($stream) && fclose($stream);
            }
        }

        return '/storage/'.$path;
    }

    /**
     * A path with a .. segment (a file name with two dots, such as 1..flyer.jpg, is fine).
     */
    private static function leavesRoot(string $path): bool
    {
        return in_array('..', preg_split('#[/\\\\]#', $path), true);
    }

    private function hostPattern(): string
    {
        $hosts = collect((array) config('v4-migration.site_hosts'))
            ->map(fn (string $host): string => preg_quote(preg_replace('/^www\./i', '', $host), '#'))
            ->filter()
            ->implode('|');

        return '(?:www\.)?(?:'.($hosts === '' ? 'no-site-host\.invalid' : $hosts).')';
    }
}
