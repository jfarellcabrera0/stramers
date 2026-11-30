<?php

namespace Tests\Feature\Platform;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountScreensStyleTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca_p16_f01_a_c01_layout_no_carga_figtree(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringNotContainsString('fonts.bunny.net', $html);
        $this->assertStringNotContainsString('Figtree', $html);
    }

    public function test_ca_p16_f01_a_c01_no_carga_fuentes_fuera_de_press_start_y_vt323(): void
    {
        foreach (['/', '/login', '/register', '/forgot-password'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            preg_match_all('/<link[^>]+rel="stylesheet"[^>]+href="([^"]*font[^"]*)"|<link[^>]+href="([^"]*font[^"]*)"[^>]+rel="stylesheet"/i', $html, $links);
            $links[1] = array_filter(array_merge($links[1], $links[2]));
            $this->assertNotEmpty($links[1], $url);
            foreach ($links[1] as $href) {
                $href = html_entity_decode($href);
                $this->assertStringStartsWith('https://fonts.googleapis.com/css2?', $href, $url);
                preg_match_all('/family=([^&:]+)/', $href, $families);
                $this->assertSame(['Press+Start+2P', 'VT323'], $families[1], $url);
            }
        }

        $this->assertStringNotContainsString('Figtree', file_get_contents(base_path('tailwind.config.js')));
    }
}
