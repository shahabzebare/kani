import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Button, Card, ConfirmDialog, CourseFrame, Form, Row, Stack, type CourseHeader } from '@/ui';

import { SettingsFields, type Settings } from '../components/SettingsFields';
import type { OrgUnit, Term } from '../components/types';
import { useCourseT } from '../components/words';

import '../components/item.css';

interface CourseSettingsProps {
    readonly course: CourseHeader;
    readonly settings: Settings;
    readonly units: readonly OrgUnit[];
    readonly terms: readonly Term[];
    readonly canPlace: boolean;
    readonly canArchive: boolean;
}

export default function CourseSettings({ course, settings, units, terms, canPlace, canArchive }: CourseSettingsProps): ReactNode {
    const t = useCourseT();
    const form = useForm({ ...settings });
    const [deleting, setDeleting] = useState(false);

    return (
        <CourseFrame course={course} tab="settings">
            <div className="k-item-form">
                <Stack>
                    <Form
                        onSubmit={() => {
                            form.put(`/courses/${course.id}`);
                        }}
                    >
                        <SettingsFields
                            settings={form.data}
                            errors={form.errors}
                            units={units}
                            terms={terms}
                            canPlace={canPlace}
                            onChange={(changes) => {
                                form.setData((data) => ({ ...data, ...changes }));
                            }}
                        />
                        <Row>
                            <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                                {t('ui.save')}
                            </Button>
                        </Row>
                    </Form>
                    {canArchive ? (
                        <Card title={t('courses.settings.status')}>
                            <Stack gap={4}>
                                <p>{t('courses.settings.archive_text')}</p>
                                <Row>
                                    <Button
                                        onClick={() => {
                                            router.put(`/courses/${course.id}/archived`, { archived: !course.isArchived });
                                        }}
                                    >
                                        {t(course.isArchived ? 'courses.settings.unarchive' : 'courses.settings.archive')}
                                    </Button>
                                    <Button
                                        variant="danger"
                                        icon="trash"
                                        onClick={() => {
                                            setDeleting(true);
                                        }}
                                    >
                                        {t('courses.settings.delete')}
                                    </Button>
                                </Row>
                            </Stack>
                        </Card>
                    ) : null}
                </Stack>
            </div>
            <ConfirmDialog
                destructive
                open={deleting}
                onClose={() => {
                    setDeleting(false);
                }}
                title={t('courses.settings.delete_title')}
                description={t('courses.settings.delete_text')}
                confirmLabel={t('courses.settings.delete')}
                onConfirm={() => {
                    router.delete(`/courses/${course.id}`);
                }}
            />
        </CourseFrame>
    );
}
