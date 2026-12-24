import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { errorLayout } from '@/shell';
import { ButtonLink, EmptyState } from '@/ui';

/** "No access" and "not found". The server chooses it in ShowErrorPage. */
export default function ErrorPage({ status }: { readonly status: 403 | 404 }): ReactNode {
    const t = useT();
    const { navigation } = usePage().props;
    const forbidden = status === 403;
    const title = t(forbidden ? 'error.forbidden_title' : 'error.not_found_title');

    return (
        <>
            <Head title={title} />
            <EmptyState
                heading="h1"
                title={title}
                actions={
                    <ButtonLink variant="primary" href={navigation.primary[0]?.href ?? '/'}>
                        {t('error.home')}
                    </ButtonLink>
                }
            >
                {t(forbidden ? 'error.forbidden_text' : 'error.not_found_text')}
            </EmptyState>
        </>
    );
}

ErrorPage.layout = errorLayout;
