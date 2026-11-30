<?php

namespace Tests\Feature\Platform;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Detrás de Cloudflare Tunnel (CAP17-F01-AC03) la web recibe http, pero el navegador usa https:
 * sin confiar en el proxy, las URL y las cookies seguras saldrían mal. Solo se confía si el
 * despliegue lo pide con TRUSTED_PROXIES.
 */
class TrustedProxiesTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->setTrustedProxies(null);
        TrustProxies::flushState();

        parent::tearDown();
    }

    public function test_ca_p17_f01_a_c03_sin_truste_d_proxie_s_no_se_cree_la_cabecera_de_https(): void
    {
        $this->bootWithTrustedProxies(null);

        $this->withServerVariables(['REMOTE_ADDR' => '10.42.0.7'])
            ->get('/_scheme', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('plain');
    }

    public function test_ca_p17_f01_a_c03_con_truste_d_proxie_s_la_peticion_del_tunel_cuenta_como_https(): void
    {
        $this->bootWithTrustedProxies('*');

        $this->withServerVariables(['REMOTE_ADDR' => '10.42.0.7'])
            ->get('/_scheme', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('secure');
    }

    public function test_ca_p17_f01_a_c03_con_truste_d_proxie_s_se_ignora_x_forwarded_host(): void
    {
        $this->bootWithTrustedProxies('*');

        $this->withServerVariables(['REMOTE_ADDR' => '10.42.0.7'])
            ->get('/_host', ['X-Forwarded-Host' => 'evil.example', 'X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertDontSee('evil.example')
            ->assertSee('localhost');
    }

    /** Arranca la aplicación de nuevo: bootstrap/app.php lee la variable al construirse. */
    private function bootWithTrustedProxies(?string $value): void
    {
        TrustProxies::flushState();
        $this->setTrustedProxies($value);
        $this->refreshApplication();

        Route::get('/_scheme', fn (Request $request) => $request->isSecure() ? 'secure' : 'plain');
        Route::get('/_host', fn (Request $request) => $request->getHost());
    }

    private function setTrustedProxies(?string $value): void
    {
        if ($value === null) {
            putenv('TRUSTED_PROXIES');
            unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);

            return;
        }

        putenv('TRUSTED_PROXIES='.$value);
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = $value;
    }
}
