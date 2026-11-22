import { useCallback, useEffect, useState } from 'react'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import FormModal from '../../components/admin/FormModal'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'

const empty = { name: '', contact_name: '', email: '', phone: '', address: '', tax_id: '', is_active: true }

export default function Suppliers() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [rows, setRows] = useState([])
  const [search, setSearch] = useState('')
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [saving, setSaving] = useState(false)
  const [target, setTarget] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = useCallback(() => {
    adminApi
      .suppliers({ search })
      .then(({ data }) => setRows(data.data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [search, error])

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
      contact_name: row.contact_name || '',
      email: row.email || '',
      phone: row.phone || '',
      address: row.address || '',
      tax_id: row.tax_id || '',
      is_active: row.is_active,
    })
    setEditing(row)
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      const payload = { ...form, tax_id: form.tax_id || null }
      if (editing === 'new') {
        await adminApi.createSupplier(payload)
      } else {
        await adminApi.updateSupplier(editing.id, payload)
      }
      success(t('admin.supplierSaved'))
      setEditing(null)
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const remove = async () => {
    setDeleting(true)
    try {
      await adminApi.deleteSupplier(target.id)
      setTarget(null)
      success(t('admin.supplierDeleted'))
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const columns = [
    { key: 'name', label: t('admin.supplierName'), render: (row) => <span className="font-semibold">{row.name}</span> },
    { key: 'contact_name', label: t('admin.contactName'), render: (row) => row.contact_name || '—' },
    { key: 'phone', label: t('admin.phone'), render: (row) => row.phone || '—' },
    { key: 'email', label: t('admin.email'), render: (row) => row.email || '—' },
    { key: 'tax_id', label: t('admin.slug'), render: (row) => row.tax_id || '—' },
    { key: 'orders', label: t('admin.newOrder'), render: (row) => row.purchase_orders_count ?? 0 },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <div className="flex gap-2">
          <Button size="sm" variant="secondary" onClick={() => openEdit(row)}>{t('common.edit')}</Button>
          <Button size="sm" variant="ghost" onClick={() => setTarget(row)}>{t('common.delete')}</Button>
        </div>
      ),
    },
  ]

  return (
    <div className="space-y-4">
      <StatusMessage status={status} />
      <Card className="p-4 fade-in">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div className="w-full max-w-sm">
            <Input label={t('admin.search')} value={search} onChange={(event) => setSearch(event.target.value)} />
          </div>
          <Button onClick={openNew}>+ {t('admin.newSupplier')}</Button>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={rows} rowKey={(row) => row.id} emptyText={t('common.noData')} />
      </Card>

      <FormModal
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing === 'new' ? t('admin.newSupplier') : t('admin.editSupplier')}
        onSubmit={submit}
        saving={saving}
        size="lg"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Input label={t('admin.supplierName')} required value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
          <Input label={t('admin.contactName')} value={form.contact_name} onChange={(event) => setForm({ ...form, contact_name: event.target.value })} />
          <Input label={t('admin.email')} type="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
          <Input label={t('admin.phone')} value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} />
          <Input label={t('admin.slug')} value={form.tax_id} onChange={(event) => setForm({ ...form, tax_id: event.target.value })} />
          <label className="flex items-center gap-2 text-sm text-ink">
            <input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />
            {t('admin.isActive')}
          </label>
          <div className="sm:col-span-2">
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="supplier-address">{t('admin.address')}</label>
            <textarea id="supplier-address" className="input-field min-h-20" value={form.address} onChange={(event) => setForm({ ...form, address: event.target.value })} />
          </div>
        </div>
      </FormModal>

      <ConfirmDialog
        open={Boolean(target)}
        title={t('common.delete')}
        message={t('admin.confirmDelete', { name: target?.name })}
        onClose={() => setTarget(null)}
        onConfirm={remove}
        busy={deleting}
        confirmLabel={t('common.delete')}
      />
    </div>
  )
}
