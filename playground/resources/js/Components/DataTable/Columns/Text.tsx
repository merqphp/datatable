export default function TextCell({ value }: { value: string | number | null }) {
  return <>{value ?? '—'}</>
}
