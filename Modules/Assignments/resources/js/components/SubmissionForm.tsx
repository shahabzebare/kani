import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, Card, Checkbox, ConfirmDialog, EditorField, Form, Icon, Row, UploadField, useUploads } from '@/ui';

import { countWords } from '../countWords';
import type { Assignment, Submission } from './types';
import { useAssignmentT } from './words';

import './assignment.css';

interface SubmissionFormProps {
    readonly assignment: Assignment;
    readonly submission: Submission | null;
    readonly statement: string;
    readonly action: string;
}

type Dialog = 'submit' | 'discard' | null;

/** Where a student uploads files, writes, saves a draft and hands the work in. */
export function SubmissionForm({ assignment, submission, statement, action }: SubmissionFormProps): ReactNode {
    const t = useAssignmentT();
    const { fileSize, number, deadline } = useFormat();
    const uploads = useUploads({ initial: submission?.files ?? [], multiple: true });
    const form = useForm({ text: submission?.text ?? '', acceptStatement: false, fileIds: [] as readonly string[], version: 0, submit: false });
    const [sending, setSending] = useState<'draft' | 'submit' | null>(null);
    const [dialog, setDialog] = useState<Dialog>(null);
    // Not every key is a field of the form, so Inertia's type leaves some out.
    const errors: Readonly<Partial<Record<'submission' | 'text' | 'fileIds' | 'acceptStatement', string>>> = form.errors;

    const { acceptsFiles, acceptsText, allowedExtensions, maxFileBytes, maxFiles, requireStatement, requireSubmit, wordLimit } = assignment;
    const words = countWords(form.data.text);
    const tooMany = uploads.files.length > maxFiles;
    const needsStatement = requireStatement && !form.data.acceptStatement;
    const isEmpty = uploads.files.length === 0 && words === 0;
    const blocked = uploads.busy || tooMany || isEmpty || form.processing;
    const hasDraft = submission?.status === 'draft' || submission?.status === 'reopened';

    const send = (submit: boolean): void => {
        setSending(submit ? 'submit' : 'draft');
        setDialog(null);
        form.transform((data) => ({ ...data, submit, version: submission?.version ?? 0, fileIds: uploads.files.map(({ id }) => id) }));
        form.put(action, { preserveScroll: true });
    };
    const close = (): void => {
        setDialog(null);
    };

    return (
        <Card
            title={t('assignments.work.title')}
            action={hasDraft ? <span className="k-saved">{t('assignments.work.saved_at', { time: deadline(submission.savedAt) })}</span> : null}
        >
            <Form
                onSubmit={() => {
                    if (requireSubmit) {
                        setDialog('submit');
                    } else {
                        send(true);
                    }
                }}
            >
                {errors.submission === undefined ? null : <Alert tone="danger" title={errors.submission} />}
                {acceptsFiles ? (
                    <UploadField
                        multiple
                        uploads={uploads}
                        maxBytes={maxFileBytes}
                        error={tooMany ? t('assignments.files.too_many', { max: maxFiles }) : errors.fileIds}
                        {...(allowedExtensions.length === 0
                            ? {}
                            : {
                                  accept: allowedExtensions.map((extension) => `.${extension}`).join(','),
                                  rule: t('assignments.files.rule', { types: allowedExtensions.map((extension) => extension.toUpperCase()).join(', '), size: fileSize(maxFileBytes) }),
                              })}
                    />
                ) : null}
                {acceptsText ? (
                    <div>
                        <EditorField
                            full
                            label={t('assignments.work.text')}
                            value={form.data.text}
                            error={errors.text}
                            onChange={(html) => {
                                form.setData('text', html);
                            }}
                        />
                        <p className="k-words" data-over={wordLimit !== null && words > wordLimit}>
                            {wordLimit !== null && words > wordLimit ? <Icon name="warning" size="sm" /> : null}
                            {wordLimit === null ? t.plural('assignments.work.words', words) : t('assignments.work.words_of', { words: number(words), limit: number(wordLimit) })}
                        </p>
                    </div>
                ) : null}
                {requireStatement ? (
                    <Checkbox
                        label={statement}
                        hint={
                            errors.acceptStatement === undefined ? (
                                t('assignments.work.statement_hint')
                            ) : (
                                <span className="k-field__error" role="alert">
                                    <Icon name="error" size="sm" />
                                    {errors.acceptStatement}
                                </span>
                            )
                        }
                        checked={form.data.acceptStatement}
                        onChange={(event) => {
                            form.setData('acceptStatement', event.target.checked);
                        }}
                    />
                ) : null}
                <Row>
                    <Button type="submit" variant="primary" disabled={blocked || needsStatement} busyLabel={form.processing && sending === 'submit' && t('assignments.work.submitting')}>
                        {t(requireSubmit ? 'assignments.work.submit' : 'assignments.work.save')}
                    </Button>
                    {requireSubmit ? (
                        <Button
                            disabled={blocked}
                            busyLabel={form.processing && sending === 'draft' && t('ui.saving')}
                            onClick={() => {
                                send(false);
                            }}
                        >
                            {t('assignments.work.save_draft')}
                        </Button>
                    ) : null}
                    {submission?.status === 'draft' ? (
                        <Button
                            variant="ghost"
                            icon="trash"
                            onClick={() => {
                                setDialog('discard');
                            }}
                        >
                            {t('assignments.work.discard')}
                        </Button>
                    ) : null}
                </Row>
            </Form>
            <ConfirmDialog
                open={dialog === 'submit'}
                onClose={close}
                title={t('assignments.work.submit_title')}
                description={t('assignments.work.submit_text')}
                confirmLabel={t('assignments.work.submit')}
                onConfirm={() => {
                    send(true);
                }}
            />
            <ConfirmDialog
                destructive
                open={dialog === 'discard'}
                onClose={close}
                title={t('assignments.work.discard_title')}
                description={t('assignments.work.discard_text')}
                confirmLabel={t('assignments.work.discard')}
                onConfirm={() => {
                    close();
                    router.delete(action, { preserveScroll: true, preserveState: false });
                }}
            />
        </Card>
    );
}
