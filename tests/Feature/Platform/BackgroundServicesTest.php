<?php

namespace Tests\Feature\Platform;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * v0.3/02: lo que la aplicación debe cumplir para que los componentes del clúster funcionen. Los manifiestos
 * (sondas, políticas de red, Job de migraciones) se validan en la CI con deploy/scripts; aquí, lo que vive en el código.
 * Pendiente de integración: que k3s arranque los pods (lo comprueba la persona responsable, deploy/README.md).
 */
class BackgroundServicesTest extends TestCase
{
    private function root(string $path): string
    {
        return dirname(__DIR__, 3).'/'.$path;
    }

    public function test_ca_p17_f01_a_c02_el_programador_ejecuta_el_abandono_de_partidas(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn ($event) => $event->command);

        $this->assertTrue($commands->contains(fn ($command) => str_contains($command, 'matches:abandon-stale')));
    }

    public function test_ca_p17_f01_a_c02_los_comandos_de_cada_componente_existen(): void
    {
        $registered = array_keys(Artisan::all());

        foreach (['reverb:start', 'queue:work', 'schedule:work', 'migrate', 'matches:abandon-stale'] as $command) {
            $this->assertContains($command, $registered, $command);
        }
    }

    public function test_ca_p17_f01_a_c02_ningun_secreto_de_reverb_esta_en_el_repositorio(): void
    {
        // GAP-040: el ejemplo de entorno lleva el secreto vacío (falla cerrado) y el ConfigMap no lo lleva.
        $this->assertMatchesRegularExpression('/^REVERB_APP_SECRET=$/m', file_get_contents($this->root('.env.example')));
        $configMap = preg_replace('/^\s*#.*$/m', '', file_get_contents($this->root('deploy/k8s/base/configmap.yaml')));
        $this->assertStringNotContainsString('REVERB_APP_SECRET', $configMap);
    }

    public function test_ca_p17_f01_a_c02_reverb_no_acepta_eventos_de_clientes_y_limita_la_frecuencia(): void
    {
        $app = config('reverb.apps.apps.0');

        $this->assertSame('none', $app['accept_client_events_from']);
        $this->assertTrue($app['rate_limiting']['enabled']);
    }

    public function test_ca_p17_f01_a_c02_los_origenes_permitidos_salen_de_la_configuracion_y_vacio_no_deja_pasar_a_nadie(): void
    {
        // GAP-040: el despliegue fija REVERB_ALLOWED_ORIGINS al host de APP_URL. Con el valor sin sustituir
        // (o vacío) Reverb compara con Str::is y no coincide ningún origen: falla cerrado.
        $configMap = file_get_contents($this->root('deploy/k8s/overlays/casa/dominio.yaml'));
        $this->assertMatchesRegularExpression('/^\s+REVERB_ALLOWED_ORIGINS: REEMPLAZAR-DOMINIO$/m', $configMap);
        $this->assertStringNotContainsString('*', preg_replace('/^\s*#.*$/m', '', $configMap));
    }

    public function test_ca_p17_f01_a_c02_la_clave_publica_del_navegador_coincide_con_la_del_servidor(): void
    {
        // GAP-045: la clave del navegador se fija al compilar la imagen (ARG de deploy/Dockerfile) y la del servidor
        // viene del ConfigMap: si divergen, el websocket rechaza la conexión.
        preg_match('/^\s+REVERB_APP_KEY: (\S+)$/m', file_get_contents($this->root('deploy/k8s/base/configmap.yaml')), $server);
        preg_match('/^ARG VITE_REVERB_APP_KEY=(\S+)$/m', file_get_contents($this->root('deploy/Dockerfile')), $browser);

        $this->assertNotEmpty($server[1] ?? null);
        $this->assertSame($server[1], $browser[1] ?? null);
    }

    public function test_ca_p17_f01_a_c02_el_navegador_usa_variables_propias_y_no_las_del_servidor(): void
    {
        // GAP-040: REVERB_HOST/PORT/SCHEME son los del servidor (servicio interno, 8080, HTTP).
        $dockerfile = file_get_contents($this->root('deploy/Dockerfile'));

        $this->assertStringContainsString('ARG VITE_REVERB_SCHEME=https', $dockerfile);
        $this->assertStringContainsString('ARG VITE_REVERB_PORT=443', $dockerfile);
        $this->assertDoesNotMatchRegularExpression('/^ARG VITE_REVERB_HOST=/m', $dockerfile);
        $this->assertMatchesRegularExpression('/^\s+REVERB_HOST: reverb$/m', file_get_contents($this->root('deploy/k8s/base/configmap.yaml')));
    }
}
