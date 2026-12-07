<?php

namespace Merq\DataTable\Concerns;

use Illuminate\Http\Request;
use Merq\DataTable\Action;

trait HasActions
{
    /**
     * @var array<string, Action>
     */
    protected array $tableActions = [];

    public function action(Action $action): static
    {
        $this->tableActions[$action->name] = $action;

        return $this;
    }

    /**
     * Run a registered server action against the same authorized source and filter query used to display the table.
     */
    public function runAction(Request $request): mixed
    {
        $validated = $request->validate(['action' => ['required', 'string']]);
        $action = $this->tableActions[$validated['action']] ?? null;
        abort_unless($action && $action->type === 'server', 404);

        if ($action->isBulk()) {
            $input = $request->validate(['selection' => ['required', 'array'], 'row' => ['prohibited']]);

            return $action->execute($request, $this->selectedItems($input['selection'], $request));
        }

        $input = $request->validate(['row' => ['required'], 'selection' => ['prohibited']]);
        abort_unless(is_int($input['row']) || is_string($input['row']), 422);
        // Row actions also work on tables and records with checkbox selection disabled.
        $lookup = (clone $this)->selectable();
        $row = $lookup->selectedItems([
            'mode' => 'explicit',
            'keys' => [$input['row']],
            'scope' => $lookup->selectionFingerprint($lookup->filterState($request)),
        ], $request)->first();
        abort_if($row === null, 404);

        return $action->execute($request, $row);
    }

    protected function renderActions(Request $request, bool $bulk, mixed $row = null): array
    {
        $views = [];
        foreach ($this->tableActions as $action) {
            if ($action->isBulk() === $bulk && ($view = $action->toView($request, $row)) !== null) {
                $views[] = $view;
            }
        }

        return $views;
    }
}
