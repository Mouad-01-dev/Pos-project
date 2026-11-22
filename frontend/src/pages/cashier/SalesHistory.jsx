import { useCallback, useEffect, useState } from 'react'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Modal from '../../components/ui/Modal'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { cashierApi, getErrorMessage } from '../../services/api'
import { dateTime, money, todayInput } from '../../utils/format'

const emptyFilters = { from: '', to: '', status: '', search: '' }

export default function SalesHistory() {
  const { t } = useI18n()
  const [filters, setFilters] = useState(emptyFilters)
  const [result, setResult] = useState({ data: [], current_page: 1, last_page: 1, total: 0 })
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [target, setTarget] = useState(null)
  const [requestType, setRequestType] = useState('cancel')
  const [reason, setReason] = useState('')
  const [sending, setSending] = useState(false)
  const [notice, setNotice] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    cashierApi
      .sales({ ...filters, page })
      .then(({ data }) => setResult(data))
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [filters, page])

  useEffect(() => {
    load()
  }, [load])

  const updateFilter = (name, value) => {
    setFilters((current) => ({ ...current, [name]: value }))
    setPage(1)
  }

  const sendRequest = async () => {
    if (!target || reason.trim().length < 5) return
    setSending(true)
    setError('')
    try {
      await cashierApi.requestChange(target.id, { type: requestType, reason: reason.trim() })
      setTarget(null)
      setReason('')
      setNotice(t('sales.requestSent'))
      setTimeout(() => setNotice(''), 3000)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSending(false)
    }
  }

  const columns = [
    { key: 'invoice_number', label: t('sales.invoice'), render: (row) => <span className="font-semibold">{row.invoice_number}</span> },
    { key: 'created_at', label: t('common.date'), render: (row) => dateTime(row.completed_at || row.created_at) },
    { key: 'customer', label: t('pos.customer'), render: (row) => row.customer?.name || t('pos.walkIn') },
    { key: 'items', label: t('pos.qty'), render: (row) => row.items?.length || 0 },
    { key: 'total', label: t('common.total'), render: (row) => <span className="font-bold">{money(row.total)}</span> },
    { key: 'status', label: t('common.status'), render: (row) => <span className="rounded-lg bg-primary-50 px-2 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">{t(`sales.${row.status}`)}</span> },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <div className="flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => cashierApi.downloadReceipt(row.id, `receipt-${row.invoice_number}.pdf`)}
            className="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300"
          >
            {t('sales.viewReceipt')}
          </button>
          {row.status === 'completed' && (
            <button
              type="button"
              onClick={() => { setTarget(row); setReason('') }}
              className="text-xs font-semibold text-muted hover:text-primary"
            >
              {t('sales.requestChange')}
            </button>
          )}
        </div>
      ),
    },
  ]

  return (
    <div className="space-y-4">
      <Card className="p-4 fade-in">
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <Input label={t('common.search')} value={filters.search} onChange={(e) => updateFilter('search', e.target.value)} placeholder={t('sales.invoice')} />
          <Input label={t('sales.filterFrom')} type="date" max={todayInput()} value={filters.from} onChange={(e) => updateFilter('from', e.target.value)} />
          <Input label={t('sales.filterTo')} type="date" max={todayInput()} value={filters.to} onChange={(e) => updateFilter('to', e.target.value)} />
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="status-filter">{t('sales.status')}</label>
            <select
              id="status-filter"
              className="input-field"
              value={filters.status}
              onChange={(e) => updateFilter('status', e.target.value)}
            >
              <option value="">{t('common.all')}</option>
              {['completed', 'cancelled', 'refunded'].map((status) => (
                <option key={status} value={status}>{t(`sales.${status}`)}</option>
              ))}
            </select>
          </div>
        </div>
      </Card>

      {error && <div role="alert" className="rounded-xl border border-primary-200 bg-primary-50 p-3 text-sm text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200">{error}</div>}
      {notice && <div role="status" className="surface-muted rounded-xl border border-line p-3 text-sm text-ink">{notice}</div>}

      <Card className="p-4">
        <Table
          columns={columns}
          rows={result.data}
          rowKey={(row) => row.id}
          emptyText={loading ? t('common.loading') : t('common.noData')}
        />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{result.total} {t('nav.sales').toLowerCase()}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>{t('common.back')}</Button>
            <span className="px-2 py-2">{page} / {result.last_page || 1}</span>
            <Button size="sm" variant="secondary" disabled={page >= result.last_page} onClick={() => setPage((p) => p + 1)}>{t('common.confirm')}</Button>
          </div>
        </div>
      </Card>

      <Modal
        open={Boolean(target)}
        onClose={() => setTarget(null)}
        title={t('sales.requestTitle')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setTarget(null)}>{t('common.cancel')}</Button>
            <Button onClick={sendRequest} loading={sending} disabled={reason.trim().length < 5}>{t('common.confirm')}</Button>
          </>
        }
      >
        <div className="space-y-4">
          <p className="text-sm text-muted">{target?.invoice_number}</p>
          <div className="grid grid-cols-2 gap-2">
            {['cancel', 'refund'].map((type) => (
              <button
                key={type}
                type="button"
                onClick={() => setRequestType(type)}
                className={`rounded-xl border px-4 py-3 text-sm font-semibold transition ${
                  requestType === type
                    ? 'border-primary bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300'
                    : 'border-line text-muted hover:border-primary'
                }`}
              >
                {t(`sales.${type}`)}
              </button>
            ))}
          </div>
          <label className="block text-xs font-semibold text-muted" htmlFor="request-reason">{t('sales.reason')}</label>
          <textarea
            id="request-reason"
            className="input-field min-h-24"
            value={reason}
            onChange={(event) => setReason(event.target.value)}
            placeholder={t('sales.reason')}
          />
        </div>
      </Modal>
    </div>
  )
}
