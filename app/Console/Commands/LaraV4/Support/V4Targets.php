<?php

namespace App\Console\Commands\LaraV4\Support;

use Illuminate\Support\Facades\DB;

/**
 * The v10 side of a v4 import: the content type (lara_resource_entities) of a v4 module,
 * its model class, table and views, and the owner of imported records.
 */
class V4Targets
{
    /** @var array<string, ?object> resource slug => entity row */
    private array $entities = [];

    private ?int $fallbackOwner = null;

    /** @var array<string, int>|null lower-case email => v10 user id */
    private ?array $usersByEmail = null;

    public function __construct(private readonly V4Source $source, private readonly V4Site $site) {}

    /**
     * The v10 entity row of a v4 module, or null when v10 has none (no mapping or not built).
     */
    public function entity(string $module): ?object
    {
        $resource = V4Map::resource($module);

        if ($resource === null) {
            return null;
        }

        return $this->entities[$resource] ??= DB::table('lara_resource_entities')->where('resource_slug', $resource)->first();
    }

    public function modelClass(string $module): ?string
    {
        $class = $this->entity($module)?->model_class;

        return $class === null || ! class_exists($class) ? null : $class;
    }

    public function table(string $module): ?string
    {
        $class = $this->modelClass($module);

        return $class === null ? null : (new $class)->getTable();
    }

    /**
     * The id of a view of a module's entity (index, show, form), the first by id.
     */
    public function viewId(string $module, string $method): ?int
    {
        $entity = $this->entity($module);
        $id = $entity === null ? null : DB::table('lara_resource_entity_views')->where('entity_id', $entity->id)->where('method', $method)->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The v10 owner of a v4 record: the v10 user with the email of the v4 owner (or the address
     * v4-site.php gives that user), or else the first superadmin (v10 requires an owner).
     */
    public function owner(int $v4UserId): int
    {
        $this->usersByEmail ??= DB::table('lara_auth_users')->whereNull('deleted_at')->pluck('id', 'email')
            ->mapWithKeys(fn ($id, $email): array => [mb_strtolower((string) $email) => (int) $id])->all();

        $v4 = $this->source->connection()->table($this->source->systemTable('users'))->where('id', $v4UserId)->first(['username', 'email']);
        $email = mb_strtolower((string) ($v4 === null ? '' : ($this->site->userEmail((string) $v4->username) ?? $v4->email)));

        return $this->usersByEmail[$email] ?? $this->fallbackOwner();
    }

    public function fallbackOwner(): int
    {
        if ($this->fallbackOwner !== null) {
            return $this->fallbackOwner;
        }

        $tables = config('permission.table_names');
        $id = DB::table('lara_auth_users as u')
            ->join($tables['model_has_roles'].' as mr', 'mr.model_id', '=', 'u.id')
            ->join($tables['roles'].' as r', 'r.id', '=', 'mr.role_id')
            ->where('r.name', 'superadmin')->whereNull('u.deleted_at')
            ->orderBy('u.id')->value('u.id')
            ?? DB::table('lara_auth_users')->orderBy('id')->value('id');

        if ($id === null) {
            throw new \RuntimeException('The v10 site has no user to own the imported records; run lara:v4:prepare-target first.');
        }

        return $this->fallbackOwner = (int) $id;
    }

    /**
     * The end of a v10 detail URL: .html for a type with tags (routes/web.php tells a record
     * from a tag by it), nothing otherwise.
     */
    public static function detailSuffix(?object $entity): string
    {
        return $entity !== null && (int) ($entity->objrel_has_terms ?? 0) === 1 ? '.html' : '';
    }
}
