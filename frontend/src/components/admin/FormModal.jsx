import { useId } from 'react'
import Button from '../ui/Button'
import Modal from '../ui/Modal'
import { useI18n } from '../../context/I18nContext'

/** Modal with a submit button bound to the form rendered in children. */
export default function FormModal({
  open,
  onClose,
  title,
  onSubmit,
  saving = false,
  submitLabel,
  size = 'md',
  children,
}) {
  const { t } = useI18n()
  const formId = useId()

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={title}
      size={size}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
          <Button type="submit" form={formId} loading={saving}>{submitLabel || t('common.save')}</Button>
        </>
      }
    >
      <form id={formId} onSubmit={onSubmit} className="max-h-[60vh] space-y-4 overflow-y-auto pe-1">
        {children}
      </form>
    </Modal>
  )
}
