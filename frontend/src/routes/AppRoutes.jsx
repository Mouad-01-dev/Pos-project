import { Navigate, Route, Routes } from 'react-router-dom'
import AppShell from '../components/layout/AppShell'
import { useAuth } from '../context/AuthContext'
import Categories from '../pages/admin/Categories'
import Customers from '../pages/admin/Customers'
import Dashboard from '../pages/admin/Dashboard'
import Products from '../pages/admin/Products'
import PurchaseOrders from '../pages/admin/PurchaseOrders'
import Reports from '../pages/admin/Reports'
import Sales from '../pages/admin/Sales'
import Settings from '../pages/admin/Settings'
import Stock from '../pages/admin/Stock'
import Suppliers from '../pages/admin/Suppliers'
import Users from '../pages/admin/Users'
import ChangePassword from '../pages/auth/ChangePassword'
import Login from '../pages/auth/Login'
import ClientDashboard from '../pages/client/Dashboard'
import Feedback from '../pages/client/Feedback'
import Loyalty from '../pages/client/Loyalty'
import Promotions from '../pages/client/Promotions'
import Purchases from '../pages/client/Purchases'
import CloseRegister from '../pages/cashier/CloseRegister'
import HeldSales from '../pages/cashier/HeldSales'
import Pos from '../pages/cashier/Pos'
import SalesHistory from '../pages/cashier/SalesHistory'
import NotFound from '../pages/shared/NotFound'
import Unauthorized from '../pages/shared/Unauthorized'
import { homePathForRole } from '../utils/roles'
import { GuestRoute, ProtectedRoute } from './ProtectedRoute'

function RoleHome() {
  const { user } = useAuth()
  return <Navigate to={homePathForRole(user?.role)} replace />
}

export default function AppRoutes() {
  return (
    <Routes>
      <Route element={<GuestRoute />}>
        <Route path="/login" element={<Login />} />
      </Route>

      <Route element={<ProtectedRoute />}>
        <Route element={<AppShell />}>
          <Route path="/" element={<RoleHome />} />
          <Route path="/dashboard" element={<RoleHome />} />
          <Route path="/unauthorized" element={<Unauthorized />} />
          <Route path="/profile/change-password" element={<ChangePassword />} />

          {/* ADMIN — steps 3 & 4: catalogue, stock, partners, users, dashboard and reports. */}
          <Route path="/admin" element={<ProtectedRoute roles={['admin']} />}>
            <Route index element={<Dashboard />} />
            <Route path="products" element={<Products />} />
            <Route path="categories" element={<Categories />} />
            <Route path="stock" element={<Stock />} />
            <Route path="customers" element={<Customers />} />
            <Route path="suppliers" element={<Suppliers />} />
            <Route path="purchase-orders" element={<PurchaseOrders />} />
            <Route path="sales" element={<Sales />} />
            <Route path="reports" element={<Reports />} />
            <Route path="users" element={<Users />} />
            <Route path="settings" element={<Settings />} />
          </Route>

          {/* CAISSIER — step 2: sales, held sales and register shifts. */}
          <Route path="/cashier" element={<ProtectedRoute roles={['caissier']} />}>
            <Route index element={<Pos />} />
            <Route path="history" element={<SalesHistory />} />
            <Route path="held-sales" element={<HeldSales />} />
            <Route path="close-register" element={<CloseRegister />} />
          </Route>

          {/* CLIENT — step 5: dashboard, purchases, loyalty, promotions and feedback. */}
          <Route path="/client" element={<ProtectedRoute roles={['client']} />}>
            <Route index element={<ClientDashboard />} />
            <Route path="purchases" element={<Purchases />} />
            <Route path="loyalty" element={<Loyalty />} />
            <Route path="promotions" element={<Promotions />} />
            <Route path="feedback" element={<Feedback />} />
          </Route>

          <Route path="*" element={<NotFound />} />
        </Route>
      </Route>
    </Routes>
  )
}
