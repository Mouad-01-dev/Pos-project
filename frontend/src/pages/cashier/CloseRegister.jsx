import { useCallback, useEffect, useState } from 'react'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useI18n } from '../../context/I18nContext'
import { cashierApi, getErrorMessage } from '../../services/api'
import { dateTime, money } from '../../utils/format'

export default function CloseRegister() {
  const { t } = useI18n()

  const [current, setCurrent] = useState(null)
  const [shifts, setShifts] = useState([])
  const [openingCash, setOpeningCash] = useState('0')
  const [closingCash, setClosingCash] = useState('')
  const [difference, setDifference] = useState(null)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    Promise.all([cashierApi.currentShift(), cashierApi.shifts()])
      .then(([currentResponse, shiftsResponse]) => {
        setCurrent(currentResponse.data.data)
        setShifts(shiftsResponse.data.data)
        if (currentResponse.data.data) {
          setClosingCash(Number(currentResponse.data.data.opening_cash + currentResponse.data.data.total_cash).toFixed(2))
        }
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [])

  useEffect(() => {
    load()
  }, [load])

  const open = async () => {
    setBusy(true)
    setError('')
    try {
      await cashierApi.openShift({ opening_cash: Number(openingCash) })
      setNotice(t('shift.openedSuccess'))
      setTimeout(() => setNotice(''), 3000)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const close = async () => {
    setBusy(true)
    setError('')
    try {
      const { data } = await cashierApi.closeShift({ closing_cash: Number(closingCash) })
      setDifference(data.difference)
      setNotice(t('shift.closedSuccess'))
      setTimeout(() => setNotice(''), 3000)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const stats = [
    { label: t('shift.openingCash'), value: money(current?.opening_cash) },
    { label: t('shift.totalCash'), value: money(current?.total_cash) },
    { label: t('shift.totalCard'), value: money(current?.total_card) },
    { label: t('shift.salesCount'), value: current?.sales_count ?? 0 },
    { label: t('shift.expectedCash'), value: money(current?.expected_cash) },
  ]

  const columns = [
    { key: 'shift_number', label: t('sales.invoice'), render: (row) => <span className="font-semibold">{row.shift_number}</span> },
    { key: 'opened_at', label: t('shift.openedAt'), render: (row) => dateTime(row.opened_at) },
    { key: 'closed_at', label: t('shift.closedAt'), render: (row) => dateTime(row.closed_at) },
    { key: 'total_cash', label: t('shift.totalCash'), render: (row) => money(row.total_cash) },
    { key: 'total_card', label: t('shift.totalCard'), render: (row) => money(row.total_card) },
    { key: 'status', label: t('common.status'), render: (row) => <span className="rounded-lg bg-primary-50 px-2 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">{row.status}</span> },
  ]

  return (
    <div className="space-y-4">
      {error && <div role="alert" className="rounded-xl border border-primary-200 bg-primary-50 p-3 text-sm text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200">{error}</div>}
      {notice && <div role="status" className="surface-muted rounded-xl border border-line p-3 text-sm text-ink">{notice}</div>}

      {loading ? (
        <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
      ) : current ? (
        <Card className="p-6 fade-in">
          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h1 className="text-xl font-bold text-ink">{current.shift_number}</h1>
              <p className="text-xs text-muted">{t('shift.openedAt')} {dateTime(current.opened_at)}</p>
            </div>
            <span className="rounded-lg bg-primary-50 px-3 py-1.5 text-xs font-bold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
              {t('shift.open')}
            </span>
          </div>

          <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            {stats.map((stat) => (
              <div key={stat.label} className="surface-muted rounded-xl border border-line p-4">
                <p className="text-xs text-muted">{stat.label}</p>
                <p className="mt-1 text-lg font-bold text-ink">{stat.value}</p>
              </div>
            ))}
          </div>

          <div className="mt-6 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
            <Input
              label={t('shift.closingCash')}
              type="number"
              min="0"
              step="0.01"
              value={closingCash}
              onChange={(event) => setClosingCash(event.target.value)}
            />
            <Button onClick={close} loading={busy}>{t('shift.close')}</Button>
          </div>

          {difference !== null && (
            <p className="mt-3 text-sm font-semibold text-primary-700 dark:text-primary-300">
              {t('shift.difference')}: {money(difference)}
            </p>
          )}
        </Card>
      ) : (
        <Card className="mx-auto max-w-lg p-6 fade-in">
          <h1 className="text-xl font-bold text-ink">{t('shift.open')}</h1>
          <p className="mt-1 text-sm text-muted">{t('shift.noShift')}</p>
          <div className="mt-5 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
            <Input
              label={t('shift.openingCash')}
              type="number"
              min="0"
              step="0.01"
              value={openingCash}
              onChange={(event) => setOpeningCash(event.target.value)}
            />
            <Button onClick={open} loading={busy}>{t('shift.open')}</Button>
          </div>
        </Card>
      )}

      <Card className="p-4">
        <h2 className="mb-4 text-base font-bold text-ink">{t('shift.history')}</h2>
        <Table columns={columns} rows={shifts} rowKey={(row) => row.id} emptyText={t('common.noData')} />
      </Card>
    </div>
  )
}
