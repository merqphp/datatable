<?php

namespace Merq\DataTable\Filters;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NumberRange extends Range
{
    /**
     * Apply the comparison to a grouped query's aggregate column alias.
     */
    protected bool|Expression $having = false;

    /**
     * Use SQL HAVING on Eloquent queries. Supply an aggregate expression on databases
     * that require it instead of a SELECT alias. Collections use the computed attribute.
     */
    public function having(bool|Expression $using = true): static
    {
        $this->having = $using;

        return $this;
    }

    protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection
    {
        if ($this->having === false || ! $source instanceof Builder) {
            return parent::constrain($source, $value);
        }

        $query = $source->getQuery();
        $column = $query->getGrammar()->wrap($this->having instanceof Expression ? $this->having : $this->attribute);
        if ($query->getConnection()->getDriverName() === 'sqlite') {
            // SQLite aggregates have no column affinity and PDO binds decimal limits as strings.
            $column = 'cast('.$column.' as numeric)';
        }

        $conditions = $this->conditions($value);
        if (count($conditions) === 2) {
            $operator = ($value['operator'] ?? null) === 'notBetween' ? 'not between' : 'between';

            return $source->havingRaw("{$column} {$operator} ? and ?", [$value['from'], $value['to']]);
        }

        [[$operator, $limit]] = $conditions;

        return $source->havingRaw("{$column} {$operator} ?", [$limit]);
    }

    public function component(): string
    {
        return 'DataTable::Filters/NumberRange';
    }

    protected function inputType(): string
    {
        return 'number';
    }

    /**
     * Accept finite numeric values and trim surrounding whitespace.
     */
    protected function normalize(mixed $value): ?string
    {
        return is_numeric($value) && is_finite((float) $value) ? trim((string) $value) : null;
    }
}
