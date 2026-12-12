<?php

namespace App\Console\Commands\LaraV4;

use App\Console\Commands\LaraV4\Support\V4ContentImporter;
use App\Console\Commands\LaraV4\Support\V4MediaImporter;
use App\Console\Commands\LaraV4\Support\V4MenuImporter;
use App\Console\Commands\LaraV4\Support\V4ObjectImporter;
use App\Console\Commands\LaraV4\Support\V4RelatedImporter;
use App\Console\Commands\LaraV4\Support\V4SystemImporter;
use App\Console\Commands\LaraV4\Support\V4UrlRewriter;
use App\Console\Commands\LaraV4\Support\V4UserImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Imports a CMS v4.9 site into the prepared v10 site (lara:v4:prepare-target), step by
 * step in this order: users, content, media, objects (tags, SEO), menus (with redirects),
 * related (the v4 attachments as related items),
 * settings (and languages), urls (links and images in the text). Name steps to run only
 * those. Every step is rerunnable: it only writes what differs from v4.
 */
class ImportCommand extends Command
{
    /** step => importer class, in the order they depend on each other */
    public const STEPS = [
        'users' => V4UserImporter::class,
        'content' => V4ContentImporter::class,
        'media' => V4MediaImporter::class,
        'objects' => V4ObjectImporter::class,
        'menus' => V4MenuImporter::class,
        'related' => V4RelatedImporter::class,
        'settings' => V4SystemImporter::class,
        'urls' => V4UrlRewriter::class,
    ];

    protected $signature = 'lara:v4:import
        {steps?* : Only these steps (users, content, media, objects, menus, related, settings, urls)}
        {--dry-run : Report what would change, change nothing}
        {--fresh : Also remove v10 rows that v4 does not have}
        {--no-routes : Do not rebuild the menu route names and the route cache after the menus}';

    protected $description = 'Import the v4 site: users, content, media, tags and SEO, menus and redirects, settings, links in the text';

    /** Levels that are shown without --verbose. */
    private const SHOWN = ['create', 'update', 'differs', 'warning', 'error'];

    public function handle(): int
    {
        $steps = $this->argument('steps') ?: array_keys(self::STEPS);
        $unknown = array_diff($steps, array_keys(self::STEPS));

        if ($unknown !== []) {
            $this->error('Unknown step(s): '.implode(', ', $unknown).'. Steps: '.implode(', ', array_keys(self::STEPS)).'.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $changes = 0;
        $errors = 0;

        foreach (array_keys(self::STEPS) as $step) {
            if (! in_array($step, $steps, true)) {
                continue;
            }

            $this->newLine();
            $this->info("== {$step}");

            try {
                $report = app(self::STEPS[$step])->run($dryRun, (bool) $this->option('fresh'));
            } catch (Throwable $e) {
                $this->error("Step {$step} stopped: ".$e->getMessage());

                return self::FAILURE;
            }

            $shown = $this->output->isVerbose() ? $report : array_values(array_filter($report, fn (array $line): bool => in_array($line['level'], self::SHOWN, true)));

            if ($shown !== []) {
                $this->table(['Object', 'Result', 'Message'], array_map(fn (array $line): array => [$line['entity'], $line['level'], $line['message']], $shown));
            }

            $counts = array_count_values(array_column($report, 'level'));
            ksort($counts);
            $this->line(collect($counts)->map(fn (int $n, string $level): string => "{$level} {$n}")->implode(', ').($dryRun ? ' (dry run)' : ''));

            $changes += ($counts['create'] ?? 0) + ($counts['update'] ?? 0);
            $errors += $counts['error'] ?? 0;

            if ($step === 'menus' && ! $dryRun && ! $this->option('no-routes') && ! $this->routes()) {
                return self::FAILURE;
            }
        }

        if (! $dryRun && $changes > 0) {
            Artisan::call('optimize:clear');
            $this->info('Caches cleared.');
        }

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * v10 names menu routes after their URL; rebuilt after the menu import, then the route cache.
     */
    private function routes(): bool
    {
        Artisan::call('optimize:clear');

        foreach (['lara:menu:refresh-routenames', 'lara:route:cache'] as $command) {
            $this->line("php artisan {$command}");

            if (Artisan::call($command) !== self::SUCCESS) {
                $this->error(trim(Artisan::output()));

                return false;
            }
        }

        return true;
    }
}
