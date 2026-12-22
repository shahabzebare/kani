import { createInertiaApp } from '@inertiajs/react';

import { resolvePage } from './lib/resolvePage';
import { appLayout } from './shell';

import '../css/app.css';

void createInertiaApp({
    title: (title) => (title === '' ? 'Kani' : `${title} · Kani`),
    resolve: (name, page) => resolvePage(name, page?.props.locale),
    layout: () => appLayout,
    strictMode: true,
    progress: { color: 'var(--primary)', delay: 250 },
});
