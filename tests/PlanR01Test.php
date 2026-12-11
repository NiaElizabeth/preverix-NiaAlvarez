<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/app/services/PlanR01Validator.php';

final class PlanR01Test extends TestCase
{
    private const ALLOWED_IDS = [7, 13, 26, 27, 28];

    public function testAcceptsCompletePlanWithAllowedCitations(): void
    {
        self::assertTrue(PlanR01Validator::validate($this->proposal(), self::ALLOWED_IDS));
    }

    public function testRejectsStepWithEmptyCitations(): void
    {
        $proposal = $this->proposal();
        $proposal['plan_r01'][0]['afirmaciones_citadas'] = [];

        self::assertFalse(PlanR01Validator::validate($proposal, self::ALLOWED_IDS));

        $proposal['plan_r01'][0]['afirmaciones_citadas'] = [999];
        self::assertFalse(PlanR01Validator::validate($proposal, self::ALLOWED_IDS));
    }

    public function testRejectsMixingRelevanceAndConfidenceValues(): void
    {
        $proposal = $this->proposal();
        $proposal['plan_r01'][0]['pertinencia'] = 'pendiente_o_en_conflicto';
        self::assertFalse(PlanR01Validator::validate($proposal, self::ALLOWED_IDS));

        $proposal = $this->proposal();
        $proposal['plan_r01'][0]['confianza'] = 'alta';
        self::assertFalse(PlanR01Validator::validate($proposal, self::ALLOWED_IDS));
    }

    private function proposal(): array
    {
        $steps = [];
        for ($step = 1; $step <= 6; $step++) {
            $steps[] = [
                'paso' => $step,
                'accion' => 'Verificar requisito ' . $step,
                'cargo_o_canal' => 'Canal oficial por verificar',
                'pertinencia' => 'alta',
                'confianza' => 'pendiente_o_en_conflicto',
                'afirmaciones_citadas' => [26],
                'es_verificacion' => true,
                'simulado' => true,
            ];
        }

        return [
            'plan_r01' => $steps,
            'advertencia' => 'El plan no garantiza una solicitud de cotización.',
        ];
    }
}
