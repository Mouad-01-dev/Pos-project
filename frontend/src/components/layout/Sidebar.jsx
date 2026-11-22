import { NavLink } from 'react-router-dom'
import Icon from '../ui/Icon'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { navigationByRole } from '../../utils/roles'

export default function Sidebar({ open, onClose }) {
  const { user } = useAuth()
  const { t, isRTL } = useI18n()
  const links = navigationByRole[user?.role] || []
  const hiddenTransform = isRTL ? 'translate-x-full' : '-translate-x-full'

  return (
    <>
      {open && (
        <button
          type="button"
          aria-label="Close navigation"
          className="fixed inset-0 z-30 bg-dark/40 lg:hidden"
          onClick={onClose}
        />
      )}
      <aside
        className={`surface fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-e border-line transition-transform duration-200 lg:translate-x-0 ${
          open ? 'translate-x-0' : hiddenTransform
        }`}
      >
        <div className="flex h-16 items-center gap-3 border-b border-line px-5">
          <img src="/brand/sellio.png" alt="Sellio" className="h-9 w-auto object-contain" />
          <span className="text-sm font-black text-ink">{t('app.name')}</span>
        </div>

        <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-5">
          {links.map((link) => (
            <NavLink
              key={link.to}
              to={link.to}
              end={link.end}
              onClick={onClose}
              className={({ isActive }) =>
                `flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition ${
                  isActive
                    ? 'bg-primary-50 text-primary dark:bg-primary-950/60 dark:text-primary-300'
                    : 'text-muted hover:bg-primary-50 hover:text-primary dark:hover:bg-primary-950/40'
                }`
              }
            >
              <Icon name={link.icon} className="h-5 w-5 shrink-0" />
              <span className="truncate">{t(link.labelKey)}</span>
            </NavLink>
          ))}
        </nav>

        <div className="border-t border-line p-4">
          <div className="surface-muted rounded-xl p-3">
            <p className="truncate text-sm font-bold text-ink">{user?.name}</p>
            <p className="mt-0.5 text-xs text-muted">{t(`role.${user?.role}`)}</p>
          </div>
        </div>
      </aside>
    </>
  )
}
