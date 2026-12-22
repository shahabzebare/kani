import { StrictMode, useEffect, useState, type ComponentType, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';

import { loadMessages, type Locale, type Messages } from '@/i18n';
import type { SharedProps } from '@/shell';
import { AppShell } from '@/shell/AppShell';
import { FocusShell } from '@/shell/FocusShell';
import { Providers } from '@/shell/Providers';

import { Controls } from './Controls';
import { onSaved, setPage, usePage } from './inertia';
import { Components } from './pages/Components';
import { Course } from './pages/Course';
import { Dashboard } from './pages/Dashboard';
import { Grades } from './pages/Grades';
import { Quiz } from './pages/Quiz';
import { sharedProps } from './samples';

import '../css/app.css';

const files = import.meta.glob<Messages>('../../lang/*.json', { import: 'default' });

const pages: Readonly<Record<string, ComponentType>> = {
    dashboard: Dashboard,
    course: Course,
    quiz: Quiz,
    grades: Grades,
    components: Components,
};

interface Choice {
    readonly locale: Locale;
    readonly style: SharedProps['appearance']['style'];
    readonly theme: SharedProps['appearance']['theme'];
}

function startTheme(): Choice['theme'] {
    const { theme } = document.documentElement.dataset;

    return theme === 'dark' || theme === 'light' ? theme : 'system';
}

let choice: Choice = { locale: 'kmr-Arab', style: 'modern', theme: startTheme() };

async function show(next: Choice): Promise<void> {
    const loader = files[`../../lang/${next.locale}.json`];

    if (loader !== undefined) {
        await loadMessages(next.locale, 'shared', loader);
    }

    choice = next;
    setPage({ props: sharedProps(next.locale, next), url: `/${location.hash.slice(1)}` });
}

function Gallery(): ReactNode {
    const { props, url } = usePage();
    const [name, setName] = useState('dashboard');
    const asked = url.split('/')[1] ?? '';

    // Anchors such as the skip link also change the hash. Only page names change the page.
    if (asked !== name && asked in pages) {
        setName(asked);
    }

    useEffect(() => {
        const onHash = (): void => {
            void show(choice);
        };

        addEventListener('hashchange', onHash);

        return () => {
            removeEventListener('hashchange', onHash);
        };
    }, []);

    const Page = pages[name] ?? Dashboard;
    const Shell = name === 'quiz' ? FocusShell : AppShell;

    return (
        <Providers>
            <Controls />
            <Shell>
                <Page key={props.locale} />
            </Shell>
        </Providers>
    );
}

onSaved((saved) => {
    void show({ ...choice, ...saved });
});

const root = document.querySelector('#app');

if (root !== null) {
    void show(choice).then(() => {
        createRoot(root).render(
            <StrictMode>
                <Gallery />
            </StrictMode>,
        );
    });
}
