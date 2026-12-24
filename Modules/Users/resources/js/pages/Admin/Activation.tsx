import { Head, router } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Breadcrumbs, Button, Card, ConfirmDialog, DataTable, Details, Meter, PageHeader, Row, Stack } from '@/ui';

import { printSheet, type PrintedSheet } from '../../components/printSheet';
import { Slips } from '../../components/Slips';
import type { ActivationRun } from '../../components/types';
import { useUsersT } from '../../components/useUsersT';

const REFRESH_SECONDS = 5;
const linkStates = ['sent', 'waiting', 'failed', 'skipped'] as const;

/** ActivationSheetData on the server. */
interface Sheet {
    readonly number: number;
    readonly unit: string | null;
    readonly people: number;
    readonly activated: number;
    readonly prints: number;
    readonly printedAt: string | null;
    readonly printUrl: string;
}

interface ActivationProps {
    readonly run: ActivationRun;
    readonly sheets: readonly Sheet[];
    readonly links: Readonly<Record<(typeof linkStates)[number], number>>;
    readonly retryUrl: string;
    readonly indexUrl: string;
    readonly activateUrl: string;
}

interface Made {
    readonly number: number;
    readonly sheet: PrintedSheet;
}

export default function Activation({ run, sheets, links, retryUrl, indexUrl, activateUrl }: ActivationProps): ReactNode {
    const t = useUsersT();
    const { deadline, number } = useFormat();
    const [made, setMade] = useState<Made | null>(null);
    const [asked, setAsked] = useState<Sheet | null>(null);
    const [busy, setBusy] = useState<number | null>(null);
    const [problem, setProblem] = useState<'changed' | 'failed' | null>(null);
    const name = run.name ?? t('users.activation.whole_university');
    const progress = t('users.activation.progress', { done: number(run.activated), total: number(run.people) });
    useRefresh(links.waiting > 0 && made === null);

    const make = async (sheet: Sheet): Promise<void> => {
        setAsked(null);
        setProblem(null);
        setBusy(sheet.number);
        const answer = await printSheet(sheet.printUrl, sheet.prints);
        setBusy(null);

        if (typeof answer === 'string') {
            setProblem(answer);
        } else {
            setMade({ number: sheet.number, sheet: answer });
        }
    };

    if (made !== null) {
        return (
            <MadeSlips
                made={made}
                activateUrl={activateUrl}
                onClose={() => {
                    setMade(null);
                    router.reload();
                }}
            />
        );
    }

    return (
        <Stack>
            <Head title={name} />
            <Breadcrumbs trail={[{ label: t('users.activation.title'), href: indexUrl }]} current={name} />
            <PageHeader title={name} meta={`${t(`users.activation.audience.${run.audience}`)} · ${deadline(run.createdAt)}`} />
            <Meter label={t('users.activation.activated')} value={run.people === 0 ? 0 : run.activated / run.people} text={progress} />
            {problem === null ? null : <Alert tone="danger" title={t(problem === 'changed' ? 'users.activation.printed_since' : 'users.activation.failed')} />}
            {sheets.length === 0 ? null : (
                <DataTable
                    cards
                    caption={t('users.activation.sheets')}
                    rows={sheets}
                    rowKey={(sheet) => sheet.number}
                    columns={[
                        { key: 'number', header: t('users.activation.sheet'), cell: (sheet) => t('users.activation.sheet_number', { number: number(sheet.number) }) },
                        { key: 'unit', header: t('users.unit'), cell: (sheet) => sheet.unit ?? name },
                        { key: 'people', header: t('users.activation.people'), cell: (sheet) => number(sheet.people) },
                        { key: 'activated', header: t('users.activation.activated'), cell: (sheet) => number(sheet.activated) },
                        {
                            key: 'printed',
                            header: t('users.activation.printed'),
                            cell: (sheet) => (sheet.printedAt === null ? t('users.activation.never_printed') : deadline(sheet.printedAt)),
                        },
                        {
                            key: 'make',
                            header: '',
                            cell: (sheet) =>
                                sheet.activated === sheet.people ? null : (
                                    <Button
                                        size="sm"
                                        variant={sheet.prints === 0 ? 'primary' : 'secondary'}
                                        disabled={busy !== null}
                                        busyLabel={busy === sheet.number && t('users.activation.printing')}
                                        onClick={() => {
                                            if (sheet.prints === 0) {
                                                void make(sheet);
                                            } else {
                                                setAsked(sheet);
                                            }
                                        }}
                                    >
                                        {t(sheet.prints === 0 ? 'users.activation.print' : 'users.activation.print_again')}
                                    </Button>
                                ),
                        },
                    ]}
                />
            )}
            {linkStates.every((state) => links[state] === 0) ? null : (
                <Card title={t('users.activation.links')}>
                    <Stack gap={4}>
                        <Details
                            items={linkStates
                                .filter((state) => links[state] > 0)
                                .map((state) => ({ key: state, label: t(`users.activation.links_${state}`), value: number(links[state]) }))}
                        />
                        <p>{t('users.activation.links_text')}</p>
                        {links.failed + links.waiting === 0 ? null : (
                            <Row>
                                <Button
                                    onClick={() => {
                                        router.post(retryUrl, {}, { preserveScroll: true });
                                    }}
                                >
                                    {t('users.activation.links_retry')}
                                </Button>
                            </Row>
                        )}
                    </Stack>
                </Card>
            )}
            {asked === null ? null : (
                <ConfirmDialog
                    open
                    destructive
                    title={t('users.activation.print_again_title', { number: number(asked.number) })}
                    description={t('users.activation.print_again_text')}
                    confirmLabel={t('users.activation.print_again')}
                    onClose={() => {
                        setAsked(null);
                    }}
                    onConfirm={() => {
                        void make(asked);
                    }}
                />
            )}
        </Stack>
    );
}

interface MadeSlipsProps {
    readonly made: Made;
    readonly activateUrl: string;
    readonly onClose: () => void;
}

function MadeSlips({ made, activateUrl, onClose }: MadeSlipsProps): ReactNode {
    const t = useUsersT();
    const { number } = useFormat();
    const { sheet } = made;

    return (
        <Stack>
            <PageHeader
                title={t('users.activation.sheet_number', { number: number(made.number) })}
                meta={t.plural('users.activation.slips_ready', sheet.slips.length)}
                actions={
                    <Row>
                        <Button onClick={onClose}>{t('ui.close')}</Button>
                        {sheet.slips.length === 0 ? null : (
                            <Button
                                variant="primary"
                                onClick={() => {
                                    print();
                                }}
                            >
                                {t('users.activation.print_now')}
                            </Button>
                        )}
                    </Row>
                }
            />
            {sheet.slips.length === 0 ? null : (
                <Alert tone="warning" title={t('users.activation.codes_once')}>
                    {t('users.activation.codes_once_text')}
                </Alert>
            )}
            {sheet.skipped === 0 ? null : <p>{t.plural('users.activation.skipped', sheet.skipped)}</p>}
            {sheet.slips.length === 0 ? null : <Slips sheet={sheet} activateUrl={activateUrl} />}
        </Stack>
    );
}

/** Shows how many emails have left, and not while nobody looks at the page. */
function useRefresh(isSending: boolean): void {
    useEffect(() => {
        if (!isSending) {
            return undefined;
        }

        const timer = setInterval(() => {
            if (!document.hidden) {
                router.reload();
            }
        }, REFRESH_SECONDS * 1000);

        return () => {
            clearInterval(timer);
        };
    }, [isSending]);
}
