import { useCallback, useEffect, useState } from 'react'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import FormModal from '../../components/admin/FormModal'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'
import { dateTime } from '../../utils/format'

const empty = { name: '', email: '', password: '', password_confirmation: '', phone: '', role: 'caissier', max_discount_percent: 0, is_active: true }

export default function Users() {
  const { t } = useI18n()
  const { user: currentUser } = useAuth()
  const { status, success, error } = useStatus()

  const [rows, setRows] = useState([])
  const [search, setSearch] = useState('')
  const [roleFilter, setRoleFilter] = useState('')
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [saving, setSaving] = useState(false)
  const [target, setTarget] = useState(null)
  const [action, setAction] = useState('delete')
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => {
    adminApi
      .users({ search, role: roleFilter })
      .then(({ data }) => setRows(data.data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [search, roleFilter, error])

  useEffect(() => {
    load()
  }, [load])

  const openNew = () => {
    setForm(empty)
    setEditing('new')
  }

  const openEdit = (row) => {
    setForm({
      name: row.name,
      email: row.email,
      password: '',
      password_confirmation: '',
      phone: row.phone || '',
      role: row.role,
      max_discount_percent: row.max_discount_percent,
      is_active: row.is_active,
    })
    setEditing(row)
  }

  const submit = async (event) => {
    event.preventDefault()
    if (form.password !== form.password_confirmation) {
      error(t('auth.passwordMismatch'))
      return
    }
    setSaving(true)
    try {
      const payload = {
        name: form.name,
        email: form.email,
        phone: form.phone || null,
        role: form.role,
        max_discount_percent: Number(form.max_discount_percent || 0),
        is_active: form.is_active,
      }
      if (form.password) {
        payload.password = form.password
        payload.password_confirmation = form.password_confirmation
      }
      if (editing === 'new') {
        if (!payload.password) {
          error(t('admin.password'))
          return
        }
        await adminApi.createUser(payload)
      } else {
        await adminApi.updateUser(editing.id, payload)
      }
      success(t('admin.userSaved'))
      setEditing(null)
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const confirmAction = async () => {
    if (!target) return
    setBusy(true)
    try {
      if (action === 'delete') {
        await adminApi.deleteUser(target.id)
        success(t('admin.deleted'))
      } else if (action === 'deactivate') {
        await adminApi.deactivateUser(target.id)
        success(t('admin.userDeactivated'))
      } else {
        await adminApi.activateUser(target.id)
        success(t('admin.userActivated'))
      }
      setTarget(null)
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const ask = (row, nextAction) => {
    if (nextAction === 'deactivate' && row.id === currentUser?.id) {
      error(t('admin.cannotDeactivateSelf'))
      return
    }
    setAction(nextAction)
    setTarget(row)
  }

  const columns = [
    { key: 'name', label: t('admin.userName'), render: (row) => <span className="font-semibold">{row.name}</span> },
    { key: 'email', label: t('admin.email'), render: (row) => <span className="text-muted">{row.email}</span> },
    { key: 'role', label: t('admin.role'), render: (row) => <span className="rounded-lg bg-primary-50 px-2 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">{t(`role.${row.role}`)}</span> },
    { key: 'max_discount_percent', label: t('admin.maxDiscount'), render: (row) => `${row.max_discount_percent}%` },
    { key: 'is_active', label: t('admin.isActive'), render: (row) => (row.is_active ? t('admin.yes') : t('admin.no')) },
    { key: 'last_login_at', label: t('admin.movementDate'), render: (row) => dateTime(row.last_login_at) },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <div className="flex flex-wrap gap-2">
          <Button size="sm" variant="secondary" onClick={() => openEdit(row)}>{t('common.edit')}</Button>
          {row.is_active ? (
            <Button size="sm" variant="ghost" onClick={() => ask(row, 'deactivate')}>{t('admin.deactivate')}</Button>
          ) : (
            <Button size="sm" variant="ghost" onClick={() => ask(row, 'activate')}>{t('admin.activate')}</Button>
          )}
          <Button size="sm" variant="ghost" onClick={() => ask(row, 'delete')}>{t('common.delete')}</Button>
        </div>
      ),
    },
  ]

  return (
    <div className="space-y-4">
      <StatusMessage status={status} />
      <Card className="p-4 fade-in">
        <div className="flex flex-wrap items-end gap-3">
          <div className="w-full max-w-xs">
            <Input label={t('admin.search')} value={search} onChange={(event) => setSearch(event.target.value)} />
          </div>
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="role-filter">{t('admin.role')}</label>
            <select id="role-filter" className="input-field" value={roleFilter} onChange={(event) => setRoleFilter(event.target.value)}>
              <option value="">{t('common.all')}</option>
              {['admin', 'caissier', 'client'].map((role) => (
                <option key={role} value={role}>{t(`role.${role}`)}</option>
              ))}
            </select>
          </div>
          <Button className="ms-auto" onClick={openNew}>+ {t('admin.newUser')}</Button>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={rows} rowKey={(row) => row.id} emptyText={t('common.noData')} />
      </Card>

      <FormModal
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing === 'new' ? t('admin.newUser') : t('admin.editUser')}
        onSubmit={submit}
        saving={saving}
        size="lg"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Input label={t('admin.userName')} required value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
          <Input label={t('admin.email')} type="email" required value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
          <Input label={t('admin.phone')} value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} />
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="user-role">{t('admin.role')}</label>
            <select id="user-role" className="input-field" value={form.role} onChange={(event) => setForm({ ...form, role: event.target.value })}>
              {['admin', 'caissier', 'client'].map((role) => (
                <option key={role} value={role}>{t(`role.${role}`)}</option>
              ))}
            </select>
          </div>
          <Input label={t('admin.maxDiscount')} type="number" min="0" max="100" step="0.5" value={form.max_discount_percent} onChange={(event) => setForm({ ...form, max_discount_percent: event.target.value })} />
          <label className="flex items-center gap-2 text-sm text-ink">
            <input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />
            {t('admin.isActive')}
          </label>
          <Input label={t('admin.password')} type="password" autoComplete="new-password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} />
          <Input label={t('auth.confirmPassword')} type="password" autoComplete="new-password" value={form.password_confirmation} onChange={(event) => setForm({ ...form, password_confirmation: event.target.value })} />
        </div>
        <p className="text-xs text-muted">{t('admin.passwordHint')}</p>
      </FormModal>

      <ConfirmDialog
        open={Boolean(target)}
        title={t('common.confirm')}
        message={action === 'delete'
          ? t('admin.confirmDelete', { name: target?.name })
          : action === 'deactivate'
            ? t('admin.confirmDeactivate', { name: target?.name })
            : t('admin.confirmActivate', { name: target?.name })}
        onClose={() => setTarget(null)}
        onConfirm={confirmAction}
        busy={busy}
        confirmLabel={action === 'delete' ? t('common.delete') : action === 'deactivate' ? t('admin.deactivate') : t('admin.activate')}
      />
    </div>
  )
}
