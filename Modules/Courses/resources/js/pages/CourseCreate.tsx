import { Head, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Breadcrumbs, Button, ButtonLink, Card, Form, PageHeader, Row, Stack, TextField } from '@/ui';

import { PeoplePicker, type Person } from '../components/PeoplePicker';
import { SettingsFields, type Settings } from '../components/SettingsFields';
import type { OrgUnit, Term } from '../components/types';
import { useCourseT } from '../components/words';

import '../components/item.css';

interface CourseCreateProps {
    readonly units: readonly OrgUnit[];
    readonly terms: readonly Term[];
    readonly today: string;
    readonly sectionsInTerm: number;
    readonly sectionsWithoutTerm: number;
}

/** The term that is running, or else the next one to start. */
function nearestTerm(terms: readonly Term[], today: string): Term | undefined {
    return terms.filter(({ endsOn }) => endsOn >= today).toSorted((a, b) => a.startsOn.localeCompare(b.startsOn))[0];
}

export default function CourseCreate({ units, terms, today, sectionsInTerm, sectionsWithoutTerm }: CourseCreateProps): ReactNode {
    const t = useCourseT();
    const [teachers, setTeachers] = useState<readonly Person[]>([]);
    const form = useForm(() => {
        const term = nearestTerm(terms, today);
        const settings: Settings = {
            title: '',
            altTitle: '',
            code: '',
            orgUnitId: units.at(-1)?.id ?? 0,
            termId: term?.id ?? null,
            summary: '',
            startsOn: term?.startsOn ?? today,
            endsOn: term?.endsOn ?? '',
            isVisible: true,
            showWeekDates: false,
            hiddenSections: 'collapsed',
        };

        return { settings, sectionCount: term === undefined ? sectionsWithoutTerm : sectionsInTerm };
    });
    const { settings, sectionCount } = form.data;
    const { errors } = form;

    const settingsErrors = Object.fromEntries(
        Object.entries(errors)
            .filter(([key]) => key.startsWith('settings.'))
            .map(([key, message]) => [key.slice('settings.'.length), message]),
    );

    return (
        <Stack>
            <Head title={t('courses.new.title')} />
            <Breadcrumbs trail={[{ label: t('courses.all.title'), href: '/admin/courses' }]} current={t('courses.new.title')} />
            <PageHeader title={t('courses.new.title')} />
            <div className="k-item-form">
                <Form
                    onSubmit={() => {
                        form.transform((data) => ({ ...data, teacherIds: teachers.map(({ id }) => id) }));
                        form.post('/courses');
                    }}
                >
                    <SettingsFields
                        canPlace
                        settings={settings}
                        errors={settingsErrors}
                        units={units}
                        terms={terms}
                        onChange={(changes) => {
                            form.setData((data) => ({
                                settings: { ...data.settings, ...changes },
                                sectionCount:
                                    changes.termId === undefined ? data.sectionCount : changes.termId === null ? sectionsWithoutTerm : sectionsInTerm,
                            }));
                        }}
                    >
                        <TextField
                            type="number"
                            min={0}
                            max={52}
                            label={t('courses.new.sections')}
                            hint={t('courses.new.sections_hint')}
                            value={sectionCount}
                            error={errors.sectionCount}
                            onChange={(event) => {
                                form.setData('sectionCount', Number(event.target.value));
                            }}
                        />
                    </SettingsFields>
                    <Card title={t('courses.all.teachers')}>
                        <PeoplePicker label={t('courses.members.search')} searchUrl="/courses/teachers" chosen={teachers} onChange={setTeachers} />
                    </Card>
                    <Row>
                        <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                            {t('courses.new.create')}
                        </Button>
                        <ButtonLink variant="ghost" href="/admin/courses">
                            {t('ui.cancel')}
                        </ButtonLink>
                    </Row>
                </Form>
            </div>
        </Stack>
    );
}
