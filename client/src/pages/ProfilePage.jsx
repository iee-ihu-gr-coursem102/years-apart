import { useNavigate } from 'react-router'
import Input from '../components/common/Input.jsx'
import { startTransition, useState } from 'react'
import Button from '../components/common/Button.jsx'
import FieldError from '../components/common/FieldError.jsx'
import ConfirmModal from '../components/common/ConfirmModal'

export default function ProfilePage({ user, onSaveNickname, onChangePassword, onDeleteAccount, onAccountDeleted, onToast }) {
    const navigate = useNavigate()
    const [nickname, setNickname] = useState(user.nickname)
    const [isSavingNickname, setIsSavingNickname] = useState(false)
    const [nicknameError, setNicknameError] = useState('')
    const [passwordForm, setPasswordForm] = useState({
        current_password: '',
        password: '',
        password_confirmation: '',
    })
    const [isSavingPassword, setIsSavingPassword] = useState(false)
    const [passwordErrors, setPasswordErrors] = useState({})
    const [deleteOpen, setDeleteOpen] = useState(false)
    const [deletePassword, setDeletePassword] = useState('')
    const [isDeleting, setIsDeleting] = useState(false)
    const [deleteError, setDeleteError] = useState('')

    async function handleNicknameSubmit(event) {
        event.preventDefault()
        if (isSavingNickname || !nickname.trim() || nickname.trim() === user.nickname) return
        if (nickname.trim().length < 2 || nickname.trim().length > 100) {
            setNicknameError('Nickname must be between 2 and 100 characters.')
            return
        }
        setIsSavingNickname(true)
        setNicknameError('')
        try {
            await onSaveNickname(nickname.trim())
            setNickname(nickname.trim())
            onToast('Nickname updated.')
        } catch (error) {
            setNicknameError(error.errors?.nickname?.[0] || error.message)
        } finally {
            setIsSavingNickname(false)
        }
    }

    function handlePasswordChange(event) {
        const { name, value } = event.target
        setPasswordForm(prev => ({ ...prev, [name]: value }))
    }

    async function handlePasswordSubmit(event) {
        event.preventDefault()
        if (isSavingPassword || !passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation) return
        setPasswordErrors({})
        if (passwordForm.password.length < 8 || passwordForm.password.length > 255) {
            setPasswordErrors({ password: ['Password must be between 8 and 255 characters.'] })
            return
        }
        if (passwordForm.password !== passwordForm.password_confirmation) {
            setPasswordErrors({
                password_confirmation: ['Passwords do not match.'],
            })
            return
        }
        setIsSavingPassword(true)
        try {
            await onChangePassword(passwordForm)
            setPasswordForm({
                current_password: '',
                password: '',
                password_confirmation: '',
            })
            onToast('Password updated.')
        } catch (error) {
            if (Object.keys(error.errors ?? {}).length > 0) {
                setPasswordErrors(error.errors)
            } else {
                onToast(error.message || 'Password update failed.')
            }
        } finally {
            setIsSavingPassword(false)
        }
    }

    function closeDeleteModal() {
        if (isDeleting) return
        setDeleteOpen(false)
        setDeletePassword('')
        setDeleteError('')
    }

    async function handleDeleteAccount() {
        if (isDeleting || (user.has_password && !deletePassword)) return
        setIsDeleting(true)
        setDeleteError('')
        try {
            const body = user.has_password ? { current_password: deletePassword } : {}
            await onDeleteAccount(body)
            setDeleteOpen(false)
            setDeletePassword('')
            onToast('Account deleted.')
            startTransition(() => {
                onAccountDeleted()
                navigate('/', { replace: true })
            })
        } catch (error) {
            setDeleteError(error.errors?.current_password?.[0] || error.message)
        } finally {
            setIsDeleting(false)
        }
    }

    return (
        <section className="max-w-2xl mx-auto">
            <h1 className="font-heading text-3xl font-bold">
                My Profile
            </h1>
            <div className="mt-6 space-y-4">
                <label htmlFor="email">Email</label>
                <Input id="email" value={user.email} readOnly />
                <p>Sign-in method: {user.has_password ? 'Email / Password' : 'GitHub'}</p>
            </div>
            <form onSubmit={handleNicknameSubmit} className="mt-6 space-y-3 rounded-2xl border-2 border-ink bg-white p-4 sm:p-6 shadow-sm" noValidate>
                <label htmlFor="nickname">Nickname</label>
                <Input
                    id="nickname"
                    value={nickname}
                    invalid={Boolean(nicknameError)}
                    aria-describedby={nicknameError ? 'nickname-error' : undefined}
                    disabled={isSavingNickname}
                    onChange={(e) => {
                        setNickname(e.target.value)
                        setNicknameError('')
                    }}
                />
                <FieldError id="nickname-error" message={nicknameError} />
                <Button type="submit" disabled={!nickname.trim() || nickname === user.nickname || isSavingNickname}>
                    {isSavingNickname ? 'Saving...' : 'Save nickname'}
                </Button>
            </form>
            {user.has_password && (
                <form className="mt-6 space-y-3 rounded-2xl border-2 border-ink bg-white p-4 sm:p-6 shadow-sm" onSubmit={handlePasswordSubmit}>
                    <h2 className="font-heading text-xl font-bold">Change Password</h2>
                    <label htmlFor="current_password">Current password</label>
                    <Input
                        id="current_password"
                        name="current_password"
                        type="password"
                        autoComplete="current-password"
                        value={passwordForm.current_password}
                        onChange={handlePasswordChange}
                        invalid={Boolean(passwordErrors.current_password?.[0])}
                        aria-describedby="current-password-error"
                    />
                    <FieldError
                        id="current-password-error"
                        message={passwordErrors.current_password?.[0]}
                    />
                    <label htmlFor="password">New password</label>
                    <Input
                        id="password"
                        name="password"
                        type="password"
                        autoComplete="new-password"
                        value={passwordForm.password}
                        onChange={handlePasswordChange}
                        invalid={Boolean(passwordErrors.password?.[0])}
                        aria-describedby="new-password-error"
                    />
                    <FieldError
                        id="new-password-error"
                        message={passwordErrors.password?.[0]}
                    />
                    <label htmlFor="password_confirmation">Confirm password</label>
                    <Input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        value={passwordForm.password_confirmation}
                        onChange={handlePasswordChange}
                        invalid={Boolean(passwordErrors.password_confirmation?.[0])}
                        aria-describedby="password-confirmation-error"
                    />
                    <FieldError
                        id="password-confirmation-error"
                        message={passwordErrors.password_confirmation?.[0]}
                    />
                    <Button
                        type="submit"
                        disabled={isSavingPassword || !passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation}
                    >
                        {isSavingPassword ? 'Saving...' : 'Change password'}
                    </Button>
                </form>
            )}
            <div className="mt-6 space-y-3 rounded-2xl border-2 border-wrong bg-white p-4 sm:p-6 shadow-sm">
                <h2 className="font-heading text-xl font-bold">Delete Account</h2>
                <Button variant="danger" onClick={() => setDeleteOpen(true)}>
                    Delete account
                </Button>
            </div>
            <ConfirmModal
                open={deleteOpen}
                title="Delete your account?"
                message="Your account, game history and statistics will be permanently deleted."
                onCancel={closeDeleteModal}
                onConfirm={handleDeleteAccount}
                busy={isDeleting}
                confirmDisabled={user.has_password && !deletePassword}
                confirmVariant="danger"
                confirmLabel="Delete account"
            >
                {user.has_password && (
                    <div className="mb-4 space-y-2">
                        <label htmlFor="delete-password">Current password</label>
                        <Input
                            id="delete-password"
                            type="password"
                            autoComplete="current-password"
                            value={deletePassword}
                            onChange={event => setDeletePassword(event.target.value)}
                            disabled={isDeleting}
                            invalid={Boolean(deleteError)}
                            aria-describedby="delete-error"
                        />
                    </div>
                )}
                <FieldError id="delete-error" message={deleteError} />
            </ConfirmModal>
        </section>
    )
}