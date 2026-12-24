import { describe, expect, it, vi } from 'vitest';

import { joinFacts } from '@/i18n';
import { createFormat } from '@/i18n/format';
import { locales, type Locale } from '@/i18n/locales';
import { loadMessages, messagesFor, type Messages } from '@/i18n/messages';
import { createTranslate, pluralIndex } from '@/i18n/translate';

const files = import.meta.glob<Messages>('../../lang/*.json', { import: 'default', eager: true });
const messagesIn = (locale: Locale): Messages => files[`../../lang/${locale}.json`] ?? {};
const formatIn = (locale: Locale): ReturnType<typeof createFormat> => createFormat(createTranslate(locale, messagesIn(locale)), 'Asia/Baghdad');

describe('translate', () => {
    it('fills placeholders and leaves unknown ones visible', () => {
        const t = createTranslate('en', { hello: 'Hello :name, :missing' });

        expect(t('hello', { name: 'Avin' })).toBe('Hello Avin, :missing');
        expect(t('unknown.key')).toBe('unknown.key');
    });

    it('keeps Latin text from reordering right-to-left sentences', () => {
        expect(createTranslate('ar', { file: 'ملف :name' })('file', { name: 'a.pdf' })).toBe('ملف \u2068a.pdf\u2069');
    });

    it.each([
        [0, 0],
        [1, 1],
        [2, 2],
        [3, 3],
        [10, 3],
        [11, 4],
        [99, 4],
        [100, 5],
        [102, 5],
        [103, 3],
        [1.5, 5],
    ])('picks the Arabic plural for %d', (count, form) => {
        expect(pluralIndex('ar', count)).toBe(form);
    });

    it('uses the same plural position as the browser for every language', () => {
        const names = ['zero', 'one', 'two', 'few', 'many', 'other'];
        const arabic = new Intl.PluralRules('ar');

        for (let count = 0; count < 250; count++) {
            expect(names[pluralIndex('ar', count)]).toBe(arabic.select(count));
            expect(pluralIndex('ckb', count)).toBe(count === 1 ? 0 : 1);
        }
    });
});

describe('message files', () => {
    const english = messagesIn('en');

    it.each(locales)('%s has the right number of plural forms, months and weekdays', (locale) => {
        const messages = messagesIn(locale);

        for (const [key, text] of Object.entries(english)) {
            const forms = (messages[key] ?? '').split('|').length;
            const plural = text.includes('|') && !key.startsWith('calendar.');

            expect(forms, key).toBe(plural && locale === 'ar' ? 6 : text.split('|').length);
        }
    });
});

describe('format', () => {
    it.each(locales)('writes Western digits in %s', (locale) => {
        const format = formatIn(locale);
        const written = [format.deadline('2026-12-22T20:59:00Z'), format.longDate('2026-12-20T09:00:00Z'), format.number(1234.5), format.fileSize(3_500_000)];

        for (const text of written) {
            expect(text).not.toMatch(/[٠-٩۰-۹]|undefined|calendar\./);
        }
    });

    it('uses the university time zone, not the device clock', () => {
        const { date, deadline, time } = formatIn('en');

        expect(deadline('2026-12-22T20:59:00Z')).toBe('Tue 22 Dec, 23:59');
        expect(time('2026-12-22T21:30:00Z')).toBe('00:30');
        expect(date('2026-12-31T21:30:00Z')).toMatch(/1 Jan 2027$/);
    });

    it('formats sizes and shares', () => {
        const { fileSize, percent } = formatIn('en');

        expect(fileSize(0)).toBe('0 B');
        expect(fileSize(3.4 * 1024 ** 2)).toBe('3.4 MB');
        expect(percent(0.645)).toMatch(/^6[45]%$/);
    });
});

describe('right-to-left sentences', () => {
    it('gives a date inside a sentence the direction of the language, and lets a name keep its own', () => {
        const t = createTranslate('kmr-Arab', { since: 'ژ :time', by: 'ژ لایێ :name' });

        expect(t('since', { time: formatIn('kmr-Arab').deadline('2026-12-22T20:59:00Z') })).toMatch(/^ژ \u2067.+\u2069$/u);
        expect(t('by', { name: 'Avin' })).toBe('ژ لایێ \u2068Avin\u2069');
    });
});

describe('left-to-right sentences', () => {
    it('keep the parts of a Kurdish name together', () => {
        const t = createTranslate('en', { graded: ':title: :points points' });

        expect(t('graded', { title: 'ئەرکێ 1', points: 20 })).toBe('\u2068ئەرکێ 1\u2069: 20 points');
        expect(t('graded', { title: 'Essay 1', points: 20 })).toBe('Essay 1: 20 points');
    });
});

describe('facts on one line', () => {
    it('leaves out what is missing', () => {
        expect(joinFacts(['PDF', null, '', undefined, '3.9 MB'])).toBe('PDF · 3.9 MB');
    });

    it('keeps each fact in its own direction', () => {
        expect(joinFacts(['ئەرکێ 1: SQL', 'Fall 2026'])).toBe('\u2068ئەرکێ 1: SQL\u2069 · \u2068Fall 2026\u2069');
    });
});

describe('time zone label', () => {
    it('names the zone only when it is not the one of the university', () => {
        const at = '2026-12-22T20:59:00Z';

        expect(createFormat(createTranslate('en', messagesIn('en')), 'Europe/Berlin', 'Berlin').deadline(at)).toBe('Tue 22 Dec, 21:59 (Berlin)');
        expect(formatIn('en').deadline(at)).not.toContain('(');
    });
});

describe('loadMessages', () => {
    it('downloads a file once, and tries again after a failure', async () => {
        const loader = vi.fn<() => Promise<Messages>>().mockRejectedValueOnce(new Error('offline')).mockResolvedValue({ 'test.word': 'word' });

        await expect(loadMessages('en', 'Test', loader)).rejects.toThrow('offline');
        await Promise.all([loadMessages('en', 'Test', loader), loadMessages('en', 'Test', loader)]);

        expect(loader).toHaveBeenCalledTimes(2);
        expect(messagesFor('en')['test.word']).toBe('word');
    });
});
