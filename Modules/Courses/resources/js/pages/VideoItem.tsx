import { useState, type ReactNode } from 'react';

import { Icon } from '@/ui';

import { ItemPage } from '../components/ItemPage';
import type { ItemPageProps } from '../components/types';
import { useCourseT } from '../components/words';

type VideoItemProps = ItemPageProps & {
    readonly videoId: string;
    readonly startSeconds: number;
};

/** Nothing comes from YouTube until play is pressed. That saves data, and YouTube learns nothing before it. */
export default function VideoItem({ videoId, startSeconds, ...props }: VideoItemProps): ReactNode {
    const t = useCourseT();
    const [playing, setPlaying] = useState(false);
    const { title } = props.item;

    return (
        <ItemPage {...props}>
            {playing ? (
                <iframe
                    className="k-video"
                    title={title}
                    src={`https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&rel=0&start=${startSeconds}`}
                    allow="autoplay; encrypted-media; fullscreen; picture-in-picture"
                    allowFullScreen
                    // YouTube refuses to play when it can't see which site asks.
                    referrerPolicy="strict-origin-when-cross-origin"
                    // The player needs its own scripts and storage. They stay on YouTube's origin, away from ours.
                    // oxlint-disable-next-line react/iframe-missing-sandbox
                    sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"
                />
            ) : (
                <button
                    type="button"
                    className="k-video"
                    onClick={() => {
                        setPlaying(true);
                    }}
                >
                    <Icon name="video" />
                    {t('courses.item.play')}
                    <span className="k-video__note">{t('courses.item.play_note')}</span>
                </button>
            )}
            <p>
                <a href={`https://www.youtube.com/watch?v=${videoId}&t=${startSeconds}`} target="_blank" rel="noopener">
                    {t('courses.item.watch')}
                </a>
            </p>
        </ItemPage>
    );
}
