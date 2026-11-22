import { useCallback, useEffect, useRef, useState } from 'react'

/** Small auto-dismissing status message used by admin screens. */
export function useStatus() {
  const [status, setStatus] = useState({ type: '', message: '' })
  const timer = useRef(null)

  useEffect(() => () => clearTimeout(timer.current), [])

  const show = useCallback((message, type = 'success') => {
    clearTimeout(timer.current)
    setStatus({ type, message })
    timer.current = setTimeout(() => setStatus({ type: '', message: '' }), 4000)
  }, [])

  const clear = useCallback(() => {
    clearTimeout(timer.current)
    setStatus({ type: '', message: '' })
  }, [])

  // Keep these stable: page load callbacks use them as effect dependencies.
  const success = useCallback((message) => show(message, 'success'), [show])
  const error = useCallback((message) => show(message, 'error'), [show])

  return { status, show, clear, success, error }
}
