import { useState, type ReactNode } from 'react';

import { Button, ButtonLink, Checkbox, CourseFrame, EditorField, Form, Row, TextField, type CourseHeader } from '@/ui';

import type { ContentItem } from './types';
import { useCourseT } from './words';

import './item.css';

/** ActivityDetailsData on the server. */
export interface ItemDetails {
    readonly title: string;
    readonly description: string;
    readonly showDescription: boolean;
    readonly isVisible: boolean;
}

/** The names Inertia gives to errors of the nested details. */
export type DetailErrors = Readonly<Partial<Record<'details.title' | 'details.description', string>>>;

export function startDetails(item: ContentItem | null): ItemDetails {
    return {
        title: item?.title ?? '',
        description: item?.description ?? '',
        showDescription: item?.showDescription ?? false,
        isVisible: item?.isVisible ?? true,
    };
}

interface ItemFormProps {
    readonly course: CourseHeader;
    /** "Page", or the title of the item that is being changed. */
    readonly title: string;
    readonly saving: boolean;
    /** Keeps the save button off, such as while a file is still on its way. */
    readonly waiting?: boolean;
    readonly onSubmit: () => void;
    readonly children: ReactNode;
}

/** The frame of every form that adds or changes something on the course page. */
export function ItemForm({ course, title, saving, waiting = false, onSubmit, children }: ItemFormProps): ReactNode {
    const t = useCourseT();

    return (
        <CourseFrame course={course} title={title}>
            <div className="k-item-form">
                <Form onSubmit={onSubmit}>
                    {children}
                    <Row>
                        <Button type="submit" variant="primary" disabled={waiting} busyLabel={saving && t('ui.saving')}>
                            {t('ui.save')}
                        </Button>
                        <ButtonLink variant="ghost" href={`${course.url}?mode=edit`} prefetch={false}>
                            {t('ui.cancel')}
                        </ButtonLink>
                    </Row>
                </Form>
            </div>
        </CourseFrame>
    );
}

interface DetailProps {
    readonly details: ItemDetails;
    readonly errors: DetailErrors;
    readonly onChange: (details: ItemDetails) => void;
}

export function TitleField({ details, errors, onChange, hint }: DetailProps & { readonly hint?: string }): ReactNode {
    const t = useCourseT();

    return (
        <TextField
            wide
            label={t('courses.form.title')}
            hint={hint}
            value={details.title}
            error={errors['details.title']}
            maxLength={255}
            onChange={(event) => {
                onChange({ ...details, title: event.target.value });
            }}
        />
    );
}

/** What most items never need stays closed. Who can see the item is always in view. */
export function MoreFields({ details, errors, onChange, children }: DetailProps & { readonly children?: ReactNode }): ReactNode {
    const t = useCourseT();
    const [open, setOpen] = useState(details.description !== '' || errors['details.description'] !== undefined);

    return (
        <>
            <Checkbox
                label={t('courses.form.visible')}
                checked={details.isVisible}
                onChange={(event) => {
                    onChange({ ...details, isVisible: event.target.checked });
                }}
            />
            <details
                className="k-more"
                open={open}
                onToggle={(event) => {
                    setOpen(event.currentTarget.open);
                }}
            >
                <summary>{t('courses.form.more')}</summary>
                {/* The editor is a large download, so it waits until someone opens this. */}
                {open ? (
                    <div className="k-more__body">
                        <EditorField
                            label={t('courses.form.description')}
                            value={details.description}
                            error={errors['details.description']}
                            onChange={(description) => {
                                onChange({ ...details, description });
                            }}
                        />
                        <Checkbox
                            label={t('courses.form.show_description')}
                            checked={details.showDescription}
                            onChange={(event) => {
                                onChange({ ...details, showDescription: event.target.checked });
                            }}
                        />
                        {children}
                    </div>
                ) : null}
            </details>
        </>
    );
}
