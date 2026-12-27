import type { ComponentProps, ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';

import Upload from '../../../Modules/Sis/resources/js/pages/Upload';
import Uploads from '../../../Modules/Sis/resources/js/pages/Uploads';
import { sample } from '../text';

type UploadProps = ComponentProps<typeof Upload>;

const summary: UploadProps['upload'] = {
    id: 12,
    fileName: 'students-2026.csv',
    uploadedBy: null,
    status: 'ready',
    samples: [],
    failure: null,
    failureDetail: null,
    createdAt: '2026-12-20T10:12:00+03:00',
    expiresAt: '2026-12-27T10:12:00+03:00',
};

const columns: UploadProps['columns'] = [
    { title: 'رقم الطالب', field: 'student_number', samples: ['20261001', '20261002', '261003'], isSecret: false },
    { title: 'الاسم الرباعي', field: 'full_name', samples: ['ئاڤین محەمەد عەلی', 'زانا ئەحمەد حسێن'], isSecret: false },
    { title: 'القسم', field: 'unit', samples: ['CS', 'MATH'], isSecret: false },
    { title: 'كلمة المرور', field: null, samples: [], isSecret: true },
    { title: '', field: null, samples: ['A', 'B'], isSecret: false },
];

const row: UploadProps['rows'][number] = { row: 2, status: 'create', name: '', number: '20261001', unit: 'CS', changes: [], notes: [], url: null };

function units(locale: Locale): UploadProps['units'] {
    return [
        { id: 1, name: sample(locale, 'computing'), depth: 1 },
        { id: 2, name: sample(locale, 'mathematics'), depth: 2 },
    ];
}

function shared(locale: Locale): UploadProps {
    return {
        upload: { ...summary, uploadedBy: sample(locale, 'shilan') },
        isOwn: true,
        columns,
        options: { unitId: 1, studentDigits: null, staffDigits: null },
        likelyDigits: { studentDigits: 8, staffDigits: null },
        units: units(locale),
        counts: { create: 1180, update: 1, error: 3, unchanged: 24, left_out: 1 },
        warnings: 2,
        show: null,
        rows: [
            { ...row, name: sample(locale, 'avin') },
            { ...row, row: 3, status: 'error', name: sample(locale, 'zana'), number: '261003', notes: [{ code: 'zeros_differ', params: { number: '00261003' } }] },
            { ...row, row: 4, status: 'error', name: '', number: '2.0261E+7', unit: null, notes: [{ code: 'number_cut', params: { number: '2.0261E+7' } }] },
            { ...row, row: 5, status: 'error', name: sample(locale, 'lana'), number: '20261004', unit: 'Phisics', notes: [{ code: 'unit_unknown', params: { unit: 'Phisics' } }] },
            {
                ...row,
                row: 6,
                status: 'update',
                name: sample(locale, 'zana'),
                number: '20261005',
                changes: [
                    { field: 'unit', before: sample(locale, 'mathematics'), after: sample(locale, 'computing') },
                    { field: 'phone', before: null, after: '+964 750 123 4567' },
                ],
                notes: [{ code: 'contact_kept', params: { fields: 'email, phone' } }],
                url: '/admin/users/5',
            },
            { ...row, row: 7, status: 'unchanged', name: sample(locale, 'lana'), number: '20261006', notes: [{ code: 'account_closed', params: { status: 'archived' } }], url: '/admin/users/6' },
            { ...row, row: 8, status: 'left_out', name: sample(locale, 'avin'), notes: [{ code: 'row_repeated', params: { row: '2' } }] },
            { ...row, row: 9, status: 'create', name: sample(locale, 'avin'), number: '20261009', notes: [{ code: 'email_unusable', params: { email: 'avin@' } }, { code: 'father_missing', params: {} }] },
        ],
        pages: { page: 1, perPage: 50, total: 1209 },
        activateUrl: null,
    };
}

export function UploadPeople(): ReactNode {
    const { locale } = useLocale();
    const uploadedBy = sample(locale, 'shilan');

    return (
        <Uploads
            units={units(locale)}
            maxBytes={10 * 1024 * 1024}
            uploads={[
                { ...summary, uploadedBy },
                { ...summary, id: 11, fileName: 'staff.csv', status: 'done', createdAt: '2026-12-18T09:00:00+03:00' },
                { ...summary, id: 10, fileName: 'students.xlsx.csv', status: 'failed', uploadedBy, createdAt: '2026-12-17T15:40:00+03:00' },
            ]}
        />
    );
}

export function UploadCheck(): ReactNode {
    const { locale } = useLocale();

    return <Upload {...shared(locale)} />;
}

export function UploadChooseLetters(): ReactNode {
    const { locale } = useLocale();
    const props = shared(locale);

    return (
        <Upload
            {...props}
            upload={{
                ...props.upload,
                status: 'awaiting_encoding',
                samples: [
                    { encoding: 'windows-1256', lines: ['رقم الطالب;الاسم الرباعي', '20261001;آفين محمد علي حسن'] },
                    { encoding: 'windows-1252', lines: ['ÑÞã ÇáØÇáÈ;ÇáÇÓã ÇáÑÈÇÚí', '20261001;ÂÝíä ãÍãÏ Úáí ÍÓä'] },
                ],
            }}
        />
    );
}

export function UploadChooseColumns(): ReactNode {
    const { locale } = useLocale();
    const props = shared(locale);

    return <Upload {...props} upload={{ ...props.upload, status: 'awaiting_columns' }} columns={columns.map((column) => ({ ...column, field: null }))} />;
}

export function UploadDone(): ReactNode {
    const { locale } = useLocale();
    const props = shared(locale);

    return (
        <Upload
            {...props}
            upload={{ ...props.upload, status: 'done' }}
            counts={{ created: 1180, updated: 1, error: 3, unchanged: 24, left_out: 1 }}
            rows={[
                { ...row, status: 'created', name: sample(locale, 'avin'), url: '/admin/users/7' },
                { ...row, row: 6, status: 'updated', name: sample(locale, 'zana'), number: '20261005', changes: [{ field: 'unit', before: sample(locale, 'mathematics'), after: sample(locale, 'computing') }], url: '/admin/users/5' },
            ]}
            activateUrl="/admin/activations/create?group=upload&groupId=12"
        />
    );
}
