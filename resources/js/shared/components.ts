/**
 * Resolve a consumer component by its exact registered name.
 */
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
