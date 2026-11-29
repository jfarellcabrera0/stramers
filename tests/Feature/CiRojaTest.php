<?php

namespace Tests\Feature;

use Tests\TestCase;

class CiRojaTest extends TestCase
{
    public function test_falla_a_proposito_para_comprobar_la_ci(): void
    {
        $this->assertTrue(false);
    }
}
