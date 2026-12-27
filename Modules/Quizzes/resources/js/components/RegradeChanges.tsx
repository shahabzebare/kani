import type { ReactNode } from 'react';

import { Stack } from '@/ui';

import type { Regrade } from './types';
import { useQuizT } from './words';

/** What a regrade does to each question. */
export function RegradeChanges({ regrade }: { readonly regrade: Regrade }): ReactNode {
    const t = useQuizT();

    return (
        <Stack gap={2}>
            {regrade.changes.map(({ questionId, correction, name, number }) => (
                <div key={questionId}>
                    <bdi>{number === null ? name : `${number}. ${name}`}</bdi>
                    {': '}
                    <strong>{t(`quizzes.regrade.done.${correction}`)}</strong>
                </div>
            ))}
        </Stack>
    );
}
