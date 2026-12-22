import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { isLocale, localeInfo, locales, useT } from '@/i18n';
import { focusLayout, useAppearance } from '@/shell';
import { Brand, PageHeader, Select, Stack } from '@/ui';

export default function Welcome(): ReactNode {
    const t = useT();
    const { locale, university } = usePage().props;
    const { changeLocale } = useAppearance();

    return (
        <Stack>
            <Brand />
            <PageHeader title={university.name} meta={t('app.tagline')} />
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
