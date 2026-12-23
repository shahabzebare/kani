import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { localeInfo, locales, useFormat, type Locale } from '@/i18n';
import { Alert, Badge, Button, Checkbox, Code, ConfirmDialog, DataTable, Dialog, Form, Menu, PageHeader, Row, Select, Stack, TextField, type MenuItem } from '@/ui';

import { unitId, unitOptions } from '../../components/units';
import { useUsersT } from '../../components/useUsersT';

const types = ['university', 'college', 'department', 'centre', 'office'] as const;

type UnitType = (typeof types)[number];

interface OrgUnit {
    readonly id: number;
    readonly parentId: number | null;
    readonly depth: number;
    readonly type: UnitType;
    readonly code: string;
    readonly sisCode: string | null;
    readonly label: string;
    readonly name: Partial<Record<Locale, string>>;
    readonly isVisible: boolean;
    readonly isActive: boolean;
    readonly people: number;
}

interface UnitsProps {
    readonly units: readonly OrgUnit[];
    readonly childTypes: Readonly<Record<UnitType, readonly UnitType[]>>;
    readonly unitsUrl: string;
}

export default function Units({ units, childTypes, unitsUrl }: UnitsProps): ReactNode {
    const t = useUsersT();
    const { number } = useFormat();
    const { errors } = usePage().props;
    const [editing, setEditing] = useState<OrgUnit | 'new' | null>(null);
    const [archiving, setArchiving] = useState<OrgUnit | null>(null);

    const actions = (unit: OrgUnit): MenuItem[] => [
        {
            key: 'edit',
            label: t('users.action.edit'),
            onSelect: () => {
                setEditing(unit);
            },
        },
        ...(unit.isActive && unit.parentId !== null
            ? [
                  {
                      key: 'archive',
                      label: t('users.action.archive'),
                      danger: true,
                      onSelect: () => {
                          setArchiving(unit);
                      },
                  },
              ]
            : []),
        ...(unit.isActive
            ? []
            : [
                  {
                      key: 'restore',
                      label: t('users.action.restore'),
                      onSelect: () => {
                          router.post(`${unitsUrl}/${unit.id}/restore`, {}, { preserveScroll: true });
                      },
                  },
              ]),
    ];

    return (
        <Stack>
            <Head title={t('users.units_title')} />
            <PageHeader
                title={t('users.units_title')}
                meta={t('users.units_text')}
                actions={
                    <Button
                        variant="primary"
                        icon="plus"
                        onClick={() => {
                            setEditing('new');
                        }}
                    >
                        {t('users.add_unit')}
                    </Button>
                }
            />
            {errors['unit'] === undefined ? null : <Alert tone="danger" title={errors['unit']} />}
            <DataTable
                cards
                caption={t('users.units_title')}
                rows={units}
                rowKey={(unit) => unit.id}
                columns={[
                    {
                        key: 'name',
                        header: t('users.unit_name'),
                        cell: (unit) => (
                            <span className="k-indent" data-depth={unit.depth}>
                                {unit.label}
                            </span>
                        ),
                    },
                    { key: 'type', header: t('users.unit_type'), cell: (unit) => t(`users.type.${unit.type}`) },
                    { key: 'code', header: t('users.unit_code'), cell: (unit) => <Code>{unit.code}</Code> },
                    { key: 'people', header: t('users.unit_people'), kind: 'number', cell: (unit) => number(unit.people) },
                    {
                        key: 'state',
                        header: t('users.status'),
                        cell: (unit) => (
                            <Row gap={1}>
                                <Badge tone={unit.isActive ? 'success' : 'neutral'}>{t(unit.isActive ? 'users.status.active' : 'users.status.archived')}</Badge>
                                {unit.isVisible ? null : <Badge>{t('users.unit_hidden')}</Badge>}
                            </Row>
                        ),
                    },
                    { key: 'actions', header: '', cell: (unit) => <Menu label={unit.label} items={actions(unit)} /> },
                ]}
            />
            {editing === null ? null : (
                <UnitDialog
                    unit={editing === 'new' ? null : editing}
                    units={units}
                    childTypes={childTypes}
                    url={unitsUrl}
                    onClose={() => {
                        setEditing(null);
                    }}
                />
            )}
            <ConfirmDialog
                open={archiving !== null}
                destructive
                title={t('users.unit_archive_ask', { name: archiving?.label ?? '' })}
                description={t('users.unit_archive_text')}
                confirmLabel={t('users.action.archive')}
                onClose={() => {
                    setArchiving(null);
                }}
                onConfirm={() => {
                    router.post(
                        `${unitsUrl}/${archiving?.id ?? ''}/archive`,
                        {},
                        {
                            preserveScroll: true,
                            onFinish: () => {
                                setArchiving(null);
                            },
                        },
                    );
                }}
            />
        </Stack>
    );
}

interface UnitDialogProps {
    /** Null for a new unit. */
    readonly unit: OrgUnit | null;
    readonly units: readonly OrgUnit[];
    readonly childTypes: UnitsProps['childTypes'];
    readonly url: string;
    readonly onClose: () => void;
}

function UnitDialog({ unit, units, childTypes, url, onClose }: UnitDialogProps): ReactNode {
    const t = useUsersT();
    const { data, setData, post, put, processing, errors } = useForm({
        name: { 'kmr-Arab': '', ckb: '', kmr: '', ar: '', en: '', ...unit?.name },
        code: unit?.code ?? '',
        sisCode: unit?.sisCode ?? '',
        type: unit?.type ?? 'department',
        parentId: unit === null ? null : unit.parentId,
        isVisible: unit?.isVisible ?? true,
    });
    const isUniversity = data.type === 'university';
    // A unit can go under every unit that takes its type, except itself. The server refuses its own children.
    const parents = units
        .filter((other) => other.isActive && other.id !== unit?.id && childTypes[other.type].includes(data.type))
        .map((other) => ({ id: other.id, name: other.label, depth: other.depth }));
    const save = (): void => {
        const options = { preserveScroll: true, onSuccess: onClose };

        if (unit === null) {
            post(url, options);
        } else {
            put(`${url}/${unit.id}`, options);
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t(unit === null ? 'users.add_unit' : 'users.edit_unit')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={processing && t('users.saving')} onClick={save}>
                        {t(unit === null ? 'users.add_unit' : 'users.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={save}>
                {isUniversity ? null : (
                    <>
                        <Select
                            label={t('users.unit_type')}
                            wide
                            value={data.type}
                            error={errors.type}
                            options={types.filter((type) => type !== 'university').map((type) => ({ value: type, label: t(`users.type.${type}`) }))}
                            onChange={(event) => {
                                setData('type', types.find((type) => type === event.target.value) ?? 'department');
                            }}
                        />
                        <Select
                            label={t('users.unit_parent')}
                            wide
                            value={String(data.parentId ?? '')}
                            error={errors.parentId}
                            options={[{ value: '', label: t('users.choose_unit'), disabled: true }, ...unitOptions(parents)]}
                            onChange={(event) => {
                                setData('parentId', unitId(event.target.value));
                            }}
                        />
                    </>
                )}
                {locales.map((locale, index) => (
                    <TextField
                        key={locale}
                        label={t('users.unit_name_in', { language: localeInfo[locale].name })}
                        dir={localeInfo[locale].dir}
                        wide
                        value={data.name[locale]}
                        error={index === 0 ? errors.name : undefined}
                        onChange={(event) => {
                            setData('name', { ...data.name, [locale]: event.target.value });
                        }}
                    />
                ))}
                <TextField
                    label={t('users.unit_code')}
                    hint={t('users.unit_code_hint')}
                    dir="ltr"
                    wide
                    value={data.code}
                    error={errors.code}
                    onChange={(event) => {
                        setData('code', event.target.value);
                    }}
                />
                <TextField
                    label={t('users.unit_sis_code')}
                    dir="ltr"
                    wide
                    value={data.sisCode}
                    error={errors.sisCode}
                    onChange={(event) => {
                        setData('sisCode', event.target.value);
                    }}
                />
                <Checkbox
                    label={t('users.unit_visible')}
                    checked={data.isVisible}
                    onChange={(event) => {
                        setData('isVisible', event.target.checked);
                    }}
                />
            </Form>
        </Dialog>
    );
}
