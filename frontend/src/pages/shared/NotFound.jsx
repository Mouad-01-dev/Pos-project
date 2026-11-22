import { Link } from 'react-router-dom'
import Button from '../../components/ui/Button'
import Card from '../../components/ui/Card'
import { useAuth } from '../../context/AuthContext'
import { useI18n } from '../../context/I18nContext'
import { homePathForRole } from '../../utils/roles'

export default function NotFound() {
  const { user } = useAuth()
  const { t } = useI18n()

  return (
    <Card className="mx-auto max-w-lg p-10 text-center">
      <p className="text-5xl font-black text-primary">404</p>
      <h1 className="mt-4 text-xl font-bold text-ink">{t('errors.notFound')}</h1>
      <Link to={homePathForRole(user?.role)} className="mt-6 inline-block">
        <Button>{t('common.back')}</Button>
      </Link>
    </Card>
  )
}
