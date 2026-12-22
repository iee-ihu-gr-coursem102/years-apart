export default function Input({ invalid = false, className = '', ...props }) {
    return (
        <input
            aria-invalid={invalid}
            className={`w-full min-h-12 rounded-lg border px-4 py-2 bg-white text-ink focus-visible:outline-2 focus-visible:outline-aegean ${invalid ? 'border-wrong' : 'border-slatebody'} ${className}`}
            {...props}
        />
    )
}