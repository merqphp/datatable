<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;
use InvalidArgumentException;
use Merq\DataTable\Concerns\HasColumnWidths;
use Merq\DataTable\Concerns\HasDisplayCondition;

abstract class Column
{
    use Conditionable;
    use HasColumnWidths;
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
     * Temporarily suppress the configured sort without discarding it.
     */
    protected bool $sortingDisabled = false;

    /**
     * @var string|(Closure(mixed, mixed): ?string)|null Destination resolved from the row and cell value.
     */
    protected string|Closure|null $link = null;

    /**
     * Use native browser navigation for this column's links.
     */
    protected bool $externalLink = false;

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

    /**
     * Disable or restore this column's configured ordering.
     */
    public function withoutSorting(bool $without = true): static
    {
        $this->sortingDisabled = $without;

        return $this;
    }

    public function isSortingDisabled(): bool
    {
        return $this->sortingDisabled;
    }

    public function getSortUsing(): string|Closure|null
    {
        return $this->sortingDisabled ? null : $this->sortUsing;
    }

    /**
     * Link the rendered cell using Inertia or, with external: true, a native anchor.
     * A callback receives the original row and resolved value. Return null to omit the link.
     *
     * @param  string|(Closure(mixed, mixed): ?string)|null  $url
     */
    public function link(string|Closure|null $url, bool $external = false): static
    {
        $this->link = $url;
        $this->externalLink = $external;

        return $this;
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
            ...($this->sizing ? ['sizing' => $this->columnSizing()] : []),
        ];
    }

    public function renderCell(string $id, mixed $resource): array
    {
        $value = $this->resolveValue($resource);
        $cell = $this->cellValue($id, $value, $resource);
        $link = $this->resolveLink($resource, $value);
        if ($link !== null) {
            $cell['link'] = $link;
        }

        return $cell;
    }

    protected function resolveLink(mixed $resource, mixed $value): ?array
    {
        $url = $this->link instanceof Closure ? ($this->link)($resource, $value) : $this->link;
        $url = trim($url ?? '');
        if ($url === '' || preg_match('/[[:cntrl:]]/', $url)) {
            return null;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $scheme = is_string($scheme) ? strtolower($scheme) : $scheme;
        if (! in_array($scheme, [null, 'http', 'https', 'mailto', 'tel'], true)) {
            return null;
        }

        return ['href' => $url, 'external' => $this->externalLink || in_array($scheme, ['mailto', 'tel'], true)];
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
