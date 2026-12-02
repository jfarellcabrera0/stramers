<?php

namespace Tests\Feature\Platform;

use Tests\TestCase;

class AccountNamingTest extends TestCase
{
    /** @return list<string> páginas y parciales de Vue (sin tests) */
    private function vueFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js/Pages'), \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'vue' && ! str_contains($file->getPathname(), '__tests__')) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    /**
     * Búsqueda en las páginas: toda la que enlaza a la cuenta (`profile.show`) y las propias de la cuenta
     * no rotulan nada como «Perfil»/«perfil» (sensible a mayúsculas: «Mi perfil» y «Perfil de <nick>»,
     * el perfil público, quedan fuera; GAP-071).
     */
    public function test_ca_p20_f03_a_c02_no_queda_el_rotulo_perfil_para_la_cuenta(): void
    {
        $account = [resource_path('js/Pages/Profile/Show.vue')];
        foreach ($this->vueFiles() as $file) {
            if (str_contains($file, 'Profile/Partials/') || str_contains(file_get_contents($file), 'profile.show')) {
                $account[] = $file;
            }
        }

        $this->assertContains(resource_path('js/Pages/Menu.vue'), $account);
        $this->assertContains(resource_path('js/Pages/Auth/VerifyEmail.vue'), $account);

        foreach (array_unique($account) as $file) {
            $this->assertDoesNotMatchRegularExpression('/(?<!Mi )\b[Pp]erfil\b/', file_get_contents($file), basename($file));
        }

        $this->assertStringContainsString('title="Cuenta"', file_get_contents(resource_path('js/Pages/Profile/Show.vue')));
        $this->assertStringContainsString("label: 'Cuenta'", file_get_contents(resource_path('js/Pages/Menu.vue')));
    }

    public function test_ca_p20_f02_a_c02_las_paginas_de_coleccion_incluyen_sus_pestanas_internas(): void
    {
        foreach (['Collection' => 'cards', 'Catalog' => 'catalog', 'Decks' => 'decks'] as $dir => $active) {
            $code = file_get_contents(resource_path("js/Pages/{$dir}/Index.vue"));

            $this->assertStringContainsString("<SubTabs active=\"{$active}\" />", $code, $dir);
        }
    }
}
