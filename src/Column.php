<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;
use InvalidArgumentException;

abstract class Column
{
    use Conditionable;

    protected ?string $name = null;

    protected string|Closure|null $sortUsing = null;

    public function __construct(
        protected string $title,
        protected string|Closure|null $attribute = null,
    ) {}

    public static function make(string $title, string|Closure|null $attribute = null): static
    {
        return new static($title, $attribute);
    }

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function name(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Sorting uses the cell attribute by default. For a computed column, supply an
     * attribute or a callback that accepts the source and direction.
     */
    public function sortable(string|Closure|null $using = null): static
    {
        $attribute = $this->getAttribute();
        if ($using === null && $attribute instanceof Closure) {
            throw new InvalidArgumentException('A computed column needs a sort attribute or callback.');
        }

        $this->sortUsing = $using ?? $attribute;

        return $this;
    }

    public function getSortUsing(): string|Closure|null
    {
        return $this->sortUsing;
    }

    /**
     * Return the key used to register this cell renderer in the frontend.
     */
    abstract public function component(): string;

    /**
     * Return the props passed to the registered cell renderer.
     */
    abstract public function toView(mixed $value, mixed $resource): array;

    /**
     * Resolve the attribute or callback, falling back to the title in snake case.
     */
    protected function getAttribute(): string|Closure
    {
        return $this->attribute ?? Str::snake($this->title);
    }

    public function resolveValue(mixed $resource): mixed
    {
        $attribute = $this->getAttribute();

        return $attribute instanceof Closure
            ? $attribute($resource)
            : data_get($resource, $attribute);
    }

    public function renderHeader(string $id): array
    {
        return [
            'id' => $id,
            'title' => $this->getTitle(),
        ];
    }

    public function renderCell(string $id, mixed $resource): array
    {
        return [
            'column' => $id,
            'component' => $this->component(),
            'props' => (object) $this->toView($this->resolveValue($resource), $resource),
        ];
    }
}
