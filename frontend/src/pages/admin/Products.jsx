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
import { dateTimeInput, money } from '../../utils/format'

const apiUrl = (import.meta.env.VITE_API_URL || 'http://localhost:8000').replace(/\/$/, '')

const empty = {
  name: '', category_id: '', barcode: '', description: '', price: '', cost: '0',
  compare_at_price: '', promotion_starts_at: '', promotion_ends_at: '',
  stock_quantity: '0', low_stock_threshold: '5', track_stock: true, is_active: true,
}

export default function Products() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [result, setResult] = useState({ data: [], current_page: 1, last_page: 1, total: 0 })
  const [categories, setCategories] = useState([])
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [categoryId, setCategoryId] = useState('')
  const [lowStock, setLowStock] = useState(false)
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [imageFile, setImageFile] = useState(null)
  const [saving, setSaving] = useState(false)
  const [target, setTarget] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = useCallback(() => {
    adminApi
      .products({ search, category_id: categoryId, low_stock: lowStock ? 1 : '', page })
      .then(({ data }) => setResult(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [search, categoryId, lowStock, page, error])

  useEffect(() => {
    load()
  }, [load])

  useEffect(() => {
    adminApi.categories().then(({ data }) => setCategories(data.data)).catch(() => setCategories([]))
  }, [])

  const openNew = () => {
    setForm({ ...empty, category_id: categories[0]?.id || '' })
    setImageFile(null)
    setEditing('new')
  }

  const openEdit = (row) => {
    setForm({
      name: row.name,
      category_id: row.category_id || '',
      barcode: row.barcode || '',
      description: row.description || '',
      price: row.price,
      cost: row.cost,
      compare_at_price: row.compare_at_price || '',
      promotion_starts_at: dateTimeInput(row.promotion_starts_at),
      promotion_ends_at: dateTimeInput(row.promotion_ends_at),
      stock_quantity: row.stock_quantity,
      low_stock_threshold: row.low_stock_threshold,
      track_stock: row.track_stock,
      is_active: row.is_active,
    })
    setImageFile(null)
    setEditing(row)
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      const payload = {
        ...form,
        category_id: form.category_id || null,
        barcode: form.barcode || null,
        compare_at_price: form.compare_at_price || null,
        promotion_starts_at: form.promotion_starts_at || null,
        promotion_ends_at: form.promotion_ends_at || null,
        price: Number(form.price),
        cost: Number(form.cost || 0),
        stock_quantity: Number(form.stock_quantity || 0),
        low_stock_threshold: Number(form.low_stock_threshold || 0),
      }
      const response = editing === 'new'
        ? await adminApi.createProduct(payload)
        : await adminApi.updateProduct(editing.id, payload)

      if (imageFile) {
        await adminApi.uploadProductImage(response.data.id, imageFile)
        success(t('admin.imageUploaded'))
      } else {
        success(t('admin.productSaved'))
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
      await adminApi.deleteProduct(target.id)
      setTarget(null)
      success(t('admin.productDeleted'))
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const updateFilter = (name, value) => {
    if (name === 'page') setPage(value)
    else {
      if (name === 'search') setSearch(value)
      if (name === 'category_id') setCategoryId(value)
      if (name === 'low_stock') setLowStock(value)
      setPage(1)
    }
  }

  const columns = [
    {
      key: 'image',
      label: t('admin.image'),
      render: (row) => row.image_path ? (
        <img src={`${apiUrl}/storage/${row.image_path}`} alt={row.name} className="h-10 w-10 rounded-lg border border-line object-cover" />
      ) : <span className="text-muted">—</span>,
    },
    { key: 'name', label: t('admin.name'), render: (row) => <div><p className="font-semibold">{row.name}</p><p className="text-xs text-muted">{row.barcode || '—'}</p></div> },
    { key: 'category', label: t('admin.category'), render: (row) => row.category?.name || '—' },
    { key: 'price', label: t('admin.price'), render: (row) => <span className="font-semibold">{money(row.effective_price ?? row.price)}</span> },
    { key: 'stock', label: t('admin.stockQuantity'), render: (row) => <span className={row.track_stock && row.stock_quantity <= row.low_stock_threshold ? 'font-bold text-primary-700 dark:text-primary-300' : ''}>{row.track_stock ? row.stock_quantity : '∞'}</span> },
    { key: 'is_active', label: t('admin.isActive'), render: (row) => (row.is_active ? t('admin.yes') : t('admin.no')) },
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
        <div className="flex flex-wrap items-end gap-3">
          <div className="w-full max-w-xs">
            <Input label={t('admin.search')} value={search} onChange={(event) => updateFilter('search', event.target.value)} />
          </div>
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="product-category">{t('admin.category')}</label>
            <select id="product-category" className="input-field" value={categoryId} onChange={(event) => updateFilter('category_id', event.target.value)}>
              <option value="">{t('common.all')}</option>
              {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
            </select>
          </div>
          <label className="flex items-center gap-2 pb-3 text-sm text-ink">
            <input type="checkbox" checked={lowStock} onChange={(event) => updateFilter('low_stock', event.target.checked)} />
            {t('admin.onlyLowStock')}
          </label>
          <Button className="ms-auto" onClick={openNew}>+ {t('admin.newProduct')}</Button>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={result.data} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{result.total} {t('pos.products').toLowerCase()}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => updateFilter('page', page - 1)}>{t('common.back')}</Button>
            <span className="px-2 py-2">{page} / {result.last_page || 1}</span>
            <Button size="sm" variant="secondary" disabled={page >= result.last_page} onClick={() => updateFilter('page', page + 1)}>{t('common.next')}</Button>
          </div>
        </div>
      </Card>

      <FormModal
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing === 'new' ? t('admin.newProduct') : t('admin.editProduct')}
        onSubmit={submit}
        saving={saving}
        size="lg"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Input label={t('admin.name')} required value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="product-category-form">{t('admin.category')}</label>
            <select id="product-category-form" className="input-field" value={form.category_id} onChange={(event) => setForm({ ...form, category_id: event.target.value })}>
              <option value="">—</option>
              {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
            </select>
          </div>
          <Input label={t('admin.barcode')} value={form.barcode} onChange={(event) => setForm({ ...form, barcode: event.target.value })} />
          <Input label={t('admin.price')} type="number" min="0" step="0.01" required value={form.price} onChange={(event) => setForm({ ...form, price: event.target.value })} />
          <Input label={t('admin.cost')} type="number" min="0" step="0.01" value={form.cost} onChange={(event) => setForm({ ...form, cost: event.target.value })} />
          <Input label={t('admin.compareAt')} type="number" min="0" step="0.01" value={form.compare_at_price} onChange={(event) => setForm({ ...form, compare_at_price: event.target.value })} />
          <Input label={t('admin.promotionStart')} type="datetime-local" value={form.promotion_starts_at} onChange={(event) => setForm({ ...form, promotion_starts_at: event.target.value })} />
          <Input label={t('admin.promotionEnd')} type="datetime-local" value={form.promotion_ends_at} onChange={(event) => setForm({ ...form, promotion_ends_at: event.target.value })} />
          <Input label={t('admin.stockQuantity')} type="number" min="0" value={form.stock_quantity} onChange={(event) => setForm({ ...form, stock_quantity: event.target.value })} />
          <Input label={t('admin.lowStockThreshold')} type="number" min="0" value={form.low_stock_threshold} onChange={(event) => setForm({ ...form, low_stock_threshold: event.target.value })} />
          <Input label={t('admin.image')} type="file" accept="image/*" onChange={(event) => setImageFile(event.target.files?.[0] || null)} />
          <div className="flex items-center gap-5">
            <label className="flex items-center gap-2 text-sm text-ink">
              <input type="checkbox" checked={form.track_stock} onChange={(event) => setForm({ ...form, track_stock: event.target.checked })} />
              {t('admin.trackStock')}
            </label>
            <label className="flex items-center gap-2 text-sm text-ink">
              <input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />
              {t('admin.isActive')}
            </label>
          </div>
          <div className="sm:col-span-2">
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="product-description">{t('admin.description')}</label>
            <textarea id="product-description" className="input-field min-h-20" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} />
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
