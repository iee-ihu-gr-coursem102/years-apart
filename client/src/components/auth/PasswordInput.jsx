import { useState } from 'react'

export default function PasswordInput({ id, ...props }) {
  const [showPassword, setShowPassword] = useState(false)

  return (
    <div className="relative mt-1">
      <input
        id={id}
        type={showPassword ? 'text' : 'password'}
        className="w-full min-h-12 rounded-xl border border-slatebody/30 pl-4 pr-20 aria-invalid:border-2 aria-invalid:border-wrong"
        {...props}
      />
      <button
        type="button"
        onClick={() => setShowPassword(!showPassword)}
        aria-controls={id}
        className="absolute right-2 top-1/2 min-h-9 -translate-y-1/2 rounded-lg px-3 font-semibold text-aegean hover:bg-papyrus focus-visible:outline-2 focus-visible:outline-aegean"
      >
        {showPassword ? 'Hide' : 'Show'}
      </button>
    </div>
  )
}