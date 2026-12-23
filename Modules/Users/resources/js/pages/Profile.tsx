import { Head, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Badge, Button, Card, Code, Details, Dialog, Form, PageHeader, Row, Select, Stack, TextField } from '@/ui';

import { PasswordField } from '../components/PasswordField';
import { useUsersT } from '../components/useUsersT';

interface ProfileProps {
    readonly name: string;
    readonly username: string;
    readonly studentNumber: string | null;
    readonly staffNumber: string | null;
    readonly unit: string | null;
    readonly email: string | null;
    readonly isEmailConfirmed: boolean;
    readonly phone: string | null;
    readonly timezone: string | null;
    readonly siteTimezone: string;
    readonly saveUrl: string;
    readonly emailUrl: string;
}

export default function Profile(props: ProfileProps): ReactNode {
    const t = useUsersT();
    const { name, username, studentNumber, staffNumber, unit, email, isEmailConfirmed } = props;
    const [isChangingEmail, setIsChangingEmail] = useState(false);

    return (
        <Stack>
            <Head title={t('users.profile')} />
            <PageHeader title={t('users.profile')} meta={t('users.profile_text')} />
            <Card title={t('users.details')}>
                <Details
                    items={[
                        { key: 'name', label: t('users.name'), value: name },
                        { key: 'username', label: t('users.username'), value: <Code>{username}</Code> },
                        ...(studentNumber === null ? [] : [{ key: 'student', label: t('users.student_number'), value: <Code>{studentNumber}</Code> }]),
                        ...(staffNumber === null ? [] : [{ key: 'staff', label: t('users.staff_number'), value: <Code>{staffNumber}</Code> }]),
                        ...(unit === null ? [] : [{ key: 'unit', label: t('users.unit'), value: unit }]),
                    ]}
                />
            </Card>
            <Card
                title={t('users.email')}
                action={
                    <Button
                        size="sm"
                        onClick={() => {
                            setIsChangingEmail(true);
                        }}
                    >
                        {t('users.change_email')}
                    </Button>
                }
            >
                {email === null ? (
                    t('users.none')
                ) : (
                    <Row>
                        <Code>{email}</Code>
                        <Badge tone={isEmailConfirmed ? 'success' : 'warning'}>{t(isEmailConfirmed ? 'users.confirmed' : 'users.not_confirmed')}</Badge>
                    </Row>
                )}
            </Card>
            <ContactForm {...props} />
            {isChangingEmail ? (
                <EmailDialog
                    url={props.emailUrl}
                    email={isEmailConfirmed ? '' : (email ?? '')}
                    onClose={() => {
                        setIsChangingEmail(false);
                    }}
                />
            ) : null}
        </Stack>
    );
}

function ContactForm({ phone, timezone, siteTimezone, saveUrl }: ProfileProps): ReactNode {
    const t = useUsersT();
    const { data, setData, put, processing, errors } = useForm({ phone: phone ?? '', timezone: timezone ?? '' });

    return (
        <Card title={t('users.contact')}>
            <Form
                onSubmit={() => {
                    put(saveUrl);
                }}
            >
                <TextField
                    label={t('users.phone')}
                    type="tel"
                    autoComplete="tel"
                    hint={t('users.phone_hint')}
                    value={data.phone}
                    error={errors.phone}
                    onChange={(event) => {
                        setData('phone', event.target.value);
                    }}
                />
                <Select
                    label={t('users.time_zone')}
                    value={data.timezone}
                    error={errors.timezone}
                    options={[
                        { value: '', label: t('users.time_zone_site', { zone: siteTimezone }) },
                        ...Intl.supportedValuesOf('timeZone').map((zone) => ({ value: zone, label: zone.replaceAll('_', ' ') })),
                    ]}
                    onChange={(event) => {
                        setData('timezone', event.target.value);
                    }}
                />
                <Row>
                    <Button type="submit" variant="primary" busyLabel={processing && t('users.saving')}>
                        {t('users.save')}
                    </Button>
                </Row>
            </Form>
        </Card>
    );
}

function EmailDialog({ url, email, onClose }: { readonly url: string; readonly email: string; readonly onClose: () => void }): ReactNode {
    const t = useUsersT();
    const { data, setData, post, processing, errors } = useForm({ email, currentPassword: '' });
    const send = (): void => {
        post(url, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('users.change_email')}
            description={t('users.email_change_text')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={processing && t('users.sending')} onClick={send}>
                        {t('users.send_link')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={send}>
                <TextField
                    label={t('users.new_email')}
                    type="email"
                    autoComplete="email"
                    wide
                    value={data.email}
                    error={errors.email}
                    onChange={(event) => {
                        setData('email', event.target.value);
                    }}
                />
                <PasswordField
                    label={t('users.your_password')}
                    autoComplete="current-password"
                    value={data.currentPassword}
                    error={errors.currentPassword}
                    onChange={(value) => {
                        setData('currentPassword', value);
                    }}
                />
            </Form>
        </Dialog>
    );
}
