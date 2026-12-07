<?php

namespace Merq\DataTable\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface LayoutStore
{
    /**
     * Return the saved column order for this user and table, or an empty list for the default layout.
     *
     * @return list<array{id: string, visible: bool, width: int|null}>
     */
    public function load(Authenticatable $user, string $key): array;

    /**
     * Replace the user's layout. Entries include preferences for temporarily unavailable columns.
     *
     * @param  list<array{id: string, visible: bool, width: int|null}>  $layout
     */
    public function save(Authenticatable $user, string $key, array $layout): void;

    public function forget(Authenticatable $user, string $key): void;
}
