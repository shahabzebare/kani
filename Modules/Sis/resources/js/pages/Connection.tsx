import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat, useLocale } from '@/i18n';
import { Button, Card, Checkbox, ChoiceGroup, EmptyState, Form, Row, Select, TextField } from '@/ui';

import { SisFrame } from '../components/SisFrame';
import { useSisT } from '../components/words';

const home = '/admin/student-system';

interface Term {
    readonly code: string;
    readonly name: Readonly<Record<string, string>>;
    readonly startsOn: string;
    readonly endsOn: string;
}

interface Connection {
    readonly driver: string;
    readonly baseUrl: string;
    /** The last characters of the key. Empty for a short one. */
    readonly keyEnd: string;
    readonly terms: readonly Term[];
    readonly termCodes: readonly string[];
    readonly updatesTitles: boolean;
    readonly closesMissing: boolean;
}

interface ConnectionProps {
    readonly systems: readonly { readonly value: string; readonly label: string }[];
    readonly connection: Connection | null;
}

export default function ConnectionPage({ systems, connection }: ConnectionProps): ReactNode {
    const t = useSisT();

    return (
        <SisFrame tab="connection" canConfigure>
            {systems.length === 0 ? (
                <EmptyState title={t('sis.connection.none')}>{t('sis.connection.none_text')}</EmptyState>
            ) : (
                <AddressForm systems={systems} connection={connection} />
            )}
            {/* A new connection may have other terms, so the form starts again. */}
            {connection === null ? null : <OptionsForm key={connection.terms.map(({ code }) => code).join(' ')} connection={connection} />}
        </SisFrame>
    );
}

function AddressForm({ systems, connection }: ConnectionProps): ReactNode {
    const t = useSisT();
    const form = useForm({ driver: connection?.driver ?? systems[0]?.value ?? '', baseUrl: connection?.baseUrl ?? '', apiKey: '' });

    const keyHint = (): string => {
        if (connection === null) {
            return t('sis.connection.key_hint');
        }

        return connection.keyEnd === '' ? t('sis.connection.key_kept') : t('sis.connection.key_ends', { end: connection.keyEnd });
    };

    return (
        <Card title={t('sis.tab.connection')}>
            <Form
                onSubmit={() => {
                    form.put(`${home}/connection`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            form.setData('apiKey', '');
                        },
                    });
                }}
            >
                <Select
                    label={t('sis.system')}
                    value={form.data.driver}
                    options={systems}
                    error={form.errors.driver}
                    onChange={(event) => {
                        form.setData('driver', event.target.value);
                    }}
                />
                <TextField
                    type="url"
                    label={t('sis.connection.address')}
                    hint={t('sis.connection.address_hint')}
                    value={form.data.baseUrl}
                    error={form.errors.baseUrl}
                    onChange={(event) => {
                        form.setData('baseUrl', event.target.value);
                    }}
                />
                <TextField
                    type="password"
                    autoComplete="off"
                    label={t('sis.connection.key')}
                    hint={keyHint()}
                    value={form.data.apiKey}
                    error={form.errors.apiKey}
                    onChange={(event) => {
                        form.setData('apiKey', event.target.value);
                    }}
                />
                <Row>
                    <Button type="submit" variant="primary" busyLabel={form.processing && t('sis.connection.saving')}>
                        {t('sis.connection.save')}
                    </Button>
                </Row>
            </Form>
        </Card>
    );
}

function OptionsForm({ connection }: { readonly connection: Connection }): ReactNode {
    const t = useSisT();
    const { locale } = useLocale();
    const { date } = useFormat();
    const form = useForm({ termCodes: [...connection.termCodes], updatesTitles: connection.updatesTitles, closesMissing: connection.closesMissing });
    const terms = connection.terms.toSorted((a, b) => b.startsOn.localeCompare(a.startsOn));
    // Chosen, but gone from the student system. Without a line here nobody could take it out again.
    const missing = connection.termCodes.filter((code) => !terms.some((term) => term.code === code));

    const termBox = (code: string, label: string, hint: string): ReactNode => (
        <Checkbox
            key={code}
            label={label}
            hint={hint}
            checked={form.data.termCodes.includes(code)}
            onChange={(event) => {
                const others = form.data.termCodes.filter((other) => other !== code);

                form.setData('termCodes', event.target.checked ? [...others, code] : others);
            }}
        />
    );

    return (
        <Card title={t('sis.options.title')}>
            <Form
                onSubmit={() => {
                    form.put(`${home}/options`, { preserveScroll: true });
                }}
            >
                <ChoiceGroup legend={t('sis.options.terms')}>
                    {terms.length === 0 && missing.length === 0 ? <p>{t('sis.options.no_terms')}</p> : null}
                    {terms.map(({ code, name, startsOn, endsOn }) =>
                        termBox(code, name[locale] ?? Object.values(name)[0] ?? code, t('sis.options.dates', { from: date(startsOn), to: date(endsOn) })),
                    )}
                    {missing.map((code) => termBox(code, code, t('sis.options.missing')))}
                </ChoiceGroup>
                <ChoiceGroup legend={t('sis.options.rules')}>
                    <Checkbox
                        label={t('sis.options.titles')}
                        hint={t('sis.options.titles_hint')}
                        checked={form.data.updatesTitles}
                        onChange={(event) => {
                            form.setData('updatesTitles', event.target.checked);
                        }}
                    />
                    <Checkbox
                        label={t('sis.options.missing_people')}
                        hint={t('sis.options.missing_people_hint')}
                        checked={form.data.closesMissing}
                        onChange={(event) => {
                            form.setData('closesMissing', event.target.checked);
                        }}
                    />
                </ChoiceGroup>
                <Row>
                    <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                        {t('ui.save')}
                    </Button>
                </Row>
            </Form>
        </Card>
    );
}
