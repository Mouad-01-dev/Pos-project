import axios from 'axios'

export const TOKEN_KEY = 'sellio.token'
export const USER_KEY = 'sellio.user'

const baseUrl = import.meta.env.VITE_API_URL || 'http://localhost:8000'

/** Shared Axios client. Every request carries the Sanctum bearer token when present. */
const api = axios.create({
  baseURL: `${baseUrl.replace(/\/$/, '')}/api`,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 15000,
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && window.location.pathname !== '/login') {
      localStorage.removeItem(TOKEN_KEY)
      localStorage.removeItem(USER_KEY)
      window.location.assign('/login')
    }
    return Promise.reject(error)
  },
)

export const authApi = {
  login: (credentials) => api.post('/auth/login', credentials),
  register: (payload) => api.post('/auth/register', payload),
  me: () => api.get('/auth/me'),
  logout: () => api.post('/auth/logout'),
  logoutAll: () => api.post('/auth/logout-all'),
  changePassword: (payload) => api.post('/auth/change-password', payload),
}

/** Extract a readable message from Laravel/Axios validation errors. */
export function getErrorMessage(error, fallback = 'Something went wrong. Please try again.') {
  const data = error?.response?.data
  if (!data) return error?.message || fallback

  if (data.errors) {
    const first = Object.values(data.errors)[0]
    return Array.isArray(first) ? first[0] : String(first)
  }

  return data.message || fallback
}

export function clearSession() {
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(USER_KEY)
}

/** Step 2 — cashier API. All calls are role-protected on the backend. */
export const cashierApi = {
  products: (params = {}) => api.get('/cashier/products', { params }),
  product: (id) => api.get(`/cashier/products/${id}`),
  categories: () => api.get('/cashier/categories'),
  customers: (params = {}) => api.get('/cashier/customers', { params }),

  sales: (params = {}) => api.get('/cashier/sales', { params }),
  sale: (id) => api.get(`/cashier/sales/${id}`),
  createSale: (payload) => api.post('/cashier/sales', payload),
  requestChange: (id, payload) => api.post(`/cashier/sales/${id}/requests`, payload),

  /** Fetch the PDF with the auth header, then trigger a browser download. */
  downloadReceipt: async (id, filename = `receipt-${id}.pdf`) => {
    const response = await api.get(`/cashier/sales/${id}/receipt`, { responseType: 'blob' })
    const url = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
    const link = document.createElement('a')
    link.href = url
    link.download = filename
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  },

  heldSales: () => api.get('/cashier/held-sales'),
  holdSale: (payload) => api.post('/cashier/held-sales', payload),
  deleteHeldSale: (id) => api.delete(`/cashier/held-sales/${id}`),

  currentShift: () => api.get('/cashier/shifts/current'),
  shifts: () => api.get('/cashier/shifts'),
  openShift: (payload) => api.post('/cashier/shifts/open', payload),
  closeShift: (payload) => api.post('/cashier/shifts/close', payload),
}

/** Step 3 — admin catalogue, stock, users, suppliers and purchase orders. */
export const adminApi = {
  settings: () => api.get('/admin/settings'),
  saveSettings: (payload) => api.put('/admin/settings', payload),

  users: (params = {}) => api.get('/admin/users', { params }),
  createUser: (payload) => api.post('/admin/users', payload),
  updateUser: (id, payload) => api.put(`/admin/users/${id}`, payload),
  deactivateUser: (id) => api.post(`/admin/users/${id}/deactivate`),
  activateUser: (id) => api.post(`/admin/users/${id}/activate`),
  deleteUser: (id) => api.delete(`/admin/users/${id}`),

  categories: (params = {}) => api.get('/admin/categories', { params }),
  createCategory: (payload) => api.post('/admin/categories', payload),
  updateCategory: (id, payload) => api.put(`/admin/categories/${id}`, payload),
  deleteCategory: (id) => api.delete(`/admin/categories/${id}`),

  products: (params = {}) => api.get('/admin/products', { params }),
  createProduct: (payload) => api.post('/admin/products', payload),
  updateProduct: (id, payload) => api.put(`/admin/products/${id}`, payload),
  deleteProduct: (id) => api.delete(`/admin/products/${id}`),
  uploadProductImage: (id, file) => {
    const form = new FormData()
    form.append('image', file)
    return api.post(`/admin/products/${id}/image`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
  },

  stock: (params = {}) => api.get('/admin/stock', { params }),
  stockMovements: (params = {}) => api.get('/admin/stock/movements', { params }),
  adjustStock: (payload) => api.post('/admin/stock/adjust', payload),

  suppliers: (params = {}) => api.get('/admin/suppliers', { params }),
  createSupplier: (payload) => api.post('/admin/suppliers', payload),
  updateSupplier: (id, payload) => api.put(`/admin/suppliers/${id}`, payload),
  deleteSupplier: (id) => api.delete(`/admin/suppliers/${id}`),

  purchaseOrders: (params = {}) => api.get('/admin/purchase-orders', { params }),
  createPurchaseOrder: (payload) => api.post('/admin/purchase-orders', payload),
  updatePurchaseOrder: (id, payload) => api.put(`/admin/purchase-orders/${id}`, payload),
  deletePurchaseOrder: (id) => api.delete(`/admin/purchase-orders/${id}`),
  receivePurchaseOrder: (id, payload) => api.post(`/admin/purchase-orders/${id}/receive`, payload),

  customers: (params = {}) => api.get('/admin/customers', { params }),
  adjustLoyalty: (id, payload) => api.put(`/admin/customers/${id}/loyalty`, payload),

  /* Step 4 — dashboard, reports and sales supervision */
  dashboard: () => api.get('/admin/dashboard'),
  revenueReport: (params = {}) => api.get('/admin/reports/revenue', { params }),
  topProductsReport: (params = {}) => api.get('/admin/reports/top-products', { params }),
  cashiersReport: (params = {}) => api.get('/admin/reports/cashiers', { params }),

  sales: (params = {}) => api.get('/admin/sales', { params }),
  sale: (id) => api.get(`/admin/sales/${id}`),
  cancelSale: (id, payload) => api.post(`/admin/sales/${id}/cancel`, payload),
  refundSale: (id, payload) => api.post(`/admin/sales/${id}/refund`, payload),
  requests: (params = {}) => api.get('/admin/requests', { params }),
  reviewRequest: (id, payload) => api.post(`/admin/requests/${id}/review`, payload),

  /** Download a blob response (PDF receipt or report export). */
  download: async (response, filename) => {
    const contentType = response.headers['content-type'] || 'application/octet-stream'
    const url = URL.createObjectURL(new Blob([response.data], { type: contentType }))
    const link = document.createElement('a')
    link.href = url
    link.download = filename
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  },
  exportReport: (params = {}, filename = 'sellio-report.csv') =>
    api.get('/admin/reports/export', { params, responseType: 'blob' })
      .then((response) => adminApi.download(response, filename)),
  downloadSaleReceipt: (id, filename = `receipt-${id}.pdf`) =>
    api.get(`/admin/sales/${id}/receipt`, { responseType: 'blob' })
      .then((response) => adminApi.download(response, filename)),
}

/** Step 5 — client-only space. All calls are role-scoped on the backend. */
export const clientApi = {
  dashboard: () => api.get('/client/dashboard'),
  profile: () => api.get('/client/profile'),
  updateProfile: (payload) => api.put('/client/profile', payload),
  purchases: (params = {}) => api.get('/client/purchases', { params }),
  loyalty: () => api.get('/client/loyalty'),
  promotions: () => api.get('/client/promotions'),
  feedbackList: (params = {}) => api.get('/client/feedback', { params }),
  sendFeedback: (payload) => api.post('/client/feedback', payload),
  notifications: () => api.get('/client/notifications'),
  markNotificationRead: (id) => api.post(`/client/notifications/${id}/read`),

  downloadReceipt: async (id, filename = `receipt-${id}.pdf`) => {
    const response = await api.get(`/client/purchases/${id}/receipt`, { responseType: 'blob' })
    const contentType = response.headers['content-type'] || 'application/pdf'
    const url = URL.createObjectURL(new Blob([response.data], { type: contentType }))
    const link = document.createElement('a')
    link.href = url
    link.download = filename
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  },
}

export default api
