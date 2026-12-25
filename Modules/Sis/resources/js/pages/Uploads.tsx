import { Head, useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Button, ButtonAnchor, Card, Code, Form, Narrow, PageHeader, Stack, UploadField, useUploads } from '@/ui';

import { UnitSelect } from '../components/UnitSelect';
import { stepTones, type UnitOption, type UploadSummary } from '../components/uploadTypes';
import { useSisT } from '../components/words';

import '../components/uploads.css';

const path = '/admin/user-uploads';

interface UploadsProps {
    readonly units: readonly UnitOption[];
    readonly maxBytes: number;
    readonly uploads: readonly UploadSummary[];
}

export default function Uploads({ units, maxBytes, uploads: earlier }: UploadsProps): ReactNode {
    const t = useSisT();
    const { fileSize, date } = useFormat();
    const uploads = useUploads();
    const form = useForm<{ unitId: number | null }>({ unitId: null });
    // Named by the server. The file isn't typed into this form.
    const { fileId: problem }: Readonly<Record<string, string | undefined>> = form.errors;
    const [file] = uploads.files;

    return (
        <Narrow>
            <Stack>
                <Head title={t('sis.upload.title')} />
                <PageHeader title={t('sis.upload.title')} meta={t('sis.upload.intro')} />
                <Card
                    title={t('sis.upload.how_title')}
                    action={
                        <ButtonAnchor size="sm" icon="download" href={`${path}/template`}>
                            {t('sis.upload.template')}
                        </ButtonAnchor>
                    }
                >
                    <ul className="k-upload__list">
                        <li>{t('sis.upload.how_rows')}</li>
                        <li>{t('sis.upload.how_needs')}</li>
                        <li>{t('sis.upload.how_save')}</li>
                        <li>{t('sis.upload.how_never')}</li>
                    </ul>
                </Card>
                <Form
                    onSubmit={() => {
                        form.transform((data) => ({ ...data, fileId: file?.id }));
                        form.post(path);
                    }}
                >
                    <UploadField
                        uploads={uploads}
                        maxBytes={maxBytes}
                        accept=".csv,.txt"
                        rule={t('sis.upload.file_rule', { max: fileSize(maxBytes) })}
                        error={problem === undefined || file !== undefined ? problem : t('sis.upload.file_missing')}
                    />
                    <UnitSelect
                        units={units}
                        value={form.data.unitId}
                        error={form.errors.unitId}
                        onChange={(unitId) => {
                            form.setData('unitId', unitId);
                        }}
                    />
                    <div>
                        <Button type="submit" variant="primary" disabled={uploads.busy} busyLabel={form.processing && t('sis.upload.checking')}>
                            {t('sis.upload.check')}
                        </Button>
                    </div>
                </Form>
                {earlier.length === 0 ? null : (
                    <Card title={t('sis.upload.recent')}>
                        <ul className="k-lines">
                            {earlier.map(({ id, fileName, status, uploadedBy, createdAt }) => (
                                <li key={id}>
                                    <AppLink href={`${path}/${id}`} prefetch={false}>
                                        <Code>{fileName}</Code>
                                    </AppLink>
                                    <Badge tone={stepTones[status]}>{t(`sis.upload.status.${status}`)}</Badge>
                                    <span className="k-field__hint">
                                        {date(createdAt)}
                                        {uploadedBy === null ? null : (
                                            <>
                                                {' · '}
                                                <bdi>{uploadedBy}</bdi>
                                            </>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Card>
                )}
            </Stack>
        </Narrow>
    );
}
