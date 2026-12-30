export function formatYear(year) {
  return year < 0 ? `${Math.abs(year)} BCE` : `${year} CE`
}