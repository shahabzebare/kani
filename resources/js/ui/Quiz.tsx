import { useEffect, useEffectEvent, useState, type ReactNode } from 'react';

import { useT } from '@/i18n';

import { Button } from './Button';
import { Icon } from './Icon';

import './navigation.css';
import './quiz.css';

interface QuestionCardProps {
    readonly number: number;
    readonly total: number | null;
    /** Null where it may not be shown. */
    readonly points: number | null;
    /** The id for the text of the question, which names the answer below it. */
    readonly stemId: string;
    readonly stem: ReactNode;
    /** Left out where nothing can be flagged, such as in a review. */
    readonly flagged?: boolean;
    readonly onFlag?: (flagged: boolean) => void;
    /** More about the question on the right of its number, such as the result. */
    readonly badge?: ReactNode;
    /** The answer. */
    readonly children: ReactNode;
    readonly footer?: ReactNode;
}

export function QuestionCard({ number, total, points, stemId, stem, flagged = false, onFlag, badge, children, footer }: QuestionCardProps): ReactNode {
    const t = useT();

    return (
        <article className="k-question" aria-labelledby={stemId} id={`question-${number}`}>
            <div className="k-question__head">
                <span>
                    {total === null ? t('ui.question_number', { number }) : t('ui.question_of', { number, total })}
                    {points === null ? null : ` · ${t.plural('ui.points', points)}`}
                </span>
                {badge}
                {onFlag === undefined ? null : (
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
                )}
            </div>
            <div className="k-question__stem" id={stemId}>
                {stem}
            </div>
            {children}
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
