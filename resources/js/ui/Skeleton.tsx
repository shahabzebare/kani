import type { ReactNode } from 'react';

import { Grid } from './Layout';

import './course.css';
import './feedback.css';

interface SkeletonProps {
    readonly width?: string;
    readonly height?: number;
}

export function Skeleton({ width = '100%', height = 16 }: SkeletonProps): ReactNode {
    return <span className="k-skeleton" style={{ inlineSize: width, blockSize: height }} />;
}

/** Wraps skeletons shaped like the coming content. Stays invisible for the first 300ms. */
export function Loading({ label, children }: { readonly label: string; readonly children: ReactNode }): ReactNode {
    return (
        <div className="k-loading" role="status" aria-busy="true" aria-label={label}>
            {children}
        </div>
    );
}

export function CourseCardSkeletons({ label, count = 4 }: { readonly label: string; readonly count?: number }): ReactNode {
    return (
        <Loading label={label}>
            <Grid>
                {Array.from({ length: count }, (_, index) => (
                    <div key={index} className="k-course">
                        <Skeleton height={72} />
                        <span className="k-course__body">
                            <Skeleton width="70%" height={20} />
                            <Skeleton width="50%" height={14} />
                            <Skeleton height={6} />
                        </span>
                    </div>
                ))}
            </Grid>
        </Loading>
    );
}
