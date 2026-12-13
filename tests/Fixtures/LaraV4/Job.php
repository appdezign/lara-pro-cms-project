<?php

namespace Tests\Fixtures\LaraV4;

use Lara\Common\Models\BaseModel;

/**
 * A minimal jobs type for the v4 import tests: the vacancies (swvzofriesland.nl) the site builds with Lara's builder
 * in scripts/site-types.php.
 */
class Job extends BaseModel
{
    protected $table = 'lara_content_jobs';
}
