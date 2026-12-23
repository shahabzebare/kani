import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Checkbox, EditorField } from '@/ui';

import { ItemForm, MoreFields, startDetails, TitleField, type ItemDetails } from '../components/ItemForm';
import type { ItemFormProps } from '../components/types';
import { useCourseT } from '../components/words';

type PageFormProps = ItemFormProps & {
    readonly body?: string;
    readonly showLastModified?: boolean;
};

export default function PageForm({ course, item, action, body = '', showLastModified = true }: PageFormProps): ReactNode {
    const t = useCourseT();
    const form = useForm({ details: startDetails(item), body, showLastModified });
    const onChange = (details: ItemDetails): void => {
        form.setData('details', details);
    };
    const shared = { details: form.data.details, errors: form.errors, onChange };

    return (
        <ItemForm
            course={course}
            title={item?.title ?? t('courses.type.page')}
            saving={form.processing}
            onSubmit={() => {
                form[item === null ? 'post' : 'put'](action);
            }}
        >
            <TitleField {...shared} />
            <EditorField
                full
                label={t('courses.form.body')}
                value={form.data.body}
                error={form.errors.body}
                onChange={(html) => {
                    form.setData('body', html);
                }}
            />
            <MoreFields {...shared}>
                <Checkbox
                    label={t('courses.form.show_modified')}
                    checked={form.data.showLastModified}
                    onChange={(event) => {
                        form.setData('showLastModified', event.target.checked);
                    }}
                />
            </MoreFields>
        </ItemForm>
    );
}
