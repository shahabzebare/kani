/*
 * Answers the requests that pages send themselves, so that they work in the gallery. Everything else goes on as before.
 */
import { localeInfo, locales, type Locale } from '@/i18n';
import { matchesSearch } from '@/lib/search';

import type { PrintedSheet } from '../../Modules/Users/resources/js/components/printSheet';
import { pickedQuestions } from './pages/Quizzes';
import { sample } from './text';

/** What the server answers when slips are made. The codes are invented. */
function sampleSlips(locale: Locale): PrintedSheet {
    const names = (['avin', 'zana', 'lana'] as const).map((key) => sample(locale, key));

    return {
        slips: Array.from({ length: 24 }, (_, index) => ({
            name: names[index % names.length] ?? '',
            username: `s2026${1001 + index}`,
            code: `4827 1${100 + index} 5563 9${201 + index}`,
        })),
        skipped: 1,
        expiresAt: '2027-01-08T10:00:00+03:00',
        prints: 1,
    };
}

function pageLocale(): Locale {
    const { lang } = document.documentElement;

    return locales.find((locale) => localeInfo[locale].lang === lang) ?? 'en';
}

/** What a member of staff finds. */
function searchResults(locale: Locale, search: string): unknown {
    const people = (['avin', 'zana', 'lana'] as const).map((key, index) => ({
        key: `person-${index}`,
        label: sample(locale, key),
        icon: 'users',
        href: '/user',
        detail: sample(locale, 'computing'),
        hint: `2026${1001 + index}`,
    }));
    const courses = [{ key: 'course-1', label: sample(locale, 'databases'), icon: 'courses', href: '/course', detail: sample(locale, 'term'), hint: 'CS-301' }];
    const matching = <Item extends { readonly label: string; readonly hint: string }>(items: readonly Item[]): readonly Item[] =>
        items.filter(({ label, hint }) => matchesSearch(`${label} ${hint}`, search));

    return [
        { key: 'courses', label: sample(locale, 'courses'), items: matching(courses) },
        { key: 'people', label: sample(locale, 'participants'), items: matching(people) },
    ];
}

/** As in the sample of the exam page. */
const deadline = Date.now() + 18 * 60_000;

function isSave(value: unknown): value is { readonly seq: number; readonly page: number } {
    return typeof value === 'object' && value !== null && 'seq' in value && 'page' in value;
}

function reply(url: string, body: string): unknown {
    if (/^\/exam\/attempts\/\d+\/save$/.test(url)) {
        const request: unknown = JSON.parse(body);

        return isSave(request) ? { status: 'ok', seq: request.seq, now: Date.now(), deadline, page: request.page, refused: [], questions: [] } : null;
    }

    if (/^\/exam\/attempts\/\d+\/submit$/.test(url)) {
        return { code: 'Q-7-4F2A' };
    }

    if (/^\/admin\/activations\/sheets\/\d+\/print$/.test(url)) {
        return sampleSlips(pageLocale());
    }

    if (url.includes('/extensions/students?')) {
        return (['avin', 'zana', 'lana'] as const).map((key, index) => ({ id: index + 1, name: sample('en', key), initials: sample('en', key).slice(0, 1), detail: `2026100${index + 1}` }));
    }

    if (url.endsWith('/try')) {
        return { result: 'correct', fraction: 1, feedback: [] };
    }

    if (url.startsWith('/search?')) {
        return searchResults(pageLocale(), new URLSearchParams(url.split('?')[1]).get('search') ?? '');
    }

    return url.includes('/questions/pick') ? pickedQuestions('en') : null;
}

export function answerRequests(): void {
    const send = globalThis.fetch.bind(globalThis);

    globalThis.fetch = async (input, options) => {
        const found = typeof input === 'string' ? reply(input, typeof options?.body === 'string' ? options.body : '{}') : null;

        return found === null ? send(input, options) : Response.json(found);
    };
}
