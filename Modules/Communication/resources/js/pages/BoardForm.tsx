import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, ButtonLink, Checkbox, ChoiceGroup, CourseFrame, EditorField, Form, Radio, Row, TextField, type CourseHeader } from '@/ui';

import type { Board, BoardMode } from '../components/types';
import { useCommunicationT } from '../components/words';

import '../components/communication.css';

interface BoardFormProps {
    readonly course: CourseHeader;
    /** Null for a new one. */
    readonly item: Board | null;
    readonly mode: BoardMode;
    readonly action: string;
}

const modes = ['open', 'staff_threads'] as const;

export default function BoardForm({ course, item, mode, action }: BoardFormProps): ReactNode {
    const t = useCommunicationT();
    const form = useForm({
        title: item?.title ?? '',
        description: item?.description ?? '',
        showDescription: item?.showDescription ?? false,
        isVisible: item?.isVisible ?? true,
        mode,
    });
    const { data } = form;
    // The server names errors after the nested details.
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;

    return (
        <CourseFrame course={course} title={item?.title ?? t('discussions.form.new')}>
            <div className="k-reading">
                <Form
                    onSubmit={() => {
                        form.transform(({ mode: chosen, ...details }) => ({ details, mode: chosen }));
                        form[item === null ? 'post' : 'put'](action);
                    }}
                >
                    <TextField
                        wide
                        label={t('discussions.form.title')}
                        value={data.title}
                        error={errors['details.title']}
                        maxLength={255}
                        onChange={(event) => {
                            form.setData('title', event.target.value);
                        }}
                    />
                    <EditorField
                        label={t('discussions.form.about')}
                        hint={t('discussions.form.about_hint')}
                        value={data.description}
                        error={errors['details.description']}
                        onChange={(description) => {
                            form.setData('description', description);
                        }}
                    />
                    <ChoiceGroup legend={t('discussions.form.who')}>
                        {modes.map((value) => (
                            <Radio
                                key={value}
                                name="mode"
                                label={t(`discussions.form.mode.${value}`)}
                                checked={data.mode === value}
                                onChange={() => {
                                    form.setData('mode', value);
                                }}
                            />
                        ))}
                    </ChoiceGroup>
                    <Checkbox
                        label={t('discussions.form.visible')}
                        checked={data.isVisible}
                        onChange={(event) => {
                            form.setData('isVisible', event.target.checked);
                        }}
                    />
                    <Row>
                        <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                            {t('ui.save')}
                        </Button>
                        <ButtonLink variant="ghost" href={item === null ? `${course.url}?mode=edit` : action} prefetch={false}>
                            {t('ui.cancel')}
                        </ButtonLink>
                    </Row>
                </Form>
            </div>
        </CourseFrame>
    );
}
