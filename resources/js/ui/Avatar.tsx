import type { ReactNode } from 'react';

import { cx } from '@/lib/cx';

import './people.css';

interface AvatarProps {
    readonly name: string;
    /** From the name as written in its own script. */
    readonly initials: string;
    /** Only a photo the person uploaded. */
    readonly photoUrl?: string | null;
    readonly size?: 'sm' | 'md' | 'lg';
    readonly teacher?: boolean;
}

export function Avatar({ name, initials, photoUrl = null, size = 'md', teacher = false }: AvatarProps): ReactNode {
    return (
        <span className={cx('k-avatar', size !== 'md' && `k-avatar--${size}`, teacher && 'k-avatar--accent')} role="img" aria-label={name}>
            {photoUrl === null ? initials : <img src={photoUrl} alt="" loading="lazy" decoding="async" />}
        </span>
    );
}

interface AvatarStackProps {
    /** The count in words: "42 participants". */
    readonly label: string;
    readonly people: readonly Pick<AvatarProps, 'name' | 'initials' | 'photoUrl'>[];
    readonly total: number;
}

export function AvatarStack({ label, people, total }: AvatarStackProps): ReactNode {
    const shown = people.slice(0, 3);
    const rest = total - shown.length;

    return (
        <span className="k-avatar-stack" role="img" aria-label={label}>
            {shown.map((person) => (
                <Avatar key={person.name} {...person} />
            ))}
            {rest > 0 ? (
                <bdi dir="ltr" className="k-avatar k-avatar--accent">
                    +{rest}
                </bdi>
            ) : null}
        </span>
    );
}
