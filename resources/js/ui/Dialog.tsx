import { useId, type ReactNode } from 'react';

import { useT } from '@/i18n';

import { Button } from './Button';
import { useModal } from './useModal';

import './overlay.css';

interface DialogProps {
    readonly open: boolean;
    readonly onClose: () => void;
    /** The question: "Submit your quiz?" */
    readonly title: string;
    /** What will happen, and what can't be changed afterwards. */
    readonly description?: ReactNode;
    /** The safe button first, the action button last. */
    readonly actions: ReactNode;
    readonly children?: ReactNode;
}

export function Dialog({ open, onClose, title, description, actions, children }: DialogProps): ReactNode {
    const id = useId();
    const ref = useModal(open, onClose);

    if (!open) {
        return null;
    }

    return (
        <dialog
            ref={ref}
            className="k-dialog"
            aria-labelledby={`${id}-title`}
            aria-describedby={description === undefined ? undefined : `${id}-text`}
        >
            <h2 className="k-dialog__title" id={`${id}-title`}>
                {title}
            </h2>
            {description === undefined ? null : (
                <div className="k-dialog__text" id={`${id}-text`}>
                    {description}
                </div>
            )}
            {children === undefined ? null : <div className="k-dialog__body">{children}</div>}
            <div className="k-dialog__actions">{actions}</div>
        </dialog>
    );
}

type ConfirmDialogProps = Omit<DialogProps, 'actions' | 'children'> & {
    /** Repeats the verb of the title: "Submit quiz", never "OK". */
    readonly confirmLabel: string;
    readonly cancelLabel?: string;
    readonly destructive?: boolean;
    readonly busyLabel?: string | false;
    readonly onConfirm: () => void;
};

export function ConfirmDialog({
    confirmLabel,
    cancelLabel,
    destructive = false,
    busyLabel = false,
    onConfirm,
    ...dialog
}: ConfirmDialogProps): ReactNode {
    const t = useT();

    return (
        <Dialog
            {...dialog}
            actions={
                <>
                    <Button onClick={dialog.onClose}>{cancelLabel ?? t('ui.cancel')}</Button>
                    <Button variant={destructive ? 'danger' : 'primary'} busyLabel={busyLabel} onClick={onConfirm}>
                        {confirmLabel}
                    </Button>
                </>
            }
        />
    );
}
