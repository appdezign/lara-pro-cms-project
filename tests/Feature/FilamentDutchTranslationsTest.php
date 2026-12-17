<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The admin is Dutch: every Filament string must have Dutch text, from Filament's own nl files or from the
 * template's overrides in lang/vendor/filament*\/nl (Filament 5 lacked 129, among them filament::loading.label).
 * A Filament update that adds strings makes the first test list them: add them to the overrides.
 */
class FilamentDutchTranslationsTest extends TestCase
{
    public function test_every_filament_string_has_dutch_text(): void
    {
        $missing = [];

        foreach ($this->filamentStrings() as $key => $english) {
            if (app('translator')->get($key, [], 'nl', false) === $key) {
                $missing[] = $key;
            }
        }

        $this->assertSame([], $missing, 'Filament strings without Dutch text (add them to lang/vendor/{namespace}/nl).');
    }

    public function test_the_overrides_do_not_put_english_over_filaments_dutch(): void
    {
        $english = [];

        foreach ($this->filamentStrings() as $key => $text) {
            [$namespace, $rest] = explode('::', $key, 2);
            $dutch = app('translator')->get($key, [], 'nl', false);
            $packageDutch = $this->packageLine($namespace, $rest, 'nl');

            if ($dutch === $text && $packageDutch !== null && $packageDutch !== $text) {
                $english[] = "{$key} ('{$text}', Filament: '{$packageDutch}')";
            }
        }

        $this->assertSame([], $english, 'Overrides with English text where Filament has Dutch.');
    }

    /**
     * Every string in Filament's English files, as namespace::group.key => text.
     *
     * @return array<string, string>
     */
    private function filamentStrings(): array
    {
        $strings = [];

        foreach (app('translator')->getLoader()->namespaces() as $namespace => $path) {
            if (! str_contains($path, '/vendor/filament/') || ! is_dir("{$path}/en")) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$path}/en", \FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $group = substr($file->getPathname(), strlen("{$path}/en") + 1, -4);

                foreach ($this->flatten(include $file->getPathname()) as $key => $text) {
                    $strings["{$namespace}::{$group}.{$key}"] = $text;
                }
            }
        }

        $this->assertNotEmpty($strings, 'No Filament translation files found.');

        return $strings;
    }

    /**
     * A line of Filament's own file for the locale, without the template's overrides.
     */
    private function packageLine(string $namespace, string $groupAndKey, string $locale): ?string
    {
        // a group has slashes (components/tabs) but no dots: it ends at the first dot
        [$group, $key] = explode('.', $groupAndKey, 2);
        $file = app('translator')->getLoader()->namespaces()[$namespace]."/{$locale}/{$group}.php";

        return is_file($file) ? ($this->flatten(include $file)[$key] ?? null) : null;
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return array<string, string>
     */
    private function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            if (is_array($value)) {
                $flat += $this->flatten($value, "{$prefix}{$key}.");
            } else {
                $flat["{$prefix}{$key}"] = (string) $value;
            }
        }

        return $flat;
    }
}
