export default function PageContainer({ children, className = '' }) {
    return (
        <main className={`w-full max-w-7xl mx-auto p-4 sm:p-6 ${className}`}>
            {children}
        </main>
    )
}