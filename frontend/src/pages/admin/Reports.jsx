import { useCallback, useEffect, useState } from 'react'
import SalesChart from '../../components/charts/SalesChart'
import TopProducts from '../../components/charts/TopProducts'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'
import { dateInput, money, todayInput } from '../../utils/format'

const monthAgo = () => dateInput(new Date(Date.now() - 29 * 86400000))

export default function Reports() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [period, setPeriod] = useState('daily')
  const [from, setFrom] = useState(monthAgo)
  const [to, setTo] = useState(todayInput)
  const [revenue, setRevenue] = useState(null)
  const [top, setTop] = useState([])
  const [cashiers, setCashiers] = useState([])
  const [loading, setLoading] = useState(true)
  const [exporting, setExporting] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    const params = { period, from, to }
    Promise.all([
      adminApi.revenueReport(params),
      adminApi.topProductsReport({ from, to }),
      adminApi.cashiersReport({ from, to }),
    ])
      .then(([revenueResponse, topResponse, cashiersResponse]) => {
        setRevenue(revenueResponse.data)
        setTop(topResponse.data.data || [])
        setCashiers(cashiersResponse.data.data || [])
      })
      .catch((requestError) => error(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [period, from, to, error])

  useEffect(() => {
    load()
  }, [load])

  const exportFile = async (format) => {
    setExporting(format)
    try {
      await adminApi.exportReport(
        { format, from, to },
        `sellio-sales-${from}-to-${to}.${format}`,
      )
      success(t('admin.exportReady'))
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setExporting('')
    }
  }

  const cashierColumns = [
    { key: 'name', label: t('sales.cashier'), render: (row) => <span className="font-semibold">{row.user?.name || `#${row.user_id}`}</span> },
    { key: 'sales_count', label: t('admin.todaySales'), render: (row) => Number(row.sales_count) },
    { key: 'revenue', label: t('admin.todayRevenue'), render: (row) => <span className="font-semibold">{money(row.revenue)}</span> },
    { key: 'average_basket', label: t('admin.averageBasket'), render: (row) => money(row.average_basket) },
  ]

  return (
    <div className="space-y-5">
      <StatusMessage status={status} />

      <Card className="p-4 fade-in">
        <div className="flex flex-wrap items-end gap-3">
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="report-period">{t('admin.period')}</label>
            <select id="report-period" className="input-field" value={period} onChange={(event) => setPeriod(event.target.value)}>
              <option value="daily">{t('admin.daily')}</option>
              <option value="weekly">{t('admin.weekly')}</option>
              <option value="monthly">{t('admin.monthly')}</option>
            </select>
          </div>
          <Input label={t('sales.filterFrom')} type="date" value={from} onChange={(event) => setFrom(event.target.value)} />
          <Input label={t('sales.filterTo')} type="date" value={to} onChange={(event) => setTo(event.target.value)} />
          <div className="ms-auto flex flex-wrap gap-2">
            <Button size="sm" variant="secondary" loading={exporting === 'csv'} onClick={() => exportFile('csv')}>{t('admin.exportCsv')}</Button>
            <Button size="sm" variant="secondary" loading={exporting === 'xlsx'} onClick={() => exportFile('xlsx')}>{t('admin.exportXlsx')}</Button>
            <Button size="sm" loading={exporting === 'pdf'} onClick={() => exportFile('pdf')}>{t('admin.exportPdf')}</Button>
          </div>
        </div>
      </Card>

      {loading ? (
        <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
      ) : (
        <>
          <div className="grid gap-4 sm:grid-cols-3">
            <Card className="p-4">
              <p className="text-xs font-semibold uppercase tracking-wide text-muted">{t('admin.reportTotal')}</p>
              <p className="mt-2 text-2xl font-black text-ink">{money(revenue?.total || 0)}</p>
            </Card>
            <Card className="p-4">
              <p className="text-xs font-semibold uppercase tracking-wide text-muted">{t('admin.reportSalesCount')}</p>
              <p className="mt-2 text-2xl font-black text-ink">{revenue?.sales_count ?? 0}</p>
            </Card>
            <Card className="p-4">
              <p className="text-xs font-semibold uppercase tracking-wide text-muted">{t('admin.periodLabel')}</p>
              <p className="mt-2 text-lg font-bold text-ink">{revenue?.from || from} → {revenue?.to || to}</p>
            </Card>
          </div>

          <Card className="p-5">
            <h2 className="mb-4 text-sm font-bold text-ink">{t('admin.revenueTrend')}</h2>
            <SalesChart data={revenue?.series || []} height={320} />
          </Card>

          <div className="grid gap-4 lg:grid-cols-2">
            <Card className="p-5">
              <h2 className="mb-4 text-sm font-bold text-ink">{t('admin.topProducts')}</h2>
              <TopProducts data={top} height={280} />
            </Card>
            <Card className="p-5">
              <h2 className="mb-4 text-sm font-bold text-ink">{t('admin.cashierPerformance')}</h2>
              <Table columns={cashierColumns} rows={cashiers} rowKey={(row) => row.user_id} emptyText={t('common.noData')} />
            </Card>
          </div>
        </>
      )}
    </div>
  )
}
