import { useId, type ReactNode } from 'react';

import { useT } from '@/i18n';
import { cx } from '@/lib/cx';

import { Avatar } from './Avatar';
import { Badge } from './Badge';
import { Button } from './Button';
import { Row } from './Layout';

import './people.css';

interface DiscussionPostProps {
    readonly author: { readonly name: string; readonly initials: string; readonly teacher: boolean };
    /** Relative for a week ("2 hours ago"), then a date. */
    readonly time: string;
    /** Replies indent one level only. */
    readonly reply?: boolean;
    /** Lets a link lead to this post. */
    readonly id?: string;
    /** Such as "New". */
    readonly badge?: ReactNode;
    /** What this person may do to the post. */
    readonly menu?: ReactNode;
    /** The post it answers, when that isn't the first one. */
    readonly quote?: { readonly title: string; readonly text: string };
    readonly children: ReactNode;
    readonly onReply?: () => void;
}

export function DiscussionPost({ author, time, reply = false, id, badge, menu, quote, children, onReply }: DiscussionPostProps): ReactNode {
    const t = useT();
    const authorId = useId();

    return (
        <article id={id} className={cx('k-post', reply && 'k-post--reply')} aria-labelledby={authorId}>
            <Avatar name={author.name} initials={author.initials} teacher={author.teacher} />
            <div className="k-post__main">
                <div className="k-post__head">
                    <h3 className="k-post__author" id={authorId}>
                        {author.name}
                    </h3>
                    {author.teacher ? <Badge tone="info">{t('ui.teacher')}</Badge> : null}
                    <span className="k-post__time">{time}</span>
                    {badge}
                    {menu === undefined || menu === null ? null : <div className="k-post__menu">{menu}</div>}
                </div>
                {quote === undefined ? null : (
                    <blockquote className="k-post__quote">
                        <p className="k-post__time">{quote.title}</p>
                        <p dir="auto">{quote.text}</p>
                    </blockquote>
                )}
                <div className="k-post__body" dir="auto">
                    {children}
                </div>
                {onReply === undefined ? null : (
                    <Row>
                        <Button variant="ghost" size="sm" icon="message" aria-label={t('ui.reply_to', { name: author.name })} onClick={onReply}>
                            {t('ui.reply')}
                        </Button>
                    </Row>
                )}
            </div>
        </article>
    );
}
