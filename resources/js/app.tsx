import { createInertiaApp } from '@inertiajs/react';

import { resolvePage } from './lib/resolvePage';
import { registerWorker } from './lib/worker';
import { appLayout } from './shell';

import '../css/app.css';

if (import.meta.env.PROD) {
    registerWorker();
}

void createInertiaApp({
    title: (title) => (title === '' ? 'Kani' : `${title} · Kani`),
    resolve: (name, page) => resolvePage(name, page?.props.locale),
    layout: () => appLayout,
    strictMode: true,
    progress: { color: 'var(--primary)', delay: 250 },
});
