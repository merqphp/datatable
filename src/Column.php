<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;
use InvalidArgumentException;
use LogicException;
use Merq\DataTable\Concerns\HasColumnWidths;
use Merq\DataTable\Concerns\HasDisplayCondition;

abstract class Column
{
    use Conditionable;
    use HasColumnWidths;
    use HasDisplayCondition;

    /**
     * Stable identifier, assigned explicitly or by the first collection to register this column.
     */
    protected ?string $name = null;

    /**
     * Registered renderer to use instead of this column type's default.
     */
    protected ?string $renderer = null;

    /**
     * @var array<string, mixed> Overrides for props returned by toView().
     */
    protected array $extraProps = [];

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

    /**
     * Source attribute or row callback. Defaults to the initial heading in snake case.
     */
    protected string|Closure $attribute;

    public function __construct(
        /**
         * Heading displayed above this column.
         */
        protected string $title,
        string|Closure|null $attribute = null,
    ) {
        $this->attribute = $attribute ?? Str::snake($title);
    }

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

    /**
     * @throws LogicException If an assigned name is changed or cleared.
     */
    public function name(?string $name): static
    {
        if ($this->name !== null && $this->name !== $name) {
            throw new LogicException("The column name [{$this->name}] cannot be changed.");
        }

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
     * Use a registered renderer for this column's cells and footer summary.
     * Pass null to restore the column type's default.
     */
    public function renderUsing(?string $component): static
    {
        $this->renderer = $component;

        return $this;
    }

    /**
     * Merge props into the renderer's props. Later values replace earlier ones with the same key.
     *
     * @param  array<string, mixed>  $props
     */
    public function withProps(array $props): static
    {
        $this->extraProps = array_replace($this->extraProps, $props);

        return $this;
    }

    /**
     * Return the registered name of this column type's default frontend renderer.
     */
    abstract public function component(): string;

    /**
     * Return props for the registered cell renderer. Footer summaries have no row resource.
     */
    abstract public function toView(mixed $value, mixed $resource): array;

    protected function getAttribute(): string|Closure
    {
        return $this->attribute;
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
            'component' => $this->renderer ?? $this->component(),
            'props' => (object) array_replace($this->toView($value, $resource), $this->extraProps),
        ];
    }
}
