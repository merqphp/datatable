<?php

namespace Merq\DataTable\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;
use LogicException;

abstract class Range extends Filter
{
    protected const CONTROL = 'range';

    private const COMPARISONS = [
        'eq' => '=', 'lt' => '<', 'lte' => '<=', 'gt' => '>', 'gte' => '>=',
    ];

    abstract protected function inputType(): string;

    abstract protected function normalize(mixed $value): ?string;

    public function resolve(mixed $input): ?array
    {
        if (! is_array($input)) {
            return null;
        }

        $operator = $input['operator'] ?? 'between';
        if (! is_string($operator)) {
            return null;
        }
        if (isset(self::COMPARISONS[$operator])) {
            $value = $this->normalize($input['value'] ?? null);

            return $value === null ? null : ['operator' => $operator, 'value' => $value];
        }
        if (! in_array($operator, ['between', 'notBetween'], true)) {
            return null;
        }

        $bounds = array_filter([
            'from' => $this->normalize($input['from'] ?? null),
            'to' => $this->normalize($input['to'] ?? null),
        ], fn ($value) => $value !== null);

        if ($bounds === []) {
            return null;
        }

        return $operator === 'between' ? $bounds : ['operator' => $operator, ...$bounds];
    }

    protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection
    {
        $conditions = $this->conditions($value);
        $outside = ($value['operator'] ?? null) === 'notBetween';

        if ($source instanceof Builder) {
            $method = $this->inputType() === 'date' ? 'whereDate' : 'where';

            // Group the outside-range disjunction with the table's other constraints.
            return $source->where(function (Builder $query) use ($conditions, $outside, $method) {
                foreach ($conditions as [$comparison, $limit]) {
                    $query->{$method}($this->attribute, $comparison, $limit, $outside ? 'or' : 'and');
                }
            });
        }

        return $source->filter(function ($item) use ($conditions, $outside) {
            $actual = $this->rowValue(data_get($item, $this->attribute));
            if ($actual === null) {
                return false;
            }
            foreach ($conditions as [$comparison, $limit]) {
                $matches = match ($comparison) {
                    '=' => $actual == $limit,
                    '<' => $actual < $limit,
                    '<=' => $actual <= $limit,
                    '>' => $actual > $limit,
                    '>=' => $actual >= $limit,
                };
                if ($outside && $matches) {
                    return true;
                }
                if (! $outside && ! $matches) {
                    return false;
                }
            }

            return ! $outside;
        });
    }

    protected function constrainScout(ScoutBuilder $source, string|array $value): ScoutBuilder
    {
        $conditions = $this->conditions($value);
        if (($value['operator'] ?? null) === 'notBetween' && count($conditions) === 2) {
            throw new LogicException("Define an engine-specific using() constraint for notBetween on [{$this->name}].");
        }

        foreach ($conditions as [$comparison, $limit]) {
            $source->where($this->attribute, $comparison, $this->inputType() === 'number' ? $limit + 0 : $limit);
        }

        return $source;
    }

    protected function conditions(array $value): array
    {
        $operator = $value['operator'] ?? 'between';
        $outside = $operator === 'notBetween';
        $conditions = [];
        if (isset(self::COMPARISONS[$operator])) {
            $conditions[] = [self::COMPARISONS[$operator], $value['value']];
        } else {
            if (isset($value['from'])) {
                $conditions[] = [$outside ? '<' : '>=', $value['from']];
            }
            if (isset($value['to'])) {
                $conditions[] = [$outside ? '>' : '<=', $value['to']];
            }
        }

        return $conditions;
    }

    protected function rowValue(mixed $value): ?string
    {
        return $this->normalize($value);
    }

    public function toView(string $field, string|array|null $value): array
    {
        return [...parent::toView($field, $value), 'inputType' => $this->inputType()];
    }
}
