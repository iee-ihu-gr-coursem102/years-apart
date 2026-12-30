import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { getCategories } from '../api/categoriesApi'
import Button from '../components/common/Button'

// Αν το API δεν στείλει αναγνωρίσιμο εικονίδιο, δείχνουμε ένα γενικό.
const icons = {
  all: '🌍',
  sculptures: '🗿',
  ceramics: '🏺',
  paintings: '🖼️',
  costumes: '👘',
  globe: '🌍',
  landmark: '🏛️',
  palette: '🖼️',
  shirt: '👘',
}

function categoryIcon(category) {
  const icon = category.icon?.trim()
  if (icon && /\p{Extended_Pictographic}/u.test(icon)) return icon
  return icons[icon?.toLowerCase()] || icons[category.slug] || '🏺'
}

// Κάθε σύνδεσμος ανοίγει τη διαδρομή παιχνιδιού με το slug της κατηγορίας.
function CategoryCard({ category }) {
  return (
    <Link
      to={`/play/${encodeURIComponent(category.slug)}`}
      className={`group flex min-h-44 flex-col rounded-2xl border p-5 shadow-sm transition duration-200 hover:border-ochre hover:bg-white hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-aegean motion-reduce:transition-none ${category.slug === 'all' ? 'sm:col-span-2 lg:col-span-3 border-ochre bg-ochre/10' : 'border-ink/15 bg-white/80'}`}
    >
      <div className="flex items-center justify-between gap-3">
        <span className="text-2xl" aria-hidden="true">{categoryIcon(category)}</span>
        <span className="rounded-full border border-ink/10 bg-papyrus px-3 py-1 text-sm font-medium text-slatebody">
          {category.approved_artifacts_count} {category.approved_artifacts_count === 1 ? 'artifact' : 'artifacts'}
        </span>
      </div>
      <h2 className="mt-3 font-heading text-lg font-bold text-ink">{category.name}</h2>
      <p className="mt-1 text-sm leading-relaxed text-slatebody">
        {category.description?.trim() || 'Explore cultural heritage artifacts in this category.'}
      </p>
      <span className="mt-auto pt-3 text-sm font-semibold text-aegean group-hover:text-aegean-hover">
        Start Game <span aria-hidden="true">→</span>
      </span>
    </Link>
  )
}

// Οι προσωρινές κάρτες κρατούν τη θέση τους όσο φορτώνουν τα δεδομένα.
function CategorySkeletons() {
  return (
    <div role="status" aria-label="Loading categories" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {Array.from({ length: 5 }, (_, index) => (
        <div key={index} aria-hidden="true" className={`min-h-44 animate-pulse rounded-2xl border border-ink/10 bg-white/80 p-5 motion-reduce:animate-none ${index === 0 ? 'sm:col-span-2 lg:col-span-3' : ''}`}>
          <div className="flex justify-between">
            <div className="h-7 w-7 rounded bg-ink/10" />
            <div className="h-6 w-24 rounded-full bg-ink/10" />
          </div>
          <div className="mt-5 h-5 w-2/3 rounded bg-ink/10" />
          <div className="mt-3 h-4 w-full rounded bg-ink/10" />
          <div className="mt-2 h-4 w-3/4 rounded bg-ink/10" />
        </div>
      ))}
    </div>
  )
}

export default function CategoriesPage({ loadCategories = getCategories }) {
  const [categories, setCategories] = useState([])
  const [status, setStatus] = useState('loading')
  const [attempt, setAttempt] = useState(0)

  // Η κλήση γίνεται όταν ανοίγει η σελίδα ή όταν πατάμε Try Again.
  useEffect(() => {
    const controller = new AbortController()

    loadCategories(controller.signal)
      .then((items) => {
        if (controller.signal.aborted) return
        setCategories(items)
        setStatus('success')
      })
      .catch(() => {
        if (!controller.signal.aborted) setStatus('error')
      })

    // Ακυρώνουμε την κλήση αν φύγουμε από τη σελίδα.
    return () => controller.abort()
  }, [attempt, loadCategories])

  function retry() {
    setStatus('loading')
    setAttempt((previous) => previous + 1)
  }

  // Το All Categories εμφανίζεται πρώτο, εφόσον το επέστρεψε το API.
  const sortedCategories = [...categories].sort((a, b) => Number(b.slug === 'all') - Number(a.slug === 'all'))

  return (
    <section className="mx-auto max-w-[920px] py-1 sm:py-2" aria-labelledby="categories-title">
      <header className="mb-5">
        <h1 id="categories-title" className="font-heading text-2xl font-bold text-ink sm:text-[28px]">Choose a Category</h1>
        <p className="mt-2 text-sm text-slatebody">
          Choose the collection your 10 game-round pairs will come from.
        </p>
      </header>

      {status === 'loading' && <CategorySkeletons />}

      {status === 'error' && (
        <div role="alert" className="rounded-2xl border border-wrong/30 bg-white p-6">
          <p className="text-slatebody">We could not load categories. Please try again.</p>
          <Button className="mt-4" onClick={retry}>Try Again</Button>
        </div>
      )}

      {status === 'success' && sortedCategories.length === 0 && (
        <div className="rounded-2xl border border-ink/15 bg-white/80 p-6">
          <h2 className="font-heading text-lg font-bold">No categories available</h2>
          <p className="mt-2 text-slatebody">Please check back soon.</p>
        </div>
      )}

      {status === 'success' && sortedCategories.length > 0 && (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {sortedCategories.map((category) => <CategoryCard key={category.slug} category={category} />)}
        </div>
      )}
    </section>
  )
}
