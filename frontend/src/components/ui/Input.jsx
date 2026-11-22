import { forwardRef, useId } from 'react'

const Input = forwardRef(function Input(
  { label, error, id, endAdornment, startAdornment, className = '', ...props },
  ref,
) {
  const generatedId = useId()
  const inputId = id || generatedId

  return (
    <div className="w-full">
      {label && (
        <label htmlFor={inputId} className="mb-1.5 block text-xs font-semibold text-muted">
          {label}
        </label>
      )}
      <div className="relative">
        {startAdornment && (
          <span className="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-muted">
            {startAdornment}
          </span>
        )}
        <input
          ref={ref}
          id={inputId}
          className={`input-field ${startAdornment ? 'ps-10' : ''} ${endAdornment ? 'pe-12' : ''} ${className}`}
          aria-invalid={Boolean(error)}
          aria-describedby={error ? `${inputId}-error` : undefined}
          {...props}
        />
        {endAdornment && (
          <span className="absolute inset-y-0 end-0 flex items-center pe-2">{endAdornment}</span>
        )}
      </div>
      {error && (
        <p id={`${inputId}-error`} className="mt-1.5 text-xs font-medium text-primary-700 dark:text-primary-300">
          {error}
        </p>
      )}
    </div>
  )
})

export default Input
