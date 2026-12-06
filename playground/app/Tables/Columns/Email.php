<?php

namespace App\Tables\Columns;

use Merq\DataTable\Column;

class Email extends Column
{
    public function component(): string
    {
        return 'App::Columns/Email';
    }

    public function toView(mixed $value, mixed $resource): array
    {
        return [
            'label' => $value,
            'href' => 'mailto:'.$value,
        ];
    }
}
