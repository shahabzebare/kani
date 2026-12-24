import type { ReactNode } from 'react';

import { Badge } from '@/ui';

import { useCommunicationT } from './words';

/** How many posts this person hasn't read. Nothing when there are none. */
export function NewPosts({ count }: { readonly count: number }): ReactNode {
    const t = useCommunicationT();

    return count === 0 ? null : <Badge tone="accent">{t.plural('discussions.new_posts', count)}</Badge>;
}
