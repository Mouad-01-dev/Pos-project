import { useCallback, useEffect, useState } from 'react'
import StatusMessage from '../../components/admin/StatusMessage'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Input from '../../components/ui/Input'
import { useI18n } from '../../context/I18nContext'
import { useStatus } from '../../hooks/useStatus'
import { adminApi, getErrorMessage } from '../../services/api'

const keys = [
  'store_name',
  'store_address',
  'store_phone',
  'currency',
  'tax_rate',
  'tax_label',
  'receipt_header',
  'receipt_footer',
  'receipt_width',
  'loyalty_points_per_currency',
]

export default function Settings() {
  const { t } = useI18n()
  const { status, success, error } = useStatus()
  const [values, setValues] = useState({})
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)

  const load = useCallback(() => {
    setLoading(true)
    adminApi
      .settings()
      .then(({ data }) => setValues(data.values))
      .catch((requestError) => error(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [error])

  useEffect(() => {
    load()
  }, [load])

  const set = (key, value) => setValues((current) => ({ ...current, [key]: value }))

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      const payload = Object.fromEntries(keys.map((key) => [key, values[key] ?? '']))
      const { data } = await adminApi.saveSettings(payload)
      setValues(data.values)
      success(t('admin.settingsSaved'))
    } catch (requestError) {
      error(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const fields = [
    ['store_name', 'admin.storeName', 'text'],
    ['store_address', 'admin.storeAddress', 'text'],
    ['store_phone', 'admin.storePhone', 'text'],
    ['currency', 'admin.currency', 'text'],
    ['tax_rate', 'admin.taxRate', 'number'],
    ['tax_label', 'admin.taxLabel', 'text'],
    ['receipt_width', 'admin.receiptWidth', 'number'],
    ['loyalty_points_per_currency', 'admin.loyaltyRate', 'number'],
  ]

  return (
    <div className="mx-auto max-w-4xl space-y-4">
      <StatusMessage status={status} />
      {loading ? (
        <Card className="p-8 text-center text-sm text-muted">{t('common.loading')}</Card>
      ) : (
        <Card className="p-6 fade-in">
          <div className="mb-6 flex items-center gap-3">
            <img src="/brand/sellio.png" alt="Sellio" className="h-10 w-auto object-contain" />
            <div>
              <h1 className="text-lg font-bold text-ink">{t('admin.storeSettings')}</h1>
              <p className="text-xs text-muted">{t('app.tagline')}</p>
            </div>
          </div>

          <form onSubmit={submit} className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-2">
              {fields.map(([key, labelKey, type]) => (
                <Input
                  key={key}
                  label={t(labelKey)}
                  type={type}
                  step={type === 'number' ? '0.01' : undefined}
                  value={values[key] ?? ''}
                  onChange={(event) => set(key, event.target.value)}
                />
              ))}
            </div>

            <div>
              <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="receipt-header">{t('admin.receiptHeader')}</label>
              <textarea id="receipt-header" className="input-field min-h-20" value={values.receipt_header ?? ''} onChange={(event) => set('receipt_header', event.target.value)} />
            </div>
            <div>
              <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="receipt-footer">{t('admin.receiptFooter')}</label>
              <textarea id="receipt-footer" className="input-field min-h-20" value={values.receipt_footer ?? ''} onChange={(event) => set('receipt_footer', event.target.value)} />
            </div>

            <div className="flex justify-end">
              <Button type="submit" loading={saving}>{t('common.save')}</Button>
            </div>
          </form>
        </Card>
      )}
    </div>
  )
}
