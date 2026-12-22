
export default function LoadingIndicator({ message = 'Loading...' } = {}) {
    return (
        <p role="status" className="p-6 text-center text-slatebody">
            {message}
        </p>
    )
}