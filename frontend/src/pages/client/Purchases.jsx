import { useCallback, useEffect, useState } from 'react'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { clientApi, getErrorMessage } from '../../services/api'
import { dateInput, dateTime, money, todayInput } from '../../utils/format'

const emptyPage = { data: [], current_page: 1, last_page: 1, total: 0 }

export default function Purchases() {
  const { t } = useI18n()
  const { status, error } = useStatus()

  const [result, setResult] = useState(emptyPage)
  const [page, setPage] = useState(1)
  const [from, setFrom] = useState(() => dateInput(new Date(Date.now() - 89 * 86400000)))
  const [to, setTo] = useState(todayInput)
  const [statusFilter, setStatusFilter] = useState('')

  const load = useCallback(() => {
    clientApi
      .purchases({ page, from, to, status: statusFilter })
      .then(({ data }) => setResult(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [page, from, to, statusFilter, error])

  useEffect(() => {
    load()
  }, [load])

  const change = (setter, value) => {
    setter(value)
    setPage(1)
  }

  const columns = [
    {
      key: 'invoice_number',
      label: t('sales.invoice'),
      render: (row) => (
        <div>
          <p className="font-semibold">{row.invoice_number}</p>
          <p className="mt-0.5 text-xs text-muted">
            {row.items?.map((item) => `${item.name} × ${item.quantity}`).join(', ') || '—'}
          </p>
        </div>
      ),
    },
    { key: 'created_at', label: t('common.date'), render: (row) => <span className="whitespace-nowrap text-muted">{dateTime(row.created_at)}</span> },
    { key: 'payment_method', label: t('sales.method'), render: (row) => <StatusBadge value={row.payment_method || '—'} /> },
    { key: 'items_count', label: t('admin.itemsCount'), render: (row) => row.items_count },
    { key: 'total', label: t('common.total'), render: (row) => <span className="font-semibold">{money(row.total)}</span> },
    { key: 'status', label: t('common.status'), render: (row) => <StatusBadge value={row.status} /> },
    {
      key: 'receipt',
      label: t('common.actions'),
      render: (row) => (
        <Button size="sm" variant="secondary" onClick={() => clientApi.downloadReceipt(row.id, `receipt-${row.invoice_number}.pdf`)}>
          {t('sales.viewReceipt')}
        </Button>
      ),
    },
  ]

  return (
    <div className="space-y-4">
      <StatusMessage status={status} />

      <Card className="p-4 fade-in">
        <div className="flex flex-wrap items-end gap-3">
          <Input label={t('sales.filterFrom')} type="date" value={from} onChange={(event) => change(setFrom, event.target.value)} />
          <Input label={t('sales.filterTo')} type="date" value={to} onChange={(event) => change(setTo, event.target.value)} />
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="client-purchase-status">{t('common.status')}</label>
            <select
              id="client-purchase-status"
              className="input-field"
              value={statusFilter}
              onChange={(event) => change(setStatusFilter, event.target.value)}
            >
              <option value="">{t('common.all')}</option>
              {['completed', 'cancelled', 'refunded'].map((value) => (
                <option key={value} value={value}>{t(`admin.status.${value}`)}</option>
              ))}
            </select>
          </div>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={result.data} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{t('client.recordsCount', { count: result.total })}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>{t('common.back')}</Button>
            <span className="px-2 py-2">{page} / {result.last_page}</span>
            <Button size="sm" variant="secondary" disabled={page >= result.last_page} onClick={() => setPage((value) => value + 1)}>{t('common.next')}</Button>
          </div>
        </div>
      </Card>
    </div>
  )
}
