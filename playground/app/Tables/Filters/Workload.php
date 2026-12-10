<?php

namespace App\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;
use Merq\DataTable\Filters\Filter;

class Workload extends Filter
{
    public function component(): string
    {
        return 'DataTable::Filters/Workload';
    }

    public function defaultValue(): array
    {
        return ['activity' => 'any', 'projects' => ['min' => '']];
    }

    public function resolve(mixed $input): ?array
    {
        if (! is_array($input)) {
            return null;
        }

        $value = $this->defaultValue();
        if (in_array($input['activity'] ?? null, ['active', 'inactive'], true)) {
            $value['activity'] = $input['activity'];
        }
        $minimum = data_get($input, 'projects.min');
        if (is_scalar($minimum) && ctype_digit((string) $minimum)) {
            $value['projects']['min'] = (string) $minimum;
        }

        return $value === $this->defaultValue() ? null : $value;
    }

    protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection
    {
        return $this->applyWorkload($source, $value);
    }

    protected function constrainScout(ScoutBuilder $source, string|array $value): ScoutBuilder
    {
        return $this->applyWorkload($source, $value);
    }

    private function applyWorkload(Builder|Collection|ScoutBuilder $source, array $value): Builder|Collection|ScoutBuilder
    {
        if ($value['activity'] !== 'any') {
            $source = $source->where('active', $value['activity'] === 'active');
        }
        if ($value['projects']['min'] !== '') {
            $source = $source->where('projects', '>=', (int) $value['projects']['min']);
        }

        return $source;
    }
}
