export const isPlainObject = (value) =>
  value !== null && typeof value === 'object' && [Object.prototype, null].includes(Object.getPrototypeOf(value))

export function mergeOptions(base, extra) {
  if (!isPlainObject(base) || !isPlainObject(extra)) return extra === undefined ? base : extra

  const merged = { ...base }

  for (const [key, value] of Object.entries(extra))
    merged[key] = key in merged ? mergeOptions(merged[key], value) : value

  return merged
}
