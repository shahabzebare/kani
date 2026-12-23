import { Head, useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { isLocale, localeInfo, locales, type Locale } from '@/i18n';
import { Alert, Button, ButtonLink, Card, ChoiceGroup, Form, Grid, PageHeader, Radio, Row, Select, Stack, TextField } from '@/ui';

import type { Unit } from '../../components/types';
import { unitId, unitOptions } from '../../components/units';
import { useUsersT } from '../../components/useUsersT';

type TextName =
    | 'givenName'
    | 'fatherName'
    | 'grandfatherName'
    | 'familyName'
    | 'givenNameLatin'
    | 'fatherNameLatin'
    | 'grandfatherNameLatin'
    | 'familyNameLatin'
    | 'username'
    | 'studentNumber'
    | 'staffNumber'
    | 'email'
    | 'phone';

type Account = Readonly<Record<TextName, string | null>> & { readonly homeOrgUnitId: number | null; readonly locale: Locale | null };

interface AccountFormProps {
    /** Null for a new account. */
    readonly account: Account | null;
    readonly isFromSis: boolean;
    readonly units: readonly Unit[];
    readonly saveUrl: string;
    readonly cancelUrl: string;
}

export default function AccountForm({ account, isFromSis, units, saveUrl, cancelUrl }: AccountFormProps): ReactNode {
    const t = useUsersT();
    const only = units.length === 1 ? (units[0]?.id ?? null) : null;
    const { data, setData, post, put, processing, errors } = useForm({
        givenName: account?.givenName ?? '',
        fatherName: account?.fatherName ?? '',
        grandfatherName: account?.grandfatherName ?? '',
        familyName: account?.familyName ?? '',
        givenNameLatin: account?.givenNameLatin ?? '',
        fatherNameLatin: account?.fatherNameLatin ?? '',
        grandfatherNameLatin: account?.grandfatherNameLatin ?? '',
        familyNameLatin: account?.familyNameLatin ?? '',
        username: account?.username ?? '',
        studentNumber: account?.studentNumber ?? '',
        staffNumber: account?.staffNumber ?? '',
        email: account?.email ?? '',
        phone: account?.phone ?? '',
        homeOrgUnitId: account?.homeOrgUnitId ?? only,
        locale: account?.locale ?? null,
        sendsLink: false,
    });

    const text = (name: TextName, label: string, more: { hint?: string; dir?: 'ltr' | 'rtl'; required?: boolean; locked?: boolean; type?: string } = {}): ReactNode => (
        <TextField
            label={label}
            wide
            autoComplete="off"
            type={more.type ?? 'text'}
            dir={more.dir}
            hint={more.hint}
            required={more.required}
            disabled={more.locked}
            value={data[name]}
            error={errors[name]}
            onChange={(event) => {
                setData(name, event.target.value);
            }}
        />
    );
    const title = t(account === null ? 'users.new_user' : 'users.edit_user');

    return (
        <Stack>
            <Head title={title} />
            <PageHeader title={title} />
            {isFromSis ? <Alert title={t('users.from_sis')}>{t('users.from_sis_text')}</Alert> : null}
            <Form
                onSubmit={() => {
                    if (account === null) {
                        post(saveUrl);
                    } else {
                        put(saveUrl);
                    }
                }}
            >
                <Card title={t('users.names')}>
                    <Grid>
                        {text('givenName', t('users.given_name'), { required: true, locked: isFromSis })}
                        {text('fatherName', t('users.father_name'), { required: true, locked: isFromSis })}
                        {text('grandfatherName', t('users.grandfather_name'), { locked: isFromSis })}
                        {text('familyName', t('users.family_name'), { locked: isFromSis })}
                    </Grid>
                </Card>
                <Card title={t('users.names_latin')}>
                    <Stack gap={4}>
                        <p>{t('users.names_latin_hint')}</p>
                        <Grid>
                            {text('givenNameLatin', t('users.given_name'), { dir: 'ltr', locked: isFromSis })}
                            {text('fatherNameLatin', t('users.father_name'), { dir: 'ltr', locked: isFromSis })}
                            {text('grandfatherNameLatin', t('users.grandfather_name'), { dir: 'ltr', locked: isFromSis })}
                            {text('familyNameLatin', t('users.family_name'), { dir: 'ltr', locked: isFromSis })}
                        </Grid>
                    </Stack>
                </Card>
                <Card title={t('users.identity')}>
                    <Grid>
                        {text('studentNumber', t('users.student_number'), { dir: 'ltr', locked: isFromSis })}
                        {text('staffNumber', t('users.staff_number'), { dir: 'ltr', locked: isFromSis })}
                        {text('username', t('users.username'), { dir: 'ltr', ...(account === null ? { hint: t('users.username_hint') } : {}) })}
                        <Select
                            label={t('users.home_unit')}
                            wide
                            required
                            disabled={isFromSis}
                            value={String(data.homeOrgUnitId ?? '')}
                            error={errors.homeOrgUnitId}
                            options={[{ value: '', label: t('users.choose_unit'), disabled: true }, ...unitOptions(units)]}
                            onChange={(event) => {
                                setData('homeOrgUnitId', unitId(event.target.value));
                            }}
                        />
                    </Grid>
                </Card>
                <Card title={t('users.contact')}>
                    <Grid>
                        {text('email', t('users.email'), { type: 'email' })}
                        {text('phone', t('users.phone'), { type: 'tel', hint: t('users.phone_hint') })}
                        <Select
                            label={t('users.mail_language')}
                            wide
                            value={data.locale ?? ''}
                            error={errors.locale}
                            options={[{ value: '', label: t('users.site_language') }, ...locales.map((value) => ({ value, label: localeInfo[value].name }))]}
                            onChange={(event) => {
                                setData('locale', isLocale(event.target.value) ? event.target.value : null);
                            }}
                        />
                    </Grid>
                </Card>
                {account === null ? (
                    <Card title={t('users.password')}>
                        <ChoiceGroup legend={t('users.first_password')}>
                            <Radio
                                name="first-password"
                                label={t('users.give_temporary')}
                                hint={t('users.give_temporary_hint')}
                                checked={!data.sendsLink}
                                onChange={() => {
                                    setData('sendsLink', false);
                                }}
                            />
                            <Radio
                                name="first-password"
                                label={t('users.give_link')}
                                hint={t('users.give_link_hint')}
                                checked={data.sendsLink}
                                onChange={() => {
                                    setData('sendsLink', true);
                                }}
                            />
                        </ChoiceGroup>
                    </Card>
                ) : null}
                <Row>
                    <Button type="submit" variant="primary" busyLabel={processing && t(account === null ? 'users.creating' : 'users.saving')}>
                        {t(account === null ? 'users.create_account' : 'users.save')}
                    </Button>
                    <ButtonLink variant="ghost" href={cancelUrl}>
                        {t('ui.cancel')}
                    </ButtonLink>
                </Row>
            </Form>
        </Stack>
    );
}
