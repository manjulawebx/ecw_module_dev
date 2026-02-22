<?php

namespace ApprovalEngine\Services;

use ApprovalEngine\Models\ApprovalPolicy;

class PolicyResolutionService
{
    public function resolvePolicy(string $module, string $documentType, array $payload): ?ApprovalPolicy
    {
        $policies = ApprovalPolicy::query()
            ->where('module', $module)
            ->where('document_type', $documentType)
            ->where('is_active', true)
            ->with(['conditions' => fn ($q) => $q->where('is_active', true)->orderBy('priority')])
            ->get();

        foreach ($policies as $policy) {
            if ($this->policyMatches($policy, $payload)) {
                return $policy;
            }
        }

        return null;
    }

    protected function policyMatches(ApprovalPolicy $policy, array $payload): bool
    {
        $conditions = $policy->conditions;

        if ($conditions->isEmpty()) {
            return true;
        }

        foreach ($conditions as $condition) {
            if (! $this->conditionMatches($condition, $payload)) {
                return false;
            }
        }

        return true;
    }

    protected function conditionMatches($condition, array $payload): bool
    {
        $value = $payload[$condition->field_name] ?? null;

        if ($value === null && ! in_array($condition->operator, ['=', '!='])) {
            return false;
        }

        return match ($condition->operator) {
            '=' => (string) $value === (string) $condition->value_from,
            '!=' => (string) $value !== (string) $condition->value_from,
            '>' => $this->compareNumeric($value, $condition->value_from, fn ($a, $b) => $a > $b),
            '>=' => $this->compareNumeric($value, $condition->value_from, fn ($a, $b) => $a >= $b),
            '<' => $this->compareNumeric($value, $condition->value_from, fn ($a, $b) => $a < $b),
            '<=' => $this->compareNumeric($value, $condition->value_from, fn ($a, $b) => $a <= $b),
            'IN' => $this->inArray($value, $condition->value_from),
            'BETWEEN' => $this->between($value, $condition->value_from, $condition->value_to),
            default => false,
        };
    }

    protected function compareNumeric($value, string $compareTo, callable $op): bool
    {
        $numValue = is_numeric($value) ? (float) $value : null;
        $numCompare = is_numeric($compareTo) ? (float) $compareTo : null;

        if ($numValue === null || $numCompare === null) {
            return false;
        }

        return $op($numValue, $numCompare);
    }

    protected function inArray($value, string $list): bool
    {
        $values = array_map('trim', explode(',', $list));

        return in_array((string) $value, $values);
    }

    protected function between($value, string $from, ?string $to): bool
    {
        if ($to === null) {
            return false;
        }
        $numValue = is_numeric($value) ? (float) $value : null;
        $numFrom = is_numeric($from) ? (float) $from : null;
        $numTo = is_numeric($to) ? (float) $to : null;

        if ($numValue === null || $numFrom === null || $numTo === null) {
            return false;
        }

        return $numValue >= $numFrom && $numValue <= $numTo;
    }
}
