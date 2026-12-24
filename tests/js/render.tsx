import { render, type RenderResult } from '@testing-library/react';
import type { ReactNode } from 'react';

import { loadMessages, type Locale, type Messages } from '@/i18n';
import type { SharedProps } from '@/shell';
import { Providers } from '@/shell/Providers';

import { setPage } from '../../resources/gallery/inertia';
import { sharedProps } from '../../resources/gallery/samples';

const files = import.meta.glob<Messages>(['../../lang/*.json', '../../Modules/*/lang/*.json'], { import: 'default' });

interface Options {
    readonly locale?: Locale;
    readonly url?: string;
    readonly props?: Partial<SharedProps> & { readonly errors?: Readonly<Record<string, string>> };
    readonly flash?: { readonly temporaryPassword?: string; readonly whatsApp?: { readonly text: string; readonly url: string } };
}

/** Renders inside the real providers, with the real messages of one language. */
export async function renderPage(page: ReactNode, { locale = 'en', url = '/dashboard', props = {}, flash = {} }: Options = {}): Promise<RenderResult> {
    const wanted = Object.entries(files).filter(([path]) => path.endsWith(`/${locale}.json`));
    await Promise.all(wanted.map(([path, loader]) => loadMessages(locale, path, loader)));

    setPage({ props: { ...sharedProps(locale, { style: 'classic', theme: 'light' }), ...props }, url, flash });

    return render(<Providers>{page}</Providers>);
}
