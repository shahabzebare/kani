import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { localeInfo, locales, useLocale, useT } from '@/i18n';
import { useAppearance } from '@/shell';
import { Brand, Button, Card, Narrow, Row, Stack } from '@/ui';

interface AuthPageProps {
    readonly title: string;
    readonly children: ReactNode;
    readonly footer?: ReactNode;
}

/** The frame around sign-in and every page a person reaches from an email. */
export function AuthPage({ title, children, footer }: AuthPageProps): ReactNode {
    const { university } = usePage().props;

    return (
        <Narrow>
            <Head title={title} />
            <Stack gap={2}>
                <Brand />
                <p>{university.name}</p>
            </Stack>
            <Card title={title}>{children}</Card>
            {footer}
            <LanguageLinks />
        </Narrow>
    );
}

/** Each language in its own script, so a person finds theirs whatever the page is in. */
function LanguageLinks(): ReactNode {
    const t = useT();
    const { locale } = useLocale();
    const { changeLocale } = useAppearance();

    return (
        <div role="group" aria-label={t('app.language')}>
            <Row gap={1}>
                {locales.map((value) => (
                    <Button
                        key={value}
                        variant="ghost"
                        size="sm"
                        lang={localeInfo[value].lang}
                        aria-pressed={value === locale}
                        onClick={() => {
                            changeLocale(value);
                        }}
                    >
                        {localeInfo[value].name}
                    </Button>
                ))}
            </Row>
        </div>
    );
}
