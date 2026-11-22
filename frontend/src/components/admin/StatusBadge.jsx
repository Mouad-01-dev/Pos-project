import { useI18n } from '../../context/I18nContext'

/** Neutral blue/slate badge for any status value; never introduces new hues. */
export default function StatusBadge({ value }) {
  const { t } = useI18n()
  const key = String(value || '').toLowerCase()
  const label = t(`admin.status.${key}`) !== `admin.status.${key}` ? t(`admin.status.${key}`) : key

  return (
    <span className="inline-flex rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-semibold capitalize text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
      {label}
    </span>
  )
}
