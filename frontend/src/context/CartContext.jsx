import { createContext, useCallback, useContext, useMemo, useState } from 'react'

const CartContext = createContext(null)

/**
 * Client-side cart state. Sales creation and stock decrement are wired in step 2;
 * this context already provides the shape the POS screen will consume.
 */
export function CartProvider({ children }) {
  const [items, setItems] = useState([])
  const [customer, setCustomer] = useState(null)
  const [discountPercent, setDiscountPercent] = useState(0)
  const [paymentMethod, setPaymentMethod] = useState('cash')

  const addItem = useCallback((product, quantity = 1) => {
    setItems((current) => {
      const existing = current.find((item) => item.product.id === product.id)
      if (existing) {
        return current.map((item) =>
          item.product.id === product.id
            ? { ...item, quantity: item.quantity + quantity }
            : item,
        )
      }
      return [...current, { product, quantity }]
    })
  }, [])

  const updateQuantity = useCallback((productId, quantity) => {
    setItems((current) =>
      quantity <= 0
        ? current.filter((item) => item.product.id !== productId)
        : current.map((item) =>
            item.product.id === productId ? { ...item, quantity } : item,
          ),
    )
  }, [])

  const removeItem = useCallback((productId) => {
    setItems((current) => current.filter((item) => item.product.id !== productId))
  }, [])

  const clearCart = useCallback(() => {
    setItems([])
    setCustomer(null)
    setDiscountPercent(0)
    setPaymentMethod('cash')
  }, [])

  /** Restore a held sale. Server items are flat snapshots; wrap them for the cart. */
  const loadCart = useCallback((held) => {
    const restored = (held.items || []).map((item) => ({
      product: {
        id: item.product_id,
        name: item.name,
        barcode: item.barcode,
        price: item.price,
        effective_price: item.effective_price ?? item.price,
        stock_quantity: item.stock_quantity ?? null,
        category: item.category || null,
      },
      quantity: item.quantity,
    }))
    setItems(restored)
    setCustomer(held.customer || null)
    setDiscountPercent(held.discount_percent || 0)
  }, [])

  const subtotal = useMemo(
    () =>
      items.reduce((sum, item) => {
        const price = item.product.effective_price ?? item.product.price
        return sum + Number(price) * item.quantity
      }, 0),
    [items],
  )

  const discountAmount = useMemo(
    () => (subtotal * Number(discountPercent || 0)) / 100,
    [subtotal, discountPercent],
  )

  const total = Math.max(subtotal - discountAmount, 0)

  const value = useMemo(
    () => ({
      items,
      customer,
      discountPercent,
      paymentMethod,
      subtotal,
      discountAmount,
      total,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
      loadCart,
      setCustomer,
      setDiscountPercent,
      setPaymentMethod,
    }),
    [
      items,
      customer,
      discountPercent,
      paymentMethod,
      subtotal,
      discountAmount,
      total,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
      loadCart,
    ],
  )

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}

export function useCart() {
  const context = useContext(CartContext)
  if (!context) throw new Error('useCart must be used inside CartProvider')
  return context
}
