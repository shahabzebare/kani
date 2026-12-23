import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { isLocale, localeInfo, locales, useT } from '@/i18n';
import { focusLayout, useAppearance } from '@/shell';
import { Brand, ButtonLink, PageHeader, Row, Select, Stack } from '@/ui';

export default function Welcome({ signInUrl }: { readonly signInUrl: string | null }): ReactNode {
    const t = useT();
    const { locale, university } = usePage().props;
    const { changeLocale } = useAppearance();

    return (
        <Stack>
            <Brand />
            <PageHeader title={university.name} meta={t('app.tagline')} />
            {signInUrl === null ? null : (
                <Row>
                    <ButtonLink variant="primary" size="lg" href={signInUrl}>
                        {t('home.sign_in')}
                    </ButtonLink>
                </Row>
            )}
            <Select
                label={t('app.language')}
                value={locale}
                options={locales.map((value) => ({ value, label: localeInfo[value].name }))}
                onChange={({ target }) => {
                    if (isLocale(target.value)) {
                        changeLocale(target.value);
                    }
                }}
            />
        </Stack>
    );
}

Welcome.layout = focusLayout;
