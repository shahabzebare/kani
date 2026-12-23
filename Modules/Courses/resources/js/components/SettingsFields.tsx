import type { ReactNode } from 'react';

import { Card, Checkbox, ChoiceGroup, EditorField, Radio, Row, Select, Stack, TextField } from '@/ui';

import type { OrgUnit, Term } from './types';
import { idFrom, termOptions, unitOptions } from './units';
import { useCourseT } from './words';

/** CourseSettingsData on the server. */
export interface Settings {
    readonly title: string;
    readonly altTitle: string | null;
    readonly code: string;
    readonly orgUnitId: number;
    readonly termId: number | null;
    readonly summary: string | null;
    readonly startsOn: string;
    readonly endsOn: string | null;
    readonly isVisible: boolean;
    readonly showWeekDates: boolean;
    readonly hiddenSections: 'collapsed' | 'invisible';
}

interface SettingsFieldsProps {
    readonly settings: Settings;
    /** Messages by field name. */
    readonly errors: Readonly<Partial<Record<keyof Settings, string>>>;
    readonly onChange: (changes: Partial<Settings>) => void;
    readonly units: readonly OrgUnit[];
    readonly terms: readonly Term[];
    /** Whether the code, department and term can change. */
    readonly canPlace: boolean;
    /** Fields that only a new course has. */
    readonly children?: ReactNode;
}

export function SettingsFields({ settings, errors, onChange, units, terms, canPlace, children }: SettingsFieldsProps): ReactNode {
    const t = useCourseT();

    return (
        <>
            <Card title={t('courses.settings.basics')}>
                <Stack gap={4}>
                    <TextField
                        wide
                        label={t('courses.settings.name')}
                        value={settings.title}
                        error={errors.title}
                        maxLength={255}
                        onChange={(event) => {
                            onChange({ title: event.target.value });
                        }}
                    />
                    <TextField
                        wide
                        label={t('courses.settings.alt_name')}
                        dir="auto"
                        value={settings.altTitle ?? ''}
                        error={errors.altTitle}
                        maxLength={255}
                        onChange={(event) => {
                            onChange({ altTitle: event.target.value });
                        }}
                    />
                    {canPlace ? null : <p className="k-field__hint">{t('courses.settings.staff_only')}</p>}
                    <TextField
                        label={t('courses.settings.code')}
                        dir="ltr"
                        value={settings.code}
                        error={errors.code}
                        maxLength={50}
                        disabled={!canPlace}
                        onChange={(event) => {
                            onChange({ code: event.target.value });
                        }}
                    />
                    <Select
                        label={t('courses.all.unit')}
                        value={String(settings.orgUnitId)}
                        error={errors.orgUnitId}
                        disabled={!canPlace}
                        options={unitOptions(units)}
                        onChange={(event) => {
                            onChange({ orgUnitId: Number(event.target.value) });
                        }}
                    />
                    <Select
                        label={t('courses.all.term')}
                        value={String(settings.termId ?? '')}
                        error={errors.termId}
                        disabled={!canPlace}
                        options={[{ value: '', label: t('courses.settings.no_term') }, ...termOptions(terms)]}
                        onChange={(event) => {
                            const termId = idFrom(event.target.value);
                            const term = terms.find(({ id }) => id === termId);
                            onChange({ termId, ...(term === undefined ? {} : { startsOn: term.startsOn, endsOn: term.endsOn }) });
                        }}
                    />
                    <EditorField
                        label={t('courses.settings.summary')}
                        value={settings.summary ?? ''}
                        error={errors.summary}
                        onChange={(summary) => {
                            onChange({ summary });
                        }}
                    />
                    <Checkbox
                        label={t('courses.settings.visible')}
                        checked={settings.isVisible}
                        onChange={(event) => {
                            onChange({ isVisible: event.target.checked });
                        }}
                    />
                </Stack>
            </Card>
            <Card title={t('courses.settings.dates')}>
                <Stack gap={4}>
                    <Row>
                        <TextField
                            type="date"
                            label={t('courses.settings.starts')}
                            value={settings.startsOn}
                            error={errors.startsOn}
                            onChange={(event) => {
                                onChange({ startsOn: event.target.value });
                            }}
                        />
                        <TextField
                            type="date"
                            label={t('courses.settings.ends')}
                            value={settings.endsOn ?? ''}
                            error={errors.endsOn}
                            onChange={(event) => {
                                onChange({ endsOn: event.target.value });
                            }}
                        />
                    </Row>
                    {children}
                    <Checkbox
                        label={t('courses.settings.week_dates')}
                        checked={settings.showWeekDates}
                        onChange={(event) => {
                            onChange({ showWeekDates: event.target.checked });
                        }}
                    />
                    <ChoiceGroup legend={t('courses.settings.hidden_sections')}>
                        {(['collapsed', 'invisible'] as const).map((value) => (
                            <Radio
                                key={value}
                                name="hiddenSections"
                                label={t(`courses.settings.hidden_${value}`)}
                                checked={settings.hiddenSections === value}
                                onChange={() => {
                                    onChange({ hiddenSections: value });
                                }}
                            />
                        ))}
                    </ChoiceGroup>
                </Stack>
            </Card>
        </>
    );
}
