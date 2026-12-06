<?php

namespace Merq\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Search
{
    /**
     * Configure the searchable attributes or a custom search callback.
     *
     * @param  list<string>|Closure  $attributes
     */
    public function __construct(
        /**
         * Source attributes or callback used to match the search term.
         */
        protected array|Closure $attributes,
    ) {}

    /**
     * Match the search term against the configured attributes or apply the custom callback.
     */
    public function apply(Builder|Collection $source, string $term): Builder|Collection
    {
        if ($this->attributes instanceof Closure) {
            return ($this->attributes)($source, $term) ?? $source;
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
