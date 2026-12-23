import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Badge } from '@/ui';

import type { Part } from './types';
import { useGradesT } from './words';

/** Whether students see it, and whether it can still change. */
export function PartStatus({ part }: { readonly part: Part }): ReactNode {
    const t = useGradesT();
    const { deadline } = useFormat();

    return (
        <>
            {part.item?.isLocked === true ? <Badge icon="lock">{t('grades.locked')}</Badge> : null}
            {part.isShown ? (
                <Badge tone="success">{t('grades.released')}</Badge>
            ) : part.releaseState === 'scheduled' && part.releaseAt !== null ? (
                <Badge tone="info" icon="clock">
                    {t('grades.released_on', { at: deadline(part.releaseAt) })}
                </Badge>
            ) : (
                <Badge>{t('grades.not_released')}</Badge>
            )}
        </>
    );
}
