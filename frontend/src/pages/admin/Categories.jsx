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

const empty = { name: '', slug: '', description: '', is_active: true }

export default function Categories() {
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
      .categories({ search })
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
    setForm({ name: row.name, slug: row.slug, description: row.description || '', is_active: row.is_active })
    setEditing(row)
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      const payload = { name: form.name, slug: form.slug || null, description: form.description || null, is_active: form.is_active }
      if (editing === 'new') {
        await adminApi.createCategory(payload)
        success(t('admin.categorySaved'))
      } else {
        await adminApi.updateCategory(editing.id, payload)
        success(t('admin.categorySaved'))
      }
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
      await adminApi.deleteCategory(target.id)
      setTarget(null)
      success(t('admin.categoryDeleted'))
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const columns = [
    { key: 'name', label: t('admin.name'), render: (row) => <span className="font-semibold">{row.name}</span> },
    { key: 'slug', label: t('admin.slug'), render: (row) => <span className="text-muted">{row.slug}</span> },
    { key: 'products_count', label: t('pos.products'), render: (row) => row.products_count ?? 0 },
    { key: 'is_active', label: t('admin.isActive'), render: (row) => <span className="rounded-lg bg-primary-50 px-2 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">{row.is_active ? t('admin.yes') : t('admin.no')}</span> },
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
          <Button onClick={openNew}>+ {t('admin.newCategory')}</Button>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={rows} rowKey={(row) => row.id} emptyText={t('common.noData')} />
      </Card>

      <FormModal
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing === 'new' ? t('admin.newCategory') : t('admin.editCategory')}
        onSubmit={submit}
        saving={saving}
      >
        <Input label={t('admin.name')} required value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
        <Input label={t('admin.slug')} value={form.slug} onChange={(event) => setForm({ ...form, slug: event.target.value })} placeholder="auto" />
        <label className="block text-xs font-semibold text-muted" htmlFor="category-description">{t('admin.description')}</label>
        <textarea id="category-description" className="input-field min-h-20" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} />
        <label className="flex items-center gap-2 text-sm text-ink">
          <input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />
          {t('admin.isActive')}
        </label>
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
