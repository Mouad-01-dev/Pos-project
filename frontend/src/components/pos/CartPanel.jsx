import { useEffect, useMemo, useState } from 'react'
import Button from '../ui/Button'
import Card from '../ui/Card'
import Input from '../ui/Input'
import Modal from '../ui/Modal'
import { useAuth } from '../../context/AuthContext'
import { useCart } from '../../context/CartContext'
import { useI18n } from '../../context/I18nContext'
import { cashierApi } from '../../services/api'
import { money } from '../../utils/format'

export default function CartPanel({ taxRate = 0, onCheckout, onHeld, busy = false }) {
  const { t } = useI18n()
  const { user } = useAuth()
  const cart = useCart()

  const [customers, setCustomers] = useState([])
  const [customerQuery, setCustomerQuery] = useState('')
  const [paymentOpen, setPaymentOpen] = useState(false)
  const [holdOpen, setHoldOpen] = useState(false)
  const [holdName, setHoldName] = useState('')
  const [method, setMethod] = useState('cash')
  const [amountPaid, setAmountPaid] = useState('')
  const [error, setError] = useState('')

  const maxDiscount = Number(user?.max_discount_percent ?? 0)

  useEffect(() => {
    let active = true
    cashierApi
      .customers({ search: customerQuery })
      .then(({ data }) => {
        if (active) setCustomers(data.data)
      })
      .catch(() => {
        if (active) setCustomers([])
      })
    return () => {
      active = false
    }
  }, [customerQuery])

  const taxAmount = useMemo(
    () => Math.max(cart.subtotal - cart.discountAmount, 0) * (Number(taxRate) / 100),
    [cart.subtotal, cart.discountAmount, taxRate],
  )
  const grandTotal = Math.max(cart.subtotal - cart.discountAmount, 0) + taxAmount
  const change = Math.max(Number(amountPaid || 0) - grandTotal, 0)

  const openPayment = () => {
    setError('')
    setAmountPaid(grandTotal.toFixed(2))
    setPaymentOpen(true)
  }

  const confirmPayment = () => {
    if (Number(amountPaid || 0) + 0.001 < grandTotal) {
      setError(t('pos.paymentRequired'))
      return
    }

    onCheckout({
      items: cart.items.map((item) => ({
        product_id: item.product.id,
        quantity: item.quantity,
      })),
      customer_id: cart.customer?.id || null,
      discount_percent: Number(cart.discountPercent || 0),
      payment_method: method,
      amount_paid: Number(amountPaid),
    })
    setPaymentOpen(false)
  }

  const confirmHold = () => {
    if (!holdName.trim()) return
    onHeld({
      name: holdName.trim(),
      items: cart.items.map((item) => ({
        product_id: item.product.id,
        quantity: item.quantity,
      })),
      customer_id: cart.customer?.id || null,
      discount_percent: Number(cart.discountPercent || 0),
      notes: `subtotal=${cart.subtotal.toFixed(2)}`,
    })
    setHoldOpen(false)
    setHoldName('')
  }

  return (
    <Card className="flex max-h-[calc(100vh-9rem)] flex-col overflow-hidden">
      <div className="flex items-center justify-between border-b border-line px-5 py-4">
        <div>
          <h2 className="text-base font-bold text-ink">{t('pos.cart')}</h2>
          <p className="text-xs text-muted">{cart.items.length} {t('pos.qty')}</p>
        </div>
        <span className="rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-bold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
          {money(grandTotal)}
        </span>
      </div>

      <div className="flex-1 overflow-y-auto px-5 py-4">
        {!cart.items.length ? (
          <p className="surface-muted rounded-xl border border-line p-8 text-center text-sm text-muted">
            {t('pos.emptyCart')}
          </p>
        ) : (
          <div className="space-y-3">
            {cart.items.map((item) => {
              const price = item.product.effective_price ?? item.product.price
              return (
                <div key={item.product.id} className="flex items-center gap-3 border-b border-line pb-3 last:border-0">
                  <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-semibold text-ink">{item.product.name}</p>
                    <p className="text-xs text-muted">{money(price)}</p>
                  </div>
                  <div className="flex items-center gap-1 rounded-lg border border-line p-1">
                    <button
                      type="button"
                      onClick={() => cart.updateQuantity(item.product.id, item.quantity - 1)}
                      className="h-6 w-6 rounded-md text-sm font-bold text-muted transition hover:bg-primary-50 hover:text-primary dark:hover:bg-primary-950/60"
                    >
                      −
                    </button>
                    <span className="w-6 text-center text-xs font-bold text-ink">{item.quantity}</span>
                    <button
                      type="button"
                      onClick={() => cart.updateQuantity(item.product.id, item.quantity + 1)}
                      className="h-6 w-6 rounded-md text-sm font-bold text-muted transition hover:bg-primary-50 hover:text-primary dark:hover:bg-primary-950/60"
                    >
                      +
                    </button>
                  </div>
                  <button
                    type="button"
                    onClick={() => cart.removeItem(item.product.id)}
                    className="text-xs font-semibold text-muted transition hover:text-primary-700"
                    aria-label={`${t('common.delete')} ${item.product.name}`}
                  >
                    ✕
                  </button>
                </div>
              )
            })}
          </div>
        )}

        <div className="mt-5 space-y-4">
          <div>
            <Input
              label={t('pos.discount')}
              type="number"
              min="0"
              max={maxDiscount}
              step="0.5"
              value={cart.discountPercent}
              onChange={(event) => {
                const value = Math.min(Number(event.target.value || 0), maxDiscount)
                cart.setDiscountPercent(Math.max(value, 0))
              }}
            />
            <p className="mt-1 text-[11px] text-muted">{t('pos.maxDiscount', { value: maxDiscount })}</p>
          </div>

          <div>
            <label className="mb-1.5 block text-xs font-semibold text-muted" htmlFor="customer-search">
              {t('pos.customer')}
            </label>
            <input
              id="customer-search"
              className="input-field"
              placeholder={t('pos.searchCustomers')}
              value={customerQuery}
              onChange={(event) => setCustomerQuery(event.target.value)}
            />
            {cart.customer && (
              <button
                type="button"
                onClick={() => cart.setCustomer(null)}
                className="mt-1 text-[11px] font-semibold text-primary-700 dark:text-primary-300"
              >
                {t('pos.walkIn')}: {cart.customer.name} ✕
              </button>
            )}
            {customerQuery && (
              <div className="surface mt-1 max-h-32 overflow-y-auto rounded-xl border border-line">
                {customers.length === 0 && (
                  <p className="p-3 text-xs text-muted">{t('pos.noCustomers')}</p>
                )}
                {customers.map((customer) => (
                  <button
                    key={customer.id}
                    type="button"
                    onClick={() => {
                      cart.setCustomer(customer)
                      setCustomerQuery('')
                    }}
                    className="block w-full px-3 py-2 text-start text-xs text-ink transition hover:bg-primary-50 dark:hover:bg-primary-950/60"
                  >
                    <span className="font-semibold">{customer.name}</span>
                    <span className="text-muted"> · {customer.loyalty_points} pts</span>
                  </button>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="border-t border-line px-5 py-4">
        <dl className="space-y-1.5 text-sm">
          <div className="flex justify-between text-muted">
            <dt>{t('pos.subtotal')}</dt>
            <dd>{money(cart.subtotal)}</dd>
          </div>
          {cart.discountAmount > 0 && (
            <div className="flex justify-between text-muted">
              <dt>{t('pos.discount')}</dt>
              <dd>− {money(cart.discountAmount)}</dd>
            </div>
          )}
          <div className="flex justify-between text-muted">
            <dt>{t('pos.tax')}</dt>
            <dd>{money(taxAmount)}</dd>
          </div>
          <div className="flex justify-between border-t border-line pt-2 text-base font-black text-ink">
            <dt>{t('pos.total')}</dt>
            <dd>{money(grandTotal)}</dd>
          </div>
        </dl>

        <div className="mt-4 grid grid-cols-2 gap-2">
          <Button variant="secondary" onClick={() => setHoldOpen(true)} disabled={!cart.items.length || busy}>
            {t('pos.hold')}
          </Button>
          <Button onClick={openPayment} disabled={!cart.items.length || busy}>
            {t('pos.checkout')}
          </Button>
        </div>
      </div>

      {/* Payment confirmation */}
      <Modal
        open={paymentOpen}
        onClose={() => setPaymentOpen(false)}
        title={t('pos.checkout')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setPaymentOpen(false)}>{t('common.cancel')}</Button>
            <Button onClick={confirmPayment} loading={busy}>{t('pos.checkout')}</Button>
          </>
        }
      >
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-2">
            {['cash', 'card'].map((option) => (
              <button
                key={option}
                type="button"
                onClick={() => setMethod(option)}
                className={`rounded-xl border px-4 py-3 text-sm font-semibold transition ${
                  method === option
                    ? 'border-primary bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300'
                    : 'border-line text-muted hover:border-primary'
                }`}
              >
                {t(`pos.${option}`)}
              </button>
            ))}
          </div>
          <Input
            label={t('pos.amountPaid')}
            type="number"
            min="0"
            step="0.01"
            value={amountPaid}
            onChange={(event) => {
              setAmountPaid(event.target.value)
              setError('')
            }}
          />
          <div className="surface-muted flex justify-between rounded-xl p-3 text-sm">
            <span className="text-muted">{t('pos.change')}</span>
            <span className="font-bold text-ink">{money(change)}</span>
          </div>
          {error && <p className="text-xs font-semibold text-primary-700 dark:text-primary-300">{error}</p>}
        </div>
      </Modal>

      {/* Hold sale */}
      <Modal
        open={holdOpen}
        onClose={() => setHoldOpen(false)}
        title={t('pos.holdTitle')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setHoldOpen(false)}>{t('common.cancel')}</Button>
            <Button onClick={confirmHold} disabled={!holdName.trim()}>{t('pos.hold')}</Button>
          </>
        }
      >
        <Input
          label={t('pos.holdName')}
          value={holdName}
          onChange={(event) => setHoldName(event.target.value)}
          placeholder={`${t('pos.cart')} #${cart.items.length + 1}`}
        />
      </Modal>
    </Card>
  )
}
