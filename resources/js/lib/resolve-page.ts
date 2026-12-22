import type { ComponentType } from 'react';

interface PageModule {
    default: ComponentType;
}

const pages = import.meta.glob<PageModule>([
    '../pages/**/*.tsx',
    '../../../Modules/*/resources/js/pages/**/*.tsx',
]);

/** "Welcome" is a shared page, "Courses::Index" is the page Index of the Courses module. */
export async function resolvePage(name: string): Promise<ComponentType> {
    const [module, page] = name.split('::');
    const path =
        page === undefined
            ? `../pages/${name}.tsx`
            : `../../../Modules/${module}/resources/js/pages/${page}.tsx`;
    const load = pages[path];

    if (load === undefined) {
        throw new Error(`Page not found: ${name}`);
    }

    return (await load()).default;
}
