import { useCallback, useEffect, useState } from 'react'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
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
import { dateOnly, money, todayInput } from '../../utils/format'

const emptyOrder = () => ({
  supplier_id: '',
  status: 'draft',
  order_date: todayInput(),
  expected_date: '',
  notes: '',
  items: [],
})

export default function PurchaseOrders() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [result, setResult] = useState({ data: [], current_page: 1, last_page: 1, total: 0 })
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [supplierFilter, setSupplierFilter] = useState('')

  const [suppliers, setSuppliers] = useState([])
  const [products, setProducts] = useState([])

  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(emptyOrder())
  const [saving, setSaving] = useState(false)

  const [receiving, setReceiving] = useState(null)
  const [receiptLines, setReceiptLines] = useState([])
  const [receivingBusy, setReceivingBusy] = useState(false)

  const [target, setTarget] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = useCallback(() => {
    adminApi
      .purchaseOrders({ search, status: statusFilter, supplier_id: supplierFilter, page })
      .then(({ data }) => setResult(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [search, statusFilter, supplierFilter, page, error])

  useEffect(() => {
    load()
  }, [load])

  useEffect(() => {
    adminApi.suppliers().then(({ data }) => setSuppliers(data.data)).catch(() => setSuppliers([]))
    adminApi.products({ per_page: 100 }).then(({ data }) => setProducts(data.data || [])).catch(() => setProducts([]))
  }, [])

  const resetFilter = (name, value) => {
    if (name === 'page') setPage(value)
    else {
      if (name === 'search') setSearch(value)
      if (name === 'status') setStatusFilter(value)
      if (name === 'supplier_id') setSupplierFilter(value)
      setPage(1)
    }
  }

  const addItem = () => {
    const first = products[0]
    if (!first) {
      error(t('admin.noProducts'))
      return
    }
    setForm((current) => ({
      ...current,
      items: [...current.items, { product_id: first.id, quantity: 1, unit_cost: first.cost || 0 }],
    }))
  }

  const updateItem = (index, key, value) => {
    setForm((current) => ({
      ...current,
      items: current.items.map((item, position) => (position === index ? { ...item, [key]: value } : item)),
    }))
  }

  const removeItem = (index) => {
    setForm((current) => ({ ...current, items: current.items.filter((_, position) => position !== index) }))
  }

  const orderTotal = form.items.reduce(
    (sum, item) => sum + (Number(item.quantity) || 0) * (Number(item.unit_cost) || 0),
    0,
  )

  const openNew = () => {
    setForm({ ...emptyOrder(), supplier_id: suppliers[0]?.id || '' })
    setEditing('new')
  }

  const openEdit = (row) => {
    setForm({
      supplier_id: row.supplier_id,
      status: row.status,
      order_date: row.order_date || todayInput(),
      expected_date: row.expected_date || '',
      notes: row.notes || '',
      items: row.items.map((item) => ({
        product_id: item.product_id,
        quantity: item.quantity,
        unit_cost: item.unit_cost,
      })),
    })
    setEditing(row)
  }

  const submit = async (event) => {
    event.preventDefault()
    if (!form.items.length) {
      error(t('admin.noOrderItems'))
      return
    }
    setSaving(true)
    try {
      const payload = {
        supplier_id: Number(form.supplier_id),
        status: form.status,
        order_date: form.order_date,
        expected_date: form.expected_date || null,
        notes: form.notes || null,
        items: form.items.map((item) => ({
          product_id: Number(item.product_id),
          quantity: Number(item.quantity),
          unit_cost: Number(item.unit_cost),
        })),
      }
      if (editing === 'new') await adminApi.createPurchaseOrder(payload)
      else await adminApi.updatePurchaseOrder(editing.id, payload)
      success(t('admin.orderSaved'))
      setEditing(null)
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const openReceive = (order) => {
    setReceiving(order)
    setReceiptLines(order.items.map((item) => ({
      item_id: item.id,
      product_name: item.product?.name || `#${item.product_id}`,
      remaining: Number(item.quantity) - Number(item.received_quantity),
      received_quantity: Number(item.quantity) - Number(item.received_quantity),
    })))
  }

  const receiveAll = () => {
    setReceiptLines((lines) => lines.map((line) => ({ ...line, received_quantity: line.remaining })))
  }

  const submitReceipt = async (event) => {
    event.preventDefault()
    setReceivingBusy(true)
    try {
      await adminApi.receivePurchaseOrder(receiving.id, {
        items: receiptLines.map((line) => ({
          item_id: line.item_id,
          received_quantity: Math.max(0, Number(line.received_quantity) || 0),
        })),
      })
      success(t('admin.orderReceived'))
      setReceiving(null)
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setReceivingBusy(false)
    }
  }

  const removeOrder = async () => {
    setDeleting(true)
    try {
      await adminApi.deletePurchaseOrder(target.id)
      setTarget(null)
      success(t('admin.orderDeleted'))
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const canEdit = (row) => row.status === 'draft' || row.status === 'ordered'
  const canReceive = (row) => row.status === 'draft' || row.status === 'ordered'

  const columns = [
    { key: 'order_number', label: t('admin.orderNumber'), render: (row) => <span className="font-semibold">{row.order_number}</span> },
    { key: 'supplier', label: t('admin.supplier'), render: (row) => row.supplier?.name || '—' },
    { key: 'order_date', label: t('admin.orderDate'), render: (row) => dateOnly(row.order_date) },
    { key: 'expected_date', label: t('admin.expectedDate'), render: (row) => dateOnly(row.expected_date) },
    { key: 'status', label: t('common.status'), render: (row) => <StatusBadge value={row.status} /> },
    { key: 'items', label: t('admin.itemsCount'), render: (row) => row.items?.length ?? 0 },
    { key: 'total', label: t('admin.total'), render: (row) => <span className="font-semibold">{money(row.total)}</span> },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <div className="flex flex-wrap gap-2">
          <Button size="sm" variant="secondary" disabled={!canEdit(row)} onClick={() => openEdit(row)}>{t('common.edit')}</Button>
          {canReceive(row) && (
            <Button size="sm" onClick={() => openReceive(row)}>{t('admin.receiveOrder')}</Button>
          )}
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
            <Input label={t('admin.search')} value={search} onChange={(event) => resetFilter('search', event.target.value)} />
          </div>
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="order-status-filter">{t('common.status')}</label>
            <select id="order-status-filter" className="input-field" value={statusFilter} onChange={(event) => resetFilter('status', event.target.value)}>
              <option value="">{t('common.all')}</option>
              {['draft', 'ordered', 'received', 'cancelled'].map((value) => (
                <option key={value} value={value}>{t(`admin.status.${value}`)}</option>
              ))}
            </select>
          </div>
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="order-supplier-filter">{t('admin.supplier')}</label>
            <select id="order-supplier-filter" className="input-field" value={supplierFilter} onChange={(event) => resetFilter('supplier_id', event.target.value)}>
              <option value="">{t('common.all')}</option>
              {suppliers.map((supplier) => <option key={supplier.id} value={supplier.id}>{supplier.name}</option>)}
            </select>
          </div>
          <Button className="ms-auto" onClick={openNew}>+ {t('admin.newOrder')}</Button>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={result.data} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{result.total} {t('admin.newOrder').toLowerCase()}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => resetFilter('page', page - 1)}>{t('common.back')}</Button>
            <span className="px-2 py-2">{page} / {result.last_page || 1}</span>
            <Button size="sm" variant="secondary" disabled={page >= result.last_page} onClick={() => resetFilter('page', page + 1)}>{t('common.next')}</Button>
          </div>
        </div>
      </Card>

      <FormModal
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing === 'new' ? t('admin.newOrder') : t('admin.editOrder')}
        onSubmit={submit}
        saving={saving}
        size="lg"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="order-supplier">{t('admin.supplier')}</label>
            <select id="order-supplier" className="input-field" required value={form.supplier_id} onChange={(event) => setForm({ ...form, supplier_id: event.target.value })}>
              <option value="">{t('admin.selectSupplier')}</option>
              {suppliers.map((supplier) => <option key={supplier.id} value={supplier.id}>{supplier.name}</option>)}
            </select>
          </div>
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="order-status">{t('common.status')}</label>
            <select id="order-status" className="input-field" value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>
              <option value="draft">{t('admin.status.draft')}</option>
              <option value="ordered">{t('admin.status.ordered')}</option>
            </select>
          </div>
          <Input label={t('admin.orderDate')} type="date" required value={form.order_date} onChange={(event) => setForm({ ...form, order_date: event.target.value })} />
          <Input label={t('admin.expectedDate')} type="date" value={form.expected_date} onChange={(event) => setForm({ ...form, expected_date: event.target.value })} />
        </div>

        <div className="mt-5 border-t border-line pt-4">
          <div className="mb-3 flex items-center justify-between">
            <h3 className="text-sm font-bold text-ink">{t('admin.itemsCount')}</h3>
            <Button type="button" size="sm" variant="secondary" onClick={addItem}>+ {t('admin.addItem')}</Button>
          </div>

          {form.items.length === 0 ? (
            <p className="rounded-xl border border-line surface-muted p-4 text-center text-xs text-muted">{t('admin.noOrderItems')}</p>
          ) : (
            <div className="space-y-3">
              {form.items.map((item, index) => (
                <div key={index} className="grid items-end gap-2 rounded-xl border border-line p-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
                  <div>
                    <label className="mb-1 block text-xs font-semibold text-muted" htmlFor={`item-product-${index}`}>{t('admin.product')}</label>
                    <select
                      id={`item-product-${index}`}
                      className="input-field"
                      value={item.product_id}
                      onChange={(event) => {
                        const product = products.find((entry) => entry.id === Number(event.target.value))
                        setForm((current) => ({
                          ...current,
                          items: current.items.map((line, position) => (position === index
                            ? { ...line, product_id: Number(event.target.value), unit_cost: product?.cost || line.unit_cost }
                            : line)),
                        }))
                      }}
                    >
                      {products.map((product) => <option key={product.id} value={product.id}>{product.name}</option>)}
                    </select>
                  </div>
                  <Input label={t('admin.quantity')} type="number" min="1" value={item.quantity} onChange={(event) => updateItem(index, 'quantity', event.target.value)} />
                  <Input label={t('admin.unitCost')} type="number" min="0" step="0.01" value={item.unit_cost} onChange={(event) => updateItem(index, 'unit_cost', event.target.value)} />
                  <Button type="button" size="sm" variant="ghost" onClick={() => removeItem(index)}>{t('admin.remove')}</Button>
                  <p className="text-xs text-muted sm:col-span-4">
                    {t('admin.lineTotal')}: <span className="font-semibold text-ink">{money((Number(item.quantity) || 0) * (Number(item.unit_cost) || 0))}</span>
                  </p>
                </div>
              ))}
            </div>
          )}

          <div className="mt-4 flex justify-end text-sm font-bold text-ink">
            {t('admin.total')}: {money(orderTotal)}
          </div>
        </div>

        <div>
          <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="order-notes">{t('admin.notes')}</label>
          <textarea id="order-notes" className="input-field min-h-20" value={form.notes} onChange={(event) => setForm({ ...form, notes: event.target.value })} />
        </div>
      </FormModal>

      <FormModal
        open={Boolean(receiving)}
        onClose={() => setReceiving(null)}
        title={`${t('admin.receiveOrder')} · ${receiving?.order_number || ''}`}
        onSubmit={submitReceipt}
        saving={receivingBusy}
        size="lg"
      >
        <p className="text-xs text-muted">{t('admin.receiveAll')} — {receiving?.supplier?.name || ''}</p>
        <Button type="button" size="sm" variant="secondary" onClick={receiveAll}>{t('admin.receiveAll')}</Button>
        <div className="space-y-2">
          {receiptLines.map((line, index) => (
            <div key={line.item_id} className="flex flex-wrap items-end gap-3 rounded-xl border border-line p-3">
              <div className="min-w-[160px] flex-1">
                <p className="text-sm font-semibold">{line.product_name}</p>
                <p className="text-xs text-muted">{t('admin.remaining')}: {line.remaining}</p>
              </div>
              <div className="w-32">
                <Input
                  label={t('admin.receivedQuantity')}
                  type="number"
                  min="0"
                  max={line.remaining}
                  value={line.received_quantity}
                  onChange={(event) => setReceiptLines((lines) => lines.map((entry, position) => (
                    position === index ? { ...entry, received_quantity: event.target.value } : entry
                  )))}
                />
              </div>
            </div>
          ))}
        </div>
      </FormModal>

      <ConfirmDialog
        open={Boolean(target)}
        title={t('common.delete')}
        message={t('admin.confirmDelete', { name: target?.order_number })}
        onClose={() => setTarget(null)}
        onConfirm={removeOrder}
        busy={deleting}
        confirmLabel={t('common.delete')}
      />
    </div>
  )
}
