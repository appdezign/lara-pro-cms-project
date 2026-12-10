<?php

namespace App\Console\Commands\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Verifier;
use Illuminate\Console\Command;
use Throwable;

/**
 * Checks a finished v4 import and changes nothing (V4Verifier): counts, sync with v4,
 * album photos and order, media files, links in the text and the old v4 URLs.
 */
class VerifyCommand extends Command
{
    protected $signature = 'lara:v4:verify
        {--only=* : Run only these checks: counts, sync, albums, media, files, links, urls}
        {--base-url= : The site to request the old URLs from (default APP_URL)}';

    protected $description = 'Verify the v4 import: counts, sync with v4, albums, media files, file lists, links and old URLs';

    public function handle(V4Verifier $verifier): int
    {
        $only = array_values(array_filter((array) $this->option('only')));
        $unknown = array_diff($only, V4Verifier::CHECKS);

        if ($unknown !== []) {
            $this->error('Unknown check(s): '.implode(', ', $unknown).'. Choose from: '.implode(', ', V4Verifier::CHECKS).'.');

            return self::FAILURE;
        }

        try {
            $report = $verifier->run($only, $this->option('base-url') ?: null);
        } catch (Throwable $e) {
            $this->error('Verify stopped: '.$e->getMessage());

            return self::FAILURE;
        }

        $shown = $this->output->isVerbose() ? $report : array_values(array_filter($report, fn (array $line): bool => $line['level'] !== 'ok'));

        if ($shown !== []) {
            $this->table(['Object', 'Result', 'Message'], array_map(fn (array $line): array => [$line['entity'], $line['level'], $line['message']], $shown));
        }

        $counts = array_count_values(array_column($report, 'level'));
        ksort($counts);
        $this->line(collect($counts)->map(fn (int $n, string $level): string => "{$level} {$n}")->implode(', '));

        return ($counts['error'] ?? 0) > 0 ? self::FAILURE : self::SUCCESS;
    }
}
