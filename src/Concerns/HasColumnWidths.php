<?php

namespace Merq\DataTable\Concerns;

use InvalidArgumentException;

trait HasColumnWidths
{
    /**
     * @var array{default?: int, min?: int, max?: int, fixed?: int, grow?: bool}
     */
    protected array $sizing = [];

    /**
     * Initial width in pixels, restored when the user clears their width preference.
     */
    public function defaultWidth(int $pixels): static
    {
        $this->sizing['default'] = $this->positiveWidth($pixels);

        return $this;
    }

    /**
     * Lock this column to a pixel width and omit its resize handle.
     */
    public function fixedWidth(int $pixels): static
    {
        $this->sizing['fixed'] = $this->positiveWidth($pixels);

        return $this;
    }

    public function minWidth(int $pixels): static
    {
        $this->sizing['min'] = $this->positiveWidth($pixels);

        return $this;
    }

    public function maxWidth(int $pixels): static
    {
        $this->sizing['max'] = $this->positiveWidth($pixels);

        return $this;
    }

    /**
     * Share spare space with other growing columns until manually resized.
     */
    public function grow(bool $grow = true): static
    {
        $this->sizing['grow'] = $grow;

        return $this;
    }

    protected function columnSizing(): array
    {
        if (isset($this->sizing['fixed'])) {
            return ['fixed' => $this->sizing['fixed']];
        }
        if (isset($this->sizing['min'], $this->sizing['max']) && $this->sizing['min'] > $this->sizing['max']) {
            throw new InvalidArgumentException('A column minimum width cannot exceed its maximum width.');
        }

        return $this->sizing;
    }

    private function positiveWidth(int $pixels): int
    {
        if ($pixels < 1 || $pixels > 2147483647) {
            throw new InvalidArgumentException('A column width must be a positive 32-bit integer.');
        }

        return $pixels;
    }
}
