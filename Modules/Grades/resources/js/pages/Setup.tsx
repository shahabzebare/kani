import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Badge, Button, Card, Checkbox, Columns, CourseFrame, DataTable, Details, Form, Row, Select, Stack, TextField, type Column, type CourseHeader } from '@/ui';

import { root } from '../components/parts';
import { PartStatus } from '../components/PartStatus';
import { TotalsStatus } from '../components/TotalsStatus';
import type { Gradebook, Part } from '../components/types';
import { gradesUrl } from '../components/urls';
import { usePartActions } from '../components/usePartActions';
import { usePercent } from '../components/usePercent';
import { useGradesT } from '../components/words';

import '../components/gradebook.css';

interface SetupProps {
    readonly course: CourseHeader;
    readonly gradebook: Gradebook;
    /** The highest first. */
    readonly letters: readonly { readonly label: string; readonly from: string; readonly isPass: boolean }[];
    readonly canEdit: boolean;
}

export default function Setup({ course, gradebook, letters, canEdit }: SetupProps): ReactNode {
    const t = useGradesT();
    const percent = usePercent();
    const actions = usePartActions(course.id, gradebook);
    const top = root(gradebook);

    const isWeighted = (part: Part): boolean => gradebook.parts.some(({ type, id, category }) => type === 'category' && id === part.parentId && category?.aggregation === 'weighted');
    const lacksWeight = (part: Part): boolean => isWeighted(part) && part.weight === null && part.item?.isExtraCredit !== true && part.item?.countsTowardsTotal !== false;

    const columns: readonly [Column<Part>, ...Column<Part>[]] = [
        {
            key: 'name',
            header: t('grades.field.name'),
            cell: (part) => (
                <span className="k-indent" data-depth={part.depth}>
                    {part.type === 'category' ? <strong><bdi>{part.title}</bdi></strong> : <bdi>{part.title}</bdi>}
                    <span className="k-note"> {part.type === 'category' ? t(`grades.aggregation.${part.category.aggregation}`) : null}</span>
                </span>
            ),
        },
        { key: 'max', header: t('grades.field.max'), kind: 'number', cell: (part) => part.item?.maxPoints },
        { key: 'weight', header: t('grades.field.weight'), kind: 'number', cell: (part) => (lacksWeight(part) ? <Badge tone="warning">{t('grades.no_weight')}</Badge> : isWeighted(part) ? part.weight : null) },
        { key: 'share', header: t('grades.of_course_short'), kind: 'number', cell: (part) => percent(part.share) },
        {
            key: 'status',
            header: t('grades.status'),
            cell: (part) => (
                <Row gap={1}>
                    <PartStatus part={part} />
                    {part.item?.isExtraCredit === true ? <Badge>{t('grades.field.extra')}</Badge> : null}
                    {part.item?.countsTowardsTotal === false ? <Badge>{t('grades.does_not_count')}</Badge> : null}
                    {part.type === 'category' && part.category.dropLowest > 0 ? (
                        <Badge tone={part.category.dropsLowest ? 'neutral' : 'warning'}>
                            {part.category.dropsLowest ? t.plural('grades.drops', part.category.dropLowest) : t('grades.drops_nothing')}
                        </Badge>
                    ) : null}
                </Row>
            ),
        },
        ...(canEdit ? [{ key: 'actions', header: '', cell: (part: Part) => actions.menu(part, true) }] : []),
    ];

    return (
        <CourseFrame
            course={course}
            title={t('grades.setup')}
            actions={
                canEdit ? (
                    <Row gap={2}>
                        <Button icon="plus" onClick={actions.addCategory}>
                            {t('grades.category.new')}
                        </Button>
                        <Button variant="primary" icon="plus" onClick={actions.addColumn}>
                            {t('grades.column.new')}
                        </Button>
                    </Row>
                ) : null
            }
        >
            {actions.place}
            <TotalsStatus courseId={course.id} gradebook={gradebook} canEdit={canEdit} only={['gradebook']} />
            <Columns
                side={
                    <Stack>
                        <Card title={t(`grades.aggregation.${top.category.aggregation}`)}>{t(`grades.aggregation.${top.category.aggregation}_text`)}</Card>
                        {canEdit ? <SettingsCard courseId={course.id} gradebook={gradebook} /> : null}
                        <Card title={t('grades.letters')}>
                            <Stack gap={3}>
                                <Details
                                    items={letters.map(({ label, from }, index) => ({
                                        key: from,
                                        label,
                                        value: <bdi dir="ltr">{Number(from) > 0 ? `≥ ${percent(from)}` : `< ${percent(letters[index - 1]?.from)}`}</bdi>,
                                    }))}
                                />
                                <p className="k-note">{t('grades.letters_text')}</p>
                            </Stack>
                        </Card>
                    </Stack>
                }
            >
                <DataTable cards caption={t('grades.setup_caption')} columns={columns} rows={gradebook.parts} rowKey={({ type, id }) => `${type}${id}`} />
            </Columns>
        </CourseFrame>
    );
}

interface SettingsFields {
    maxPoints: string;
    passPercent: string;
    displayDecimals: string;
    allowOverMax: boolean;
}

function SettingsCard({ courseId, gradebook }: { readonly courseId: number; readonly gradebook: Gradebook }): ReactNode {
    const t = useGradesT();
    const form = useForm<SettingsFields>({
        maxPoints: gradebook.maxPoints,
        passPercent: gradebook.passPercent ?? '',
        displayDecimals: String(gradebook.displayDecimals),
        allowOverMax: gradebook.allowOverMax,
    });
    const { data, errors } = form;

    return (
        <Card title={t('grades.settings')}>
            <Form
                onSubmit={() => {
                    form.put(gradesUrl(courseId, '/settings'), { preserveScroll: true });
                }}
            >
                <TextField
                    required
                    inputMode="decimal"
                    dir="ltr"
                    autoComplete="off"
                    label={t('grades.settings.max')}
                    value={data.maxPoints}
                    error={errors.maxPoints}
                    onChange={(event) => {
                        form.setData('maxPoints', event.target.value);
                    }}
                />
                <TextField
                    inputMode="decimal"
                    dir="ltr"
                    autoComplete="off"
                    label={t('grades.field.pass_percent')}
                    hint={t('grades.settings.pass_hint')}
                    value={data.passPercent}
                    error={errors.passPercent}
                    onChange={(event) => {
                        form.setData('passPercent', event.target.value);
                    }}
                />
                <Select
                    label={t('grades.field.decimals')}
                    hint={t('grades.settings.decimals_hint')}
                    value={data.displayDecimals}
                    options={['0', '1', '2', '3'].map((value) => ({ value, label: value }))}
                    onChange={(event) => {
                        form.setData('displayDecimals', event.target.value);
                    }}
                />
                <Checkbox
                    label={t('grades.field.over_max')}
                    checked={data.allowOverMax}
                    onChange={(event) => {
                        form.setData('allowOverMax', event.target.checked);
                    }}
                />
                <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                    {t('ui.save')}
                </Button>
            </Form>
        </Card>
    );
}
