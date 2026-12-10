<?php

namespace Merq\DataTable;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;

class ColumnCollection
{
    use Conditionable;

    /**
     * @var array<string, Column>
     */
    protected array $columns = [];

    /**
     * @param  array<array-key, Column|null>|Collection<array-key, Column|null>  $columns
     */
    public static function of(array|Collection $columns = []): static
    {
        $collection = new static;

        foreach ($columns as $column) {
            $collection->add($column);
        }

        return $collection;
    }

    /**
     * Add a column or replace one with the same name.
     */
    public function add(?Column $column): static
    {
        if ($column !== null) {
            $this->columns[$this->resolveColumnName($column)] = $column;
        }

        return $this;
    }

    /**
     * Add or move a column to the end of the collection.
     */
    public function append(?Column $column): static
    {
        if ($column === null) {
            return $this;
        }

        $name = $this->resolveColumnName($column);

        unset($this->columns[$name]);

        $this->columns[$name] = $column;

        return $this;
    }

    /**
     * Add or move a column to the beginning of the collection.
     */
    public function prepend(?Column $column): static
    {
        if ($column === null) {
            return $this;
        }

        $name = $this->resolveColumnName($column);

        $this->columns = [$name => $column] + $this->columns;

        return $this;
    }

    public function remove(string $name): static
    {
        unset($this->columns[$name]);

        return $this;
    }

    /**
     * Insert a column before another, or append it when the target is missing.
     */
    public function before(string $name, ?Column $column): static
    {
        return $this->insertRelativeTo($name, $column, before: true);
    }

    /**
     * Insert a column after another, or append it when the target is missing.
     */
    public function after(string $name, ?Column $column): static
    {
        return $this->insertRelativeTo($name, $column, before: false);
    }

    private function insertRelativeTo(string $name, ?Column $column, bool $before): static
    {
        if ($column === null) {
            return $this;
        }

        if (! array_key_exists($name, $this->columns)) {
            return $this->append($column);
        }

        $columnName = $this->resolveColumnName($column);

        if ($columnName === $name) {
            $this->columns[$name] = $column;

            return $this;
        }

        $columns = [];

        foreach ($this->columns as $key => $existing) {
            if ((string) $key === $columnName) {
                continue;
            }

            if ($before && (string) $key === $name) {
                $columns[$columnName] = $column;
            }

            $columns[$key] = $existing;

            if (! $before && (string) $key === $name) {
                $columns[$columnName] = $column;
            }
        }

        $this->columns = $columns;

        return $this;
    }

    protected function resolveColumnName(Column $column): string
    {
        $name = $column->getName();
        if ($name !== null) {
            return $name;
        }

        $position = count($this->columns) + 1;

        do {
            $name = 'col-'.str_pad((string) $position++, 2, '0', STR_PAD_LEFT).'-'.Str::of($column->getTitle())->ascii()->kebab();
        } while (array_key_exists($name, $this->columns));

        $column->name($name);

        return $name;
    }

    /**
     * @return Collection<string, Column>
     */
    public function all(): Collection
    {
        return new Collection($this->columns);
    }
}
