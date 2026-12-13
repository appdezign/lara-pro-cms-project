<?php

namespace Tests\Fixtures\LaraV4;

use Lara\Common\Models\BaseModel;

/**
 * A minimal pilots type for the v4 import tests: the innovation pilots (swvzofriesland.nl) the site builds with Lara's builder
 * in scripts/site-types.php.
 */
class Pilot extends BaseModel
{
    protected $table = 'lara_content_pilots';
}
