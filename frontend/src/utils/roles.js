export const ROLES = {
  ADMIN: 'admin',
  CASHIER: 'caissier',
  CLIENT: 'client',
}

/** Landing page for each role after login. */
export function homePathForRole(role) {
  if (role === ROLES.ADMIN) return '/admin'
  if (role === ROLES.CASHIER) return '/cashier'
  return '/client'
}

/** Sidebar navigation. Each entry maps to a route defined in AppRoutes. */
export const navigationByRole = {
  admin: [
    { to: '/admin', labelKey: 'nav.dashboard', icon: 'dashboard', end: true },
    { to: '/admin/products', labelKey: 'nav.products', icon: 'products' },
    { to: '/admin/categories', labelKey: 'nav.categories', icon: 'categories' },
    { to: '/admin/stock', labelKey: 'nav.stock', icon: 'stock' },
    { to: '/admin/customers', labelKey: 'nav.customers', icon: 'customers' },
    { to: '/admin/suppliers', labelKey: 'nav.suppliers', icon: 'suppliers' },
    { to: '/admin/purchase-orders', labelKey: 'nav.purchaseOrders', icon: 'orders' },
    { to: '/admin/sales', labelKey: 'nav.sales', icon: 'sales' },
    { to: '/admin/reports', labelKey: 'nav.reports', icon: 'reports' },
    { to: '/admin/users', labelKey: 'nav.users', icon: 'users' },
    { to: '/admin/settings', labelKey: 'nav.settings', icon: 'settings' },
  ],
  caissier: [
    { to: '/cashier', labelKey: 'nav.pos', icon: 'pos', end: true },
    { to: '/cashier/history', labelKey: 'nav.history', icon: 'history' },
    { to: '/cashier/held-sales', labelKey: 'nav.heldSales', icon: 'held' },
    { to: '/cashier/close-register', labelKey: 'nav.closeRegister', icon: 'register' },
  ],
  client: [
    { to: '/client', labelKey: 'nav.dashboard', icon: 'dashboard', end: true },
    { to: '/client/purchases', labelKey: 'nav.myPurchases', icon: 'purchases' },
    { to: '/client/loyalty', labelKey: 'nav.loyalty', icon: 'loyalty' },
    { to: '/client/promotions', labelKey: 'nav.promotions', icon: 'promotions' },
    { to: '/client/feedback', labelKey: 'nav.feedback', icon: 'feedback' },
  ],
}
