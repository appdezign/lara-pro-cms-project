<?php

namespace Tests\Feature\LaraV4;

/**
 * The tests of V4InventoryTest on the older v4 schema (prefix next_, without alt texts, cat_text
 * or sortincat; erwinnyhoff.nl): the same made-up rows, so the same results.
 */
class V4InventoryNextTest extends V4InventoryTest
{
    protected const V4_FIXTURE = 'v4_fixture_next';
}
