<?php

namespace Merq\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;
use LogicException;

class Search
{
    /**
     * @param  list<string>|Closure|null  $attributes
     */
    public function __construct(
        /**
         * @var list<string>|Closure|null Attributes to search, a custom search callback, or null for the Scout index.
         */
        protected array|Closure|null $attributes,
    ) {}

    public function apply(Builder|ScoutBuilder|Collection $source, string $term): Builder|ScoutBuilder|Collection
    {
        if ($this->attributes instanceof Closure) {
            return ($this->attributes)($source, $term) ?? $source;
        }

        if ($source instanceof ScoutBuilder) {
            $source->query = $term;

            return $source;
        }

        if ($this->attributes === null) {
            throw new LogicException('Define search attributes or a search callback for a non-Scout source.');
        }

        if ($source instanceof Collection) {
            return $source->filter(function ($item) use ($term) {
                foreach ($this->attributes as $attribute) {
                    if (mb_stripos((string) data_get($item, $attribute), $term) !== false) {
                        return true;
                    }
                }

                return false;
            });
        }

        // Treat SQL pattern characters as literal search text, just as collections do.
        $grammar = $source->getQuery()->getGrammar();
        $escape = ['!' => '!!', '%' => '!%', '_' => '!_'];
        if ($source->getConnection()->getDriverName() === 'sqlsrv') {
            $escape['['] = '![';
        }
        $pattern = '%'.strtr($term, $escape).'%';

        return $source->where(function (Builder $query) use ($grammar, $pattern) {
            foreach ($this->attributes as $attribute) {
                $column = $grammar->wrap($attribute);
                $query->orWhereRaw("LOWER({$column}) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            }
        });
    }
}
