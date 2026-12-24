import { useFormat } from '@/i18n';

import type { LateRules, LateStep } from './types';
import { useAssignmentT } from './words';

interface LateWords {
    /** "26 hours" */
    readonly duration: (minutes: number) => string;
    /** "26 hours late" */
    readonly lateBy: (seconds: number) => string;
    /** "up to 2 days late: 5%" */
    readonly step: (step: LateStep, isOnly: boolean) => string;
    /** All the steps on one line. */
    readonly rules: (steps: readonly LateStep[]) => string;
    /** "Rules of the College of Science" */
    readonly source: (rules: LateRules) => string;
}

const hour = 60;
const day = 24 * hour;

/** Everything about late work, in words. */
export function useLateWords(): LateWords {
    const t = useAssignmentT();
    const { number } = useFormat();

    const exact = (minutes: number): string => {
        if (minutes % day === 0) {
            return t.plural('assignments.time.days', minutes / day);
        }

        return minutes % hour === 0 ? t.plural('assignments.time.hours', minutes / hour) : t.plural('assignments.time.minutes', minutes);
    };

    /** Rounds down, so that nobody reads more than the truth. */
    const duration = (minutes: number): string => {
        if (minutes >= 2 * day) {
            return exact(Math.floor(minutes / day) * day);
        }

        return minutes >= hour ? t.plural('assignments.time.hours', Math.floor(minutes / hour)) : t.plural('assignments.time.minutes', Math.max(1, Math.floor(minutes)));
    };

    const step = ({ upToMinutes, percent }: LateStep, isOnly: boolean): string => {
        // The minus is part of the value, so that it stays on its left in right-to-left sentences.
        const loses = { percent: `${percent > 0 ? '−' : ''}${number(percent)}%` };

        if (upToMinutes === null) {
            return isOnly ? t('assignments.late.any', { percent: `${number(percent)}%` }) : t('assignments.late.later', loses);
        }

        return t('assignments.late.up_to', { ...loses, time: exact(upToMinutes) });
    };

    return {
        duration,
        lateBy: (seconds) => t('assignments.late.by', { time: duration(seconds / 60) }),
        step,
        rules: (steps) => steps.map((each) => step(each, steps.length === 1)).join(' · '),
        source: ({ scope, unit }) => (unit === null ? t(`assignments.late.from_${scope}`) : t('assignments.late.from_unit', { unit })),
    };
}
