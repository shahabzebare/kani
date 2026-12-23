import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { ButtonLink, Card, EmptyState, Grid, isIconName, PageHeader, Stack } from '@/ui';

/** Where people land after sign-in: the places they can go. The dashboard takes over from it. */
export default function Home(): ReactNode {
    const t = useT();
    const { navigation, user } = usePage().props;
    const sections = navigation.sections.filter((section) => section.items.length > 0);

    return (
        <Stack>
            <Head title={t('home.title')} />
            <PageHeader title={t('home.hello', { name: user?.name ?? '' })} />
            {sections.length === 0 ? <EmptyState title={t('home.empty_title')}>{t('home.empty_text')}</EmptyState> : null}
            <Grid>
                {sections.map((section) => (
                    <Card key={section.key} title={section.label}>
                        <Stack gap={2}>
                            {section.items.map((item) => (
                                <ButtonLink key={item.key} href={item.href} icon={isIconName(item.icon) ? item.icon : 'file'}>
                                    {item.label}
                                </ButtonLink>
                            ))}
                        </Stack>
                    </Card>
                ))}
            </Grid>
        </Stack>
    );
}
