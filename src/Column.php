<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;
use InvalidArgumentException;
use Merq\DataTable\Concerns\HasDisplayCondition;

abstract class Column
{
    use Conditionable;
    use HasDisplayCondition;

    /**
     * Explicit column ID. The column collection generates an ID when omitted.
     */
    protected ?string $name = null;

    /**
     * Source attribute or ordering callback. Null disables sorting for this column.
     */
    protected string|Closure|null $sortUsing = null;

    /**
     * Callback for the footer cell, evaluated when the result contains rows.
     */
    protected ?Closure $summary = null;

    /**
     * Pass all matching rows to the summary callback when enabled.
     */
    protected bool $summarizeAll = false;

    public function __construct(
        /**
         * Heading displayed above this column.
         */
        protected string $title,
        /**
         * Source attribute or row callback. Null uses the snake-case column title.
         */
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
     * Define a footer value using the current page's collection. With all: true, the callback
     * receives the filtered Eloquent builder or collection before pagination. Pass null to remove it.
     */
    public function summarize(?Closure $using, bool $all = false): static
    {
        $this->summary = $using;
        $this->summarizeAll = $all;

        return $this;
    }

    /**
     * Return the key used to register this cell renderer in the frontend.
     */
    abstract public function component(): string;

    /**
     * Return props for the registered cell renderer. Footer summaries have no row resource.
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
        return $this->cellValue($id, $this->resolveValue($resource), $resource);
    }

    public function renderSummary(string $id, SourceResult $result): ?array
    {
        if ($this->summary === null || $result->items->isEmpty()) {
            return null;
        }

        return $this->cellValue($id, $result->summarize($this->summary, $this->summarizeAll), null);
    }

    protected function cellValue(string $id, mixed $value, mixed $resource): array
    {
        return [
            'column' => $id,
            'component' => $this->component(),
            'props' => (object) $this->toView($value, $resource),
        ];
    }
}
