import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import {
    Alert,
    AppLink,
    Button,
    ButtonLink,
    Card,
    Checkbox,
    ChoiceGroup,
    CourseFrame,
    EditorField,
    Form,
    Grid,
    Radio,
    Row,
    Select,
    Stack,
    TextField,
    UploadField,
    useUploads,
    type CourseHeader,
    type UploadedFile,
} from '@/ui';

import { startDraft, toValues, type AssignmentDraft } from '../components/assignmentValues';
import { useLateWords } from '../components/lateWords';
import type { AssignmentValues, LateRules } from '../components/types';
import { useAssignmentT } from '../components/words';

import '../components/assignment.css';

interface FormPageProps {
    readonly course: CourseHeader;
    readonly action: string;
    readonly isNew: boolean;
    readonly values: AssignmentValues;
    readonly files: readonly UploadedFile[];
    /** Someone has started, so some settings can't change. */
    readonly hasWork: boolean;
    readonly hasGrades: boolean;
    readonly lateRulesUrl: string | null;
    readonly categories: readonly { readonly id: number; readonly name: string; readonly depth: number }[];
    readonly maxUploadMegabytes: number;
    readonly timeZone: string;
    /** What applies when late penalties are on. Null when nobody has made rules. */
    readonly lateRules: LateRules | null;
}

type Errors = Readonly<Partial<Record<string, string>>>;

interface PartProps {
    readonly draft: AssignmentDraft;
    readonly errors: Errors;
    readonly onChange: (changes: Partial<AssignmentDraft>) => void;
}

/** An error of the list, or of one entry in it, such as "allowedExtensions.0". */
function errorOf(errors: Errors, field: string): string | undefined {
    return errors[field] ?? Object.entries(errors).find(([key]) => key.startsWith(`${field}.`))?.[1];
}

export default function AssignmentForm({
    course,
    action,
    isNew,
    values,
    files,
    hasWork,
    hasGrades,
    lateRulesUrl,
    categories,
    maxUploadMegabytes,
    timeZone,
    lateRules,
}: FormPageProps): ReactNode {
    const t = useAssignmentT();
    const { fileSize } = useFormat();
    const uploads = useUploads({ initial: files, multiple: true });
    const form = useForm({ ...startDraft(values) });
    const draft: AssignmentDraft = form.data;
    const errors: Errors = form.errors;
    const maxBytes = maxUploadMegabytes * 1024 * 1024;

    const onChange = (changes: Partial<AssignmentDraft>): void => {
        for (const [key, value] of Object.entries(changes) as [keyof AssignmentDraft, never][]) {
            form.setData(key, value);
        }
    };
    const part = { draft, errors, onChange };
    const changesLateness = draft.latePenalties !== values.latePenalties || (draft.latePenalties && draft.dueAt !== (values.dueAt ?? ''));

    return (
        <CourseFrame course={course} title={isNew ? t('assignments.form.new') : values.title}>
            <div className="k-assignment-form">
                <Form
                    onSubmit={() => {
                        form.transform((data) => toValues(data, uploads.files.map(({ id }) => id)));
                        form[isNew ? 'post' : 'put'](action);
                    }}
                >
                    {Object.keys(errors).length === 0 ? null : <Alert tone="danger" title={t('assignments.form.problems')} />}
                    <Card title={t('assignments.form.general')}>
                        <Stack gap={4}>
                            <TextField
                                wide
                                label={t('assignments.form.title')}
                                value={draft.title}
                                error={errors.title}
                                maxLength={255}
                                onChange={(event) => {
                                    onChange({ title: event.target.value });
                                }}
                            />
                            <EditorField
                                full
                                label={t('assignments.form.instructions')}
                                value={draft.instructions}
                                error={errors.instructions}
                                onChange={(instructions) => {
                                    onChange({ instructions });
                                }}
                            />
                            <ChoiceGroup legend={t('assignments.form.files')}>
                                <UploadField multiple uploads={uploads} maxBytes={maxBytes} rule={t('ui.any_file', { max: fileSize(maxBytes) })} error={errorOf(errors, 'fileIds')} />
                            </ChoiceGroup>
                            <Checkbox
                                label={t('assignments.form.visible')}
                                checked={draft.isVisible}
                                onChange={(event) => {
                                    onChange({ isVisible: event.target.checked });
                                }}
                            />
                        </Stack>
                    </Card>
                    <Availability {...part} timeZone={timeZone} />
                    <HandIn {...part} hasWork={hasWork} maxUploadMegabytes={maxUploadMegabytes} />
                    <Grading {...part} categories={categories} />
                    {draft.hasPoints ? (
                        <LateWork {...part} lateRules={lateRules} lateRulesUrl={lateRulesUrl} asksRecalculate={hasGrades && changesLateness} />
                    ) : null}
                    <Row>
                        <Button type="submit" variant="primary" disabled={uploads.busy} busyLabel={form.processing && t('ui.saving')}>
                            {t('ui.save')}
                        </Button>
                        <ButtonLink variant="ghost" href={isNew ? `${course.url}?mode=edit` : action} prefetch={false}>
                            {t('ui.cancel')}
                        </ButtonLink>
                    </Row>
                </Form>
            </div>
        </CourseFrame>
    );
}

function Availability({ draft, errors, onChange, timeZone }: PartProps & { readonly timeZone: string }): ReactNode {
    const t = useAssignmentT();
    const dates = [
        { key: 'opensAt', label: t('assignments.form.opens') },
        { key: 'dueAt', label: t('assignments.form.due') },
        { key: 'cutoffAt', label: t('assignments.form.cutoff'), hint: t('assignments.form.cutoff_hint') },
    ] as const;

    return (
        <Card title={t('assignments.form.availability')}>
            <Stack gap={4}>
                <p className="k-field__hint">{t('assignments.form.zone', { zone: timeZone.replace('_', ' ') })}</p>
                <Grid min={220}>
                    {dates.map(({ key, label, ...rest }) => (
                        <TextField
                            key={key}
                            type="datetime-local"
                            dir="ltr"
                            label={label}
                            value={draft[key]}
                            error={errors[key]}
                            onChange={(event) => {
                                onChange({ [key]: event.target.value });
                            }}
                            {...rest}
                        />
                    ))}
                </Grid>
                {draft.opensAt === '' ? null : (
                    <Checkbox
                        label={t('assignments.form.show_early')}
                        checked={draft.alwaysShowInstructions}
                        onChange={(event) => {
                            onChange({ alwaysShowInstructions: event.target.checked });
                        }}
                    />
                )}
            </Stack>
        </Card>
    );
}

function HandIn({ draft, errors, onChange, hasWork, maxUploadMegabytes }: PartProps & { readonly hasWork: boolean; readonly maxUploadMegabytes: number }): ReactNode {
    const t = useAssignmentT();

    return (
        <Card title={t('assignments.form.hand_in')}>
            <Stack gap={4}>
                <Checkbox
                    label={t('assignments.form.accepts_files')}
                    checked={draft.acceptsFiles}
                    onChange={(event) => {
                        onChange({ acceptsFiles: event.target.checked });
                    }}
                />
                {draft.acceptsFiles ? (
                    <Grid min={220}>
                        <TextField
                            type="number"
                            min={1}
                            max={20}
                            label={t('assignments.form.max_files')}
                            value={draft.maxFiles}
                            error={errors.maxFiles}
                            onChange={(event) => {
                                onChange({ maxFiles: event.target.value });
                            }}
                        />
                        <TextField
                            type="number"
                            min={1}
                            max={maxUploadMegabytes}
                            label={t('assignments.form.max_size')}
                            value={draft.maxFileMegabytes}
                            error={errors.maxFileMegabytes}
                            onChange={(event) => {
                                onChange({ maxFileMegabytes: event.target.value });
                            }}
                        />
                        <TextField
                            dir="ltr"
                            label={t('assignments.form.types')}
                            hint={t('assignments.form.types_hint')}
                            placeholder="pdf, docx"
                            value={draft.allowedExtensions}
                            error={errorOf(errors, 'allowedExtensions')}
                            onChange={(event) => {
                                onChange({ allowedExtensions: event.target.value });
                            }}
                        />
                    </Grid>
                ) : null}
                <Checkbox
                    label={t('assignments.form.accepts_text')}
                    checked={draft.acceptsText}
                    onChange={(event) => {
                        onChange({ acceptsText: event.target.checked });
                    }}
                />
                {draft.acceptsText ? (
                    <TextField
                        type="number"
                        min={1}
                        label={t('assignments.form.word_limit')}
                        hint={t('assignments.form.word_limit_hint')}
                        value={draft.wordLimit}
                        error={errors.wordLimit}
                        onChange={(event) => {
                            onChange({ wordLimit: event.target.value });
                        }}
                    />
                ) : null}
                {draft.acceptsFiles || draft.acceptsText ? (
                    <>
                        <Checkbox
                            label={t('assignments.form.require_submit')}
                            hint={errors.requireSubmit ?? t(hasWork ? 'assignments.form.submit_fixed' : 'assignments.form.require_submit_hint')}
                            disabled={hasWork}
                            checked={draft.requireSubmit}
                            onChange={(event) => {
                                onChange({ requireSubmit: event.target.checked });
                            }}
                        />
                        <Checkbox
                            label={t('assignments.form.require_statement')}
                            hint={t('assignments.statement')}
                            checked={draft.requireStatement}
                            onChange={(event) => {
                                onChange({ requireStatement: event.target.checked });
                            }}
                        />
                    </>
                ) : (
                    <p className="k-field__hint">{t('assignments.form.nothing_to_hand_in')}</p>
                )}
            </Stack>
        </Card>
    );
}

function Grading({ draft, errors, onChange, categories }: PartProps & Pick<FormPageProps, 'categories'>): ReactNode {
    const t = useAssignmentT();
    const graders = ['none', 'late', 'all'] as const;

    return (
        <Card title={t('assignments.form.grading')}>
            <Stack gap={4}>
                <Checkbox
                    label={t('assignments.form.has_points')}
                    hint={t('assignments.form.has_points_hint')}
                    checked={draft.hasPoints}
                    onChange={(event) => {
                        onChange({ hasPoints: event.target.checked });
                    }}
                />
                {draft.hasPoints || errors.maxPoints !== undefined ? (
                    <Grid min={220}>
                        <TextField
                            type="number"
                            min={0}
                            step="any"
                            label={t('assignments.form.max_points')}
                            value={draft.maxPoints}
                            error={errors.maxPoints}
                            onChange={(event) => {
                                onChange({ maxPoints: event.target.value });
                            }}
                        />
                        <TextField
                            type="number"
                            min={0}
                            step="any"
                            label={t('assignments.form.pass_points')}
                            hint={t('assignments.form.optional')}
                            value={draft.passPoints}
                            error={errors.passPoints}
                            onChange={(event) => {
                                onChange({ passPoints: event.target.value });
                            }}
                        />
                        {categories.length === 0 ? null : (
                            <Select
                                label={t('assignments.form.category')}
                                value={draft.categoryId}
                                error={errors.categoryId}
                                options={[
                                    { value: '', label: t('assignments.form.no_category') },
                                    ...categories.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth) + name })),
                                ]}
                                onChange={(event) => {
                                    onChange({ categoryId: event.target.value });
                                }}
                            />
                        )}
                    </Grid>
                ) : null}
                <ChoiceGroup legend={t('assignments.form.release')}>
                    {(['manual', 'immediate'] as const).map((mode) => (
                        <Radio
                            key={mode}
                            name="gradeReleaseMode"
                            label={t(`assignments.form.release_${mode}`)}
                            hint={t(`assignments.form.release_${mode}_hint`)}
                            checked={draft.gradeReleaseMode === mode}
                            onChange={() => {
                                onChange({ gradeReleaseMode: mode });
                            }}
                        />
                    ))}
                </ChoiceGroup>
                <Checkbox
                    label={t('assignments.form.notify_students')}
                    checked={draft.notifyStudents}
                    onChange={(event) => {
                        onChange({ notifyStudents: event.target.checked });
                    }}
                />
                <Select
                    label={t('assignments.form.notify_graders')}
                    value={draft.notifyGraders}
                    options={graders.map((value) => ({ value, label: t(`assignments.form.notify_${value}`) }))}
                    onChange={(event) => {
                        onChange({ notifyGraders: graders.find((value) => value === event.target.value) ?? 'none' });
                    }}
                />
            </Stack>
        </Card>
    );
}

interface LateWorkProps extends Pick<FormPageProps, 'lateRules' | 'lateRulesUrl'> {
    /** Grades given already have to follow the change, or stay. */
    readonly asksRecalculate: boolean;
}

function LateWork({ draft, errors, onChange, lateRules, lateRulesUrl, asksRecalculate }: PartProps & LateWorkProps): ReactNode {
    const t = useAssignmentT();
    const late = useLateWords();

    return (
        <Card title={t('assignments.form.late')}>
            <Stack gap={4}>
                <Checkbox
                    label={t('assignments.form.late_penalties')}
                    hint={errors.latePenalties}
                    checked={draft.latePenalties}
                    onChange={(event) => {
                        onChange({ latePenalties: event.target.checked });
                    }}
                />
                {draft.latePenalties ? (
                    <div className="k-rules">
                        {lateRules === null ? (
                            <p>{t('assignments.form.late_none')}</p>
                        ) : (
                            <>
                                <p className="k-field__hint">{late.source(lateRules)}</p>
                                <p>{late.rules(lateRules.steps)}</p>
                                <p className="k-field__hint">{t('assignments.late.of_points')}</p>
                            </>
                        )}
                        {lateRulesUrl === null ? <p className="k-field__hint">{t('assignments.form.late_save_first')}</p> : <AppLink href={lateRulesUrl}>{t('assignments.form.late_edit')}</AppLink>}
                    </div>
                ) : null}
                {asksRecalculate || errors.recalculate !== undefined ? (
                    <ChoiceGroup legend={errors.recalculate ?? t('assignments.form.recalculate')}>
                        <Radio
                            name="recalculate"
                            label={t('assignments.form.recalculate_yes')}
                            checked={draft.recalculate === true}
                            onChange={() => {
                                onChange({ recalculate: true });
                            }}
                        />
                        <Radio
                            name="recalculate"
                            label={t('assignments.form.recalculate_no')}
                            checked={draft.recalculate === false}
                            onChange={() => {
                                onChange({ recalculate: false });
                            }}
                        />
                    </ChoiceGroup>
                ) : null}
            </Stack>
        </Card>
    );
}
