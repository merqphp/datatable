import type { ColumnSizingState, Updater } from '@tanstack/react-table'
import { clampColumnWidth, columnSizeLimits } from './columnResize'
import { mergeLayout, writeBrowserLayout } from './browserLayout'
import type { Router } from '@inertiajs/core'
import type {
  DataTableActionValue,
  DataTableLayoutEntry,
  DataTableRowValue,
  DataTableSelection,
  DataTableValue,
} from './types'

export function layoutState(layout: DataTableLayoutEntry[] = []) {
  return {
    columnOrder: layout.map((entry) => entry.id),
    columnVisibility: Object.fromEntries(layout.map((entry) => [entry.id, entry.visible])),
    columnSizing: Object.fromEntries(
      layout.flatMap((entry) => (entry.width === null ? [] : [[entry.id, entry.width]])),
    ),
  }
}

export function createCommands(router: Router) {
  let snapshot = {
    busy: false,
    error: '',
    prompt: null as {
      action: string
      row?: string | number
      scope: string
      selection?: DataTableSelection['value']
    } | null,
    draft: null as { scope: string; visibility: Map<string, boolean> } | null,
  }
  const listeners = new Set<() => void>()
  function set(patch: Partial<typeof snapshot>) {
    snapshot = { ...snapshot, ...patch }
    listeners.forEach((listener) => listener())
  }

  function controls(
    state: typeof snapshot,
    value: DataTableValue,
    selection: DataTableSelection,
    saved: DataTableLayoutEntry[],
    only?: string[],
    submitTo?: string,
  ) {
    function submit(
      method: 'put' | 'post',
      data: Parameters<Router['post']>[1],
      success: () => void,
    ) {
      if (snapshot.busy) return
      const current = new URL(window.location.href)
      const endpoint = new URL(submitTo ?? current.href, current)
      if (submitTo) {
        const supplied = new Set(endpoint.searchParams.keys())
        current.searchParams.forEach((value, key) => {
          if (!supplied.has(key)) endpoint.searchParams.append(key, value)
        })
      }
      router[method](endpoint.href, data, {
        only,
        preserveState: true,
        preserveScroll: true,
        onStart: () => set({ busy: true, error: '', prompt: null }),
        onError: (errors) => set({ error: String(Object.values(errors)[0] ?? 'Request failed') }),
        onFinish: () => set({ busy: false }),
        onSuccess: success,
      })
    }

    function actions(row?: DataTableRowValue) {
      const defs = row ? row.actions : selection.hasSelection ? value.bulkActions : []
      return (defs ?? []).map((action: DataTableActionValue) => {
        const scope = selection.value.scope
        const prompt = state.prompt
        function run(target: EventTarget | null) {
          if (snapshot.busy) return
          set({ prompt: null })
          if (action.type === 'event') {
            target?.dispatchEvent(
              new CustomEvent(action.event, {
                bubbles: true,
                detail: row ? { row } : { selection: selection.value },
              }),
            )
          } else if (action.type === 'link') {
            window.location.assign(action.href)
          } else {
            const payload = row
              ? { row: row.key }
              : { selection: structuredSelection(selection.value) }
            submit('post', { action: action.name, ...payload }, () => {
              if (!row) selection.clear()
            })
          }
        }
        return {
          ...action,
          disabled: state.busy,
          confirming:
            prompt?.action === action.name &&
            prompt.row === row?.key &&
            prompt.scope === scope &&
            (row !== undefined || prompt.selection === selection.value),
          activate(event: { currentTarget: EventTarget | null; preventDefault(): void }) {
            if (action.type === 'link' && !action.confirmation) return
            event.preventDefault()
            if (snapshot.busy) return
            if (action.confirmation)
              set({
                prompt: {
                  action: action.name,
                  row: row?.key,
                  scope,
                  selection: row ? undefined : selection.value,
                },
              })
            else run(event.currentTarget)
          },
          confirm: (event: { currentTarget: EventTarget | null }) => run(event.currentTarget),
          cancel: () => set({ prompt: null }),
        }
      })
    }

    function editor() {
      const config = value.layout
      if (!config) return null
      const definitions = new Map(value.columns.map((column) => [column.id, column]))
      const persisted = saved.filter((entry) => definitions.has(entry.id))
      const known = new Set(persisted.map((entry) => entry.id))
      const committed = [
        ...persisted,
        ...value.columns
          .filter((column) => !known.has(column.id))
          .map(({ id }) => ({ id, visible: true, width: null })),
      ]
      const visibility = state.draft?.scope === config.scope ? state.draft.visibility : undefined
      const columns = committed.map((entry) => ({
        ...entry,
        visible: visibility?.get(entry.id) ?? entry.visible,
      }))
      const save = (layout: DataTableLayoutEntry[], clearDraft = true) => {
        const finish = () => set(clearDraft ? { draft: null, error: '' } : { error: '' })
        if (config.mode === 'server') {
          submit('put', { layout }, finish)
          return
        }
        try {
          writeBrowserLayout(config.scope, layout)
          finish()
        } catch {
          set({ error: 'Could not save column settings in this browser.' })
        }
      }
      return {
        columns: columns.map((entry) => ({
          ...entry,
          title: definitions.get(entry.id)!.title,
          toggle: () =>
            set({
              draft: {
                scope: config.scope,
                visibility: new Map(visibility).set(entry.id, !entry.visible),
              },
            }),
        })),
        reorder(update: Updater<string[]>) {
          if (snapshot.busy) return
          const visible = committed.filter((entry) => entry.visible)
          const ids = visible.map((entry) => entry.id)
          const order = typeof update === 'function' ? update(ids) : update
          const entries = new Map(visible.map((entry) => [entry.id, entry]))
          if (
            order.length !== ids.length ||
            new Set(order).size !== ids.length ||
            !order.every((id) => entries.has(id)) ||
            order.every((id, i) => id === ids[i])
          )
            return
          save(
            mergeLayout(
              committed,
              order.map((id) => entries.get(id)!),
            ),
            false,
          )
        },
        busy: state.busy,
        resize(update: Updater<ColumnSizingState>) {
          if (snapshot.busy) return
          const previous = layoutState(committed).columnSizing
          const sizes = typeof update === 'function' ? update(previous) : update
          const next = committed.map((entry) => {
            const size = sizes[entry.id]
            return typeof size === 'number' && Number.isFinite(size)
              ? {
                  ...entry,
                  width: clampColumnWidth(size, columnSizeLimits(definitions.get(entry.id)!)),
                }
              : entry
          })
          if (next.some((entry, index) => entry.width !== committed[index]!.width))
            save(next, false)
        },
        save: () => {
          if (columns.length) save(columns)
        },
        resetWidths() {
          if (snapshot.busy) return
          if (config.mode === 'server') {
            submit('put', { resetWidths: true }, () => set({ error: '' }))
          } else {
            save(
              saved.map((entry) => ({ ...entry, width: null })),
              false,
            )
          }
        },
        reset: () => save([]),
      }
    }
    return {
      actions,
      hasRowActions: value.rows.some((row) => row.actions?.length),
      layout: editor(),
      error: state.error,
    }
  }

  return {
    controls,
    snapshot: () => snapshot,
    subscribe(listener: () => void) {
      listeners.add(listener)
      return () => {
        listeners.delete(listener)
      }
    },
  }
}

function structuredSelection(value: DataTableSelection['value']) {
  return value.mode === 'all'
    ? { ...value, except: [...value.except] }
    : { ...value, keys: [...value.keys] }
}

export type TableCommands = ReturnType<ReturnType<typeof createCommands>['controls']>
export type TableActionControl = ReturnType<TableCommands['actions']>[number]
export type TableLayoutControl = NonNullable<TableCommands['layout']>
