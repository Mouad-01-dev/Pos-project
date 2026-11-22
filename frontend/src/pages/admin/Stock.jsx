import { useCallback, useEffect, useState } from 'react'
import FormModal from '../../components/admin/FormModal'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'
import { dateTime } from '../../utils/format'

const emptyForm = { product_id: '', type: 'adjustment', quantity: '', note: '' }

export default function Stock() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [result, setResult] = useState({ data: [], current_page: 1, last_page: 1, total: 0 })
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [lowStock, setLowStock] = useState(false)

  const [movements, setMovements] = useState({ data: [], current_page: 1, last_page: 1, total: 0 })
  const [movementsPage, setMovementsPage] = useState(1)

  const [target, setTarget] = useState(null)
  const [form, setForm] = useState(emptyForm)
  const [saving, setSaving] = useState(false)

  const load = useCallback(() => {
    adminApi
      .stock({ search, low_stock: lowStock ? 1 : '', page })
      .then(({ data }) => setResult(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [search, lowStock, page, error])

  const loadMovements = useCallback(() => {
    adminApi
      .stockMovements({ page: movementsPage })
      .then(({ data }) => setMovements(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [movementsPage, error])

  useEffect(() => {
    load()
  }, [load])

  useEffect(() => {
    loadMovements()
  }, [loadMovements])

  const openAdjust = (product) => {
    setTarget(product)
    setForm({ ...emptyForm, product_id: product.id })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      await adminApi.adjustStock({
        product_id: Number(form.product_id),
        type: form.type,
        quantity: Number(form.quantity),
        note: form.note || null,
      })
      success(t('admin.stockUpdated'))
      setTarget(null)
      load()
      loadMovements()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const preview = target
    ? (Number(target.stock_quantity) || 0) + (Number(form.quantity) || 0)
    : 0

  const stockColumns = [
    { key: 'name', label: t('admin.product'), render: (row) => <div><p className="font-semibold">{row.name}</p><p className="text-xs text-muted">{row.barcode || '—'}</p></div> },
    { key: 'category', label: t('admin.category'), render: (row) => row.category?.name || '—' },
    {
      key: 'stock_quantity',
      label: t('admin.stockQuantity'),
      render: (row) => (
        <span className={row.track_stock && row.stock_quantity <= row.low_stock_threshold
          ? 'font-bold text-primary-700 dark:text-primary-300'
          : 'font-semibold'}
        >
          {row.track_stock ? row.stock_quantity : '∞'}
        </span>
      ),
    },
    { key: 'low_stock_threshold', label: t('admin.lowStockThreshold'), render: (row) => row.low_stock_threshold },
    { key: 'track_stock', label: t('admin.trackStock'), render: (row) => (row.track_stock ? t('admin.yes') : t('admin.no')) },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <Button size="sm" variant="secondary" disabled={!row.track_stock} onClick={() => openAdjust(row)}>
          {t('admin.adjustStock')}
        </Button>
      ),
    },
  ]

  const movementColumns = [
    { key: 'created_at', label: t('admin.movementDate'), render: (row) => <span className="whitespace-nowrap text-muted">{dateTime(row.created_at)}</span> },
    { key: 'product', label: t('admin.product'), render: (row) => row.product?.name || '—' },
    { key: 'type', label: t('admin.movementType'), render: (row) => <StatusBadge value={row.type} /> },
    { key: 'quantity', label: t('admin.quantityChange'), render: (row) => <span className="font-bold">{row.quantity > 0 ? `+${row.quantity}` : row.quantity}</span> },
    { key: 'quantity_before', label: t('admin.before'), render: (row) => row.quantity_before },
    { key: 'quantity_after', label: t('admin.after'), render: (row) => <span className="font-semibold">{row.quantity_after}</span> },
    { key: 'user', label: t('admin.user'), render: (row) => row.user?.name || '—' },
    { key: 'note', label: t('admin.note'), render: (row) => row.note || '—' },
  ]

  return (
    <div className="space-y-4">
      <StatusMessage status={status} />

      <Card className="p-4 fade-in">
        <div className="flex flex-wrap items-end gap-3">
          <div className="w-full max-w-xs">
            <Input
              label={t('admin.search')}
              value={search}
              onChange={(event) => { setSearch(event.target.value); setPage(1) }}
            />
          </div>
          <label className="flex items-center gap-2 pb-3 text-sm text-ink">
            <input type="checkbox" checked={lowStock} onChange={(event) => { setLowStock(event.target.checked); setPage(1) }} />
            {t('admin.onlyLowStock')}
          </label>
          <div className="ms-auto text-xs text-muted">
            {result.total} {t('admin.product').toLowerCase()}
          </div>
        </div>
      </Card>

      <Card className="p-4">
        <h2 className="mb-4 text-sm font-bold text-ink">{t('admin.stockTitle')}</h2>
        <Table columns={stockColumns} rows={result.data} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{page} / {result.last_page || 1}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>{t('common.back')}</Button>
            <Button size="sm" variant="secondary" disabled={page >= result.last_page} onClick={() => setPage((value) => value + 1)}>{t('common.next')}</Button>
          </div>
        </div>
      </Card>

      <Card className="p-4">
        <h2 className="mb-4 text-sm font-bold text-ink">{t('admin.movements')}</h2>
        <Table columns={movementColumns} rows={movements.data} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{movementsPage} / {movements.last_page || 1}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={movementsPage <= 1} onClick={() => setMovementsPage((value) => value - 1)}>{t('common.back')}</Button>
            <Button size="sm" variant="secondary" disabled={movementsPage >= movements.last_page} onClick={() => setMovementsPage((value) => value + 1)}>{t('common.next')}</Button>
          </div>
        </div>
      </Card>

      <FormModal
        open={Boolean(target)}
        onClose={() => setTarget(null)}
        title={t('admin.adjustStock')}
        onSubmit={submit}
        saving={saving}
      >
        <div className="rounded-xl border border-line surface-muted p-3 text-sm">
          <p className="font-semibold">{target?.name}</p>
          <p className="text-xs text-muted">
            {t('admin.stockQuantity')}: {target?.stock_quantity} → <span className="font-bold text-primary-700 dark:text-primary-300">{preview}</span>
          </p>
        </div>
        <div>
          <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="movement-type">{t('admin.movementType')}</label>
          <select
            id="movement-type"
            className="input-field"
            value={form.type}
            onChange={(event) => setForm({ ...form, type: event.target.value })}
          >
            <option value="adjustment">{t('admin.status.adjustment')}</option>
            <option value="return">{t('admin.status.return')}</option>
            <option value="cancellation">{t('admin.status.cancellation')}</option>
          </select>
        </div>
        <Input
          label={t('admin.quantityChange')}
          type="number"
          required
          value={form.quantity}
          onChange={(event) => setForm({ ...form, quantity: event.target.value })}
          placeholder="+10 or -3"
        />
        <div>
          <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="stock-note">{t('admin.reason')}</label>
          <textarea
            id="stock-note"
            className="input-field min-h-20"
            value={form.note}
            onChange={(event) => setForm({ ...form, note: event.target.value })}
          />
        </div>
      </FormModal>
    </div>
  )
}
