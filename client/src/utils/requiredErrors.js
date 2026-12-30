// Returns the same shape as the API errors: { email: ['Email is required.'] }
export function getRequiredErrors(fields) {
  const errors = {}
  for (const [name, { label, value }] of Object.entries(fields)) {
    if (value.trim() === '') errors[name] = [`${label} is required.`]
  }
  return errors
}
