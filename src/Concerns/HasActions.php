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

    /**
     * Whether the class definitions have been merged with the instance's actions.
     */
    protected bool $actionsResolved = false;

    /**
     * Define the default actions in display order.
     *
     * @return array<array-key, Action|null>
     */
    public function actions(): array
    {
        return [];
    }

    /**
     * Add an action or replace one with the same name in its original position.
     */
    public function addAction(Action $action): static
    {
        $this->tableActions[$action->name] = $action;

        return $this;
    }

    /**
     * @param  iterable<array-key, Action|null>  $actions
     */
    public function withActions(iterable $actions): static
    {
        foreach ($actions as $action) {
            if ($action !== null) {
                $this->addAction($action);
            }
        }

        return $this;
    }

    public function action(string $name): ?Action
    {
        return $this->resolvedActions()[$name] ?? null;
    }

    /**
     * @return array<string, Action>
     */
    protected function resolvedActions(): array
    {
        if (! $this->actionsResolved) {
            $defaults = [];
            foreach ($this->actions() as $action) {
                if ($action !== null) {
                    $defaults[$action->name] = $action;
                }
            }

            $this->tableActions = array_replace($defaults, $this->tableActions);
            $this->actionsResolved = true;
        }

        return $this->tableActions;
    }

    /**
     * Run a registered server action against the same authorized source and filter query used to display the table.
     */
    public function runAction(Request $request): mixed
    {
        $validated = $request->validate(['action' => ['required', 'string']]);
        $action = $this->action($validated['action']);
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
        foreach ($this->resolvedActions() as $action) {
            if ($action->isBulk() === $bulk && ($view = $action->toView($request, $row)) !== null) {
                $views[] = $view;
            }
        }

        return $views;
    }
}
