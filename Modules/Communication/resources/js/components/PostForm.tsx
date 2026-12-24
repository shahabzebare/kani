import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, EditorField, Form, Row, TextField, useUploads, type UploadedFile } from '@/ui';

import { Attachments } from './Attachments';
import { useCommunicationT } from './words';

interface PostFormProps {
    readonly action: string;
    readonly method: 'post' | 'put';
    /** "Your reply", or "Text" where that says enough. */
    readonly label: string;
    readonly submitLabel: string;
    readonly maxFileBytes: number;
    readonly body?: string;
    readonly files?: readonly UploadedFile[];
    /** Leave it out for a reply, which has no title. */
    readonly title?: string;
    /** The post this one answers. */
    readonly replyTo?: number | null;
    readonly onDone?: () => void;
    /** Leave it out where "Cancel" is a link. */
    readonly onCancel?: () => void;
    readonly cancel?: ReactNode;
}

const noFiles: readonly UploadedFile[] = [];

/** Writes a new topic, a reply, or changes to either. */
export function PostForm({ action, method, label, submitLabel, maxFileBytes, body = '', files = noFiles, title, replyTo, onDone, onCancel, cancel }: PostFormProps): ReactNode {
    const t = useCommunicationT();
    const uploads = useUploads({ initial: files, multiple: true });
    const form = useForm({ title: title ?? '', body });
    // Not every key is a field of the form, so Inertia's type leaves some out.
    const errors: Readonly<Partial<Record<'title' | 'body' | 'fileIds', string>>> = form.errors;

    return (
        <Form
            onSubmit={() => {
                form.transform((data) => ({
                    body: data.body,
                    fileIds: uploads.files.map(({ id }) => id),
                    ...(title === undefined ? {} : { title: data.title }),
                    ...(replyTo === undefined ? {} : { replyTo }),
                }));
                form[method](action, { preserveScroll: true, ...(onDone === undefined ? {} : { onSuccess: onDone }) });
            }}
        >
            {title === undefined ? null : (
                <TextField
                    wide
                    label={t('discussions.topic_title')}
                    value={form.data.title}
                    error={errors.title}
                    maxLength={200}
                    onChange={(event) => {
                        form.setData('title', event.target.value);
                    }}
                />
            )}
            <EditorField
                label={label}
                value={form.data.body}
                error={errors.body}
                onChange={(html) => {
                    form.setData('body', html);
                }}
            />
            <Attachments uploads={uploads} maxBytes={maxFileBytes} error={errors.fileIds} />
            <Row>
                <Button type="submit" variant="primary" disabled={uploads.busy} busyLabel={form.processing && t('ui.saving')}>
                    {submitLabel}
                </Button>
                {onCancel === undefined ? (
                    cancel
                ) : (
                    <Button variant="ghost" onClick={onCancel}>
                        {t('ui.cancel')}
                    </Button>
                )}
            </Row>
        </Form>
    );
}
