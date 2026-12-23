import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Checkbox, TextField } from '@/ui';

import { ItemForm, MoreFields, startDetails, TitleField, type ItemDetails } from '../components/ItemForm';
import type { ItemFormProps } from '../components/types';
import { useCourseT } from '../components/words';

type LinkFormProps = ItemFormProps & {
    readonly url?: string;
    readonly openIn?: 'new_tab' | 'same_tab';
};

export default function LinkForm({ course, item, action, url = '', openIn = 'new_tab' }: LinkFormProps): ReactNode {
    const t = useCourseT();
    const form = useForm({ details: startDetails(item), url, openIn });
    const onChange = (details: ItemDetails): void => {
        form.setData('details', details);
    };
    const shared = { details: form.data.details, errors: form.errors, onChange };

    return (
        <ItemForm
            course={course}
            title={item?.title ?? t('courses.type.link')}
            saving={form.processing}
            onSubmit={() => {
                form[item === null ? 'post' : 'put'](action);
            }}
        >
            <TextField
                wide
                type="url"
                label={t('courses.form.url')}
                placeholder="https://"
                value={form.data.url}
                error={form.errors.url}
                onChange={(event) => {
                    form.setData('url', event.target.value);
                }}
            />
            <TitleField {...shared} />
            <MoreFields {...shared}>
                <Checkbox
                    label={t('courses.form.new_tab')}
                    checked={form.data.openIn === 'new_tab'}
                    onChange={(event) => {
                        form.setData('openIn', event.target.checked ? 'new_tab' : 'same_tab');
                    }}
                />
            </MoreFields>
        </ItemForm>
    );
}
