import type { ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';

import type { HistoryChange, HistoryLine } from './types';
import { useGradesT, type GradesKey } from './words';

import './gradebook.css';

const types: Readonly<Record<string, GradesKey>> = {
    mark_set: 'grades.event.mark_set',
    mark_cleared: 'grades.event.mark_cleared',
    override_set: 'grades.event.override_set',
    override_cleared: 'grades.event.override_cleared',
    excluded: 'grades.event.excluded',
    included: 'grades.event.included',
    withheld: 'grades.event.withheld',
    unwithheld: 'grades.event.unwithheld',
    absent_set: 'grades.event.absent_set',
    feedback_set: 'grades.event.feedback_set',
    released: 'grades.event.released',
    hidden: 'grades.event.hidden',
    scheduled: 'grades.event.scheduled',
    locked: 'grades.event.locked',
    unlocked: 'grades.event.unlocked',
    max_rescaled: 'grades.event.max_rescaled',
    item_created: 'grades.event.item_created',
    item_changed: 'grades.event.item_changed',
    item_removed: 'grades.event.item_removed',
    category_created: 'grades.event.category_created',
    category_changed: 'grades.event.category_changed',
    category_removed: 'grades.event.category_removed',
    gradebook_changed: 'grades.event.gradebook_changed',
};

const fields: Readonly<Record<string, GradesKey>> = {
    feedback: 'grades.feedback',
    name: 'grades.field.name',
    category_id: 'grades.field.category',
    parent_id: 'grades.field.category',
    max_points: 'grades.field.max',
    pass_points: 'grades.field.pass',
    weight: 'grades.field.weight',
    code: 'grades.field.code',
    is_extra_credit: 'grades.field.extra',
    counts_towards_total: 'grades.field.counts',
    lock_at: 'grades.field.lock_at',
    aggregation: 'grades.field.aggregation',
    drop_lowest: 'grades.field.drop',
    release_at: 'grades.field.release_at',
    pass_percent: 'grades.field.pass_percent',
    display_decimals: 'grades.field.decimals',
    allow_over_max: 'grades.field.over_max',
};

const values: Readonly<Record<string, GradesKey>> = {
    weighted: 'grades.aggregation.weighted',
    points: 'grades.aggregation.points',
    absent: 'grades.flag.absent',
};

const moments: ReadonlySet<string> = new Set(['lock_at', 'release_at']);

function useValueText(): (change: HistoryChange, value: HistoryChange['old']) => string {
    const t = useGradesT();
    const { deadline } = useFormat();

    return ({ field }, value) => {
        if (value === null || value === '') {
            return '–';
        }

        if (typeof value === 'boolean') {
            return t(value ? 'grades.yes' : 'grades.no');
        }

        if (moments.has(field)) {
            return deadline(value);
        }

        const word = field === 'aggregation' || field === 'flag' ? values[value] : undefined;

        return word === undefined ? value : t(word);
    };
}

interface HistoryListProps {
    readonly lines: readonly HistoryLine[];
    /** Leaves out the student and the column where the page is about one mark. */
    readonly isOneMark?: boolean;
}

export function HistoryList({ lines, isOneMark = false }: HistoryListProps): ReactNode {
    const t = useGradesT();
    const { deadline } = useFormat();
    const valueText = useValueText();

    return (
        <ol className="k-history">
            {lines.map((line) => {
                const type = types[line.type];
                const about = [line.student, line.part === '' ? t('grades.history.removed_column') : line.part].filter((name) => name !== null);

                return (
                    <li key={line.id}>
                        <p>
                            <strong>{type === undefined ? line.type : t(type)}</strong>
                            {isOneMark || about.length === 0 ? null : ` · ${joinFacts(about)}`}
                        </p>
                        {line.changes.length === 0 ? null : (
                            <ul className="k-history__changes">
                                {line.changes.map((change) => {
                                    const field = fields[change.field];

                                    return (
                                        <li key={change.field}>
                                            {field === undefined ? null : `${t(field)}: `}
                                            {change.old === null ? null : (
                                                <>
                                                    <span className="k-visually-hidden">{t('grades.history.before')} </span>
                                                    <bdi className="k-old">{valueText(change, change.old)}</bdi>{' '}
                                                    <span className="k-visually-hidden">{t('grades.history.after')} </span>
                                                </>
                                            )}
                                            <bdi>{valueText(change, change.new)}</bdi>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                        {line.reason === null ? null : <p>{t('grades.reason_is', { reason: line.reason })}</p>}
                        <p className="k-note">
                            {joinFacts([line.actor ?? t(line.source === 'schedule' ? 'grades.history.schedule' : 'grades.history.automatic'), deadline(line.at)])}
                        </p>
                    </li>
                );
            })}
        </ol>
    );
}
