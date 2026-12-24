import type { ReactNode } from 'react';

import { Icon, type IconName } from '@/ui';

import type { Cell, CellFlag, GradebookRow } from './types';
import { useGradesT } from './words';

import './gradebook.css';

/** A picture where the mark needs the room, a word where it takes the place of the mark. */
const looks = {
    excluded: null,
    absent: null,
    withheld: 'lock',
    dropped: 'arrow-back',
    override: 'edit',
    activity_changed: 'warning',
    provisional: 'clock',
    below_pass: 'flag',
    feedback: 'message',
} as const satisfies Record<CellFlag, IconName | null>;

const order: readonly CellFlag[] = ['excluded', 'absent', 'withheld', 'dropped', 'override', 'activity_changed', 'provisional', 'below_pass', 'feedback'];

function FlagMark({ flag }: { readonly flag: CellFlag }): ReactNode {
    const t = useGradesT();
    const icon = looks[flag];

    return icon === null ? (
        <span className="k-flag k-flag--word">{t(`grades.flag.${flag}`)}</span>
    ) : (
        <span className={`k-flag k-flag--${flag}`} title={t(`grades.flag.${flag}`)}>
            <Icon name={icon} size="sm" />
            <span className="k-visually-hidden">{t(`grades.flag.${flag}`)}</span>
        </span>
    );
}

export function Flags({ flags }: { readonly flags: readonly CellFlag[] }): ReactNode {
    return order.filter((flag) => flags.includes(flag)).map((flag) => <FlagMark key={flag} flag={flag} />);
}

/** Says what the pictures on this page mean, and no others. */
export function FlagLegend({ rows, columnIds }: { readonly rows: readonly GradebookRow[]; readonly columnIds: readonly number[] }): ReactNode {
    const t = useGradesT();
    const used = new Set(rows.flatMap(({ cells }) => columnIds.flatMap((id) => cells[id]?.flags ?? [])));
    const shown = order.filter((flag) => looks[flag] !== null && used.has(flag));

    return shown.length === 0 ? null : (
        <ul className="k-legend" aria-label={t('grades.legend')}>
            {shown.map((flag) => (
                <li key={flag}>
                    <Icon name={looks[flag] ?? 'info'} size="sm" />
                    {t(`grades.flag.${flag}`)}
                </li>
            ))}
        </ul>
    );
}

/** A missing mark is a dash, never 0. An excluded or absent one says so. */
export function markText({ points, flags }: Pick<Cell, 'points' | 'flags'>): string {
    return points === null || flags.includes('absent') ? (flags.includes('excluded') || flags.includes('absent') ? '' : '–') : points;
}
