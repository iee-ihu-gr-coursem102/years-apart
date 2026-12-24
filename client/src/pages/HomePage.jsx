import { Link } from 'react-router'
import { ArrowRight } from 'lucide-react'
import { useAuth } from '../hooks/useAuth.js'
const cardLinkClass='flex h-52 flex-col gap-2.5 rounded-2xl border-2 border-ink bg-white p-2.5 pb-3.5 text-2xl font-bold text-ink shadow-hard transition duration-150 hover:bg-ochre-hover hover:text-white active:translate-x-1 active:translate-y-1 active:shadow-none motion-reduce:transition-none'

const categoryIcons = ['🏺', '👘', '🖼️', '🗿', '🏛️']

export default function HomePage() {
  const { isAuthenticated, isLoading } = useAuth()

  return (
      <div className="min-h-screen bg-papyrus px-6 py-16 text-center md:pt-2">
      <h1 className="font-heading text-5xl font-bold leading-none text-ink md:text-6xl">Which one is {' '}
        <span className="inline-block -rotate-2 rounded-xl bg-ochre-hover px-3 leading-tight text-white">older?</span>

      </h1>

      <p className="mx-auto mt-5 max-w-xl text-lg text-slatebody md:mt-3 md:max-w-5xl">Two objects from Europeana database. One question. Guess which came first and discover the story behind each one.
      </p>

      <div className="relative mt-10 flex justify-center gap-6 pb-9 md:mt-8 md:gap-10">

        <figure className="w-40 -rotate-3 rounded-2xl border-2 border-ink bg-white p-2.5 shadow-hard-soft md:w-52">
          <img src="/images/amphora.jpg" alt="Amphora" className="h-48 w-full rounded-xl bg-papyrus object-contain grayscale md:h-56" />
          <figcaption className="mt-2 font-bold text-ink">A</figcaption>
        </figure>

        <figure className="w-40 translate-y-7 rotate-3 rounded-2xl border-2 border-ink bg-white p-2.5 shadow-hard-soft md:w-52">
          <img src="/images/coin.jpg" alt="Coin" className="h-48 w-full rounded-xl bg-papyrus object-contain grayscale md:h-56" />
          <figcaption className="mt-2 font-bold text-ink">B</figcaption>
        </figure>

        <span aria-hidden="true" className="absolute left-1/2 top-[40%] flex h-16 w-16 -translate-x-1/2 -rotate-6 items-center justify-center rounded-full border-[3px] border-ink bg-ochre-hover text-xl font-bold text-white">
          VS
        </span>



      </div>




      <div className={`mx-auto mt-12 grid max-w-2xl gap-6 sm:grid-cols-2 ${isLoading ? 'invisible' : ''}`}>
        <div>
          <Link
            to="/quick-play"
            className={cardLinkClass}
          >
            <span aria-hidden="true" className="relative min-h-0 flex-1 overflow-hidden rounded-xl border-2 border-ink bg-papyrus">
              <svg viewBox="0 0 220 110" className="absolute inset-0 h-full w-full">
                <g className="fill-none stroke-ink" strokeWidth="1" strokeLinejoin="round" strokeLinecap="round">
                  <g transform="translate(68 58) scale(1.18) translate(-58 -58)">
                    <path className="fill-ochre stroke-none opacity-0 motion-safe:animate-flash" d="M42 28 L74 30 L74 89 L42 87 Z" />
                    <path pathLength="1" vectorEffect="non-scaling-stroke" className="[stroke-dasharray:1] motion-safe:animate-card-a" d="M42 28 L74 30 L74 89 L42 87 Z M46 34 L70 35.5 L70 61 L46 59.5 Z M47 68.5 L66 69.7 M47 75 L60 75.8" />
                    <path pathLength="1" vectorEffect="non-scaling-stroke" className="opacity-0 [stroke-dasharray:1] motion-safe:animate-card-c" d="M42 28 L74 30 L74 89 L42 87 Z M46 34 L70 35.5 L70 61 L46 59.5 Z M47 68.5 L66 69.7 M47 75 L60 75.8" />
                  </g>
                  <g transform="translate(156 58) scale(1.18) translate(-166 -58)">
                    <path pathLength="1" vectorEffect="non-scaling-stroke" className="[stroke-dasharray:1] motion-safe:animate-card-b" d="M150 28 L182 30 L182 89 L150 87 Z M154 34 L178 35.5 L178 61 L154 59.5 Z M155 68.5 L174 69.7 M155 75 L168 75.8" />
                  </g>
                  <circle cx="112" cy="58" r="12" vectorEffect="non-scaling-stroke" />
                  <text x="112" y="62" textAnchor="middle" fontSize="12" fontWeight="600" letterSpacing="1" strokeWidth="0.9" className="font-mono">VS</text>
                </g>
              </svg>
            </span>
            <span className="flex items-center justify-center gap-2.5">
              Quick Play
              <ArrowRight aria-hidden="true" className="size-6" />
            </span>
          </Link>
          <p className="mt-3 text-slatebody">{isAuthenticated ? 'Start right away, all categories mixed.' : 'No account needed for quick play.'}</p>
        </div>

        <div>
          <Link
            to={isAuthenticated ? '/categories' : '/auth'}
            className={`group ${cardLinkClass}`}
          >
            {isAuthenticated ? (
              <span aria-hidden="true" className="relative flex min-h-0 flex-1 items-center overflow-hidden rounded-xl border-2 border-ink bg-white text-4xl">
                <span className="flex w-max motion-safe:animate-icons group-hover:[animation-play-state:paused] group-focus-visible:[animation-play-state:paused]">
                  {[...categoryIcons, ...categoryIcons].map((icon, index) => (
                    <span key={index} className="w-16 shrink-0">{icon}</span>
                  ))}
                </span>
                <span className="absolute inset-0 backdrop-grayscale [mask-image:linear-gradient(to_right,black_calc(50%_-_40px),transparent_calc(50%_-_24px),transparent_calc(50%_+_24px),black_calc(50%_+_40px))]" />
              </span>
            ) : (
              <span aria-hidden="true" className="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden rounded-xl border-2 border-ink bg-white">
                <svg viewBox="0 0 92 68" className="h-[104px] w-[170px]">
                  <path d="M8 60 H84" className="stroke-slatebody/40" strokeWidth="1.5" />
                  <path pathLength="1" d="M10 50 C 22 46, 26 32, 36 36 S 52 44, 58 28 S 72 14, 82 12" className="fill-none stroke-aegean [stroke-dasharray:1] motion-safe:animate-chart" strokeWidth="3.5" strokeLinecap="round" />
                  <circle cx="82" cy="12" r="5" className="origin-[82px_12px] fill-ochre stroke-ink motion-safe:animate-dot" strokeWidth="1.5" />
                </svg>
              </span>
            )}
            <span>{isAuthenticated ? 'Categories' : 'Sign in / Register'}</span>
          </Link>
          <p className="mt-3 text-slatebody">{isAuthenticated ? 'Pick a category to start playing.' : 'Sign up to save your scores.'}</p>
        </div>
      </div>

      {!isLoading && !isAuthenticated && (
        <div className="mt-40 mx-auto grid max-w-5xl gap-6 md:grid-cols-3">
          <FeatureCard title="Quick Play">Play 10 rounds right away, no account needed.</FeatureCard>
          <FeatureCard title="Real Museum Artifacts">Real objects from European museums, with their history revealed after each round.</FeatureCard>
          <FeatureCard title="Categories & Leaderboard">Create a free account to pick categories.</FeatureCard>
        </div>
      )}

    </div>
  )
}

function FeatureCard({ title, children }) {
  return (
    <div className="rounded-2xl bg-stone-200 p-6 text-left shadow-hard-soft">      <h2 className="font-heading text-xl font-bold text-ink">{title}</h2>
      <p className="mt-2 text-slatebody">{children}</p>
    </div>
  )
}