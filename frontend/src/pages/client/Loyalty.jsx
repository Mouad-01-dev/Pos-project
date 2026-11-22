import { useCallback, useEffect, useState } from 'react'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Card from '../../components/ui/Card'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { clientApi, getErrorMessage } from '../../services/api'

export default function Loyalty() {
  const { t } = useI18n()
  const { status, error } = useStatus()
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)

  const load = useCallback(() => {
    setLoading(true)
    clientApi
      .loyalty()
      .then(({ data: response }) => setData(response))
      .catch((requestError) => error(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [error])

  useEffect(() => {
    load()
  }, [load])

  if (loading) {
    return <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
  }

  const points = data?.points || 0
  const next = data?.next_tier
  const progress = next?.points_required ? Math.min(100, Math.round((points / next.points_required) * 100)) : 100

  return (
    <div className="space-y-5">
      <StatusMessage status={status} />

      <Card className="fade-in overflow-hidden p-0">
        <div className="bg-gradient-to-br from-primary-700 to-dark p-6 text-white sm:p-8">
          <div className="flex flex-wrap items-end justify-between gap-6">
            <div>
              <p className="text-xs font-semibold uppercase tracking-widest text-primary-100">{t('client.pointsBalance')}</p>
              <p className="mt-2 text-5xl font-black">{points}</p>
              <p className="mt-2 text-sm text-primary-100">{t('client.currentTier')}: {data?.tier || 'bronze'}</p>
            </div>
            <div className="min-w-56 rounded-2xl bg-white/10 p-4 backdrop-blur-sm">
              <p className="text-xs font-semibold text-primary-100">
                {next ? `${t('client.nextTier')}: ${next.tier}` : t('client.topTier')}
              </p>
              <div className="mt-3 h-2 w-full overflow-hidden rounded-full bg-white/20">
                <div className="h-full rounded-full bg-white transition-all duration-500" style={{ width: `${progress}%` }} />
              </div>
              <p className="mt-2 text-xs text-primary-100">
                {next ? t('client.pointsRemaining', { count: next.remaining }) : t('client.topTierHint')}
              </p>
            </div>
          </div>
        </div>
        <div className="grid gap-4 p-6 sm:grid-cols-3">
          <div>
            <p className="text-xs font-semibold uppercase tracking-wide text-muted">{t('client.purchases')}</p>
            <p className="mt-1 text-2xl font-black text-ink">{data?.purchases_count || 0}</p>
          </div>
          <div>
            <p className="text-xs font-semibold uppercase tracking-wide text-muted">{t('client.earnedFromPurchases')}</p>
            <p className="mt-1 text-2xl font-black text-ink">{data?.points_earned || 0}</p>
          </div>
          <div>
            <p className="text-xs font-semibold uppercase tracking-wide text-muted">{t('client.currentTier')}</p>
            <div className="mt-1"><StatusBadge value={data?.tier || 'bronze'} /></div>
          </div>
        </div>
      </Card>

      <div className="flex items-center justify-between">
        <h2 className="text-sm font-bold text-ink">{t('client.availableRewards')}</h2>
        <p className="text-xs text-muted">{t('client.redeemHint')}</p>
      </div>

      {data?.rewards?.length ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {data.rewards.map((reward) => (
            <Card key={reward.id} className="flex h-full flex-col p-5">
              <div className="flex items-start justify-between gap-3">
                <h3 className="text-sm font-bold text-ink">{reward.name}</h3>
                <StatusBadge value={reward.can_redeem ? 'available' : 'locked'} />
              </div>
              <p className="mt-2 flex-1 text-xs leading-relaxed text-muted">{reward.description}</p>
              <div className="mt-4 space-y-1 border-t border-line pt-3 text-xs">
                <div className="flex justify-between">
                  <span className="text-muted">{t('client.pointsRequired')}</span>
                  <span className="font-semibold text-ink">{reward.points_required}</span>
                </div>
                {!reward.can_redeem && (
                  <div className="flex justify-between">
                    <span className="text-muted">{t('client.pointsRemaining', { count: reward.points_remaining })}</span>
                  </div>
                )}
                {reward.reward_type === 'discount' && reward.reward_value !== null && (
                  <div className="flex justify-between">
                    <span className="text-muted">{t('admin.discount')}</span>
                    <span className="font-semibold text-primary-700 dark:text-primary-300">{Number(reward.reward_value)}%</span>
                  </div>
                )}
              </div>
            </Card>
          ))}
        </div>
      ) : (
        <Card className="p-8 text-center text-sm text-muted">{t('client.noRewards')}</Card>
      )}
    </div>
  )
}
