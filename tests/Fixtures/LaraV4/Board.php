<?php

namespace Tests\Fixtures\LaraV4;

use Lara\Common\Models\BaseModel;

/**
 * A minimal boards type for the v4 import tests: the school boards (swvzofriesland.nl) the site builds with Lara's builder
 * in scripts/site-types.php.
 */
class Board extends BaseModel
{
    protected $table = 'lara_content_boards';
}
