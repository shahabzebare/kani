import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Button, Card, Checkbox, Code, CourseFrame, Form, Narrow, Select, Stack, UploadField, useUploads, type CourseHeader } from '@/ui';

import { stepTones, type ImportSummary } from '../components/importTypes';
import { categoryOptions, type BankCategory } from '../components/types';
import { useQuestionT } from '../components/words';

import '../components/questions.css';

interface ImportProps {
    readonly course: CourseHeader;
    readonly categories: readonly BankCategory[];
    /** Where the teacher came from. */
    readonly categoryId: number | null;
    readonly maxBytes: number;
    readonly recent: readonly ImportSummary[];
}

export default function Import({ course, categories, categoryId, maxBytes, recent }: ImportProps): ReactNode {
    const t = useQuestionT();
    const { fileSize, date } = useFormat();
    const uploads = useUploads();
    const form = useForm({ categoryId: categoryId ?? categories[0]?.id ?? 0, useCategories: true });
    // Named by the server. The file isn't typed into this form.
    const { fileId: problem }: Readonly<Record<string, string | undefined>> = form.errors;
    const [file] = uploads.files;

    return (
        <CourseFrame course={course} title={t('questions.import.title')}>
            <Narrow>
                <Stack>
                    <Form
                        onSubmit={() => {
                            form.transform((data) => ({ ...data, fileId: file?.id }));
                            form.post(`/courses/${course.id}/question-imports`);
                        }}
                    >
                        <p>{t('questions.import.how')}</p>
                        <UploadField
                            uploads={uploads}
                            maxBytes={maxBytes}
                            accept=".xml,.txt,.gift"
                            rule={t('questions.import.file_rule', { max: fileSize(maxBytes) })}
                            error={problem === undefined || file !== undefined ? problem : t('questions.import.file_missing')}
                        />
                        <Select
                            wide
                            label={t('questions.import.into')}
                            value={form.data.categoryId}
                            options={categoryOptions(categories)}
                            error={form.errors.categoryId}
                            onChange={(event) => {
                                form.setData('categoryId', Number(event.target.value));
                            }}
                        />
                        <Checkbox
                            label={t('questions.import.use_categories')}
                            hint={t('questions.import.use_categories_hint')}
                            checked={form.data.useCategories}
                            onChange={(event) => {
                                form.setData('useCategories', event.target.checked);
                            }}
                        />
                        <div>
                            <Button type="submit" variant="primary" disabled={uploads.busy} busyLabel={form.processing && t('questions.import.read')}>
                                {t('questions.import.read')}
                            </Button>
                        </div>
                        <p className="k-field__hint">{t('questions.import.check_first')}</p>
                    </Form>
                    {recent.length === 0 ? null : (
                        <Card title={t('questions.import.recent')}>
                            <ul className="k-lines">
                                {recent.map(({ id, fileName, status, createdAt }) => (
                                    <li key={id}>
                                        <AppLink href={`/question-imports/${id}`} prefetch={false}>
                                            <Code>{fileName}</Code>
                                        </AppLink>
                                        <Badge tone={stepTones[status]}>{t(`questions.import.step.${status}`)}</Badge>
                                        <span className="k-field__hint">{date(createdAt)}</span>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}
                </Stack>
            </Narrow>
        </CourseFrame>
    );
}
