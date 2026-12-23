import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { UploadField, useUploads, type UploadedFile } from '@/ui';

import { ItemForm, MoreFields, startDetails, TitleField, type ItemDetails } from '../components/ItemForm';
import type { ItemFormProps } from '../components/types';
import { useCourseT } from '../components/words';

type FileFormProps = ItemFormProps & {
    readonly file?: UploadedFile | null;
    readonly maxBytes: number;
};

/** "Week 3 slides.pdf" becomes "Week 3 slides", as on the server. */
function nameOf(file: UploadedFile | undefined): string {
    return file?.name.replace(/(?<=.)\.[^.]+$/, '') ?? '';
}

export default function FileForm({ course, item, action, file = null, maxBytes }: FileFormProps): ReactNode {
    const t = useCourseT();
    const isNew = item === null;
    const uploads = useUploads({ initial: file === null ? [] : [file], multiple: isNew });
    const form = useForm({ details: startDetails(item) });
    // Set by the server's checks, which name a field this form doesn't type in.
    const errors: Readonly<Record<string, string | undefined>> = form.errors;
    const onChange = (details: ItemDetails): void => {
        form.setData('details', details);
    };
    const [first] = uploads.files;
    const isSingle = uploads.items.length === 1;
    const suggested = nameOf(first);
    const shared = { details: form.data.details, errors: form.errors, onChange };

    return (
        <ItemForm
            course={course}
            title={item?.title ?? t('courses.type.file')}
            saving={form.processing}
            waiting={uploads.busy || first === undefined}
            onSubmit={() => {
                form.transform(({ details }) => {
                    const named = { ...details, title: details.title === '' ? suggested : details.title };

                    if (!isNew) {
                        return { details: named, fileId: first?.id ?? '' };
                    }

                    const fileIds = uploads.files.map(({ id }) => id);

                    return isSingle ? { details: named, fileIds } : { fileIds };
                });
                form[isNew ? 'post' : 'put'](action);
            }}
        >
            <UploadField uploads={uploads} maxBytes={maxBytes} multiple={isNew} error={errors['fileIds'] ?? errors['fileIds.0'] ?? errors['fileId']} />
            <p className="k-field__hint">{t(isNew ? 'courses.form.files_hint' : 'courses.form.replace_hint')}</p>
            {isSingle ? (
                <>
                    <TitleField {...shared} {...(suggested === '' ? {} : { hint: suggested })} />
                    <MoreFields {...shared} />
                </>
            ) : null}
        </ItemForm>
    );
}
