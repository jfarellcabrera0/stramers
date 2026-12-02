<?php

namespace Tests\Feature\Platform;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Páginas que NO llevan cabecera ni barra inferior: la partida (y el tutorial, que aún no existe),
     * las pantallas de visitante (bienvenida, legales y las de `Auth/`) y las de Jetstream sin enrutar.
     */
    private const EXEMPT = [
        'Match/Play.vue',
        'Welcome.vue',
        'PrivacyPolicy.vue',
        'TermsOfService.vue',
        'API/Index.vue',
    ];

    private const EXEMPT_DIRS = ['Auth/'];

    /** @return list<string> páginas Inertia, relativas a resources/js/Pages */
    private function pages(): array
    {
        $root = resource_path('js/Pages');
        $found = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if ($file->getExtension() !== 'vue' || str_contains($relative, 'Partials/') || str_contains($relative, '__tests__')) {
                continue;
            }
            $found[] = $relative;
        }
        sort($found);

        return $found;
    }

    private function isExempt(string $page): bool
    {
        foreach (self::EXEMPT_DIRS as $dir) {
            if (str_starts_with($page, $dir)) {
                return true;
            }
        }

        return in_array($page, self::EXEMPT, true);
    }

    public function test_ca_p20_f02_a_c01_paginas_del_juego_usan_app_shell_salvo_partida_y_tutorial(): void
    {
        $game = array_values(array_filter($this->pages(), fn (string $p) => ! $this->isExempt($p)));

        $this->assertNotEmpty($game);
        foreach ($game as $page) {
            $source = file_get_contents(resource_path("js/Pages/{$page}"));
            $this->assertStringContainsString("from '@/Layouts/AppShell.vue'", $source, "{$page} debe usar AppShell");
            $this->assertStringContainsString('<AppShell', $source, "{$page} debe declarar <AppShell>");
        }
    }

    public function test_ca_p20_f02_a_c01_la_partida_y_las_pantallas_de_visitante_no_usan_app_shell(): void
    {
        foreach (self::EXEMPT as $page) {
            $this->assertFileExists(resource_path("js/Pages/{$page}"), 'la excepción apunta a una página que ya no existe');
            $this->assertStringNotContainsString('AppShell', file_get_contents(resource_path("js/Pages/{$page}")), $page);
        }
    }

    public function test_ca_p20_f02_a_c01_mas_es_una_pagina_del_juego_solo_para_jugadores_con_sesion(): void
    {
        $this->get('/mas')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/mas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('More'));
    }

    public function test_ca_p20_f03_a_c01_las_paginas_de_segundo_nivel_pasan_back_y_las_de_primer_nivel_no(): void
    {
        $second = [
            'Decks/Builder.vue', 'Messages/Conversation.vue', 'Admin/Cards/Form.vue', 'Admin/Cards/Index.vue',
            'Achievements/Index.vue', 'Profile/Show.vue', 'Profile/Public.vue',
        ];
        $first = ['Menu.vue', 'Collection/Index.vue', 'Catalog/Index.vue', 'Decks/Index.vue', 'Shop/Index.vue', 'Friends/Index.vue', 'More.vue'];

        foreach ($second as $page) {
            $this->assertMatchesRegularExpression('/<AppShell :back="route\(/', file_get_contents(resource_path("js/Pages/{$page}")), "{$page} es de segundo nivel y debe pasar :back");
        }
        foreach ($first as $page) {
            $this->assertStringNotContainsString(':back=', file_get_contents(resource_path("js/Pages/{$page}")), "{$page} es de primer nivel");
        }
    }

    public function test_ca_p20_f03_a_c01_el_saldo_y_el_contador_llegan_a_toda_pagina_con_cabecera(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/mas')
            ->assertInertia(fn (Assert $page) => $page
                ->has('coins')
                ->has('notifications.unread'));
    }
}
