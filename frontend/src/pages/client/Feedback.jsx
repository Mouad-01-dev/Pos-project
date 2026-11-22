import { useCallback, useEffect, useState } from 'react'
import StatusBadge from '../../components/admin/StatusBadge'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { clientApi, getErrorMessage } from '../../services/api'
import { dateTime } from '../../utils/format'

export default function Feedback() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()

  const [items, setItems] = useState([])
  const [rating, setRating] = useState(5)
  const [message, setMessage] = useState('')
  const [sending, setSending] = useState(false)

  const load = useCallback(() => {
    clientApi
      .feedbackList()
      .then(({ data }) => setItems(data.data || []))
      .catch((requestError) => error(getErrorMessage(requestError)))
  }, [error])

  useEffect(() => {
    load()
  }, [load])

  const submit = async (event) => {
    event.preventDefault()
    setSending(true)
    try {
      const { data } = await clientApi.sendFeedback({ rating, message })
      success(data.message)
      setMessage('')
      setRating(5)
      load()
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="space-y-5">
      <StatusMessage status={status} />

      <Card className="p-6 fade-in">
        <h1 className="text-xl font-black text-ink">{t('client.tellUs')}</h1>
        <p className="mt-1 text-sm text-muted">{t('client.tellUsHint')}</p>

        <form onSubmit={submit} className="mt-6 max-w-2xl space-y-5">
          <div>
            <p className="mb-2 text-xs font-semibold text-muted">{t('client.rating')}</p>
            <div className="flex gap-2" dir="ltr">
              {[1, 2, 3, 4, 5].map((value) => (
                <button
                  key={value}
                  type="button"
                  aria-label={`${value} / 5`}
                  onClick={() => setRating(value)}
                  className={`flex h-10 w-10 items-center justify-center rounded-xl border text-lg transition ${
                    value <= rating
                      ? 'border-primary bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300'
                      : 'border-line text-muted hover:border-primary'
                  }`}
                >
                  ★
                </button>
              ))}
            </div>
          </div>

          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="client-feedback-message">{t('client.message')}</label>
            <textarea
              id="client-feedback-message"
              className="input-field min-h-32"
              minLength={5}
              maxLength={1000}
              required
              value={message}
              onChange={(event) => setMessage(event.target.value)}
              placeholder={t('client.messagePlaceholder')}
            />
          </div>

          <Button type="submit" loading={sending}>{t('client.sendFeedback')}</Button>
        </form>
      </Card>

      <Card className="p-5">
        <h2 className="mb-4 text-sm font-bold text-ink">{t('client.yourFeedback')}</h2>
        {items.length ? (
          <div className="space-y-3">
            {items.map((item) => (
              <div key={item.id} className="rounded-xl border border-line p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2" dir="ltr">
                    <span className="text-sm font-bold text-primary-700 dark:text-primary-300">{'★'.repeat(item.rating)}</span>
                    <span className="text-xs text-muted">{item.rating} / 5</span>
                  </div>
                  <div className="flex items-center gap-2">
                    <StatusBadge value={item.is_reviewed ? 'reviewed' : 'pending'} />
                    <span className="text-xs text-muted">{dateTime(item.created_at)}</span>
                  </div>
                </div>
                <p className="mt-2 text-sm leading-relaxed text-ink">{item.message}</p>
              </div>
            ))}
          </div>
        ) : (
          <p className="py-10 text-center text-sm text-muted">{t('client.noFeedback')}</p>
        )}
      </Card>
    </div>
  )
}
