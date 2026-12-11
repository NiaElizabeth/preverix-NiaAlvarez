<?php
declare(strict_types=1);

final class PlanR01Validator
{
    private const WARNING = 'El plan no garantiza una solicitud de cotización.';
    private const RELEVANCE = ['alta', 'media', 'baja'];

    public static function validate(array $proposal, array $allowedAssertionIds): bool
    {
        $steps = $proposal['plan_r01'] ?? [];
        if (!is_array($steps) || !array_is_list($steps) || count($steps) < 5 || count($steps) > 8) {
            return false;
        }

        foreach ($steps as $index => $step) {
            if (!is_array($step)
                || ($step['paso'] ?? null) !== $index + 1
                || !is_string($step['accion'] ?? null)
                || trim($step['accion']) === ''
                || mb_strlen($step['accion']) > 1000
                || !is_string($step['cargo_o_canal'] ?? null)
                || trim($step['cargo_o_canal']) === ''
                || mb_strlen($step['cargo_o_canal']) > 255
                || !in_array($step['pertinencia'] ?? '', self::RELEVANCE, true)
                || ($step['confianza'] ?? '') !== 'pendiente_o_en_conflicto'
                || empty($step['afirmaciones_citadas'])
                || !is_array($step['afirmaciones_citadas'])
                || !array_is_list($step['afirmaciones_citadas'])
                || ($step['es_verificacion'] ?? null) !== true
                || ($step['simulado'] ?? null) !== true) {
                return false;
            }
            foreach ($step['afirmaciones_citadas'] as $id) {
                if (!is_int($id) || !in_array($id, $allowedAssertionIds, true)) {
                    return false;
                }
            }
        }

        return ($proposal['advertencia'] ?? '') === self::WARNING;
    }
}
