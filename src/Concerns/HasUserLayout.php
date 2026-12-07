<?php

namespace Merq\DataTable\Concerns;

use Illuminate\Http\Request;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Merq\DataTable\Contracts\LayoutStore;

trait HasUserLayout
{
    /**
     * Stable layout identity shared by this table's frontend variants.
     */
    protected ?string $layoutKey = null;

    /**
     * @var class-string<LayoutStore>|null Application store, resolved through the Laravel container.
     */
    protected ?string $layoutStore = null;

    /**
     * Remember the layout in the browser. An optional store saves layouts for signed-in accounts.
     *
     * @param  class-string<LayoutStore>|null  $store
     */
    public function rememberLayout(string $key, ?string $store = null): static
    {
        if ($key === '') {
            throw new InvalidArgumentException('A layout key must not be empty.');
        }
        if ($store !== null && ! is_a($store, LayoutStore::class, true)) {
            throw new InvalidArgumentException('The layout store must implement LayoutStore.');
        }
        $this->layoutKey = $key;
        $this->layoutStore = $store;

        return $this;
    }

    protected function readLayout(?Authenticatable $user, array $columns): array
    {
        if ($user === null) {
            return ['mode' => 'client', 'scope' => hash('sha256', serialize(['guest', $this->layoutKey]))];
        }

        $scope = hash('sha256', serialize([$user::class, (string) $user->getAuthIdentifier(), $this->layoutKey, $this->layoutStore]));
        if ($this->layoutStore === null) {
            return ['mode' => 'client', 'scope' => $scope];
        }

        $columns = array_map('strval', $columns);
        $saved = app($this->layoutStore)->load($user, $this->layoutKey);

        return [
            'mode' => 'server',
            'scope' => $scope,
            'entries' => array_values(array_filter($saved, fn ($entry) => in_array($entry['id'], $columns, true))),
        ];
    }

    /**
     * Save the ordered columns available on this request using the configured server store.
     * An empty list restores the defaults, including for temporarily unavailable columns.
     */
    public function saveLayout(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $this->layoutStore !== null, 403);
        $store = app($this->layoutStore);
        if ($request->boolean('resetWidths')) {
            $saved = $store->load($user, $this->layoutKey);
            $store->save($user, $this->layoutKey, array_map(fn ($entry) => [...$entry, 'width' => null], $saved));

            return;
        }

        $columns = $this->visibleColumns($this->filterState($request))->keys()->map(fn ($id) => (string) $id)->all();
        $input = $request->validate([
            'layout' => ['present', 'array', 'list', 'max:'.count($columns)],
            'layout.*' => ['required', 'array:id,visible,width'],
            'layout.*.id' => ['required', 'string', 'distinct:strict', Rule::in($columns)],
            'layout.*.visible' => ['required', 'boolean'],
            'layout.*.width' => ['nullable', 'integer', 'between:1,2147483647'],
        ])['layout'];

        if ($input === []) {
            $store->forget($user, $this->layoutKey);

            return;
        }

        $entries = array_map(fn ($entry) => [
            'id' => $entry['id'],
            'visible' => (bool) $entry['visible'],
            'width' => isset($entry['width']) ? (int) $entry['width'] : null,
        ], $input);

        $merged = [];
        $index = 0;
        foreach ($store->load($user, $this->layoutKey) as $entry) {
            if (! in_array($entry['id'], $columns, true)) {
                $merged[] = $entry;
            } elseif (isset($entries[$index])) {
                $merged[] = $entries[$index++];
            }
        }
        $store->save($user, $this->layoutKey, [...$merged, ...array_slice($entries, $index)]);
    }
}
