import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Alert, Button, ChoiceGroup, Dialog, Form, Radio, Select, TextField } from '@/ui';

import { partOptions, within } from './parts';
import { isItem, type Gradebook, type Part, type ReleaseState } from './types';
import { partUrl } from './urls';
import { useGradesT } from './words';

import './gradebook.css';

interface ReleaseDialogProps {
    readonly courseId: number;
    readonly gradebook: Gradebook;
    readonly part: Part;
    /** Lets the teacher choose another part, when the dialog wasn't opened from one. */
    readonly canChoose: boolean;
    readonly onClose: () => void;
}

/** Shows marks to students now or later, or hides them again. */
export function ReleaseDialog({ courseId, gradebook, part: first, canChoose, onClose }: ReleaseDialogProps): ReactNode {
    const t = useGradesT();
    const [chosen, setChosen] = useState(first);
    const part = gradebook.parts.find(({ type, id }) => type === chosen.type && id === chosen.id) ?? first;
    const form = useForm<{ state: ReleaseState; releaseAt: string }>({ state: 'released', releaseAt: '' });
    const { data, errors } = form;
    // Releasing one column opens the categories around it, and hides what else they would show.
    const around = gradebook.parts.filter((other) => other !== part && within(gradebook, other).includes(part));
    const isInsideHidden = data.state === 'released' && around.some(({ releaseState }) => releaseState !== 'released');

    const submit = (): void => {
        form.transform(({ state, releaseAt }) => (state === 'scheduled' ? { state, releaseAt } : { state }));
        form.put(partUrl(courseId, part, '/release'), { preserveScroll: true, onSuccess: onClose });
    };
    const choices = ['released', 'scheduled', 'hidden'] as const;

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('grades.release')}
            description={canChoose ? undefined : part.title}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={form.processing && t('ui.saving')} onClick={submit}>
                        {t(`grades.release.do.${data.state}`)}
                    </Button>
                </>
            }
        >
            <Form onSubmit={submit}>
                {canChoose ? (
                    <Select
                        wide
                        label={t('grades.release.what')}
                        value={`${part.type}${part.id}`}
                        options={partOptions(gradebook, t)}
                        onChange={(event) => {
                            setChosen(gradebook.parts.find(({ type, id }) => `${type}${id}` === event.target.value) ?? first);
                        }}
                    />
                ) : null}
                <ChoiceGroup legend={t('grades.release.when')}>
                    {choices.map((state) => (
                        <Radio
                            key={state}
                            name="state"
                            label={t(`grades.release.choice.${state}`)}
                            checked={data.state === state}
                            onChange={() => {
                                form.setData('state', state);
                            }}
                        />
                    ))}
                </ChoiceGroup>
                {data.state === 'scheduled' ? (
                    <TextField
                        type="datetime-local"
                        label={t('grades.field.release_at')}
                        value={data.releaseAt}
                        error={errors.releaseAt}
                        onChange={(event) => {
                            form.setData('releaseAt', event.target.value);
                        }}
                    />
                ) : null}
                {isItem(part) ? null : <p className="k-note">{t('grades.release.inside')}</p>}
                {isInsideHidden ? <Alert title={t('grades.release.opens')} /> : null}
                {data.state === 'released' ? <p className="k-note">{t('grades.release.notice')}</p> : null}
            </Form>
        </Dialog>
    );
}
