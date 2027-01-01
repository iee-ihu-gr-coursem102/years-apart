import { useEffect, useState } from 'react'
import { http } from '../api/http.js'

// The game API doesn't send the category, so its name and icon come from the category list
export function useCategory(slug) {
  const [categories, setCategories] = useState([])

  useEffect(() => {
    const controller = new AbortController()
    http('/api/categories', { signal: controller.signal })
      .then(({ data }) => setCategories(data))
      .catch(() => {}) // The game works without the list, so the name below is shown instead
    return () => controller.abort()
  }, [])

  const fallbackName = slug === 'all' ? 'All Categories' : slug
  return categories.find((category) => category.slug === slug) ?? { name: fallbackName, icon: '🏛️' }
}