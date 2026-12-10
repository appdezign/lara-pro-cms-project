<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Site;

/**
 * The import tests of V4ImportTest on the older v4 schema (prefix next_, without alt texts,
 * cat_text or sortincat; erwinnyhoff.nl): the same made-up rows, so the same results.
 */
class V4ImportNextTest extends V4ImportTest
{
    protected const V4_FIXTURE = 'v4_fixture_next';

    protected static bool $built = false;

    protected static array $first = [];

    protected static array $second = [];

    protected static ?string $diskPath = null;

    protected static ?V4Site $site = null;
}
