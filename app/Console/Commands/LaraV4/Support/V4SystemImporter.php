<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Illuminate\Support\Facades\DB;

/**
 * Imports the v4 settings and languages.
 *
 * - Settings: the published v4 settings that V4Map::SETTINGS maps replace the essential seed's
 *   values (matched on key; an empty v4 value empties the v10 one). Dropped settings
 *   (V4Map::DROPPED_SETTINGS) are reported with their reason, unknown ones as a warning.
 *   The GA4 ID comes from the site's CONSENT_GA4_ID (v4 has only Universal Analytics).
 * - Languages: a v10 language is published only when v4 has it active (lara_system_languages).
 *
 * Rerunnable: only values that differ are written; v10-only settings are never removed.
 */
class V4SystemImporter
{
    use ReportsLines;
    use SyncsRows;

    public function __construct(private readonly V4Source $source) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];

        $this->settings($dryRun);
        $this->languages($dryRun);

        return $this->report;
    }

    private function settings(bool $dryRun): void
    {
        $v10 = DB::table('lara_sys_settings')->whereNull('deleted_at')->get()->keyBy('key');
        $rows = collect();

        foreach ($this->source->settings() as $key => $value) {
            $target = V4Map::setting($key);

            if ($target === null) {
                isset(V4Map::DROPPED_SETTINGS[$key])
                    ? $this->add('info', 'settings', "v4 setting '{$key}' not imported: ".V4Map::DROPPED_SETTINGS[$key].'.')
                    : (V4Source::isEmpty($value) || $this->add('warning', 'settings', "v4 setting '{$key}' ('{$value}') has no v10 setting; not imported."));

                continue;
            }

            if (! $v10->has($target)) {
                $this->add('warning', 'settings', "v10 has no setting '{$target}' (v4 '{$key}'); not imported.");

                continue;
            }

            $rows->push(['cgroup' => $v10[$target]->cgroup, 'key' => $target, 'value' => V4Source::isEmpty($value) ? null : trim($value)]);
        }

        $ga4 = (string) (config('consent.presets.ga4.measurement_id') ?? '');

        if ($ga4 !== '' && $v10->has('ga4_id')) {
            $rows->push(['cgroup' => $v10['ga4_id']->cgroup, 'key' => 'ga4_id', 'value' => $ga4]);
        } elseif ($ga4 === '') {
            $this->add('warning', 'settings', 'No GA4 ID (CONSENT_GA4_ID); the v10 setting ga4_id keeps its seed value.');
        }

        $this->sync('settings', 'lara_sys_settings', ['cgroup', 'key'], $rows, $dryRun, false, reportExtra: false);
    }

    private function languages(bool $dryRun): void
    {
        $active = $this->source->connection()->table($this->source->systemTable('languages'))
            ->where('active', 1)->pluck('language_code')->map(fn ($code): string => (string) $code)->all();

        $rows = DB::table('lara_sys_languages')->get(['code'])
            ->map(fn (object $language): array => ['code' => $language->code, 'publish' => (int) in_array($language->code, $active, true)]);

        $this->sync('languages', 'lara_sys_languages', ['code'], $rows, $dryRun, false, reportExtra: false);
    }
}
