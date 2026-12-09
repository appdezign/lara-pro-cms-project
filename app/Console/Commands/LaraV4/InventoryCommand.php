<?php

namespace App\Console\Commands\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Inventory;
use Illuminate\Console\Command;
use Throwable;

/**
 * Describes the CMS v4.9 source site before it is migrated. Read-only.
 *
 * Use --markdown to save the result as docs/migrate-v4/sites/{site}-inventory.md.
 */
class InventoryCommand extends Command
{
    protected $signature = 'lara:v4:inventory
        {--markdown : Print Markdown tables instead of console tables}';

    protected $description = 'Describe the v4 source site: modules, records, albums, menu, media, SEO, settings, users and what has no v10 counterpart';

    public function handle(V4Inventory $inventory): int
    {
        try {
            $sections = $inventory->sections();
        } catch (Throwable $e) {
            $this->error('Cannot read the v4 source ('.config('v4-migration.connection').'): '.$e->getMessage());

            return self::FAILURE;
        }

        foreach ($sections as $section) {
            $this->option('markdown') ? $this->markdown($section) : $this->console($section);
        }

        $count = count($inventory->findings());
        $this->newLine();
        $count === 0
            ? $this->info('No findings.')
            : $this->warn("{$count} finding(s): see the last section.");

        return self::SUCCESS;
    }

    /**
     * @param  array{title: string, headers: list<string>, rows: list<list<string|int>>}  $section
     */
    private function console(array $section): void
    {
        $this->newLine();
        $this->info($section['title']);
        $this->table($section['headers'], $section['rows']);
    }

    /**
     * @param  array{title: string, headers: list<string>, rows: list<list<string|int>>}  $section
     */
    private function markdown(array $section): void
    {
        $cell = fn ($value): string => str_replace(['|', "\n"], ['\|', ' '], (string) $value);

        $this->line('');
        $this->line('### '.$section['title']);
        $this->line('');
        $this->line('| '.implode(' | ', array_map($cell, $section['headers'])).' |');
        $this->line('|'.str_repeat(' --- |', count($section['headers'])));

        foreach ($section['rows'] as $row) {
            $this->line('| '.implode(' | ', array_map($cell, $row)).' |');
        }
    }
}
