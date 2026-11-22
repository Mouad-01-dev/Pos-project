import { useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import AnimatedBackground from '../../components/layout/AnimatedBackground'
import Button from '../../components/ui/Button'
import Icon from '../../components/ui/Icon'
import Input from '../../components/ui/Input'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { useTheme } from '../../context/ThemeContext'
import { getErrorMessage } from '../../services/api'
import { homePathForRole } from '../../utils/roles'

const CURRENT_YEAR = new Date().getFullYear()

const demoAccounts = [
  { role: 'admin', email: 'admin@sellio.test', password: 'Admin@12345', labelKey: 'auth.adminAccount' },
  { role: 'caissier', email: 'cashier@sellio.test', password: 'Cashier@12345', labelKey: 'auth.cashierAccount' },
  { role: 'client', email: 'client@sellio.test', password: 'Client@12345', labelKey: 'auth.clientAccount' },
]

export default function Login() {
  const { login } = useAuth()
  const { t, language, languages, setLanguage } = useI18n()
  const { isDark, toggleTheme } = useTheme()
  const navigate = useNavigate()
  const location = useLocation()

  const [form, setForm] = useState({ email: '', password: '' })
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  const handleChange = (event) => {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }))
    if (error) setError('')
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSubmitting(true)
    setError('')
    try {
      const user = await login(form)
      const from = location.state?.from?.pathname
      navigate(from || homePathForRole(user.role), { replace: true })
    } catch (requestError) {
      setError(getErrorMessage(requestError, t('auth.invalidCredentials')))
    } finally {
      setSubmitting(false)
    }
  }

  const fillDemo = (account) => {
    setForm({ email: account.email, password: account.password })
    setError('')
  }

  return (
    <div className="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
      {/* Brand panel: animated blue/slate gradient with floating blurred blobs. */}
      <section className="relative hidden overflow-hidden bg-dark lg:flex lg:items-center lg:justify-center">
        <AnimatedBackground />
        <div className="relative z-10 max-w-lg px-12 text-white fade-in">
          <div className="mb-8 inline-flex items-center gap-3 rounded-2xl bg-white/10 p-3 backdrop-blur-md">
            <img src="/brand/sellio.png" alt="Sellio" className="h-12 w-auto object-contain" />
          </div>
          <h1 className="text-5xl font-black tracking-tight">{t('app.name')}</h1>
          <p className="mt-4 max-w-md text-lg leading-relaxed text-white/80">{t('app.tagline')}</p>
          <div className="mt-10 grid grid-cols-2 gap-3 text-sm">
            {['nav.pos', 'nav.reports', 'nav.stock', 'nav.loyalty'].map((key) => (
              <div key={key} className="rounded-xl border border-white/15 bg-white/5 px-4 py-3 backdrop-blur-sm">
                {t(key)}
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Login form: plain surface so it stays readable in both themes. */}
      <section className="flex items-center justify-center px-5 py-10 sm:px-10">
        <div className="w-full max-w-md fade-in-delay">
          <div className="mb-6 flex items-center justify-between gap-3">
            <img src="/brand/sellio.png" alt="Sellio" className="h-10 w-auto object-contain lg:opacity-0" />
            <div className="flex items-center gap-2">
              <select
                aria-label={t('common.language')}
                value={language}
                onChange={(event) => setLanguage(event.target.value)}
                className="surface-muted rounded-lg border border-line px-2.5 py-2 text-xs font-semibold text-ink outline-none focus:border-primary"
              >
                {languages.map((item) => (
                  <option key={item.code} value={item.code}>
                    {item.nativeLabel}
                  </option>
                ))}
              </select>
              <button
                type="button"
                onClick={toggleTheme}
                aria-label={`${t('common.theme')}: ${isDark ? t('common.dark') : t('common.light')}`}
                className="surface-muted flex h-9 w-9 items-center justify-center rounded-lg border border-line text-muted transition hover:text-primary"
              >
                <Icon name={isDark ? 'sun' : 'moon'} className="h-4 w-4" />
              </button>
            </div>
          </div>

          <div className="card p-7 sm:p-9">
            <h2 className="text-2xl font-bold text-ink">{t('auth.signIn')}</h2>
            <p className="mt-1 text-sm text-muted">{t('auth.signInSubtitle')}</p>

            {error && (
              <div
                role="alert"
                className="mt-5 rounded-xl border border-primary-200 bg-primary-50 px-4 py-3 text-sm font-medium text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200"
              >
                {error}
              </div>
            )}

            <form className="mt-7 space-y-5" onSubmit={handleSubmit}>
              <Input
                label={t('auth.email')}
                name="email"
                type="email"
                autoComplete="email"
                required
                placeholder="name@example.com"
                value={form.email}
                onChange={handleChange}
              />
              <Input
                label={t('auth.password')}
                name="password"
                type={showPassword ? 'text' : 'password'}
                autoComplete="current-password"
                required
                placeholder="••••••••"
                value={form.password}
                onChange={handleChange}
                endAdornment={
                  <button
                    type="button"
                    onClick={() => setShowPassword((visible) => !visible)}
                    className="rounded-lg px-2 py-1 text-xs font-semibold text-primary transition hover:bg-primary-50 dark:hover:bg-primary-950/60"
                  >
                    {showPassword ? t('auth.hidePassword') : t('auth.showPassword')}
                  </button>
                }
              />
              <Button type="submit" size="lg" loading={submitting} className="w-full">
                {submitting ? t('auth.signingIn') : t('auth.signInButton')}
              </Button>
            </form>

            <div className="mt-8 border-t border-line pt-6">
              <p className="text-xs font-bold uppercase tracking-wide text-muted">{t('auth.demoTitle')}</p>
              <p className="mt-1 text-xs text-muted">{t('auth.demoHint')}</p>
              <div className="mt-3 grid gap-2 sm:grid-cols-3">
                {demoAccounts.map((account) => (
                  <button
                    key={account.role}
                    type="button"
                    onClick={() => fillDemo(account)}
                    className="surface-muted rounded-xl border border-line px-3 py-2.5 text-start text-xs font-semibold text-ink transition hover:border-primary hover:text-primary"
                  >
                    {t(account.labelKey)}
                  </button>
                ))}
              </div>
            </div>
          </div>

          <p className="mt-6 text-center text-xs text-muted">
            © {CURRENT_YEAR} {t('app.name')}. {t('app.copyright')}
          </p>
        </div>
      </section>
    </div>
  )
}
