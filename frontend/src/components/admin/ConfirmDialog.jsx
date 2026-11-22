import Button from '../ui/Button'
import Modal from '../ui/Modal'
import { useI18n } from '../../context/I18nContext'

export default function ConfirmDialog({ open, title, message, onConfirm, onClose, busy = false, confirmLabel }) {
  const { t } = useI18n()

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={title || t('common.confirm')}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
          <Button onClick={onConfirm} loading={busy}>{confirmLabel || t('common.confirm')}</Button>
        </>
      }
    >
      <p className="text-sm text-muted">{message}</p>
    </Modal>
  )
}
