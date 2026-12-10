type TextCellProps = {
  value: string | number | null
  placeholder?: string
}

export default function TextCell({ value, placeholder = '—' }: TextCellProps) {
  return <>{value ?? placeholder}</>
}
