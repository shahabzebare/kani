import { useState } from 'react';

import { useFormat } from '@/i18n';

import { useCommunicationT } from './words';

const minute = 60_000;
const hour = 60 * minute;
const day = 24 * hour;

/** "2 hours ago" for a week, then the date. */
export function useAgo(): (moment: string) => string {
    const t = useCommunicationT();
    const { date } = useFormat();
    const [now] = useState(() => Date.now());

    return (moment) => {
        // A phone's clock can be behind the server's.
        const passed = Math.max(0, now - Date.parse(moment));

        if (passed < minute) {
            return t('communication.just_now');
        }

        if (passed < hour) {
            return t.plural('communication.minutes_ago', Math.floor(passed / minute));
        }

        if (passed < day) {
            return t.plural('communication.hours_ago', Math.floor(passed / hour));
        }

        return passed < 7 * day ? t.plural('communication.days_ago', Math.floor(passed / day)) : date(moment);
    };
}
