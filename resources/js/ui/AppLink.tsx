import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';

type InertiaLinkProps = ComponentProps<typeof Link>;

export type AppLinkProps = Omit<InertiaLinkProps, 'href' | 'size'> & { readonly href: string };

/** People on limited data plans only pay for pages they actually open. */
function savesData(): boolean {
    const connection = (navigator as Navigator & { connection?: { saveData?: boolean } }).connection;

    return connection?.saveData === true;
}

/**
 * The only link for moving around inside the app. It fetches the page on hover, or on
 * press, so most pages open at once. Pass prefetch={false} for pages that must be fresh
 * at the moment they open, such as a quiz attempt.
 */
export function AppLink({ prefetch, cacheFor = '30s', ...props }: AppLinkProps): ReactNode {
    return <Link prefetch={prefetch ?? (savesData() ? 'click' : 'hover')} cacheFor={cacheFor} {...props} />;
}
