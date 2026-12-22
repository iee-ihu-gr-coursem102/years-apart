import { useEffect } from 'react'

export default function Toast({ message, onClose }) {
    useEffect(() => {
        if (!message) return
        const timer = setTimeout(onClose, 5000)
        return () => clearTimeout(timer)
    }, [message, onClose])

    if (!message) return null

    return (
        <div role="status" className="fixed bottom-4 left-4 right-4 sm:left-auto sm:max-w-sm z-50 rounded-lg bg-aegean text-white p-4 shadow-lg">
            {message}
        </div>
    )
}