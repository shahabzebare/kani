import { Head, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Badge, Button, ButtonAnchor, ButtonLink, Card, Checkbox, Code, ConfirmDialog, PageHeader, Row, Stack } from '@/ui';

import { UploadColumns } from '../components/UploadColumns';
import { UploadRows, type UploadRowsProps } from '../components/UploadRows';
import { stepTones, type UnitOption, type UploadColumn, type UploadOptions, type UploadSummary } from '../components/uploadTypes';
import { useRefresh } from '../components/useRefresh';
import { useSisT } from '../components/words';

import '../components/uploads.css';

const path = '/admin/user-uploads';

export type UploadProps = UploadRowsProps & {
    readonly upload: UploadSummary;
    /** Only the person who uploaded the file decides about it. */
    readonly isOwn: boolean;
    readonly columns: readonly UploadColumn[];
    readonly options: UploadOptions;
    /** The length that numbers seem to have, when some are shorter. */
    readonly likelyDigits: Pick<UploadOptions, 'studentDigits' | 'staffDigits'>;
    readonly units: readonly UnitOption[];
    readonly activateUrl: string | null;
};

export default function Upload(props: UploadProps): ReactNode {
    const { upload, isOwn } = props;
    const t = useSisT();
    const { date } = useFormat();
    const [isDeleting, setIsDeleting] = useState(false);
    const address = `${path}/${upload.id}`;
    const isWorking = upload.status === 'reading' || upload.status === 'saving';
    useRefresh(isWorking);

    return (
        <Stack>
            <Head title={t('sis.upload.title')} />
            <PageHeader
                title={t('sis.upload.title')}
                meta={
                    <Row gap={2}>
                        <Code>{upload.fileName}</Code>
                        <Badge tone={stepTones[upload.status]}>{t(`sis.upload.status.${upload.status}`)}</Badge>
                        {upload.uploadedBy === null ? null : <span>{t('sis.upload.by', { name: upload.uploadedBy })}</span>}
                        <span>{date(upload.createdAt)}</span>
                    </Row>
                }
                actions={
                    isOwn && !isWorking ? (
                        <Button
                            onClick={() => {
                                setIsDeleting(true);
                            }}
                        >
                            {t('sis.upload.delete')}
                        </Button>
                    ) : null
                }
            />
            <Step {...props} address={address} />
            <ConfirmDialog
                open={isDeleting}
                title={t('sis.upload.delete_title')}
                description={t('sis.upload.delete_text')}
                confirmLabel={t('sis.upload.delete')}
                destructive
                onClose={() => {
                    setIsDeleting(false);
                }}
                onConfirm={() => {
                    router.delete(address);
                }}
            />
        </Stack>
    );
}

type StepProps = UploadProps & { readonly address: string };

function Step(props: StepProps): ReactNode {
    const { upload, isOwn } = props;
    const t = useSisT();

    switch (upload.status) {
        case 'reading':
            return (
                <Alert icon="clock" title={t('sis.upload.reading', { file: upload.fileName })}>
                    {t('sis.upload.wait')}
                </Alert>
            );
        case 'saving':
            return (
                <Alert icon="clock" title={t('sis.upload.saving')}>
                    {t('sis.upload.wait')}
                </Alert>
            );
        case 'failed':
            return (
                <>
                    <Alert tone="danger" title={t('sis.upload.failed_title', { file: upload.fileName })}>
                        {upload.failure === null ? null : t(`sis.upload.failure.${upload.failure}`, { detail: upload.failureDetail ?? '' })}
                    </Alert>
                    <Another />
                </>
            );
        case 'awaiting_encoding':
            return isOwn ? <Encodings {...props} /> : <Alert title={t('sis.upload.not_yours')} />;
        case 'awaiting_columns':
            return isOwn ? (
                <>
                    <Alert tone="warning" icon="info" title={t('sis.upload.columns_text')} />
                    <UploadColumns {...props} />
                </>
            ) : (
                <Alert title={t('sis.upload.not_yours')} />
            );
        case 'ready':
            return <Preview {...props} />;
        case 'done':
            return <Done {...props} />;
    }
}

function Another(): ReactNode {
    const t = useSisT();

    return (
        <div>
            <ButtonLink href={path}>{t('sis.upload.another')}</ButtonLink>
        </div>
    );
}

function Encodings({ upload, address }: StepProps): ReactNode {
    const t = useSisT();

    return (
        <>
            <Alert tone="warning" icon="info" title={t('sis.upload.encoding_title')}>
                {t('sis.upload.encoding_text')}
            </Alert>
            {upload.samples.map(({ encoding, lines }) => {
                const name = t(`sis.upload.encoding.${encoding}`);

                return (
                    <Card
                        key={encoding}
                        title={name}
                        action={
                            <Button
                                size="sm"
                                aria-label={`${t('sis.upload.encoding_use')}: ${name}`}
                                onClick={() => {
                                    router.put(`${address}/encoding`, { encoding });
                                }}
                            >
                                {t('sis.upload.encoding_use')}
                            </Button>
                        }
                    >
                        {lines.map((line) => (
                            <p key={line} dir="auto" className="k-upload__sample">
                                {line}
                            </p>
                        ))}
                    </Card>
                );
            })}
        </>
    );
}

/** What the file would do. Nothing is saved yet. */
function Preview(props: StepProps): ReactNode {
    const { upload, isOwn, counts } = props;
    const t = useSisT();
    const [isReading, setIsReading] = useState(false);
    // What is saved already stays as it was read.
    const canReadAgain = isOwn && (counts.created ?? 0) + (counts.updated ?? 0) === 0;

    return (
        <>
            {upload.failure === null ? null : (
                <Alert tone="danger" title={t('sis.upload.stopped_title')}>
                    {t(`sis.upload.failure.${upload.failure}`)}
                </Alert>
            )}
            {canReadAgain ? <LostZeros {...props} /> : null}
            <Problems {...props} />
            {isOwn ? <Save {...props} /> : <Alert title={t('sis.upload.not_yours')} />}
            {canReadAgain ? (
                <div>
                    <Button
                        aria-expanded={isReading}
                        onClick={() => {
                            setIsReading(!isReading);
                        }}
                    >
                        {t('sis.upload.columns_change')}
                    </Button>
                </div>
            ) : null}
            {isReading ? <UploadColumns {...props} /> : null}
            <UploadRows {...props} />
        </>
    );
}

/** Excel takes the zeros in front of a number away. One press puts them back. */
function LostZeros({ address, columns, options, likelyDigits }: StepProps): ReactNode {
    const t = useSisT();
    const kinds = [
        { name: 'studentDigits', title: t('sis.upload.zeros_student'), digits: likelyDigits.studentDigits },
        { name: 'staffDigits', title: t('sis.upload.zeros_staff'), digits: likelyDigits.staffDigits },
    ] as const;

    return kinds.map(({ name, title, digits }) =>
        digits === null ? null : (
            <Alert key={name} tone="warning" icon="warning" title={title}>
                <Stack gap={3}>
                    <span>{t('sis.upload.zeros_text', { digits })}</span>
                    <div>
                        <Button
                            size="sm"
                            onClick={() => {
                                router.put(`${address}/columns`, { ...options, fields: columns.map(({ field }) => field), [name]: digits });
                            }}
                        >
                            {t('sis.upload.zeros_fix', { digits })}
                        </Button>
                    </div>
                </Stack>
            </Alert>
        ),
    );
}

/** Says first what can't be saved. */
function Problems({ counts: { error = 0 }, address }: StepProps): ReactNode {
    const t = useSisT();

    return error === 0 ? null : (
        <Alert tone="warning" icon="warning" title={t.plural('sis.upload.problems_title', error)}>
            <Stack gap={3}>
                <span>{t('sis.upload.problems_text')}</span>
                <div>
                    <ButtonAnchor size="sm" icon="download" href={`${address}/problems`}>
                        {t('sis.upload.problems_download')}
                    </ButtonAnchor>
                </div>
            </Stack>
        </Alert>
    );
}

function Save({ counts: { create = 0, update = 0, error = 0 }, address }: StepProps): ReactNode {
    const t = useSisT();
    const { leavesOutProblems: unanswered, upload: problem = unanswered } = usePage().props.errors;
    const [updates, setUpdates] = useState(true);
    const [leavesOutProblems, setLeavesOutProblems] = useState(false);
    const [isSending, setIsSending] = useState(false);
    const accounts = create + (updates ? update : 0);

    if (create + update === 0) {
        return <Alert title={t('sis.upload.nothing_title')}>{error === 0 ? t('sis.upload.nothing_text') : null}</Alert>;
    }

    return (
        <div className="k-upload__save">
            {update === 0 ? null : (
                <Checkbox
                    label={t.plural('sis.upload.with_updates', update)}
                    checked={updates}
                    onChange={(event) => {
                        setUpdates(event.target.checked);
                    }}
                />
            )}
            {error === 0 ? null : (
                <Checkbox
                    label={t.plural('sis.upload.without_problems', error)}
                    checked={leavesOutProblems}
                    onChange={(event) => {
                        setLeavesOutProblems(event.target.checked);
                    }}
                />
            )}
            {problem === undefined ? null : <Alert tone="danger" title={problem} />}
            <Button
                variant="primary"
                disabled={accounts === 0}
                busyLabel={isSending && t('sis.upload.saving')}
                onClick={() => {
                    router.post(
                        `${address}/confirm`,
                        { updates, leavesOutProblems },
                        {
                            preserveScroll: true,
                            onStart: () => {
                                setIsSending(true);
                            },
                            onFinish: () => {
                                setIsSending(false);
                            },
                        },
                    );
                }}
            >
                {t.plural('sis.upload.save', accounts)}
            </Button>
        </div>
    );
}

function Done(props: StepProps): ReactNode {
    const { upload, counts, activateUrl } = props;
    const { created = 0, updated = 0 } = counts;
    const t = useSisT();
    const { date } = useFormat();

    return (
        <>
            <Alert tone="success" title={t.plural('sis.upload.done_title', created + updated)}>
                {created === 0 ? null : <p>{t('sis.upload.done_text')}</p>}
                <p>{t('sis.upload.kept_until', { date: date(upload.expiresAt) })}</p>
            </Alert>
            <Row>
                {activateUrl === null ? null : (
                    <ButtonLink variant="primary" href={activateUrl}>
                        {t('sis.upload.activate')}
                    </ButtonLink>
                )}
                <Another />
            </Row>
            <Problems {...props} />
            <UploadRows {...props} />
        </>
    );
}
