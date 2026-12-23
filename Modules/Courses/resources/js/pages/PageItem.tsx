import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Prose } from '@/ui';

import { ItemPage } from '../components/ItemPage';
import type { ItemPageProps } from '../components/types';
import { useCourseT } from '../components/words';

type PageItemProps = ItemPageProps & {
    readonly body: string;
    readonly showLastModified: boolean;
};

export default function PageItem({ body, showLastModified, ...props }: PageItemProps): ReactNode {
    const t = useCourseT();
    const { deadline } = useFormat();

    return (
        <ItemPage {...props}>
            <Prose html={body} />
            {showLastModified ? <p className="k-field__hint">{t('courses.item.changed', { date: deadline(props.item.updatedAt) })}</p> : null}
        </ItemPage>
    );
}
