import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Badge, StatusBadge } from '@/ui';

import { useLateWords } from './lateWords';
import type { Assignment } from './types';
import { useAssignmentT } from './words';

import './assignment.css';

interface AssignmentFactsProps {
    readonly assignment: Assignment;
    /** True for a student who still has to hand something in. */
    readonly isWaiting: boolean;
}

/** When, how many points, and what may be handed in. */
export function AssignmentFacts({ assignment, isWaiting }: AssignmentFactsProps): ReactNode {
    const t = useAssignmentT();
    const { deadline, fileSize, number } = useFormat();
    const late = useLateWords();
    const [now] = useState(() => Date.now());
    const { opensAt, dueAt, cutoffAt, isExtended, maxPoints, acceptsFiles, acceptsText, maxFiles, maxFileBytes, allowedExtensions, wordLimit, lateRules } = assignment;
    const minutesLeft = dueAt === null ? null : (Date.parse(dueAt) - now) / 60_000;

    return (
        <dl className="k-facts">
            {opensAt !== null && Date.parse(opensAt) > now ? <Fact label={t('assignments.facts.opens')}>{deadline(opensAt)}</Fact> : null}
            <Fact label={t('assignments.facts.due')}>
                {dueAt === null ? t('assignments.facts.no_due') : deadline(dueAt)}
                {isExtended ? <Badge tone="info">{t('assignments.extensions.badge')}</Badge> : null}
                {isWaiting && minutesLeft !== null && minutesLeft < 0 ? <StatusBadge status="overdue" /> : null}
                {isWaiting && minutesLeft !== null && minutesLeft >= 0 ? <Badge icon="clock">{t('assignments.facts.left', { time: late.duration(minutesLeft) })}</Badge> : null}
            </Fact>
            {cutoffAt === null ? null : <Fact label={t('assignments.facts.cutoff')}>{deadline(cutoffAt)}</Fact>}
            <Fact label={t('assignments.facts.points')}>{maxPoints === null ? t('assignments.facts.feedback_only') : number(maxPoints)}</Fact>
            {acceptsFiles ? (
                <Fact label={t('assignments.facts.files')}>
                    {t.plural('assignments.facts.files_limit', maxFiles, { size: fileSize(maxFileBytes) })}
                    {allowedExtensions.length === 0 ? null : (
                        <bdi dir="ltr" className="k-facts__note">
                            {allowedExtensions.map((extension) => extension.toUpperCase()).join(', ')}
                        </bdi>
                    )}
                </Fact>
            ) : null}
            {acceptsText ? (
                <Fact label={t('assignments.facts.text')}>
                    {wordLimit === null ? t('assignments.facts.text_any') : t.plural('assignments.facts.text_limit', wordLimit)}
                </Fact>
            ) : null}
            {lateRules === null ? null : <Fact label={t('assignments.facts.late')}>{late.rules(lateRules.steps)}</Fact>}
        </dl>
    );
}

function Fact({ label, children }: { readonly label: string; readonly children: ReactNode }): ReactNode {
    return (
        <div>
            <dt>{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}
