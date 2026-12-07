<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\LazyCollection;

class Action
{
    /**
     * @var (Closure(Request, mixed): bool)|null
     */
    protected ?Closure $authorization = null;

    /**
     * @var (Closure(mixed, Request): bool)|null Per-record eligibility for this action.
     */
    protected ?Closure $eligible = null;

    /**
     * Optional confirmation prompt presented before invocation.
     */
    protected ?string $confirmation = null;

    /**
     * Bulk handlers receive the complete filtered selection.
     */
    protected bool $bulk = false;

    protected function __construct(
        /**
         * Stable identifier within the table.
         */
        public readonly string $name,
        /**
         * Accessible action label.
         */
        protected string $label,
        /**
         * One of link, event or server.
         */
        public readonly string $type,
        /**
         * Link destination, browser event name or server handler.
         */
        protected string|Closure $target,
    ) {}

    /**
     * Resolve a destination from the original row.
     */
    public static function link(string $name, string $label, string|Closure $url): static
    {
        return new static($name, $label, 'link', $url);
    }

    /**
     * Dispatch a bubbling browser event with the row or bulk selection.
     */
    public static function event(string $name, string $label, string $event): static
    {
        return new static($name, $label, 'event', $event);
    }

    /**
     * Handle an original row or a LazyCollection of selected records, followed by the request.
     */
    public static function server(string $name, string $label, Closure $handle): static
    {
        return new static($name, $label, 'server', $handle);
    }

    public function bulk(): static
    {
        $this->bulk = true;

        return $this;
    }

    public function isBulk(): bool
    {
        return $this->bulk;
    }

    /**
     * Check the current request and, for row actions, the original row at display and execution.
     */
    public function can(Closure $authorize): static
    {
        $this->authorization = $authorize;

        return $this;
    }

    /**
     * Restrict a row action or the records passed to a bulk handler. Rechecked on submission.
     */
    public function forRows(Closure $eligible): static
    {
        $this->eligible = $eligible;

        return $this;
    }

    public function confirm(string $message): static
    {
        $this->confirmation = $message;

        return $this;
    }

    public function allowed(Request $request, mixed $row = null): bool
    {
        return (! $this->authorization || ($this->authorization)($request, $row))
            && ($this->bulk || ! $this->eligible || ($this->eligible)($row, $request));
    }

    public function toView(Request $request, mixed $row = null): ?array
    {
        if (! $this->allowed($request, $row)) {
            return null;
        }

        $view = ['name' => $this->name, 'label' => $this->label, 'type' => $this->type];
        if ($this->type === 'link') {
            $href = $this->target instanceof Closure ? ($this->target)($row) : $this->target;
            if (! is_string($href) || trim($href) === '' || preg_match('/[[:cntrl:]]/', $href)
                || ! in_array(strtolower((string) parse_url(trim($href), PHP_URL_SCHEME)), ['', 'https', 'http', 'mailto', 'tel'], true)) {
                return null;
            }
            $view['href'] = trim($href);
        } elseif ($this->type === 'event') {
            $view['event'] = $this->target;
        }

        if ($this->confirmation !== null) {
            $view['confirmation'] = $this->confirmation;
        }

        return $view;
    }

    public function execute(Request $request, mixed $target): mixed
    {
        abort_unless($this->type === 'server' && $this->allowed($request, $this->bulk ? null : $target), 403);

        if ($this->bulk && $this->eligible && $target instanceof LazyCollection) {
            $target = $target->filter(fn ($row) => ($this->eligible)($row, $request));
        }

        return ($this->target)($target, $request);
    }
}
