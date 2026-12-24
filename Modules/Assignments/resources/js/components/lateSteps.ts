import type { LateStep } from './types';

const minutesIn = { minutes: 1, hours: 60, days: 1440 } as const;

export interface DraftStep {
    /** Names the row while the page is open. */
    readonly key: number;
    readonly amount: string;
    readonly unit: keyof typeof minutesIn;
    readonly percent: string;
}

interface DraftRules {
    readonly steps: readonly DraftStep[];
    readonly finalPercent: string;
}

function split(minutes: number): Pick<DraftStep, 'amount' | 'unit'> {
    const unit = (['days', 'hours'] as const).find((each) => minutes % minutesIn[each] === 0) ?? 'minutes';

    return { amount: String(minutes / minutesIn[unit]), unit };
}

/** The saved steps as fields. The last one, for everything later, has a field of its own. */
export function fromSteps(steps: readonly LateStep[]): { steps: readonly DraftStep[]; finalPercent: string } {
    return {
        steps: steps.flatMap(({ upToMinutes, percent }, key) => (upToMinutes === null ? [] : [{ key, ...split(upToMinutes), percent: String(percent) }])),
        finalPercent: String(steps.find(({ upToMinutes }) => upToMinutes === null)?.percent ?? ''),
    };
}

/** LateRulesFormData, as the server reads it. */
export function toSteps({ steps, finalPercent }: DraftRules): { readonly steps: readonly { readonly upToMinutes: number; readonly percent: number }[]; readonly finalPercent: number } {
    return {
        steps: steps.map(({ amount, unit, percent }) => ({ upToMinutes: Number(amount) * minutesIn[unit], percent: Number(percent) })),
        finalPercent: Number(finalPercent),
    };
}
