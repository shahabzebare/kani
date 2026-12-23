import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { TextField } from '@/ui';

import { ItemForm, MoreFields, startDetails, TitleField, type ItemDetails } from '../components/ItemForm';
import type { ItemFormProps } from '../components/types';
import { useCourseT } from '../components/words';

type VideoFormProps = ItemFormProps & {
    readonly url?: string;
};

export default function VideoForm({ course, item, action, url = '' }: VideoFormProps): ReactNode {
    const t = useCourseT();
    const form = useForm({ details: startDetails(item), url });
    const onChange = (details: ItemDetails): void => {
        form.setData('details', details);
    };
    const shared = { details: form.data.details, errors: form.errors, onChange };

    return (
        <ItemForm
            course={course}
            title={item?.title ?? t('courses.type.video')}
            saving={form.processing}
            onSubmit={() => {
                form[item === null ? 'post' : 'put'](action);
            }}
        >
            <TextField
                wide
                type="url"
                label={t('courses.form.video_url')}
                hint={t('courses.form.video_hint')}
                value={form.data.url}
                error={form.errors.url}
                onChange={(event) => {
                    form.setData('url', event.target.value);
                }}
            />
            <TitleField {...shared} />
            <MoreFields {...shared} />
        </ItemForm>
    );
}
