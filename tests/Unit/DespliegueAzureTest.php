<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

class DespliegueAzureTest extends TestCase
{
    public function test_azure_se_ejecuta_con_push_o_a_peticion_solo_desde_main(): void
    {
        $despliegue = $this->workflow('deploy-azure');
        $compilacion = $this->workflow('build-frontend');

        $this->assertSame(['push', 'workflow_dispatch'], array_keys($despliegue['on']));
        $this->assertSame(['main'], $despliegue['on']['push']['branches']);
        $this->assertSame("github.ref == 'refs/heads/main' && (github.event_name == 'push' || github.event_name == 'workflow_dispatch')", $despliegue['jobs']['deploy']['if']);
        $this->assertSame(['main'], $compilacion['on']['push']['branches']);
    }

    public function test_el_push_habilita_todos_los_pasos_requeridos_para_desplegar(): void
    {
        $pasos = array_column($this->workflow('deploy-azure')['jobs']['deploy']['steps'], null, 'name');

        foreach (['Preparar Node.js', 'Compilar frontend', 'Enviar frontend a Azure', 'Actualizar Laravel y base de datos'] as $nombre) {
            $this->assertSame(
                "github.event_name == 'push' || (github.event_name == 'workflow_dispatch' && inputs.solo_diagnostico == false)",
                $pasos[$nombre]['if']
            );
        }
    }

    public function test_azure_respalda_migra_e_importa_sin_reiniciar_la_base(): void
    {
        $pasos = array_column($this->workflow('deploy-azure')['jobs']['deploy']['steps'], null, 'name');
        $comandos = $pasos['Actualizar Laravel y base de datos']['run'];
        $orden = [
            'php artisan down',
            '/home/comunitec/respaldo-mysql.sh',
            'php artisan config:clear',
            'php artisan migrate --force',
            "php artisan db:seed --class='App\\Seeders\\CatalogoCtOnlineSeeder' --force",
            'php artisan config:cache',
            'php artisan up',
        ];

        $posicion = -1;
        foreach ($orden as $comando) {
            $siguiente = strpos($comandos, $comando);
            $this->assertNotFalse($siguiente, $comando);
            $this->assertGreaterThan($posicion, $siguiente, $comando);
            $posicion = $siguiente;
        }

        $this->assertDoesNotMatchRegularExpression('/(?:migrate:(?:fresh|reset|refresh)|db:wipe|DROP\s+DATABASE|optimize:clear|cache:clear|artisan up \|\|)/i', $comandos);
        $this->assertSame(1, substr_count($comandos, 'php artisan db:seed'));
    }

    public function test_el_diagnostico_no_ejecuta_los_pasos_de_despliegue(): void
    {
        $despliegue = $this->workflow('deploy-azure');
        $opcion = $despliegue['on']['workflow_dispatch']['inputs']['solo_diagnostico'];
        $this->assertSame('boolean', $opcion['type']);
        $this->assertTrue($opcion['default']);

        $pasos = array_column($despliegue['jobs']['deploy']['steps'], null, 'name');
        $diagnostico = $pasos['Diagnosticar comunitec sin modificar Azure'];
        $this->assertSame("github.event_name == 'workflow_dispatch' && inputs.solo_diagnostico", $diagnostico['if']);
        $this->assertStringContainsString('SELECT DATABASE()', $diagnostico['run']);
        $this->assertDoesNotMatchRegularExpression('/artisan (?:down|up|migrate|db:)|\b(?:DROP|TRUNCATE)\b/i', $diagnostico['run']);
    }

    private function workflow(string $nombre): array
    {
        return Yaml::parseFile(__DIR__.'/../../.github/workflows/'.$nombre.'.yml');
    }
}
