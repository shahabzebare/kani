import { useId, type ReactNode } from 'react';

import { useT } from '@/i18n';

import { Button } from './Button';
import { Icon } from './Icon';
import { Row } from './Layout';

import './feedback.css';

interface AISuggestionProps {
    /** A suggested grade such as "7 / 10". */
    readonly score?: string;
    /** What it was based on: "against the Assignment 2 rubric". */
    readonly basis: string;
    readonly children: ReactNode;
    /** Names the result: "Use this score". Nothing is saved until a person presses it. */
    readonly acceptLabel: string;
    readonly onAccept: () => void;
    readonly onEdit?: () => void;
    readonly onDismiss: () => void;
}

/** The only place AI output may appear. A teacher decides; students never see it. */
export function AISuggestion({ score, basis, children, acceptLabel, onAccept, onEdit, onDismiss }: AISuggestionProps): ReactNode {
    const t = useT();
    const labelId = useId();

    return (
        <section className="k-ai" aria-labelledby={labelId}>
            <p className="k-ai__label" id={labelId}>
                <Icon name="sparkle" size="sm" />
                {t('ui.ai_label')}
            </p>
            <Row gap={2}>
                {score === undefined ? null : (
                    <bdi dir="ltr" className="k-ai__score">
                        {score}
                    </bdi>
                )}
                <span className="k-ai__note">{basis}</span>
            </Row>
            <div>{children}</div>
            <Row>
                <Button variant="primary" onClick={onAccept}>
                    {acceptLabel}
                </Button>
                {onEdit === undefined ? null : <Button onClick={onEdit}>{t('ui.edit')}</Button>}
                <Button variant="ghost" onClick={onDismiss}>
                    {t('ui.dismiss')}
                </Button>
            </Row>
            <p className="k-ai__note">{t('ui.ai_note')}</p>
        </section>
    );
}
