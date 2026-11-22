import { Link } from 'react-router-dom'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import Icon from '../../components/ui/Icon'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { homePathForRole } from '../../utils/roles'

export default function Unauthorized() {
  const { user } = useAuth()
  const { t } = useI18n()

  return (
    <Card className="mx-auto max-w-lg p-10 text-center">
      <span className="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-50 text-primary dark:bg-primary-950/60">
        <Icon name="key" className="h-7 w-7" />
      </span>
      <h1 className="text-2xl font-bold text-ink">{t('unauthorized.title')}</h1>
      <p className="mt-3 text-sm text-muted">{t('unauthorized.description')}</p>
      <Link to={homePathForRole(user?.role)} className="mt-6 inline-block">
        <Button>{t('unauthorized.back')}</Button>
      </Link>
    </Card>
  )
}
