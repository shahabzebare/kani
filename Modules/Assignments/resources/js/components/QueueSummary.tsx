import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { ButtonLink, Card, Details, Stack } from '@/ui';

import type { QueueCounts } from './types';
import { useAssignmentT } from './words';

/** What waits for the teacher, on the page of the assignment. */
export function QueueSummary({ counts, url }: { readonly counts: QueueCounts; readonly url: string }): ReactNode {
    const t = useAssignmentT();
    const { number } = useFormat();
    const shown = [
        ['needs_grading', counts.needsGrading],
        ['graded', counts.graded],
        ['not_released', counts.notReleased],
        ['not_submitted', counts.notSubmitted],
    ] as const;

    return (
        <Card title={t('assignments.queue.title')}>
            <Stack gap={4}>
                <Details items={shown.map(([key, count]) => ({ key, label: t(`assignments.queue.${key}`), value: number(count) }))} />
                <div>
                    <ButtonLink variant="primary" href={url}>
                        {t('assignments.queue.open')}
                    </ButtonLink>
                </div>
            </Stack>
        </Card>
    );
}
