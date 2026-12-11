<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/app/services/AuditorService.php';

final class AuditorTest extends TestCase
{
    public function testClassifiesCellWithoutEvidenceAsNoEvidence(): void
    {
        self::assertSame('Sin evidencia', clasificarCelda(['estado_cobertura' => 'pendiente'], []));
    }

    public function testClassifiesSuggestedEvidenceAndIgnoresSimulatedEvidence(): void
    {
        $suggested = $this->evidence('sugerido_por_preverix');
        self::assertSame('Solo sugerida', clasificarCelda([], [$suggested]));

        $simulated = $this->evidence('confirmado_por_el_cliente');
        $simulated['es_simulada'] = 1;
        self::assertSame('Solo sugerida', clasificarCelda([], [$simulated]));
    }

    public function testClassifiesReportedOrDeclaredEvidenceAsPartial(): void
    {
        foreach (['reportado_por_tercero', 'declarado_por_el_profesional'] as $state) {
            self::assertSame('Evidencia parcial', clasificarCelda([], [$this->evidence($state)]));
        }
    }

    public function testClientConfirmationTakesPrecedenceAndNoAplicaIsExcluded(): void
    {
        $evidence = [
            $this->evidence('reportado_por_tercero'),
            $this->evidence('confirmado_por_el_cliente'),
        ];
        self::assertSame('Con evidencia del cliente', clasificarCelda([], $evidence));
        self::assertSame(
            'No aplica',
            clasificarCelda(['estado_cobertura' => 'no_aplica'], $evidence)
        );
        self::assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
            mensajeSinVaciosDetectados(array_fill(0, 9, ['resultado' => 'Con evidencia del cliente']), [])
        );
    }

    public function testKeepsCorrectiveTasksWithoutEmptyCellsAndExcludesNoAplica(): void
    {
        $cells = [
            evaluarCelda(['celda'=>'Compras de bienes', 'dimension'=>'Gerencia'], [$this->evidence('sugerido_por_preverix')]),
            evaluarCelda(['celda'=>'Contratos', 'dimension'=>'Profesional'], [$this->evidence('reportado_por_tercero')]),
            evaluarCelda(['celda'=>'Contratos', 'dimension'=>'Gerencia', 'estado_cobertura'=>'no_aplica'], []),
        ];
        $tasks = celdasConTareasCorrectivas($cells);
        self::assertSame(['Solo sugerida', 'Evidencia parcial'], array_column($tasks, 'resultado'));
        self::assertStringStartsWith('Verificar los cargos sugeridos.', $tasks[0]['tarea']);
        self::assertStringStartsWith('Buscar confirmacion o corroboracion independiente.', $tasks[1]['tarea']);
        self::assertNull(mensajeSinVaciosDetectados($cells, $tasks));
    }

    private function evidence(string $state): array
    {
        return [
            'es_simulada' => 0,
            'fuente_es_simulada' => 0,
            'estado_evidencia' => $state,
        ];
    }
}
