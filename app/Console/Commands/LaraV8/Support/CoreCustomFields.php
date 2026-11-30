<?php

namespace App\Console\Commands\LaraV8\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Lara\Common\Models\Entity;

/**
 * Custom fields a site added in v8 to a core content type (seerden: page.subtitle).
 *
 * Core content types keep their v10 configuration, so such a field has no v10 column. It is a
 * candidate when the v10 core entity has no column of that name and V8Map::CORE_ENTITIES does
 * not rename or drop it. import-entities builds it like a site field when a live v8 record
 * (published, not trashed) uses it (user decision 2026-11-18, as for core option values);
 * otherwise it is only reported.
 *
 * Once built, the field stays a candidate (`built`), so import-entities --update applies a
 * changed site setting to it (zuidland: the widget `align` rule in v8-fields.php). A field the
 * tooling built is told from v10's own fields by its column: v10's own are created by the core
 * migrations of the table (page `ishome`, widget `type`, `hook`, ...), a built one is not. v10's
 * own core fields are never changed.
 */
class CoreCustomFields
{
    /** @var array<string, list<string>|null> table => the columns the core migrations create */
    private static array $coreColumns = [];

    public function __construct(private readonly V8Source $source) {}

    /**
     * @return list<array{entity_key: string, entity: Entity, v8_field: object, live: int, built: bool}>
     */
    public function candidates(): array
    {
        $candidates = [];

        foreach ($this->source->contentEntities() as $v8) {
            $key = $v8->entity_key;

            if (! V8Map::isCoreEntity($key)) {
                continue;
            }

            $entity = Entity::where('resource_slug', V8Map::resourceSlug($key))->first();
            $table = $this->source->contentTable($key, $v8->group_key);

            if ($entity === null || $table === null || ! $this->source->hasTable($table)) {
                continue;
            }

            $v8Columns = $this->source->columns($table);
            $v10Table = $entity->model_class::getTableName();
            $v10Columns = Schema::getColumnListing($v10Table);
            $mapped = V8Map::CORE_ENTITIES[$key]['columns'];

            $v8Fields = $this->source->connection()->table('lara_ent_entity_custom_columns')
                ->where('entity_id', $v8->id)
                ->orderBy('position')
                ->get()
                ->unique('fieldname');

            foreach ($v8Fields as $v8Field) {
                $name = $v8Field->fieldname;

                if (array_key_exists($name, $mapped) || ! in_array($name, $v8Columns, true)) {
                    continue;
                }

                $built = in_array($name, $v10Columns, true);

                if ($built && ! $this->isBuilt($entity, $v10Table, $name)) {
                    continue;
                }

                $candidates[] = [
                    'entity_key' => $key,
                    'entity' => $entity,
                    'v8_field' => $v8Field,
                    'live' => $this->liveUse($table, $v8Columns, $name),
                    'built' => $built,
                ];
            }
        }

        return $candidates;
    }

    /**
     * Whether the v10 column was built from the v8 field: the entity has a custom field of that
     * name and no core migration creates the column. Unknown (no core migration found): not built,
     * so the field is left alone.
     */
    private function isBuilt(Entity $entity, string $table, string $name): bool
    {
        $core = self::coreColumns($table);

        return $core !== null
            && ! in_array($name, $core, true)
            && $entity->customfields()->where('field_name', $name)->exists();
    }

    /**
     * The columns the core migrations create for a table (every core migration that names it),
     * or null when no core migration names it.
     *
     * @return list<string>|null
     */
    public static function coreColumns(string $table): ?array
    {
        if (array_key_exists($table, self::$coreColumns)) {
            return self::$coreColumns[$table];
        }

        $columns = null;

        foreach (File::glob(base_path('laracms/core/src/common/Database/Migrations/*.php')) as $file) {
            $code = File::get($file);

            if (! str_contains($code, "'{$table}'")) {
                continue;
            }

            preg_match_all('/\$table->\w+\(\s*\'([A-Za-z0-9_]+)\'/', $code, $matches);
            $columns = array_values(array_unique([...($columns ?? []), ...$matches[1]]));
        }

        return self::$coreColumns[$table] = $columns;
    }

    /**
     * The number of live records (published, not trashed) with a value in the column.
     *
     * @param  list<string>  $columns
     */
    private function liveUse(string $table, array $columns, string $column): int
    {
        return $this->source->connection()->table($table)
            ->when(in_array('publish', $columns, true), fn ($q) => $q->where('publish', 1))
            ->when(in_array('deleted_at', $columns, true), fn ($q) => $q->whereNull('deleted_at'))
            ->pluck($column)
            ->reject(fn ($value): bool => V8Source::isEmpty($value))
            ->count();
    }
}
