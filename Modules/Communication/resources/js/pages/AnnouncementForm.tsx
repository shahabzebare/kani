import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import {
    Alert,
    Button,
    ButtonLink,
    Card,
    Checkbox,
    ChoiceGroup,
    EditorField,
    Form,
    Radio,
    Row,
    Select,
    Stack,
    TextField,
    useUploads,
    type CourseHeader,
    type UploadedFile,
} from '@/ui';

import { AnnouncementFrame } from '../components/AnnouncementFrame';
import { Attachments } from '../components/Attachments';
import type { AnnouncementStatus, Audience } from '../components/types';
import { useCommunicationT } from '../components/words';

import '../components/communication.css';

type PublishMode = 'draft' | 'now' | 'later';

/** AnnouncementFormData on the server. */
interface Values {
    readonly title: string;
    readonly body: string;
    readonly audience: Audience;
    /** For the audience 'group'. */
    readonly groupId: number | null;
    readonly orgUnitId: number | null;
    readonly isUrgent: boolean;
    readonly publish: PublishMode;
    readonly publishAt: string | null;
    readonly pinnedUntil: string | null;
}

interface AnnouncementFormProps {
    readonly course: CourseHeader | null;
    readonly action: string;
    readonly backUrl: string;
    /** Null for a new one. */
    readonly status: AnnouncementStatus | null;
    readonly values: Values;
    readonly files: readonly UploadedFile[];
    /** The groups of the course. */
    readonly groups: readonly { readonly id: number; readonly name: string }[];
    /** Outside courses: the places this person may announce to. */
    readonly units: readonly { readonly id: number; readonly name: string; readonly depth: number }[];
    readonly allowsUrgent: boolean;
    readonly maxFileBytes: number;
    readonly timeZone: string;
}

const audiences = ['everyone', 'students', 'group', 'staff'] as const;
const modes = ['now', 'later', 'draft'] as const;
const submitLabels = { now: 'announcements.form.publish', later: 'announcements.form.plan', draft: 'announcements.form.save_draft' } as const;

export default function AnnouncementForm({
    course,
    action,
    backUrl,
    status,
    values,
    files,
    groups,
    units,
    allowsUrgent,
    maxFileBytes,
    timeZone,
}: AnnouncementFormProps): ReactNode {
    const t = useCommunicationT();
    const uploads = useUploads({ initial: files, multiple: true });
    const form = useForm({ ...values, orgUnitId: values.orgUnitId ?? units[0]?.id ?? null, publishAt: values.publishAt ?? '', pinnedUntil: values.pinnedUntil ?? '' });
    const { data } = form;
    // Not every key is a field of the form, so Inertia's type leaves some out.
    const errors: Readonly<Partial<Record<keyof Values | 'fileIds', string>>> = form.errors;
    const isPublished = status === 'published';

    return (
        <AnnouncementFrame course={course} title={t(status === null ? 'announcements.new' : 'announcements.form.edit')}>
            <div className="k-reading">
                <Form
                    onSubmit={() => {
                        form.transform((sent) => ({
                            ...sent,
                            groupId: sent.audience === 'group' ? sent.groupId : null,
                            fileIds: uploads.files.map(({ id }) => id),
                            publishAt: sent.publish === 'later' ? sent.publishAt : null,
                            pinnedUntil: sent.pinnedUntil === '' ? null : sent.pinnedUntil,
                        }));
                        form[status === null ? 'post' : 'put'](action);
                    }}
                >
                    {isPublished ? <Alert title={t('announcements.form.is_published')}>{t('announcements.form.is_published_text')}</Alert> : null}
                    <TextField
                        wide
                        label={t('announcements.form.title')}
                        value={data.title}
                        error={errors.title}
                        maxLength={200}
                        onChange={(event) => {
                            form.setData('title', event.target.value);
                        }}
                    />
                    <EditorField
                        label={t('communication.text')}
                        value={data.body}
                        error={errors.body}
                        onChange={(body) => {
                            form.setData('body', body);
                        }}
                    />
                    <Attachments uploads={uploads} maxBytes={maxFileBytes} error={errors.fileIds} />
                    {isPublished ? null : (
                        <Card title={t('announcements.form.readers')}>
                            <Stack gap={4}>
                                {course === null ? (
                                    <Select
                                        wide
                                        label={t('announcements.form.unit')}
                                        value={String(data.orgUnitId)}
                                        error={errors.orgUnitId}
                                        options={units.map(({ id, name, depth }) => ({ value: String(id), label: `${'\u2003'.repeat(depth)}${name}` }))}
                                        onChange={(event) => {
                                            form.setData('orgUnitId', Number(event.target.value));
                                        }}
                                    />
                                ) : null}
                                <ChoiceGroup legend={t('announcements.form.audience')}>
                                    {audiences.filter((audience) => audience !== 'group' || groups.length > 0 || data.audience === 'group').map((audience) => (
                                        <Radio
                                            key={audience}
                                            name="audience"
                                            label={t(`announcements.audience.${audience}`)}
                                            checked={data.audience === audience}
                                            onChange={() => {
                                                form.setData('audience', audience);
                                            }}
                                        />
                                    ))}
                                </ChoiceGroup>
                                {data.audience === 'group' ? (
                                    <Select
                                        wide
                                        label={t('ui.group')}
                                        value={data.groupId === null ? '' : String(data.groupId)}
                                        error={errors.groupId}
                                        options={[
                                            // Never chosen for the teacher, such as when the group of a draft was deleted.
                                            { value: '', label: t('announcements.form.group_gone'), disabled: true },
                                            ...groups.map(({ id, name }) => ({ value: String(id), label: name })),
                                        ]}
                                        onChange={(event) => {
                                            form.setData('groupId', Number(event.target.value));
                                        }}
                                    />
                                ) : null}
                            </Stack>
                        </Card>
                    )}
                    <Card title={t('announcements.form.publishing')}>
                        <Stack gap={4}>
                            {isPublished ? null : (
                                <ChoiceGroup legend={t('announcements.form.when')}>
                                    {modes.map((mode) => (
                                        <Radio
                                            key={mode}
                                            name="publish"
                                            label={t(`announcements.form.mode.${mode}`)}
                                            checked={data.publish === mode}
                                            onChange={() => {
                                                form.setData('publish', mode);
                                            }}
                                        />
                                    ))}
                                </ChoiceGroup>
                            )}
                            {!isPublished && data.publish === 'later' ? (
                                <TextField
                                    type="datetime-local"
                                    dir="ltr"
                                    label={t('announcements.form.publish_at')}
                                    hint={t('announcements.form.zone', { zone: timeZone.replace('_', ' ') })}
                                    value={data.publishAt}
                                    error={errors.publishAt}
                                    onChange={(event) => {
                                        form.setData('publishAt', event.target.value);
                                    }}
                                />
                            ) : null}
                            <TextField
                                type="date"
                                dir="ltr"
                                label={t('announcements.form.pinned_until')}
                                hint={t('announcements.form.pinned_hint')}
                                value={data.pinnedUntil}
                                error={errors.pinnedUntil}
                                onChange={(event) => {
                                    form.setData('pinnedUntil', event.target.value);
                                }}
                            />
                            {!isPublished && allowsUrgent ? (
                                <Checkbox
                                    label={t('announcements.form.urgent')}
                                    hint={t('announcements.form.urgent_hint')}
                                    checked={data.isUrgent}
                                    onChange={(event) => {
                                        form.setData('isUrgent', event.target.checked);
                                    }}
                                />
                            ) : null}
                            {errors.isUrgent === undefined ? null : <Alert tone="danger" title={errors.isUrgent} />}
                        </Stack>
                    </Card>
                    <Row>
                        <Button type="submit" variant="primary" disabled={uploads.busy} busyLabel={form.processing && t('ui.saving')}>
                            {isPublished ? t('ui.save') : t(submitLabels[data.publish])}
                        </Button>
                        <ButtonLink variant="ghost" href={backUrl} prefetch={false}>
                            {t('ui.cancel')}
                        </ButtonLink>
                    </Row>
                </Form>
            </div>
        </AnnouncementFrame>
    );
}
