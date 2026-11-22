import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import Table from '../../components/ui/Table'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { clientApi, getErrorMessage } from '../../services/api'
import { dateInput, dateTime, money, todayInput } from '../../utils/format'

export default function ClientDashboard() {
  const { t } = useI18n()
  const { user, refresh } = useAuth()
  const { status, success, error } = useStatus()

  const [data, setData] = useState(null)
  const [notifications, setNotifications] = useState([])
  const [profileForm, setProfileForm] = useState({ name: '', phone: '', address: '', date_of_birth: '' })
  const [savingProfile, setSavingProfile] = useState(false)
  const [loading, setLoading] = useState(true)

  const load = useCallback(() => {
    setLoading(true)
    Promise.all([clientApi.dashboard(), clientApi.profile(), clientApi.notifications()])
      .then(([dashboardResponse, profileResponse, notificationsResponse]) => {
        const dashboard = dashboardResponse.data
        const account = profileResponse.data.data
        setData(dashboard)
        setNotifications(notificationsResponse.data.data || [])
        setProfileForm({
          name: account.user?.name || '',
          phone: account.user?.phone || '',
          address: account.customer?.address || '',
          date_of_birth: dateInput(account.customer?.date_of_birth),
        })
      })
      .catch((requestError) => error(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [error])

  useEffect(() => {
    load()
  }, [load])

  const saveProfile = async (event) => {
    event.preventDefault()
    setSavingProfile(true)
    try {
      const { data: response } = await clientApi.updateProfile(profileForm)
      setData((current) => (current ? { ...current, user: response.data.user } : current))
      await refresh()
      success(t('client.profileSaved'))
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSavingProfile(false)
    }
  }

  const markRead = async (notification) => {
    try {
      await clientApi.markNotificationRead(notification.id)
      setNotifications((current) =>
        current.map((item) => (item.id === notification.id ? { ...item, is_read: true, read_at: new Date().toISOString() } : item)),
      )
      setData((current) =>
        current
          ? { ...current, unread_notifications: Math.max(0, (current.unread_notifications || 0) - (notification.is_read ? 0 : 1)) }
          : current,
      )
    } catch (requestError) {
      error(getErrorMessage(requestError))
    }
  }

  if (loading) {
    return <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
  }

  const loyalty = data?.loyalty || {}
  const kpis = [
    { label: t('client.pointsBalance'), value: loyalty.points ?? 0 },
    { label: t('client.currentTier'), value: <StatusBadge value={loyalty.tier || 'bronze'} /> },
    { label: t('client.purchases'), value: loyalty.purchases_count ?? 0 },
    { label: t('client.promotionsCount'), value: data?.promotion_count ?? 0 },
    { label: t('client.unread'), value: data?.unread_notifications ?? 0 },
  ]

  const purchaseColumns = [
    { key: 'invoice_number', label: t('sales.invoice'), render: (row) => <span className="font-semibold">{row.invoice_number}</span> },
    { key: 'created_at', label: t('common.date'), render: (row) => <span className="whitespace-nowrap text-muted">{dateTime(row.created_at)}</span> },
    { key: 'items_count', label: t('admin.itemsCount'), render: (row) => row.items_count },
    { key: 'total', label: t('common.total'), render: (row) => <span className="font-semibold">{money(row.total)}</span> },
    { key: 'status', label: t('common.status'), render: (row) => <StatusBadge value={row.status} /> },
    {
      key: 'receipt',
      label: t('common.actions'),
      render: (row) => (
        <Button
          size="sm"
          variant="secondary"
          onClick={() => clientApi.downloadReceipt(row.id, `receipt-${row.invoice_number}.pdf`)}
        >
          {t('sales.viewReceipt')}
        </Button>
      ),
    },
  ]

  return (
    <div className="space-y-5">
      <StatusMessage status={status} />

      <Card className="fade-in p-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="text-2xl font-black text-ink">{t('client.welcome', { name: data?.user?.name || user?.name || '' })}</h1>
            <p className="mt-1 text-sm text-muted">{t('client.subtitle')}</p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Link to="/client/purchases"><Button size="sm" variant="secondary">{t('nav.myPurchases')}</Button></Link>
            <Link to="/client/loyalty"><Button size="sm" variant="secondary">{t('nav.loyalty')}</Button></Link>
            <Link to="/client/promotions"><Button size="sm">{t('nav.promotions')}</Button></Link>
          </div>
        </div>
      </Card>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        {kpis.map((card) => (
          <Card key={card.label} className="p-4">
            <p className="text-xs font-semibold uppercase tracking-wide text-muted">{card.label}</p>
            <div className="mt-2 text-2xl font-black text-ink">{card.value}</div>
          </Card>
        ))}
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="p-5 lg:col-span-2">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-sm font-bold text-ink">{t('client.recentPurchases')}</h2>
            <Link to="/client/purchases" className="text-xs font-semibold text-primary dark:text-primary-300">{t('common.viewAll')} →</Link>
          </div>
          <Table columns={purchaseColumns} rows={data?.recent_purchases || []} rowKey={(row) => row.id} emptyText={t('common.noData')} />
        </Card>

        <Card className="p-5">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-sm font-bold text-ink">{t('client.notifications')}</h2>
            <span className="rounded-lg bg-primary-50 px-2 py-1 text-xs font-bold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
              {data?.unread_notifications ?? 0}
            </span>
          </div>
          {notifications.length ? (
            <div className="space-y-3">
              {notifications.slice(0, 5).map((notification) => (
                <div key={notification.id} className="rounded-xl border border-line p-3">
                  <div className="flex items-start justify-between gap-2">
                    <p className="text-xs font-bold text-ink">{notification.title}</p>
                    {!notification.is_read && <span className="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary" />}
                  </div>
                  <p className="mt-1 text-xs leading-relaxed text-muted">{notification.body}</p>
                  {!notification.is_read && (
                    <button
                      type="button"
                      onClick={() => markRead(notification)}
                      className="mt-2 text-xs font-semibold text-primary dark:text-primary-300"
                    >
                      {t('client.markRead')}
                    </button>
                  )}
                </div>
              ))}
            </div>
          ) : (
            <p className="py-10 text-center text-xs text-muted">{t('client.allCaughtUp')}</p>
          )}
        </Card>
      </div>

      <Card className="p-5">
        <h2 className="mb-4 text-sm font-bold text-ink">{t('client.myProfile')}</h2>
        <form onSubmit={saveProfile} className="grid gap-4 md:grid-cols-2">
          <Input label={t('client.fullName')} value={profileForm.name} onChange={(event) => setProfileForm({ ...profileForm, name: event.target.value })} required />
          <Input label={t('client.phone')} value={profileForm.phone} onChange={(event) => setProfileForm({ ...profileForm, phone: event.target.value })} />
          <Input label={t('client.address')} value={profileForm.address} onChange={(event) => setProfileForm({ ...profileForm, address: event.target.value })} />
          <Input label={t('client.dateOfBirth')} type="date" max={todayInput()} value={profileForm.date_of_birth || ''} onChange={(event) => setProfileForm({ ...profileForm, date_of_birth: event.target.value })} />
          <div className="md:col-span-2">
            <Button type="submit" loading={savingProfile}>{t('common.save')}</Button>
          </div>
        </form>
      </Card>
    </div>
  )
}
