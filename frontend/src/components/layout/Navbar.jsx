import { useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import Icon from '../ui/Icon'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { useTheme } from '../../context/ThemeContext'
import { navigationByRole } from '../../utils/roles'

export default function Navbar({ onMenuClick }) {
  const { user, logout } = useAuth()
  const { t, language, languages, setLanguage } = useI18n()
  const { isDark, toggleTheme } = useTheme()
  const location = useLocation()
  const navigate = useNavigate()
  const [menuOpen, setMenuOpen] = useState(false)

  const links = navigationByRole[user?.role] || []
  const active =
    links.find((link) => link.to === location.pathname) ||
    links.find((link) => !link.end && location.pathname.startsWith(`${link.to}/`))
  const titleKey = location.pathname.includes('change-password')
    ? 'auth.changePassword'
    : active?.labelKey || 'nav.dashboard'

  const handleLogout = async () => {
    await logout()
    navigate('/login', { replace: true })
  }

  return (
    <header className="surface sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line px-4 sm:px-6">
      <button
        type="button"
        onClick={onMenuClick}
        aria-label="Open navigation"
        className="rounded-lg p-2 text-muted transition hover:bg-primary-50 hover:text-primary lg:hidden"
      >
        <Icon name="menu" />
      </button>

      <h1 className="flex-1 truncate text-base font-bold text-ink sm:text-lg">{t(titleKey)}</h1>

      <div className="flex items-center gap-2">
        <select
          aria-label={t('common.language')}
          value={language}
          onChange={(event) => setLanguage(event.target.value)}
          className="surface-muted hidden rounded-lg border border-line px-2.5 py-2 text-xs font-semibold text-ink outline-none focus:border-primary sm:block"
        >
          {languages.map((item) => (
            <option key={item.code} value={item.code}>
              {item.code.toUpperCase()}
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

        <div className="relative">
          <button
            type="button"
            onClick={() => setMenuOpen((open) => !open)}
            className="surface-muted flex items-center gap-2 rounded-xl border border-line px-3 py-2 text-xs font-semibold text-ink transition hover:border-primary"
          >
            <span className="flex h-6 w-6 items-center justify-center rounded-lg bg-primary text-[10px] font-black text-white dark:text-dark">
              {user?.name?.charAt(0)?.toUpperCase() || 'S'}
            </span>
            <span className="hidden max-w-28 truncate sm:block">{user?.name}</span>
            <Icon name="chevron" className={`h-3 w-3 transition ${menuOpen ? 'rotate-90' : ''}`} />
          </button>

          {menuOpen && (
            <div className="surface absolute end-0 top-12 z-30 w-56 rounded-xl border border-line p-2 shadow-card fade-in">
              <div className="border-b border-line px-3 py-2">
                <p className="truncate text-sm font-bold text-ink">{user?.name}</p>
                <p className="truncate text-xs text-muted">{user?.email}</p>
              </div>
              <Link
                to="/profile/change-password"
                onClick={() => setMenuOpen(false)}
                className="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-muted transition hover:bg-primary-50 hover:text-primary dark:hover:bg-primary-950/50"
              >
                <Icon name="key" className="h-4 w-4" />
                {t('auth.changePassword')}
              </Link>
              <button
                type="button"
                onClick={handleLogout}
                className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-sm text-muted transition hover:bg-primary-50 hover:text-primary dark:hover:bg-primary-950/50"
              >
                <Icon name="logout" className="h-4 w-4" />
                {t('auth.logout')}
              </button>
            </div>
          )}
        </div>
      </div>
    </header>
  )
}
