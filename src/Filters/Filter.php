<?php

namespace Merq\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

abstract class Filter
{
    protected string $name;

    protected ?Closure $using = null;

    public function __construct(protected string $title, protected string $attribute)
    {
        $this->name = $attribute;
    }

    public static function make(string $title, string $attribute): static
    {
        return new static($title, $attribute);
    }

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function using(Closure $using): static
    {
        $this->using = $using;

        return $this;
    }

    abstract public function component(): string;

    abstract public function resolve(mixed $input): string|array|null;

    public function apply(Builder|Collection $source, string|array $value): Builder|Collection
    {
        if ($this->using !== null) {
            return ($this->using)($source, $value) ?? $source;
        }

        return $this->constrain($source, $value);
    }

    abstract protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection;

    public function toView(string $field, string|array|null $value): array
    {
        return [
            'name' => $this->name,
            'field' => $field,
            'title' => $this->title,
            'component' => $this->component(),
            'value' => $value,
        ];
    }
}
