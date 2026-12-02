<?php

namespace Tests\Feature\Platform;

use Tests\TestCase;

class AccountNamingTest extends TestCase
{
    /**
     * Búsqueda en las páginas de la cuenta y en los accesos: ninguna rotula la cuenta como «Perfil»
     * (el perfil público propio es «Mi perfil»; el de otros jugadores queda fuera, GAP-071).
     */
    public function test_ca_p20_f03_a_c02_no_queda_el_rotulo_perfil_para_la_cuenta(): void
    {
        $files = [
            resource_path('js/Pages/Profile/Show.vue'),
            resource_path('js/Pages/Menu.vue'),
            resource_path('js/Pages/More.vue'),
        ];

        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/[\'"`>]Perfil[\'"`<]/', file_get_contents($file), basename($file));
        }

        $this->assertStringContainsString('title="Cuenta"', file_get_contents($files[0]));
        $this->assertStringContainsString("label: 'Cuenta'", file_get_contents($files[1]));
    }
}
