import { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Modal from '../../components/ui/Modal'
import Table from '../../components/ui/Table'
import { useCart } from '../../context/CartContext'
import { useI18n } from '../../context/I18nContext'
import { cashierApi, getErrorMessage } from '../../services/api'
import { dateTime, money } from '../../utils/format'

export default function HeldSales() {
  const { t } = useI18n()
  const cart = useCart()
  const navigate = useNavigate()

  const [held, setHeld] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [target, setTarget] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = useCallback(() => {
    setLoading(true)
    cashierApi
      .heldSales()
      .then(({ data }) => setHeld(data.data))
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [])

  useEffect(() => {
    load()
  }, [load])

  const resume = (item) => {
    const subtotal = Number(item.subtotal || 0)
    cart.loadCart({
      ...item,
      discount_percent: subtotal > 0 ? (Number(item.discount_amount || 0) / subtotal) * 100 : 0,
    })
    navigate('/cashier')
  }

  const remove = async () => {
    if (!target) return
    setDeleting(true)
    try {
      await cashierApi.deleteHeldSale(target.id)
      setHeld((current) => current.filter((item) => item.id !== target.id))
      setTarget(null)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const columns = [
    { key: 'name', label: t('pos.holdName'), render: (row) => <span className="font-semibold">{row.name}</span> },
    { key: 'items', label: t('pos.products'), render: (row) => t('held.items', { count: row.items?.length || 0 }) },
    { key: 'customer', label: t('pos.customer'), render: (row) => row.customer?.name || t('pos.walkIn') },
    { key: 'subtotal', label: t('pos.subtotal'), render: (row) => money(row.subtotal) },
    { key: 'created_at', label: t('common.date'), render: (row) => dateTime(row.created_at) },
    {
      key: 'actions',
      label: t('common.actions'),
      render: (row) => (
        <div className="flex gap-2">
          <Button size="sm" onClick={() => resume(row)}>{t('held.resume')}</Button>
          <Button size="sm" variant="secondary" onClick={() => setTarget(row)}>{t('held.delete')}</Button>
        </div>
      ),
    },
  ]

  return (
    <div className="space-y-4">
      <Card className="p-6 fade-in">
        <h1 className="text-xl font-bold text-ink">{t('held.title')}</h1>
        <p className="mt-1 text-sm text-muted">{t('held.description')}</p>
      </Card>

      {error && <div role="alert" className="rounded-xl border border-primary-200 bg-primary-50 p-3 text-sm text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200">{error}</div>}

      <Card className="p-4">
        <Table columns={columns} rows={held} rowKey={(row) => row.id} emptyText={loading ? t('common.loading') : t('held.empty')} />
      </Card>

      <Modal
        open={Boolean(target)}
        onClose={() => setTarget(null)}
        title={t('held.confirmDelete')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setTarget(null)}>{t('common.cancel')}</Button>
            <Button onClick={remove} loading={deleting}>{t('common.delete')}</Button>
          </>
        }
      >
        <p className="text-sm text-muted">{target?.name}</p>
      </Modal>
    </div>
  )
}
