import { Head, router, useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, Button, ButtonLink, Card, Checkbox, Form, PageHeader, Row, Select, Stack } from '@/ui';

import type { ActivationAudience, Unit } from '../../components/types';
import { unitId, unitOptions } from '../../components/units';
import { useUsersT } from '../../components/useUsersT';

const audiences = ['all', 'students', 'staff'] as const;

/** ActivationFormData on the server. */
interface Choice {
    readonly unit: number | null;
    readonly group: string | null;
    readonly groupId: number | null;
    readonly audience: ActivationAudience;
    readonly sendsLinks: boolean;
    readonly replacesCodes: boolean;
    readonly days: number;
}

interface ActivationFormProps {
    readonly form: Choice;
    /** The course this is about, in place of a unit. */
    readonly groupName: string | null;
    /** New accounts here, with or without a code. */
    readonly waiting: number;
    readonly included: number;
    readonly withEmail: number;
    readonly units: readonly Unit[];
    readonly days: readonly number[];
    readonly formUrl: string;
    readonly saveUrl: string;
    readonly cancelUrl: string;
}

function toQuery(choice: Choice): string {
    const query = new URLSearchParams({ audience: choice.audience, days: String(choice.days) });

    for (const key of ['unit', 'group', 'groupId'] as const) {
        const value = choice[key];

        if (value !== null) {
            query.set(key, String(value));
        }
    }

    for (const key of ['sendsLinks', 'replacesCodes'] as const) {
        if (choice[key]) {
            query.set(key, '1');
        }
    }

    return query.toString();
}

/** The choice is in the address, so the server counts the people again with every change. */
export default function ActivationForm({ form: choice, groupName, waiting, included, withEmail, units, days, formUrl, saveUrl, cancelUrl }: ActivationFormProps): ReactNode {
    const t = useUsersT();
    const { post, processing, errors, transform } = useForm<{ people?: string }>({});
    const withCode = waiting - included;

    const choose = (changes: Partial<Choice>): void => {
        router.visit(`${formUrl}?${toQuery({ ...choice, ...changes })}`, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <Stack>
            <Head title={t('users.activation.prepare_title')} />
            <PageHeader title={t('users.activation.prepare_title')} meta={groupName ?? t('users.activation.intro')} />
            <Card title={t('users.activation.people')}>
                <Form
                    onSubmit={() => {
                        transform(() => ({ ...choice }));
                        post(saveUrl);
                    }}
                >
                    <Row>
                        {groupName === null ? (
                            <Select
                                label={t('users.unit')}
                                value={String(choice.unit ?? '')}
                                options={[{ value: '', label: t('users.activation.whole_university') }, ...unitOptions(units)]}
                                onChange={(event) => {
                                    choose({ unit: unitId(event.target.value) });
                                }}
                            />
                        ) : null}
                        <Select
                            label={t('users.activation.audience')}
                            value={choice.audience}
                            options={audiences.map((value) => ({ value, label: t(`users.activation.audience.${value}`) }))}
                            onChange={(event) => {
                                choose({ audience: audiences.find((value) => value === event.target.value) ?? 'all' });
                            }}
                        />
                        <Select
                            label={t('users.activation.days')}
                            hint={t('users.activation.days_hint')}
                            value={String(choice.days)}
                            options={days.map((value) => ({ value: String(value), label: t.plural('users.activation.days_value', value) }))}
                            onChange={(event) => {
                                choose({ days: Number(event.target.value) });
                            }}
                        />
                    </Row>
                    <Checkbox
                        label={t('users.activation.send_links')}
                        hint={t('users.activation.send_links_hint')}
                        checked={choice.sendsLinks}
                        onChange={(event) => {
                            choose({ sendsLinks: event.target.checked });
                        }}
                    />
                    <Checkbox
                        label={t('users.activation.replace')}
                        hint={t('users.activation.replace_hint')}
                        checked={choice.replacesCodes}
                        onChange={(event) => {
                            choose({ replacesCodes: event.target.checked });
                        }}
                    />
                    {errors.people === undefined ? null : <Alert tone="danger" title={errors.people} />}
                    <Alert title={included === 0 ? t('users.activation.nobody') : t.plural('users.activation.count', included)}>
                        {choice.sendsLinks && withEmail > 0 ? <p>{t.plural('users.activation.count_email', withEmail)}</p> : null}
                        {withCode > 0 ? <p>{t.plural('users.activation.has_code', withCode)}</p> : null}
                    </Alert>
                    <Row>
                        <Button type="submit" variant="primary" disabled={included === 0} busyLabel={processing && t('users.activation.preparing')}>
                            {t('users.activation.prepare')}
                        </Button>
                        <ButtonLink href={cancelUrl}>{t('ui.cancel')}</ButtonLink>
                    </Row>
                </Form>
            </Card>
        </Stack>
    );
}
