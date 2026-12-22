export default function Button({ children, variant = 'primary', className = '', ...props }) {
    const base = 'min-h-12 px-6 rounded-lg font-medium transition-colors duration-200 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aegean disabled:opacity-50 disabled:cursor-not-allowed'
    const variants = {
        primary: 'bg-ochre text-ink hover:bg-ochre-hover',
        secondary: 'bg-aegean text-white hover:bg-aegean-hover',
        danger: 'bg-wrong text-white hover:brightness-90',
    }

    return (
        <button type="button" className={`${base} ${variants[variant]} ${className}`} {...props}>
            {children}
        </button>
    )
}