import { useEffect, useRef } from 'react'
import Button from './Button'

export default function ConfirmModal({ open, title, message, onConfirm, onCancel, children, busy = false, confirmDisabled = false, confirmVariant = 'primary', confirmLabel = 'Confirm' }) {
    const dialogRef = useRef(null)

    useEffect(() => {
        const dialog = dialogRef.current
        if (open && !dialog.open) dialog.showModal()
        if (!open && dialog.open) dialog.close()
    }, [open])

    return (
    <dialog
        closedby={busy ? 'none' : 'closerequest'}
        ref={dialogRef}
        aria-label={title}
        onCancel={(event) => {
            event.preventDefault()
            if (!busy) onCancel()
        }}
        onClick={event => {
            if (busy || event.target !== event.currentTarget) return
            const rect = event.currentTarget.getBoundingClientRect()
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) {
                onCancel()
            }
        }}
        className="m-auto w-11/12 max-w-md rounded-xl bg-papyrus p-6 text-ink shadow-xl backdrop:bg-black/50"
    >
        <h2 className="font-heading text-xl font-bold">{title}</h2>
        <p className="my-4 text-slatebody">{message}</p>
        {children}
        <div className="flex flex-wrap justify-end gap-3">
            <Button variant="secondary" disabled={busy} onClick={onCancel}>
                Cancel
            </Button>
            <Button
                variant={confirmVariant}
                disabled={busy || confirmDisabled}
                onClick={onConfirm}
            >
                {busy ? 'Please wait...' : confirmLabel}
            </Button>
        </div>
    </dialog>
)
}