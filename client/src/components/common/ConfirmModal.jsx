import { useEffect, useRef } from 'react'
import Button from './Button'

export default function ConfirmModal({ open, title, message, onConfirm, onCancel }) {
    const dialogRef = useRef(null)

    useEffect(() => {
        const dialog = dialogRef.current
        if (open && !dialog.open) dialog.showModal()
        if (!open && dialog.open) dialog.close()
    }, [open])

    return (
    <dialog
        ref={dialogRef}
        aria-label={title}
        onCancel={(event) => {
            event.preventDefault()
            onCancel()
        }}
        className="m-auto w-11/12 max-w-md rounded-xl bg-papyrus p-6 text-ink shadow-xl backdrop:bg-black/50"
    >
        <h2 className="font-heading text-xl font-bold">{title}</h2>
        <p className="my-4 text-slatebody">{message}</p>
        <div className="flex flex-wrap justify-end gap-3">
            <Button variant="secondary" onClick={onCancel}>Cancel</Button>
            <Button onClick={onConfirm}>Confirm</Button>
        </div>
    </dialog>
)
}