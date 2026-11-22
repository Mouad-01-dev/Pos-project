import { useCallback, useEffect, useState } from 'react'
import StatusMessage from '../../components/admin/StatusMessage'
import Card from '../../components/ui/Card'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { clientApi, getErrorMessage } from '../../services/api'
import { dateOnly, money } from '../../utils/format'

export default function Promotions() {
  const { t } = useI18n()
  const { status, error } = useStatus()
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(true)

  const load = useCallback(() => {
    setLoading(true)
    clientApi
      .promotions()
      .then(({ data }) => setItems(data.data || []))
      .catch((requestError) => error(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [error])

  useEffect(() => {
    load()
  }, [load])

  if (loading) {
    return <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
  }

  return (
    <div className="space-y-5">
      <StatusMessage status={status} />

      <div>
        <h1 className="text-xl font-black text-ink">{t('client.currentPromotions')}</h1>
        <p className="mt-1 text-sm text-muted">{t('client.promotionsHint')}</p>
      </div>

      {items.length ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((item) => (
            <Card key={item.id} className="fade-in overflow-hidden p-0">
              <div className="flex h-36 items-center justify-center border-b border-line surface-muted">
                {item.image_url ? (
                  <img src={item.image_url} alt={item.name} className="h-full w-full object-cover" />
                ) : (
                  <img src="/brand/sellio.png" alt="" className="h-20 w-20 object-contain opacity-80" />
                )}
              </div>
              <div className="p-5">
                <div className="flex items-start justify-between gap-3">
                  <div>
                    <h2 className="text-sm font-bold text-ink">{item.name}</h2>
                    <p className="mt-0.5 text-xs text-muted">{item.category || '—'}</p>
                  </div>
                  <span className="shrink-0 rounded-lg bg-primary-50 px-2 py-1 text-xs font-bold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
                    −{Number(item.discount_percent)}%
                  </span>
                </div>
                <div className="mt-4 flex items-end justify-between">
                  <div>
                    <p className="text-xs text-muted line-through">{money(item.price)}</p>
                    <p className="text-xl font-black text-primary-700 dark:text-primary-300">{money(item.sale_price)}</p>
                  </div>
                  {item.ends_at && (
                    <p className="text-xs text-muted">{t('client.promotionEnds')} {dateOnly(item.ends_at)}</p>
                  )}
                </div>
              </div>
            </Card>
          ))}
        </div>
      ) : (
        <Card className="p-10 text-center text-sm text-muted">{t('client.noPromotions')}</Card>
      )}
    </div>
  )
}
