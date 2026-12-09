<?php

namespace App\Console\Commands\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Map;
use App\Console\Commands\LaraV4\Support\V4Source;
use App\Console\Commands\LaraV8\Support\DemoCode;
use App\Console\Commands\LaraV8\Support\DemoStandardTypes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Turns a fresh v10 demo install into the base a CMS v4.9 site is imported onto, as
 * lara:v8:prepare-target does for v8: removes the demo site code from laracms/app and
 * rebuilds the database with the core migrations and the essential seed. It keeps, as
 * the demo has them and without records, the standard content types every site keeps
 * (blog, doc, gallery) and the demo types of the v4 modules the site uses (video,
 * contact form: V4Map kinds demo and form).
 *
 * Destructive: it empties the site database. Never runs in production.
 */
class PrepareTargetCommand extends Command
{
    protected $signature = 'lara:v4:prepare-target
        {--force : Do not ask for confirmation}';

    protected $description = 'Prepare the v10 site for a v4 import: remove the demo content types the site does not need and rebuild an essential database';

    public function handle(V4Source $source): int
    {
        if (app()->environment('production')) {
            $this->error('This command empties the database and is not run in production.');

            return self::FAILURE;
        }

        try {
            $used = $source->usedModules();
        } catch (Throwable $e) {
            $this->error('Cannot read the v4 source ('.config('v4-migration.connection').'): '.$e->getMessage());

            return self::FAILURE;
        }

        $appPath = base_path('laracms/app');
        $wanted = array_values(array_unique([...V4Map::STANDARD_KEYS, ...V4Map::keptDemoKeys($used)]));

        // read from the demo install before migrate:fresh empties the database; only a type
        // found there keeps its code (a Filament resource without its entity breaks the admin)
        $captured = DemoStandardTypes::capture($wanted);
        $kept = array_values(array_diff($wanted, $captured['missing']));
        $keep = DemoStandardTypes::files($appPath, $kept);
        $files = array_values(array_diff(DemoCode::files($appPath), $keep));
        $database = config('database.connections.'.config('database.default').'.database');

        $this->warn('This removes '.count($files).' demo file(s) from laracms/app ('.implode(', ', DemoCode::FOLDERS).')');
        $this->warn("and rebuilds the database '{$database}' with the core migrations and the essential seed. All its data is lost.");

        foreach ($captured['missing'] as $key) {
            $this->warn("Demo content type '{$key}' is not in this database (not a fresh demo install); it cannot be kept.");
        }

        if ($kept !== []) {
            $this->warn('It keeps the demo content type(s) '.implode(', ', $kept).' ('.count($keep).' file(s), without records).');
        }

        if (! $this->option('force') && ! $this->confirm('Continue?')) {
            return self::FAILURE;
        }

        $removed = DemoCode::remove($appPath, $keep);
        $this->info("Removed {$removed} demo file(s).");

        // the optimized class map still lists the removed classes
        $this->line('composer dump-autoload');
        $composer = Process::path(base_path())->timeout(300)->run(['composer', 'dump-autoload', '--no-interaction', '--no-scripts']);

        if ($composer->failed()) {
            $this->error(trim($composer->errorOutput()));

            return self::FAILURE;
        }

        $steps = [
            ['migrate:fresh', ['--force' => true, '--path' => 'laracms/core/src/common/Database/Migrations']],
            ['db:seed', ['--force' => true, '--class' => '\\Lara\\Common\\Database\\Seeders\\DatabaseCommonSeeder']],
            ['optimize:clear', []],
        ];

        foreach ($steps as [$command, $arguments]) {
            $this->line("php artisan {$command}");

            if (Artisan::call($command, $arguments) !== self::SUCCESS) {
                $this->error(trim(Artisan::output()));

                return self::FAILURE;
            }
        }

        foreach (DemoStandardTypes::restore($captured, $appPath.'/Database/Migrations') as $line) {
            $this->info("Kept the demo content type {$line}.");
        }

        if ($captured['entities'] !== []) {
            $this->line('php artisan optimize:clear');
            Artisan::call('optimize:clear');
        }

        $this->info("Base ready in '{$database}'. Next: the lara:v4 imports.");

        return self::SUCCESS;
    }
}
