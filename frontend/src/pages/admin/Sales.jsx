import { useCallback, useEffect, useState } from 'react'
import FormModal from '../../components/admin/FormModal'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Modal from '../../components/ui/Modal'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'
import { dateInput, dateTime, money, todayInput } from '../../utils/format'

const emptyPage = { data: [], current_page: 1, last_page: 1, total: 0 }
const monthAgo = () => dateInput(new Date(Date.now() - 29 * 86400000))

export default function Sales() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [tab, setTab] = useState('sales')

  const [result, setResult] = useState(emptyPage)
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [cashierId, setCashierId] = useState('')
  const [from, setFrom] = useState(monthAgo)
  const [to, setTo] = useState(todayInput)
  const [cashiers, setCashiers] = useState([])

  const [detail, setDetail] = useState(null)
  const [detailBusy, setDetailBusy] = useState(false)
  const [action, setAction] = useState(null)
  const [reason, setReason] = useState('')
  const [actionBusy, setActionBusy] = useState(false)

  const [requests, setRequests] = useState(emptyPage)
  const [requestsPage, setRequestsPage] = useState(1)
  const [reviewTarget, setReviewTarget] = useState(null)
  const [reviewForm, setReviewForm] = useState({ status: 'approved', review_note: '' })
  const [reviewBusy, setReviewBusy] = useState(false)

  const loadSales = useCallback(() => {
    adminApi
      .sales({ page, search, status: statusFilter, cashier_id: cashierId, from, to })
      .then(({ data }) => setResult(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [page, search, statusFilter, cashierId, from, to, error])

  const loadRequests = useCallback(() => {
    adminApi
      .requests({ page: requestsPage })
      .then(({ data }) => setRequests(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [requestsPage, error])

  useEffect(() => {
    loadSales()
  }, [loadSales])

  useEffect(() => {
    loadRequests()
  }, [loadRequests])

  useEffect(() => {
    adminApi.users({ role: 'caissier' })
      .then(({ data }) => setCashiers(data.data || []))
      .catch(() => setCashiers([]))
  }, [])

  const resetPage = (setter, value) => {
    setter(value)
    setPage(1)
  }

  const openDetail = async (sale) => {
    setDetailBusy(true)
    try {
      const { data } = await adminApi.sale(sale.id)
      setDetail(data.data)
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setDetailBusy(false)
    }
  }

  const openAction = (sale, type) => {
    setAction({ sale, type })
    setReason('')
  }

  const submitAction = async (event) => {
    event.preventDefault()
    setActionBusy(true)
    try {
      if (action.type === 'cancel') await adminApi.cancelSale(action.sale.id, { reason })
      else await adminApi.refundSale(action.sale.id, { reason })
      success(action.type === 'cancel' ? t('admin.saleCancelled') : t('admin.saleRefunded'))
      setAction(null)
      setDetail(null)
      loadSales()
      loadRequests()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setActionBusy(false)
    }
  }

  const submitReview = async (event) => {
    event.preventDefault()
    setReviewBusy(true)
    try {
      await adminApi.reviewRequest(reviewTarget.id, reviewForm)
      success(reviewForm.status === 'approved' ? t('admin.requestApproved') : t('admin.requestRejected'))
      setReviewTarget(null)
      loadRequests()
      loadSales()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setReviewBusy(false)
    }
  }

  const saleColumns = [
    { key: 'invoice_number', label: t('sales.invoice'), render: (row) => <span className="font-semibold">{row.invoice_number}</span> },
    { key: 'created_at', label: t('admin.movementDate'), render: (row) => <span className="whitespace-nowrap text-muted">{dateTime(row.created_at)}</span> },
    { key: 'user', label: t('sales.cashier'), render: (row) => row.user?.name || '—' },
    { key: 'customer', label: t('admin.customer'), render: (row) => row.customer?.name || '—' },
    { key: 'items', label: t('admin.itemsCount'), render: (row) => row.items?.length ?? 0 },
    { key: 'total', label: t('admin.total'), render: (row) => <span className="font-semibold">{money(row.total)}</span> },
    { key: 'status', label: t('common.status'), render: (row) => <StatusBadge value={row.status} /> },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <div className="flex flex-wrap gap-2">
          <Button size="sm" variant="secondary" loading={detailBusy && detail?.id === row.id} onClick={() => openDetail(row)}>{t('common.details')}</Button>
          <Button size="sm" variant="ghost" onClick={() => adminApi.downloadSaleReceipt(row.id, `receipt-${row.invoice_number}.pdf`)}>{t('sales.viewReceipt')}</Button>
          {row.status === 'completed' && (
            <>
              <Button size="sm" variant="ghost" onClick={() => openAction(row, 'cancel')}>{t('sales.cancel')}</Button>
              <Button size="sm" variant="ghost" onClick={() => openAction(row, 'refund')}>{t('sales.refund')}</Button>
            </>
          )}
        </div>
      ),
    },
  ]

  const requestColumns = [
    { key: 'invoice', label: t('sales.invoice'), render: (row) => <span className="font-semibold">{row.sale?.invoice_number || `#${row.sale_id}`}</span> },
    { key: 'type', label: t('sales.requestType'), render: (row) => <StatusBadge value={row.type} /> },
    { key: 'requester', label: t('admin.user'), render: (row) => row.requester?.name || '—' },
    { key: 'reason', label: t('admin.reason'), render: (row) => <span className="text-muted">{row.reason}</span> },
    { key: 'total', label: t('admin.total'), render: (row) => money(row.sale?.total || 0) },
    { key: 'status', label: t('common.status'), render: (row) => <StatusBadge value={row.status} /> },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <Button
          size="sm"
          disabled={row.status !== 'pending'}
          onClick={() => {
            setReviewTarget(row)
            setReviewForm({ status: 'approved', review_note: '' })
          }}
        >
          {t('admin.reviewRequest')}
        </Button>
      ),
    },
  ]

  const detailItemColumns = [
    { key: 'product_name', label: t('admin.product'), render: (row) => <span className="font-semibold">{row.product_name}</span> },
    { key: 'quantity', label: t('admin.quantity'), render: (row) => row.quantity },
    { key: 'unit_price', label: t('admin.price'), render: (row) => money(row.unit_price) },
    { key: 'line_total', label: t('admin.lineTotal'), render: (row) => money(row.line_total) },
  ]

  return (
    <div className="space-y-4">
      <StatusMessage status={status} />

      <Card className="p-4 fade-in">
        <div className="mb-4 flex gap-2 border-b border-line">
          {[
            ['sales', t('nav.sales')],
            ['requests', `${t('admin.requests')}${requests.data.some((row) => row.status === 'pending') ? ' •' : ''}`],
          ].map(([value, label]) => (
            <button
              key={value}
              type="button"
              onClick={() => setTab(value)}
              className={`-mb-px border-b-2 px-3 py-2 text-sm font-semibold transition ${
                tab === value
                  ? 'border-primary text-primary dark:text-primary-300'
                  : 'border-transparent text-muted hover:text-ink'
              }`}
            >
              {label}
            </button>
          ))}
        </div>

        {tab === 'sales' ? (
          <div className="flex flex-wrap items-end gap-3">
            <div className="w-full max-w-xs">
              <Input label={t('admin.search')} value={search} onChange={(event) => resetPage(setSearch, event.target.value)} />
            </div>
            <div>
              <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="sale-status">{t('common.status')}</label>
              <select id="sale-status" className="input-field" value={statusFilter} onChange={(event) => resetPage(setStatusFilter, event.target.value)}>
                <option value="">{t('common.all')}</option>
                {['completed', 'cancelled', 'refunded'].map((value) => (
                  <option key={value} value={value}>{t(`admin.status.${value}`)}</option>
                ))}
              </select>
            </div>
            <div>
              <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="sale-cashier">{t('sales.cashier')}</label>
              <select id="sale-cashier" className="input-field" value={cashierId} onChange={(event) => resetPage(setCashierId, event.target.value)}>
                <option value="">{t('common.all')}</option>
                {cashiers.map((cashier) => <option key={cashier.id} value={cashier.id}>{cashier.name}</option>)}
              </select>
            </div>
            <Input label={t('sales.filterFrom')} type="date" value={from} onChange={(event) => resetPage(setFrom, event.target.value)} />
            <Input label={t('sales.filterTo')} type="date" value={to} onChange={(event) => resetPage(setTo, event.target.value)} />
          </div>
        ) : (
          <p className="text-xs text-muted">{t('admin.requestsHint')}</p>
        )}
      </Card>

      <Card className="p-4">
        <Table
          columns={tab === 'sales' ? saleColumns : requestColumns}
          rows={tab === 'sales' ? result.data : requests.data}
          rowKey={(row) => row.id}
          emptyText={t('common.noData')}
        />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{(tab === 'sales' ? result.total : requests.total)}</span>
          <div className="flex gap-2">
            <Button
              size="sm"
              variant="secondary"
              disabled={(tab === 'sales' ? page : requestsPage) <= 1}
              onClick={() => (tab === 'sales' ? setPage((value) => value - 1) : setRequestsPage((value) => value - 1))}
            >
              {t('common.back')}
            </Button>
            <Button
              size="sm"
              variant="secondary"
              disabled={(tab === 'sales' ? page : requestsPage) >= (tab === 'sales' ? result.last_page : requests.last_page)}
              onClick={() => (tab === 'sales' ? setPage((value) => value + 1) : setRequestsPage((value) => value + 1))}
            >
              {t('common.next')}
            </Button>
          </div>
        </div>
      </Card>

      <Modal
        open={Boolean(detail)}
        onClose={() => setDetail(null)}
        title={`${t('common.details')} · ${detail?.invoice_number || ''}`}
        size="lg"
        footer={<Button variant="secondary" onClick={() => setDetail(null)}>{t('common.cancel')}</Button>}
      >
        {detail && (
          <div className="space-y-4">
            <div className="grid gap-2 rounded-xl border border-line surface-muted p-3 text-xs sm:grid-cols-3">
              <p><span className="text-muted">{t('admin.movementDate')}:</span> {dateTime(detail.created_at)}</p>
              <p><span className="text-muted">{t('sales.cashier')}:</span> {detail.user?.name || '—'}</p>
              <p><span className="text-muted">{t('common.status')}:</span> <StatusBadge value={detail.status} /></p>
              <p><span className="text-muted">{t('admin.customer')}:</span> {detail.customer?.name || '—'}</p>
              <p><span className="text-muted">{t('sales.method')}:</span> {detail.payments?.[0]?.method || '—'}</p>
              <p><span className="text-muted">{t('sales.invoice')}:</span> {detail.invoice_number}</p>
            </div>

            <Table columns={detailItemColumns} rows={detail.items || []} rowKey={(row) => row.id} emptyText={t('common.noData')} />

            <div className="space-y-1 rounded-xl border border-line p-3 text-sm">
              <div className="flex justify-between"><span className="text-muted">{t('admin.subtotal')}</span><span>{money(detail.subtotal)}</span></div>
              <div className="flex justify-between"><span className="text-muted">{t('admin.discount')} ({detail.discount_percent}%)</span><span>-{money(detail.discount_amount)}</span></div>
              <div className="flex justify-between"><span className="text-muted">{t('admin.tax')} ({detail.tax_rate}%)</span><span>{money(detail.tax_amount)}</span></div>
              <div className="flex justify-between border-t border-line pt-2 font-bold"><span>{t('admin.total')}</span><span>{money(detail.total)}</span></div>
            </div>

            {detail.notes && <p className="text-xs text-muted">{detail.notes}</p>}
          </div>
        )}
      </Modal>

      <FormModal
        open={Boolean(action)}
        onClose={() => setAction(null)}
        title={action?.type === 'cancel' ? t('admin.cancelSale') : t('admin.refundSale')}
        onSubmit={submitAction}
        saving={actionBusy}
      >
        <p className="text-sm text-muted">{action?.sale?.invoice_number} · {money(action?.sale?.total || 0)}</p>
        <div>
          <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="action-reason">{t('admin.reason')}</label>
          <textarea
            id="action-reason"
            className="input-field min-h-24"
            required
            minLength={5}
            maxLength={500}
            value={reason}
            onChange={(event) => setReason(event.target.value)}
          />
        </div>
      </FormModal>

      <FormModal
        open={Boolean(reviewTarget)}
        onClose={() => setReviewTarget(null)}
        title={t('admin.reviewRequest')}
        onSubmit={submitReview}
        saving={reviewBusy}
      >
        <p className="text-sm text-muted">
          {reviewTarget?.sale?.invoice_number} · {t('sales.requestType')}: {reviewTarget?.type} · {reviewTarget?.reason}
        </p>
        <div>
          <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="review-status">{t('common.status')}</label>
          <select id="review-status" className="input-field" value={reviewForm.status} onChange={(event) => setReviewForm({ ...reviewForm, status: event.target.value })}>
            <option value="approved">{t('admin.approve')}</option>
            <option value="rejected">{t('admin.reject')}</option>
          </select>
        </div>
        <div>
          <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="review-note">{t('admin.reviewNote')}</label>
          <textarea
            id="review-note"
            className="input-field min-h-20"
            value={reviewForm.review_note}
            onChange={(event) => setReviewForm({ ...reviewForm, review_note: event.target.value })}
          />
        </div>
      </FormModal>
    </div>
  )
}
