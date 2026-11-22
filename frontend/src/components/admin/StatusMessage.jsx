export default function StatusMessage({ status }) {
  if (!status?.message) return null

  return (
    <div
      role={status.type === 'error' ? 'alert' : 'status'}
      className="rounded-xl border border-primary-200 bg-primary-50 px-4 py-3 text-sm font-medium text-primary-800 dark:border-primary-800 dark:bg-primary-950/60 dark:text-primary-200 fade-in"
    >
      {status.message}
    </div>
  )
}
