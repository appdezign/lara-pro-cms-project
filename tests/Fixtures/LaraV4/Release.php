<?php

namespace Tests\Fixtures\LaraV4;

use Lara\Common\Models\BaseModel;

/**
 * A minimal releases type for the v4 import tests (the site builds its own with Lara's builder:
 * erwinnyhoff.nl scripts/site-types.php).
 */
class Release extends BaseModel
{
    protected $table = 'lara_content_releases';
}
