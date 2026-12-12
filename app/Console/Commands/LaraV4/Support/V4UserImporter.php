<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Lara\Common\Models\User;

/**
 * Gives the v4 users named in v4-site.php ('users') a v10 account: matched on email,
 * v4 username → name, full name → displayname, role webmaster (a v4 admin: superadmin).
 * v4 passwords (unsalted hashes) cannot be used: a new account gets a random password,
 * and the user sets one with a reset link. The essential seed's superadmin stays; the
 * other v4 users are not imported (reported).
 *
 * Rerunnable: an existing account (same email) keeps its password; only differences are written.
 * v4-site.php may give a user another address ('users' => ['webmaster' => 'info@…']): that
 * address is the account's, and the match.
 */
class V4UserImporter
{
    use ReportsLines;

    public function __construct(private readonly V4Source $source, private readonly V4Site $site) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];
        $wanted = $this->site->users();
        $v4Users = $this->source->connection()->table($this->source->systemTable('users'))->orderBy('id')->get();

        foreach ($v4Users as $v4) {
            if (! in_array((string) $v4->username, $wanted, true)) {
                $this->add('info', 'users', "v4 user {$v4->id} '{$v4->username}' not imported (not in v4-site.php users).");

                continue;
            }

            $v4->email = $this->site->userEmail((string) $v4->username) ?? $v4->email;

            if (V4Source::isEmpty($v4->email)) {
                $this->add('warning', 'users', "v4 user {$v4->id} '{$v4->username}' has no email; not imported.");

                continue;
            }

            $this->user($v4, $dryRun);
        }

        foreach (array_diff($wanted, $v4Users->pluck('username')->map(fn ($name): string => (string) $name)->all()) as $missing) {
            $this->add('warning', 'users', "v4-site.php names user '{$missing}', which v4 does not have.");
        }

        return $this->report;
    }

    private function user(object $v4, bool $dryRun): void
    {
        $role = $v4->isadmin ? 'superadmin' : 'webmaster';
        $values = [
            'name' => (string) $v4->username,
            'displayname' => V4Source::isEmpty($v4->fullname) ? null : (string) $v4->fullname,
            'locale' => $this->source->language(),
        ];

        $existing = User::withTrashed()->whereRaw('lower(email) = ?', [mb_strtolower((string) $v4->email)])->first();

        if ($existing === null) {
            $this->add('create', 'users', ($dryRun ? 'Would create' : 'Created')." v10 user '{$v4->username}' ({$v4->email}), role {$role}, random password: send a reset link.");

            if (! $dryRun) {
                $user = new User;
                $user->forceFill([...$values, 'email' => (string) $v4->email, 'password' => Hash::make(Str::random(40))])->save();
                $user->syncRoles([$role]);
            }

            return;
        }

        $changed = array_filter($values, fn ($value, string $column): bool => (string) $existing->{$column} !== (string) $value, ARRAY_FILTER_USE_BOTH);
        $hasRole = DB::table(config('permission.table_names.model_has_roles').' as mr')
            ->join(config('permission.table_names.roles').' as r', 'r.id', '=', 'mr.role_id')
            ->where('mr.model_id', $existing->id)->where('r.name', $role)->exists();

        if ($changed === [] && $hasRole && ! $existing->trashed()) {
            $this->add('same', 'users', "v10 user '{$existing->name}' ({$v4->email}) is up to date.");

            return;
        }

        $this->add('update', 'users', ($dryRun ? 'Would update' : 'Updated')." v10 user {$existing->id} ({$v4->email}): ".implode(', ', [...array_keys($changed), ...($hasRole ? [] : ["role {$role}"]), ...($existing->trashed() ? ['restored'] : [])]).'.');

        if (! $dryRun) {
            $existing->forceFill($values)->save();
            $existing->trashed() && $existing->restore();
            $hasRole || $existing->assignRole($role);
        }
    }
}
