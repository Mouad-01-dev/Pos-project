import Card from '../../components/ui/Card'
import Icon from '../../components/ui/Icon'
import { useI18n } from '../../context/I18nContext'

export default function PlaceholderPage({ titleKey, step = 2, icon = 'dashboard' }) {
  const { t } = useI18n()

  return (
    <Card className="mx-auto max-w-2xl p-10 text-center fade-in">
      <span className="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-50 text-primary dark:bg-primary-950/60">
        <Icon name={icon} className="h-7 w-7" />
      </span>
      <h1 className="text-2xl font-bold text-ink">{t(titleKey)}</h1>
      <p className="mx-auto mt-3 max-w-lg text-sm leading-relaxed text-muted">
        {t('placeholder.description', { step })}
      </p>
      <div className="mx-auto mt-6 h-1.5 w-24 rounded-full bg-primary-200 dark:bg-primary-900" />
    </Card>
  )
}
