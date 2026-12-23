import type { Translate } from './translate';

/**
 * Digits are always Western (0-9) so grades, IDs and times compare across languages.
 * Month and weekday names come from our own messages: browsers do not reliably ship
 * Kurdish names, and the server must print the same words.
 */
export interface Format {
    /** 1234.5 becomes "1,234.5". */
    number: (value: number, maximumFractionDigits?: number) => string;
    /** 0.64 becomes "64%". */
    percent: (ratio: number) => string;
    /** "21:14" */
    time: (value: DateInput) => string;
    /** "25 Dec 2026" */
    date: (value: DateInput) => string;
    /** "Fri 25 Dec, 23:59" */
    deadline: (value: DateInput) => string;
    /** "Friday 25 Dec 2026" */
    longDate: (value: DateInput) => string;
    /** Parts for a calendar tile: { day: "25", month: "Dec" }. */
    dayTile: (value: DateInput) => { readonly day: string; readonly month: string };
    /** "1.4 MB" */
    fileSize: (bytes: number) => string;
}

export type DateInput = string | number | Date;

type CalendarKey = 'calendar.months' | 'calendar.weekdays' | 'calendar.weekdays_short' | 'calendar.deadline';

interface DateParts {
    readonly year: string;
    readonly day: string;
    readonly time: string;
    readonly monthIndex: number;
    readonly weekdayIndex: number;
}

const sizeUnits = ['B', 'KB', 'MB', 'GB'] as const;
const englishWeekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as const;

export function number(value: number, maximumFractionDigits = 2): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits }).format(value);
}

export function createFormat(t: Translate<CalendarKey>, timeZone: string, zoneLabel: string | null = null): Format {
    const clock = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
        weekday: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });

    /** Says which zone a time is in when it isn't the university's own. */
    const zoned = (text: string): string => (zoneLabel === null ? text : `${text} (${zoneLabel})`);

    const names = (key: CalendarKey, index: number): string => t(key).split('|')[index] ?? '';

    const parts = (value: DateInput): DateParts => {
        const found: Partial<Record<Intl.DateTimeFormatPartTypes, string>> = {};

        for (const part of clock.formatToParts(new Date(value))) {
            found[part.type] = part.value;
        }

        return {
            year: found.year ?? '',
            day: found.day ?? '',
            time: `${found.hour ?? ''}:${found.minute ?? ''}`,
            monthIndex: Number(found.month) - 1,
            weekdayIndex: englishWeekdays.findIndex((day) => day === found.weekday),
        };
    };

    return {
        number,
        percent: (ratio) => `${number(ratio * 100, 0)}%`,
        time: (value) => zoned(parts(value).time),
        date: (value) => {
            const { day, monthIndex, year } = parts(value);

            return `${day} ${names('calendar.months', monthIndex)} ${year}`;
        },
        deadline: (value) => {
            const { day, monthIndex, time, weekdayIndex } = parts(value);

            return zoned(
                t('calendar.deadline', {
                    weekday: names('calendar.weekdays_short', weekdayIndex),
                    day: Number(day),
                    month: names('calendar.months', monthIndex),
                    time,
                }),
            );
        },
        longDate: (value) => {
            const { day, monthIndex, weekdayIndex, year } = parts(value);

            return `${names('calendar.weekdays', weekdayIndex)} ${day} ${names('calendar.months', monthIndex)} ${year}`;
        },
        dayTile: (value) => {
            const { day, monthIndex } = parts(value);

            return { day, month: names('calendar.months', monthIndex) };
        },
        fileSize: (bytes) => {
            const exponent = Math.min(sizeUnits.length - 1, Math.floor(Math.log2(Math.max(1, bytes)) / 10));

            return `${number(bytes / 1024 ** exponent, 1)} ${sizeUnits[exponent] ?? 'B'}`;
        },
    };
}
