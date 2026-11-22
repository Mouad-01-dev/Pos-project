import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { supportedLanguages, translations } from '../i18n/translations'

const LANG_KEY = 'sellio.language'
const I18nContext = createContext(null)

function initialLanguage() {
  const saved = localStorage.getItem(LANG_KEY)
  if (supportedLanguages.some((language) => language.code === saved)) return saved
  const browserLanguage = navigator.language?.slice(0, 2).toLowerCase()
  return supportedLanguages.some((language) => language.code === browserLanguage)
    ? browserLanguage
    : 'en'
}

export function I18nProvider({ children }) {
  const [language, setLanguage] = useState(initialLanguage)

  const activeLanguage = useMemo(
    () => supportedLanguages.find((item) => item.code === language) || supportedLanguages[0],
    [language],
  )

  useEffect(() => {
    document.documentElement.lang = language
    document.documentElement.dir = activeLanguage.dir
    localStorage.setItem(LANG_KEY, language)
  }, [language, activeLanguage.dir])

  /** Translate a flat key and replace {placeholders} with supplied values. */
  const t = useCallback(
    (key, values = {}) => {
      let text = translations[language]?.[key] ?? translations.en[key] ?? key
      Object.entries(values).forEach(([name, value]) => {
        text = text.replaceAll(`{${name}}`, String(value))
      })
      return text
    },
    [language],
  )

  const value = useMemo(
    () => ({
      language,
      setLanguage,
      languages: supportedLanguages,
      direction: activeLanguage.dir,
      isRTL: activeLanguage.dir === 'rtl',
      t,
    }),
    [language, activeLanguage.dir, t],
  )

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>
}

export function useI18n() {
  const context = useContext(I18nContext)
  if (!context) throw new Error('useI18n must be used inside I18nProvider')
  return context
}
