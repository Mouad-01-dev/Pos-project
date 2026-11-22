import { useCallback, useEffect, useState } from 'react'
import FormModal from '../../components/admin/FormModal'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'

export default function Customers() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [result, setResult] = useState({ data: [], current_page: 1, last_page: 1, total: 0 })
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [tier, setTier] = useState('')
  const [target, setTarget] = useState(null)
  const [points, setPoints] = useState('')
  const [saving, setSaving] = useState(false)

  const load = useCallback(() => {
    adminApi
      .customers({ search, tier, page })
      .then(({ data }) => setResult(data))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [search, tier, page, error])

  useEffect(() => {
    load()
  }, [load])

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      await adminApi.adjustLoyalty(target.id, { points: Number(points) })
      success(t('admin.pointsUpdated'))
      setTarget(null)
      setPoints('')
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const columns = [
    { key: 'name', label: t('admin.name'), render: (row) => <span className="font-semibold">{row.name}</span> },
    { key: 'email', label: t('admin.email'), render: (row) => row.email || '—' },
    { key: 'phone', label: t('admin.phone'), render: (row) => row.phone || '—' },
    { key: 'loyalty_tier', label: t('admin.tier'), render: (row) => <span className="rounded-lg bg-primary-50 px-2 py-1 text-xs font-semibold capitalize text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">{row.loyalty_tier}</span> },
    { key: 'loyalty_points', label: t('admin.loyaltyPoints'), render: (row) => <span className="font-bold">{row.loyalty_points}</span> },
    { key: 'sales_count', label: t('admin.purchaseCount'), render: (row) => row.sales_count ?? 0 },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <Button size="sm" variant="secondary" onClick={() => { setTarget(row); setPoints('') }}>
          {t('admin.adjustPoints')}
        </Button>
      ),
    },
  ]

  return (
    <div className="space-y-4">
      <StatusMessage status={status} />
      <Card className="p-4 fade-in">
        <div className="grid gap-3 sm:grid-cols-3">
          <Input label={t('admin.search')} value={search} onChange={(event) => { setSearch(event.target.value); setPage(1) }} />
          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="tier-filter">{t('admin.tier')}</label>
            <select id="tier-filter" className="input-field" value={tier} onChange={(event) => { setTier(event.target.value); setPage(1) }}>
              <option value="">{t('common.all')}</option>
              {['bronze', 'silver', 'gold'].map((option) => (
                <option key={option} value={option}>{option}</option>
              ))}
            </select>
          </div>
          <div className="flex items-end text-sm text-muted">
            {result.total} {t('nav.customers').toLowerCase()}
          </div>
        </div>
      </Card>

      <Card className="p-4">
        <Table columns={columns} rows={result.data} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        <div className="mt-4 flex items-center justify-between text-xs text-muted">
          <span>{page} / {result.last_page || 1}</span>
          <div className="flex gap-2">
            <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>{t('common.back')}</Button>
            <Button size="sm" variant="secondary" disabled={page >= result.last_page} onClick={() => setPage((value) => value + 1)}>{t('common.next')}</Button>
          </div>
        </div>
      </Card>

      <FormModal
        open={Boolean(target)}
        onClose={() => setTarget(null)}
        title={t('admin.adjustPoints')}
        onSubmit={submit}
        saving={saving}
      >
        <p className="text-sm text-muted">{target?.name} · {target?.loyalty_points} {t('admin.loyaltyPoints').toLowerCase()}</p>
        <Input
          label={t('admin.pointsAmount')}
          type="number"
          required
          value={points}
          onChange={(event) => setPoints(event.target.value)}
          placeholder="+10 or -5"
        />
      </FormModal>
    </div>
  )
}
