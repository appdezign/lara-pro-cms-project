<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Lara\Common\Http\Controllers\Auth\Filament\Login;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lara's admin login page shows Filament's own message for wrong credentials, in the admin's
 * language, never a translation key (Filament 4 moved it from pages/auth/login to auth/pages/login).
 */
class AdminLoginTranslationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_wrong_credentials_give_a_translated_message(): void
    {
        foreach (['nl' => 'Onjuiste inloggegevens.', 'en' => 'These credentials do not match our records.'] as $locale => $message) {
            app()->setLocale($locale);

            $errors = Livewire::test(Login::class)
                ->set('data.login', 'nobody-'.uniqid().'@example.com')
                ->set('data.password', 'wrong-password')
                ->call('authenticate')
                ->assertHasErrors(['data.login'])
                ->errors();

            $this->assertSame($message, $errors->first('data.login'), "Locale {$locale}.");
        }
    }
}
