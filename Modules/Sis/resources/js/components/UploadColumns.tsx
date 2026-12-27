import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, Button, Card, Form, Grid, Select, TextField } from '@/ui';

import { UnitSelect } from './UnitSelect';
import { uploadFields, type UnitOption, type UploadColumn, type UploadFieldName, type UploadOptions } from './uploadTypes';
import { useSisT } from './words';

interface UploadColumnsProps {
    readonly address: string;
    readonly columns: readonly UploadColumn[];
    readonly options: UploadOptions;
    readonly units: readonly UnitOption[];
}

/** Says what each column of the file holds, and what to do with short numbers and people without a unit. */
export function UploadColumns({ address, columns, options, units }: UploadColumnsProps): ReactNode {
    const t = useSisT();
    const form = useForm({ ...options, fields: columns.map(({ field }) => field) });
    const { fields } = form.data;

    const digits = (name: 'studentDigits' | 'staffDigits', field: UploadFieldName, label: string): ReactNode =>
        fields.includes(field) ? (
            <TextField
                type="number"
                min={2}
                max={20}
                label={label}
                hint={t('sis.upload.digits_hint')}
                value={form.data[name] ?? ''}
                error={form.errors[name]}
                onChange={(event) => {
                    form.setData(name, event.target.value === '' ? null : Number(event.target.value));
                }}
            />
        ) : null;

    return (
        <Card title={t('sis.upload.columns_title')}>
            <Form
                onSubmit={() => {
                    form.put(`${address}/columns`);
                }}
            >
                <Grid>
                    {columns.map(({ title, samples, isSecret }, index) => (
                        <Select
                            // A file can have two columns with one title.
                            // oxlint-disable-next-line react/no-array-index-key
                            key={index}
                            wide
                            label={title === '' ? t('sis.upload.column_number', { number: index + 1 }) : title}
                            hint={isSecret ? t('sis.upload.secret') : samples.join(' · ')}
                            disabled={isSecret}
                            value={fields[index] ?? ''}
                            options={[
                                { value: '', label: t('sis.upload.not_used') },
                                ...uploadFields.map((value) => ({ value, label: t(`sis.upload.field.${value}`) })),
                            ]}
                            onChange={(event) => {
                                const field = uploadFields.find((value) => value === event.target.value) ?? null;
                                form.setData(
                                    'fields',
                                    fields.map((value, other) => (other === index ? field : value)),
                                );
                            }}
                        />
                    ))}
                </Grid>
                {form.errors.fields === undefined ? null : <Alert tone="danger" title={form.errors.fields} />}
                {digits('studentDigits', 'student_number', t('sis.upload.student_digits'))}
                {digits('staffDigits', 'staff_number', t('sis.upload.staff_digits'))}
                <UnitSelect
                    units={units}
                    value={form.data.unitId}
                    error={form.errors.unitId}
                    onChange={(unitId) => {
                        form.setData('unitId', unitId);
                    }}
                />
                <div>
                    <Button type="submit" variant="primary" busyLabel={form.processing && t('sis.upload.checking')}>
                        {t('sis.upload.check_again')}
                    </Button>
                </div>
            </Form>
        </Card>
    );
}
