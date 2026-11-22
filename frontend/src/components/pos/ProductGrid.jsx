import Button from '../ui/Button'
import { useI18n } from '../../context/I18nContext'
import { money } from '../../utils/format'

export default function ProductGrid({ products = [], loading = false, onAdd }) {
  const { t } = useI18n()

  if (loading) {
    return (
      <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
        {Array.from({ length: 8 }).map((_, index) => (
          <div key={index} className="surface-muted h-36 animate-pulse rounded-xl border border-line" />
        ))}
      </div>
    )
  }

  if (!products.length) {
    return (
      <div className="surface-muted rounded-xl border border-line p-10 text-center text-sm text-muted">
        {t('common.noData')}
      </div>
    )
  }

  return (
    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
      {products.map((product) => {
        const out = product.track_stock && product.stock_quantity <= 0
        const low = product.track_stock && !out && product.stock_quantity <= product.low_stock_threshold

        return (
          <div
            key={product.id}
            className="card hover-lift flex flex-col justify-between p-4 fade-in"
          >
            <div>
              <div className="flex items-start justify-between gap-2">
                <p className="line-clamp-2 text-sm font-bold text-ink">{product.name}</p>
                {product.on_promotion && (
                  <span className="shrink-0 rounded-md bg-primary-50 px-2 py-1 text-[10px] font-bold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
                    %
                  </span>
                )}
              </div>
              <p className="mt-1 truncate text-xs text-muted">
                {product.category?.name || t('pos.category')}
              </p>
              <p className="mt-3 text-lg font-black text-primary-700 dark:text-primary-300">
                {money(product.effective_price ?? product.price)}
              </p>
              {product.on_promotion && (
                <p className="text-xs text-muted line-through">{money(product.price)}</p>
              )}
              <p className={`mt-2 text-[11px] font-semibold ${out ? 'text-ink' : low ? 'text-primary-700 dark:text-primary-300' : 'text-muted'}`}>
                {out
                  ? t('pos.outOfStock')
                  : product.track_stock
                    ? `${product.stock_quantity} · ${low ? t('pos.lowStock') : t('nav.stock')}`
                    : '∞'}
              </p>
            </div>
            <Button
              size="sm"
              className="mt-4 w-full"
              disabled={out}
              onClick={() => onAdd(product)}
            >
              + {t('common.add')}
            </Button>
          </div>
        )
      })}
    </div>
  )
}
