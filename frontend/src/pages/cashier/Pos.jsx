import { useCallback, useEffect, useState } from 'react'
import CartPanel from '../../components/pos/CartPanel'
import ProductGrid from '../../components/pos/ProductGrid'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Icon from '../../components/ui/Icon'
import Input from '../../components/ui/Input'
import Modal from '../../components/ui/Modal'
import { useCart } from '../../context/CartContext'
import { useI18n } from '../../context/I18nContext'
import { cashierApi, getErrorMessage } from '../../services/api'
import { money } from '../../utils/format'

export default function Pos() {
  const { t } = useI18n()
  const cart = useCart()

  const [products, setProducts] = useState([])
  const [categories, setCategories] = useState([])
  const [meta, setMeta] = useState({ tax_rate: 0 })
  const [search, setSearch] = useState('')
  const [categoryId, setCategoryId] = useState('')
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [completed, setCompleted] = useState(null)

  const loadProducts = useCallback(() => {
    setLoading(true)
    cashierApi
      .products({ search, category_id: categoryId })
      .then(({ data }) => {
        setProducts(data.data)
        setMeta(data.meta || { tax_rate: 0 })
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [search, categoryId])

  useEffect(() => {
    const timer = setTimeout(loadProducts, 200)
    return () => clearTimeout(timer)
  }, [loadProducts])

  useEffect(() => {
    cashierApi
      .categories()
      .then(({ data }) => setCategories(data.data))
      .catch(() => setCategories([]))
  }, [])

  const checkout = async (payload) => {
    setBusy(true)
    setError('')
    try {
      const { data } = await cashierApi.createSale(payload)
      setCompleted(data.data)
      cart.clearCart()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const hold = async (payload) => {
    setBusy(true)
    setError('')
    try {
      await cashierApi.holdSale(payload)
      cart.clearCart()
      setNotice(t('pos.saleHeld'))
      setTimeout(() => setNotice(''), 3000)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
      <div className="space-y-4">
        <Card className="p-4 fade-in">
          <Input
            placeholder={t('pos.search')}
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            startAdornment={<Icon name="products" className="h-4 w-4" />}
          />
          <div className="mt-3 flex flex-wrap gap-2">
            <button
              type="button"
              onClick={() => setCategoryId('')}
              className={`rounded-lg border px-3 py-1.5 text-xs font-semibold transition ${
                !categoryId
                  ? 'border-primary bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300'
                  : 'border-line text-muted hover:border-primary'
              }`}
            >
              {t('pos.allCategories')}
            </button>
            {categories.map((category) => (
              <button
                key={category.id}
                type="button"
                onClick={() => setCategoryId(String(category.id))}
                className={`rounded-lg border px-3 py-1.5 text-xs font-semibold transition ${
                  categoryId === String(category.id)
                    ? 'border-primary bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300'
                    : 'border-line text-muted hover:border-primary'
                }`}
              >
                {category.name}
              </button>
            ))}
          </div>
        </Card>

        {error && (
          <div role="alert" className="rounded-xl border border-primary-200 bg-primary-50 px-4 py-3 text-sm font-medium text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200">
            {error}
          </div>
        )}
        {notice && (
          <div role="status" className="surface-muted rounded-xl border border-line px-4 py-3 text-sm font-medium text-ink">
            {notice}
          </div>
        )}

        <ProductGrid products={products} loading={loading} onAdd={(product) => cart.addItem(product)} />
      </div>

      <div className="lg:sticky lg:top-20 lg:self-start">
        <CartPanel taxRate={meta.tax_rate} busy={busy} onCheckout={checkout} onHeld={hold} />
      </div>

      {/* Sale success */}
      <Modal
        open={Boolean(completed)}
        onClose={() => setCompleted(null)}
        title={t('pos.saleCompleted')}
        footer={
          <>
            <Button
              variant="secondary"
              onClick={() =>
                completed && cashierApi.downloadReceipt(completed.id, `receipt-${completed.invoice_number}.pdf`)
              }
            >
              {t('pos.receipt')}
            </Button>
            <Button onClick={() => setCompleted(null)}>{t('pos.newSale')}</Button>
          </>
        }
      >
        {completed && (
          <div className="space-y-3 text-sm">
            <div className="surface-muted flex justify-between rounded-xl p-3">
              <span className="text-muted">{t('sales.invoice')}</span>
              <span className="font-bold text-ink">{completed.invoice_number}</span>
            </div>
            <div className="surface-muted flex justify-between rounded-xl p-3">
              <span className="text-muted">{t('pos.total')}</span>
              <span className="font-bold text-ink">{money(completed.total)}</span>
            </div>
            <div className="surface-muted flex justify-between rounded-xl p-3">
              <span className="text-muted">{t('pos.change')}</span>
              <span className="font-bold text-ink">{money(completed.change_amount)}</span>
            </div>
            {completed.loyalty_points_earned > 0 && (
              <p className="text-center text-xs text-muted">+{completed.loyalty_points_earned} pts</p>
            )}
          </div>
        )}
      </Modal>
    </div>
  )
}
