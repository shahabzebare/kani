import { createContext, use, useCallback, useEffect, useRef, useState, type ReactNode } from 'react';

import { Icon, type IconName } from './Icon';

import './overlay.css';

export interface ToastInput {
    readonly text: string;
    readonly icon?: IconName;
    readonly action?: { readonly label: string; readonly onSelect: () => void };
    /** Milliseconds. Never shorter than 6 seconds. */
    readonly duration?: number;
}

type ToastItem = ToastInput & {
    readonly id: number;
};

const shortest = 6000;
const ToastContext = createContext<((toast: ToastInput) => void) | null>(null);

export function ToastProvider({ children }: { readonly children: ReactNode }): ReactNode {
    const [toasts, setToasts] = useState<readonly ToastItem[]>([]);
    const nextId = useRef(0);

    const show = useCallback((toast: ToastInput): void => {
        nextId.current += 1;
        const id = nextId.current;
        setToasts((current) => [...current.slice(-2), { ...toast, id }]);
    }, []);

    const remove = useCallback((id: number): void => {
        setToasts((current) => current.filter((toast) => toast.id !== id));
    }, []);

    return (
        <ToastContext value={show}>
            {children}
            <div className="k-toasts" role="status">
                {toasts.map((toast) => (
                    <ToastRow key={toast.id} toast={toast} onRemove={remove} />
                ))}
            </div>
        </ToastContext>
    );
}

function ToastRow({ toast, onRemove }: { readonly toast: ToastItem; readonly onRemove: (id: number) => void }): ReactNode {
    const [paused, setPaused] = useState(false);
    const { id, duration = shortest } = toast;

    useEffect(() => {
        if (paused) {
            return undefined;
        }

        const timer = setTimeout(() => {
            onRemove(id);
        }, Math.max(shortest, duration));

        return () => {
            clearTimeout(timer);
        };
    }, [duration, id, onRemove, paused]);

    const pause = (): void => {
        setPaused(true);
    };
    const resume = (): void => {
        setPaused(false);
    };

    return (
        <div className="k-toast" onPointerEnter={pause} onPointerLeave={resume} onFocus={pause} onBlur={resume}>
            <Icon name={toast.icon ?? 'check'} />
            <span className="k-toast__text">{toast.text}</span>
            {toast.action === undefined ? null : (
                <button
                    type="button"
                    className="k-toast__action"
                    onClick={() => {
                        toast.action?.onSelect();
                        onRemove(id);
                    }}
                >
                    {toast.action.label}
                </button>
            )}
        </div>
    );
}

/** `toast({ text: 'Grades released to 42 students', action: { label: 'Undo', onSelect } })` */
export function useToast(): (toast: ToastInput) => void {
    const show = use(ToastContext);

    if (show === null) {
        throw new Error('Wrap the page in <ToastProvider> before showing a toast.');
    }

    return show;
}
