import { useEffect, useEffectEvent, useId, useState, type ReactNode } from 'react';

import { useT } from '@/i18n';

import { Button } from './Button';
import { Icon } from './Icon';

import './navigation.css';
import './quiz.css';

export interface QuizOption {
    readonly value: string;
    readonly label: ReactNode;
}

interface QuizQuestionProps {
    readonly number: number;
    readonly total: number;
    readonly points: number;
    readonly stem: ReactNode;
    readonly options: readonly QuizOption[];
    /** Checkboxes in place of radio buttons. */
    readonly multiple?: boolean;
    readonly value: readonly string[];
    readonly onChange: (value: readonly string[]) => void;
    readonly flagged: boolean;
    readonly onFlag: (flagged: boolean) => void;
    /** Save status, timer and the Previous and Next buttons. */
    readonly footer?: ReactNode;
}

const markers = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

export function QuizQuestion({
    number,
    total,
    points,
    stem,
    options,
    multiple = false,
    value,
    onChange,
    flagged,
    onFlag,
    footer,
}: QuizQuestionProps): ReactNode {
    const t = useT();
    const id = useId();

    const toggle = (option: string, checked: boolean): void => {
        if (multiple) {
            onChange(checked ? [...value, option] : value.filter((chosen) => chosen !== option));
        } else {
            onChange([option]);
        }
    };

    return (
        <article className="k-question" aria-labelledby={`${id}-stem`}>
            <div className="k-question__head">
                <span>
                    {t('ui.question_of', { number, total })} · {t.plural('ui.points', points)}
                </span>
                <Button
                    variant="ghost"
                    size="sm"
                    icon="flag"
                    aria-pressed={flagged}
                    onClick={() => {
                        onFlag(!flagged);
                    }}
                >
                    {flagged ? t('ui.flagged') : t('ui.flag')}
                </Button>
            </div>
            <div className="k-question__stem" id={`${id}-stem`}>
                {stem}
            </div>
            <fieldset className="k-options" aria-labelledby={`${id}-stem`}>
                {options.map((option, index) => (
                    <label key={option.value} className="k-option">
                        <input
                            type={multiple ? 'checkbox' : 'radio'}
                            name={id}
                            value={option.value}
                            checked={value.includes(option.value)}
                            onChange={(event) => {
                                toggle(option.value, event.target.checked);
                            }}
                        />
                        <span className="k-option__marker" aria-hidden="true">
                            {markers.charAt(index)}
                        </span>
                        <span>{option.label}</span>
                    </label>
                ))}
            </fieldset>
            {footer === undefined ? null : <div className="k-question__foot">{footer}</div>}
        </article>
    );
}

export function SaveStatus({ text }: { readonly text: string }): ReactNode {
    return (
        <span className="k-saved">
            <Icon name="check" size="sm" />
            {text}
        </span>
    );
}

interface QuizTimerProps {
    /** From the server, in milliseconds since 1970. */
    readonly deadline: number;
    /** The server's clock when the page was sent. The device clock is never trusted. */
    readonly serverNow: number;
    readonly onWarning?: (minutesLeft: 5 | 1) => void;
    readonly onExpire: () => void;
}

function pad(value: number): string {
    return String(value).padStart(2, '0');
}

function clockText(seconds: number): string {
    const hours = Math.floor(seconds / 3600);
    const rest = `${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}`;

    return hours > 0 ? `${hours}:${rest}` : rest;
}

/**
 * Counts with performance.now(), which nobody can change from the phone's settings. It can
 * pause while a device sleeps, so pass the fresh deadline and serverNow from every autosave
 * response: the count restarts from them. The server still decides when the attempt ends.
 */
export function QuizTimer({ deadline, serverNow, onWarning, onExpire }: QuizTimerProps): ReactNode {
    const t = useT();
    const [seconds, setSeconds] = useState(() => Math.max(0, Math.ceil((deadline - serverNow) / 1000)));

    const warn = useEffectEvent((minutes: 5 | 1) => onWarning?.(minutes));
    const expire = useEffectEvent(() => {
        onExpire();
    });

    useEffect(() => {
        const startedAt = performance.now();
        let previous = Math.ceil((deadline - serverNow) / 1000);

        const tick = (): void => {
            const left = Math.max(0, Math.ceil((deadline - serverNow - (performance.now() - startedAt)) / 1000));

            for (const minutes of [5, 1] as const) {
                if (previous > minutes * 60 && left <= minutes * 60 && left > 0) {
                    warn(minutes);
                }
            }

            previous = left;
            setSeconds(left);

            if (left === 0) {
                clearInterval(timer);
                expire();
            }
        };

        const timer = setInterval(tick, 1000);
        document.addEventListener('visibilitychange', tick);

        return () => {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', tick);
        };
    }, [deadline, serverNow]);

    return (
        <span className="k-timer" role="timer" aria-label={t.plural('ui.minutes_left', Math.ceil(seconds / 60))}>
            <Icon name="clock" size="sm" />
            <bdi dir="ltr">{clockText(seconds)}</bdi>
        </span>
    );
}

interface QuestionMapProps {
    readonly current: number;
    readonly questions: readonly { readonly answered: boolean; readonly flagged: boolean }[];
    readonly onSelect: (number: number) => void;
}

/** Jumps to any question. Numbers count from 1. */
export function QuestionMap({ current, questions, onSelect }: QuestionMapProps): ReactNode {
    const t = useT();

    return (
        <ol className="k-question-map" aria-label={t('ui.question_map')}>
            {questions.map(({ answered, flagged }, index) => {
                const number = index + 1;
                const words = [
                    t('ui.question_number', { number }),
                    answered ? t('ui.answered') : t('ui.not_answered'),
                    ...(flagged ? [t('ui.flagged')] : []),
                ];

                return (
                    <li key={number}>
                        <button
                            type="button"
                            className="k-page"
                            data-answered={answered}
                            aria-current={number === current ? 'step' : undefined}
                            aria-label={words.join(', ')}
                            onClick={() => {
                                onSelect(number);
                            }}
                        >
                            {number}
                            {flagged ? <Icon name="flag" size="sm" /> : null}
                        </button>
                    </li>
                );
            })}
        </ol>
    );
}
