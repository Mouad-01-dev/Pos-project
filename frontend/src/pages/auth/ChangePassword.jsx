import { useState } from 'react'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Icon from '../../components/ui/Icon'
import Input from '../../components/ui/Input'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { getErrorMessage } from '../../services/api'

const empty = { current_password: '', password: '', password_confirmation: '' }

export default function ChangePassword() {
  const { changePassword } = useAuth()
  const { t } = useI18n()
  const [form, setForm] = useState(empty)
  const [status, setStatus] = useState({ type: '', message: '' })
  const [saving, setSaving] = useState(false)

  const update = (event) => {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }))
    setStatus({ type: '', message: '' })
  }

  const submit = async (event) => {
    event.preventDefault()
    if (form.password !== form.password_confirmation) {
      setStatus({ type: 'error', message: t('auth.passwordMismatch') })
      return
    }

    setSaving(true)
    try {
      const { data } = await changePassword(form)
      setForm(empty)
      setStatus({ type: 'success', message: data.message || t('auth.passwordChanged') })
    } catch (error) {
      setStatus({ type: 'error', message: getErrorMessage(error) })
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="mx-auto max-w-xl">
      <Card className="p-7">
        <div className="mb-6 flex items-center gap-3">
          <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary dark:bg-primary-950/60">
            <Icon name="key" />
          </span>
          <div>
            <h1 className="text-xl font-bold text-ink">{t('auth.changePassword')}</h1>
            <p className="text-xs text-muted">{t('auth.profile')}</p>
          </div>
        </div>

        {status.message && (
          <div
            role="status"
            className="mb-5 rounded-xl border border-primary-200 bg-primary-50 px-4 py-3 text-sm font-medium text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200"
          >
            {status.message}
          </div>
        )}

        <form onSubmit={submit} className="space-y-5">
          <Input
            label={t('auth.currentPassword')}
            name="current_password"
            type="password"
            autoComplete="current-password"
            required
            value={form.current_password}
            onChange={update}
          />
          <Input
            label={t('auth.newPassword')}
            name="password"
            type="password"
            autoComplete="new-password"
            required
            value={form.password}
            onChange={update}
          />
          <Input
            label={t('auth.confirmPassword')}
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            required
            value={form.password_confirmation}
            onChange={update}
          />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="submit" loading={saving}>
              {t('common.save')}
            </Button>
          </div>
        </form>
      </Card>
    </div>
  )
}
