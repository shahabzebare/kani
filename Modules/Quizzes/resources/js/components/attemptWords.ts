import type { BadgeTone } from '@/ui';

import type { AttemptState } from './types';

export const stateTones: Readonly<Record<AttemptState, BadgeTone>> = {
    in_progress: 'info',
    submitted: 'neutral',
    needs_grading: 'warning',
    graded: 'success',
};
