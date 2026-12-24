import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Code } from '@/ui';

import type { PrintedSheet } from './printSheet';
import { useUsersT } from './useUsersT';

import './slips.css';

interface SlipsProps {
    readonly sheet: PrintedSheet;
    /** Where the code is typed. */
    readonly activateUrl: string;
}

/** One paper slip for each person, eight to an A4 page. Printing the page prints only these. */
export function Slips({ sheet, activateUrl }: SlipsProps): ReactNode {
    const t = useUsersT();
    const { date } = useFormat();
    const { university } = usePage().props;

    return (
        <ul className="k-slips">
            {sheet.slips.map((slip) => (
                <li key={slip.username} className="k-slip">
                    <p className="k-slip__university">{university.name}</p>
                    <p className="k-slip__name">{slip.name}</p>
                    <dl className="k-slip__facts">
                        <dt>{t('users.username')}</dt>
                        <dd>
                            <Code>{slip.username}</Code>
                        </dd>
                        <dt>{t('users.activation.code')}</dt>
                        <dd className="k-slip__code">
                            <Code>{slip.code}</Code>
                        </dd>
                        <dt>{t('users.activation.slip_open')}</dt>
                        <dd>
                            <Code>{activateUrl.replace(/^https?:\/\//, '')}</Code>
                        </dd>
                    </dl>
                    <p className="k-slip__note">
                        {t('users.activation.slip_steps')} {t('users.activation.slip_expires', { date: date(sheet.expiresAt) })}
                    </p>
                </li>
            ))}
        </ul>
    );
}
