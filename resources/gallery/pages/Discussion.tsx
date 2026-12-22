import type { ReactNode } from 'react';

import { DiscussionPost } from '@/ui';

import { useSample } from '../text';

export function Discussion(): ReactNode {
    const s = useSample();

    return (
        <div>
            <DiscussionPost author={{ name: s('avin'), initials: 'A', teacher: false }} time={s('twoHours')} onReply={() => undefined}>
                <p>{s('postText')}</p>
            </DiscussionPost>
            <DiscussionPost author={{ name: s('rezan'), initials: 'R', teacher: true }} time={s('twoHours')} reply>
                <p>{s('replyText')}</p>
            </DiscussionPost>
        </div>
    );
}
