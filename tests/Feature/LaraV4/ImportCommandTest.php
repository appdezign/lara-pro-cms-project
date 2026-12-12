<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\ImportCommand;
use Tests\TestCase;

class ImportCommandTest extends TestCase
{
    public function test_an_unknown_step_stops_before_anything_runs(): void
    {
        $this->artisan('lara:v4:import', ['steps' => ['content', 'pictures']])
            ->expectsOutputToContain('Unknown step(s): pictures')
            ->assertFailed();
    }

    public function test_the_steps_run_in_dependency_order(): void
    {
        $this->assertSame(['users', 'content', 'media', 'objects', 'menus', 'related', 'settings', 'urls'], array_keys(ImportCommand::STEPS));
    }

    public function test_verify_refuses_an_unknown_check(): void
    {
        $this->artisan('lara:v4:verify', ['--only' => ['photos']])
            ->expectsOutputToContain('Unknown check(s): photos')
            ->assertFailed();
    }
}
