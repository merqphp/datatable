export function mapComponentFiles<Component>(
  files: Record<string, () => Promise<unknown>>,
  wrap: (load: () => Promise<Component>) => Component,
): Record<string, Component> {
  const components: Record<string, Component> = {}
  for (const [path, load] of Object.entries(files)) {
    const match = /(?:^|\/)Components\/([^/]+)\/(Columns|Filters)\/(.+)\.(?:vue|[jt]sx?)$/.exec(
      path,
    )
    if (!match)
      throw new Error(
        `Unexpected DataTable component path "${path}". Expected Components/<namespace>/Columns or Filters.`,
      )
    const [, namespace, group, name] = match
    const key = `${namespace}::${group}/${name}`
    if (Object.hasOwn(components, key))
      throw new Error(`Duplicate DataTable component "${key}" at "${path}".`)
    components[key] = wrap(async () => {
      const module = await load()
      if (!module || typeof module !== 'object' || !('default' in module) || !module.default) {
        throw new Error(`DataTable component "${path}" must have a default export.`)
      }
      return module.default as Component
    })
  }
  return components
}

export function resolveComponent<Component>(
  components: Readonly<Record<string, Component>>,
  name: string,
  kind: 'cell' | 'filter' = 'cell',
): Component {
  if (!Object.hasOwn(components, name) || !components[name]) {
    throw new Error(`DataTable ${kind} component "${name}" is not registered.`)
  }

  return components[name]
}
