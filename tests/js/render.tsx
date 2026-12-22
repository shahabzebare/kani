import { render, type RenderResult } from '@testing-library/react';
import type { ReactNode } from 'react';

import { loadMessages, type Locale, type Messages } from '@/i18n';
import type { SharedProps } from '@/shell';
import { Providers } from '@/shell/Providers';

import { setPage } from '../../resources/gallery/inertia';
import { sharedProps } from '../../resources/gallery/samples';

const files = import.meta.glob<Messages>('../../lang/*.json', { import: 'default' });

interface Options {
    readonly locale?: Locale;
    readonly url?: string;
    readonly props?: Partial<SharedProps>;
}

/** Renders inside the real providers, with the real messages of one language. */
export async function renderPage(page: ReactNode, { locale = 'en', url = '/dashboard', props = {} }: Options = {}): Promise<RenderResult> {
    const loader = files[`../../lang/${locale}.json`];

    if (loader !== undefined) {
        await loadMessages(locale, 'shared', loader);
    }

    setPage({ props: { ...sharedProps(locale, { style: 'classic', theme: 'light' }), ...props }, url });

    return render(<Providers>{page}</Providers>);
}
