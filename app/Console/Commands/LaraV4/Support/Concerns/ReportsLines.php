<?php

namespace App\Console\Commands\LaraV4\Support\Concerns;

/**
 * The report of a v4 import step: lines of level (create, update, same, differs, info,
 * warning, error), subject and message, as the v8 imports report.
 */
trait ReportsLines
{
    /** @var list<array{level: string, entity: string, message: string}> */
    private array $report = [];

    /** The source named in the SyncsRows report. */
    private string $syncSource = 'v4';

    private function add(string $level, string $entity, string $message): void
    {
        $this->report[] = ['level' => $level, 'entity' => $entity, 'message' => $message];
    }
}
