import type { ReactNode } from 'react';

import { isLocale, localeInfo, locales, useLocale, useT } from '@/i18n';
import { useAppearance } from '@/shell';

import { useSample } from './text';

import './gallery.css';

interface PickProps {
    readonly label: string;
    readonly value: string;
    readonly options: readonly (readonly [value: string, label: string])[];
    readonly onChange: (value: string) => void;
}

function Pick({ label, value, options, onChange }: PickProps): ReactNode {
    return (
        <label className="g-pick">
            <span>{label}</span>
            <select
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
            >
                {options.map(([key, text]) => (
                    <option key={key} value={key}>
                        {text}
                    </option>
                ))}
            </select>
        </label>
    );
}

/** The bar above the preview. Not part of the product. */
export function Controls(): ReactNode {
    const t = useT();
    const s = useSample();
    const { locale } = useLocale();
    const { style, theme, change, changeLocale } = useAppearance();
    const dark = theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);

    return (
        <section className="g-bar" aria-label={s('preview')}>
            <Pick
                label={s('style')}
                value={style}
                options={[
                    ['classic', s('classic')],
                    ['modern', s('modern')],
                ]}
                onChange={(value) => {
                    change({ style: value === 'modern' ? 'modern' : 'classic' });
                }}
            />
            <Pick
                label={s('theme')}
                value={dark ? 'dark' : 'light'}
                options={[
                    ['light', s('paper')],
                    ['dark', s('night')],
                ]}
                onChange={(value) => {
                    change({ theme: value === 'dark' ? 'dark' : 'light' });
                }}
            />
            <Pick
                label={t('app.language')}
                value={locale}
                options={locales.map((value) => [value, localeInfo[value].name] as const)}
                onChange={(value) => {
                    if (isLocale(value)) {
                        changeLocale(value);
                    }
                }}
            />
        </section>
    );
}
