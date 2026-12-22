import { useEffect, useEffectEvent, useRef, type RefObject } from 'react';

/**
 * Drives a native <dialog>. The browser gives us the focus trap, the inert page behind,
 * Escape to close and focus return, on every device, with no library.
 *
 * Pass 'backdrop' where a press outside should close it too. Leave it out for dialogs with
 * a decision or a form, so a stray tap loses nothing.
 */
export function useModal(open: boolean, onClose: () => void, dismiss?: 'backdrop'): RefObject<HTMLDialogElement | null> {
    const ref = useRef<HTMLDialogElement>(null);

    const close = useEffectEvent(() => {
        onClose();
    });

    useEffect(() => {
        const dialog = ref.current;

        if (dialog === null || !open) {
            return undefined;
        }

        const onCancel = (event: Event): void => {
            event.preventDefault();
            close();
        };
        const onClick = (event: MouseEvent): void => {
            if (dismiss === 'backdrop' && event.target === dialog) {
                close();
            }
        };

        dialog.addEventListener('cancel', onCancel);
        dialog.addEventListener('click', onClick);
        dialog.showModal();
        const root = document.documentElement;
        const previous = root.style.overflow;
        root.style.overflow = 'hidden';

        return () => {
            root.style.overflow = previous;
            dialog.removeEventListener('cancel', onCancel);
            dialog.removeEventListener('click', onClick);
            dialog.close();
        };
    }, [open, dismiss]);

    return ref;
}
