import type { ReactNode } from 'react';

import { ButtonAnchor } from '@/ui';

import { useReportsT } from './words';

export function ExportLink({ href }: { readonly href: string }): ReactNode {
    const t = useReportsT();

    return (
        <ButtonAnchor icon="download" href={href}>
            {t('reports.export')}
        </ButtonAnchor>
    );
}
