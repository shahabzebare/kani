import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, Checkbox, Dialog, EditorField, Form, TextField } from '@/ui';

import type { SectionNames } from './sections';
import type { OutlineSection } from './types';
import { useCourseT } from './words';

interface SectionDialogProps {
    readonly section: OutlineSection;
    readonly names: SectionNames;
    readonly onClose: () => void;
}

export function SectionDialog({ section, names, onClose }: SectionDialogProps): ReactNode {
    const t = useCourseT();
    const { data, setData, errors, processing, put } = useForm({
        title: section.title ?? '',
        summary: section.summary ?? '',
        isVisible: section.isVisible,
    });

    const save = (): void => {
        put(`/sections/${section.id}`, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.edit_section')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={processing && t('ui.saving')} onClick={save}>
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={save}>
                <TextField
                    wide
                    label={t('courses.section_title')}
                    hint={t('courses.section_title_hint', { name: names.title({ ...section, title: null }) })}
                    value={data.title}
                    error={errors.title}
                    maxLength={255}
                    onChange={(event) => {
                        setData('title', event.target.value);
                    }}
                />
                <EditorField
                    label={t('courses.section_summary')}
                    value={data.summary}
                    error={errors.summary}
                    onChange={(html) => {
                        setData('summary', html);
                    }}
                />
                {section.number === 0 ? null : (
                    <Checkbox
                        label={t('courses.show')}
                        checked={data.isVisible}
                        onChange={(event) => {
                            setData('isVisible', event.target.checked);
                        }}
                    />
                )}
            </Form>
        </Dialog>
    );
}
