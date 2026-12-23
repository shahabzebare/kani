import { Head, router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { localeInfo, locales, useFormat, useLocale } from '@/i18n';
import { Alert, Button, ConfirmDialog, DataTable, Dialog, EmptyState, Form, Menu, PageHeader, Pagination, Row, Stack, TextField } from '@/ui';

import { listUrl } from '../components/listUrl';
import type { Pages, Term } from '../components/types';
import { useCourseT } from '../components/words';

interface TermsProps {
    readonly terms: readonly Term[];
    readonly pages: Pages;
}

type Open = { readonly kind: 'form'; readonly term: Term | null } | { readonly kind: 'delete'; readonly term: Term };

export default function Terms({ terms, pages }: TermsProps): ReactNode {
    const t = useCourseT();
    const { date } = useFormat();
    const [open, setOpen] = useState<Open | null>(null);
    const [problem, setProblem] = useState<string>();

    const close = (): void => {
        setOpen(null);
    };
    const add = (
        <Button
            variant="primary"
            icon="plus"
            onClick={() => {
                setOpen({ kind: 'form', term: null });
            }}
        >
            {t('courses.terms.new')}
        </Button>
    );

    return (
        <Stack>
            <Head title={t('courses.terms.title')} />
            <PageHeader title={t('courses.terms.title')} actions={terms.length === 0 ? null : add} />
            {problem === undefined ? null : <Alert tone="danger" title={problem} />}
            {terms.length === 0 ? (
                <EmptyState title={t('courses.terms.empty')} actions={add}>
                    {t('courses.terms.empty_text')}
                </EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('courses.terms.title')}
                    rows={terms}
                    rowKey={({ id }) => id}
                    columns={[
                        { key: 'name', header: t('courses.terms.name'), cell: ({ name }) => name },
                        {
                            key: 'dates',
                            header: t('courses.terms.dates'),
                            cell: ({ startsOn, endsOn }) => t('courses.dates', { from: date(startsOn), to: date(endsOn) }),
                        },
                        { key: 'courses', header: t('courses.terms.courses'), kind: 'number', cell: ({ courseCount }) => courseCount },
                        {
                            key: 'actions',
                            header: '',
                            cell: (term) => (
                                <Menu
                                    label={t('courses.section_actions', { name: term.name })}
                                    items={[
                                        {
                                            key: 'edit',
                                            label: t('courses.terms.edit'),
                                            icon: 'edit',
                                            onSelect: () => {
                                                setOpen({ kind: 'form', term });
                                            },
                                        },
                                        {
                                            key: 'delete',
                                            label: t('courses.delete'),
                                            icon: 'trash',
                                            danger: true,
                                            separated: true,
                                            onSelect: () => {
                                                setOpen({ kind: 'delete', term });
                                            },
                                        },
                                    ]}
                                />
                            ),
                        },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl('/admin/terms', { page })} /> : null}
            {open?.kind === 'form' ? <TermDialog term={open.term} onClose={close} /> : null}
            {open?.kind === 'delete' ? (
                <ConfirmDialog
                    open
                    destructive
                    onClose={close}
                    title={t('courses.terms.delete_title', { name: open.term.name })}
                    description={t('courses.bin.forever_text')}
                    confirmLabel={t('courses.delete')}
                    onConfirm={() => {
                        setProblem(undefined);
                        close();
                        router.delete(`/admin/terms/${open.term.id}`, {
                            preserveScroll: true,
                            onError: ({ term }) => {
                                setProblem(term);
                            },
                        });
                    }}
                />
            ) : null}
        </Stack>
    );
}

function TermDialog({ term, onClose }: { readonly term: Term | null; readonly onClose: () => void }): ReactNode {
    const t = useCourseT();
    const { locale } = useLocale();
    const form = useForm({
        name: Object.fromEntries(locales.map((key) => [key, term?.names[key] ?? ''])),
        startsOn: term?.startsOn ?? '',
        endsOn: term?.endsOn ?? '',
    });
    const errors: Readonly<Record<string, string | undefined>> = form.errors;

    const save = (): void => {
        const options = { preserveScroll: true, onSuccess: onClose };

        if (term === null) {
            form.post('/admin/terms', options);
        } else {
            form.put(`/admin/terms/${term.id}`, options);
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t(term === null ? 'courses.terms.new' : 'courses.terms.edit')}
            description={t('courses.terms.name_hint')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={form.processing && t('ui.saving')} onClick={save}>
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={save}>
                {/* The reader's own language first, because that one is needed. */}
                {locales
                    .toSorted((a, b) => Number(b === locale) - Number(a === locale))
                    .map((key) => (
                        <TextField
                            key={key}
                            wide
                            label={`${t('courses.terms.name')} · ${localeInfo[key].name}`}
                            lang={localeInfo[key].lang}
                            dir={localeInfo[key].dir}
                            value={form.data.name[key] ?? ''}
                            error={errors[`name.${key}`]}
                            maxLength={100}
                            onChange={(event) => {
                                form.setData('name', { ...form.data.name, [key]: event.target.value });
                            }}
                        />
                    ))}
                <Row>
                    <TextField
                        type="date"
                        label={t('courses.settings.starts')}
                        value={form.data.startsOn}
                        error={form.errors.startsOn}
                        onChange={(event) => {
                            form.setData('startsOn', event.target.value);
                        }}
                    />
                    <TextField
                        type="date"
                        label={t('courses.settings.ends')}
                        value={form.data.endsOn}
                        error={form.errors.endsOn}
                        onChange={(event) => {
                            form.setData('endsOn', event.target.value);
                        }}
                    />
                </Row>
            </Form>
        </Dialog>
    );
}
