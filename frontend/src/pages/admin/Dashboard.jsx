import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts'
import SalesChart from '../../components/charts/SalesChart'
import TopProducts from '../../components/charts/TopProducts'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'
import { dateTime, money } from '../../utils/format'

const PIE_COLORS = ['#2563EB', '#0F172A', '#94A3B8', '#CBD5E1']

export default function Dashboard() {
  const { t } = useI18n()
  const { status, error } = useStatus()
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)

  const load = useCallback(() => {
    setLoading(true)
    adminApi
      .dashboard()
      .then((response) => setData(response.data))
      .catch((requestError) => error(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [error])

  useEffect(() => {
    load()
  }, [load])

  if (loading) {
    return <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
  }

  const kpis = data?.kpis || {}
  const paymentData = (data?.payments || []).map((item) => ({
    name: t(`admin.method.${item.method}`),
    value: Number(item.total),
    count: Number(item.count),
  }))

  const kpiCards = [
    {
      label: t('admin.todayRevenue'),
      value: money(kpis.today_revenue || 0),
      hint: kpis.revenue_change_percent === null || kpis.revenue_change_percent === undefined
        ? '—'
        : `${kpis.revenue_change_percent > 0 ? '+' : ''}${kpis.revenue_change_percent}% ${t('admin.vsYesterday')}`,
    },
    { label: t('admin.todaySales'), value: kpis.today_sales ?? 0 },
    { label: t('admin.averageBasket'), value: money(kpis.average_basket || 0) },
    { label: t('admin.lowStockCount'), value: kpis.low_stock_products ?? 0 },
    { label: t('admin.activeCashiers'), value: kpis.active_cashiers ?? 0 },
  ]

  const saleColumns = [
    { key: 'invoice_number', label: t('sales.invoice'), render: (row) => <span className="font-semibold">{row.invoice_number}</span> },
    { key: 'created_at', label: t('admin.movementDate'), render: (row) => <span className="text-muted">{dateTime(row.created_at)}</span> },
    { key: 'user', label: t('sales.cashier'), render: (row) => row.user?.name || '—' },
    { key: 'customer', label: t('admin.customer'), render: (row) => row.customer?.name || '—' },
    { key: 'total', label: t('admin.total'), render: (row) => <span className="font-semibold">{money(row.total)}</span> },
    { key: 'status', label: t('common.status'), render: (row) => <StatusBadge value={row.status} /> },
  ]

  const lowStockColumns = [
    { key: 'name', label: t('admin.product'), render: (row) => <span className="font-semibold">{row.name}</span> },
    { key: 'stock', label: t('admin.stockQuantity'), render: (row) => <span className="font-bold text-primary-700 dark:text-primary-300">{row.stock_quantity}</span> },
    { key: 'threshold', label: t('admin.lowStockThreshold'), render: (row) => row.low_stock_threshold },
  ]

  return (
    <div className="space-y-5">
      <StatusMessage status={status} />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        {kpiCards.map((card) => (
          <Card key={card.label} className="p-4 fade-in">
            <p className="text-xs font-semibold uppercase tracking-wide text-muted">{card.label}</p>
            <p className="mt-2 text-2xl font-black text-ink">{card.value}</p>
            {card.hint && <p className="mt-1 text-xs text-primary-700 dark:text-primary-300">{card.hint}</p>}
          </Card>
        ))}
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="p-5 lg:col-span-2">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-sm font-bold text-ink">{t('admin.revenueTrend')}</h2>
            <Link to="/admin/reports" className="text-xs font-semibold text-primary dark:text-primary-300">
              {t('admin.viewAll')} →
            </Link>
          </div>
          <SalesChart data={data?.revenue || []} />
        </Card>

        <Card className="p-5">
          <h2 className="mb-4 text-sm font-bold text-ink">{t('admin.paymentMethods')}</h2>
          {paymentData.length ? (
            <div className="flex items-center gap-4">
              <div className="h-40 w-40 shrink-0" dir="ltr">
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie
                      data={paymentData}
                      dataKey="value"
                      nameKey="name"
                      cx="50%"
                      cy="50%"
                      innerRadius={42}
                      outerRadius={66}
                      paddingAngle={2}
                      stroke="none"
                    >
                      {paymentData.map((entry, index) => (
                        <Cell key={entry.name} fill={PIE_COLORS[index % PIE_COLORS.length]} />
                      ))}
                    </Pie>
                    <Tooltip formatter={(value) => money(value)} />
                  </PieChart>
                </ResponsiveContainer>
              </div>
              <div className="min-w-0 flex-1 space-y-2">
                {paymentData.map((entry, index) => (
                  <div key={entry.name} className="flex items-center justify-between gap-2 text-xs">
                    <span className="flex items-center gap-2 text-muted">
                      <span
                        className="h-2.5 w-2.5 rounded-full"
                        style={{ backgroundColor: PIE_COLORS[index % PIE_COLORS.length] }}
                      />
                      {entry.name}
                    </span>
                    <span className="font-semibold text-ink">{money(entry.value)}</span>
                  </div>
                ))}
              </div>
            </div>
          ) : (
            <p className="py-12 text-center text-xs text-muted">{t('common.noData')}</p>
          )}
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="p-5">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-sm font-bold text-ink">{t('admin.recentSales')}</h2>
            <Link to="/admin/sales" className="text-xs font-semibold text-primary dark:text-primary-300">
              {t('admin.viewAll')} →
            </Link>
          </div>
          <Table columns={saleColumns} rows={data?.recent_sales || []} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        </Card>

        <div className="space-y-4">
          <Card className="p-5">
            <div className="mb-4 flex items-center justify-between">
              <h2 className="text-sm font-bold text-ink">{t('admin.topProducts')}</h2>
              <Link to="/admin/reports" className="text-xs font-semibold text-primary dark:text-primary-300">
                {t('admin.viewAll')} →
              </Link>
            </div>
            <TopProducts data={data?.top_products || []} height={200} />
          </Card>

          <Card className="p-5">
            <div className="mb-4 flex items-center justify-between">
              <h2 className="text-sm font-bold text-ink">{t('admin.lowStockAlert')}</h2>
              <Link to="/admin/stock" className="text-xs font-semibold text-primary dark:text-primary-300">
                {t('admin.viewAll')} →
              </Link>
            </div>
            <Table columns={lowStockColumns} rows={data?.low_stock || []} rowKey={(row) => row.id} emptyText={t('admin.noLowStock')} />
            <div className="mt-3 flex justify-end">
              <Link to="/admin/stock">
                <Button size="sm" variant="secondary">{t('admin.adjustStock')}</Button>
              </Link>
            </div>
          </Card>
        </div>
      </div>
    </div>
  )
}
