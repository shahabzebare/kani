import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Badge, Button, Card, Columns, EmptyState, ProgressBar, Stack } from '@/ui';

import { Flags, markText } from './flags';
import { Fraction } from './Fraction';
import type { Report, ReportItem, ReportSection } from './types';
import { usePercent } from './usePercent';
import { useGradesT } from './words';

import './gradebook.css';

interface ReportViewProps {
    readonly report: Report;
    /** For teachers: opens one mark. Leave it out for the student. */
    readonly onOpen?: ((item: ReportItem) => void) | undefined;
}

/** All marks of one student in one course. The student and the teacher see the same page. */
export function ReportView({ report, onOpen }: ReportViewProps): ReactNode {
    const t = useGradesT();
    const isStudent = onOpen === undefined;
    const sections = report.sections.filter(({ items, title }) => items.length > 0 || title !== null);

    if (report.sections.every(({ items }) => items.length === 0)) {
        return <EmptyState title={t('grades.none')}>{t('grades.none_text')}</EmptyState>;
    }

    return (
        <div className="k-report-page">
            <Columns side={<TotalCard report={report} />}>
                <Stack>
                    {isStudent && report.official === null ? <Alert title={t('grades.can_change')}>{t('grades.can_change_text')}</Alert> : null}
                    {sections.map((section) => (
                        <SectionCard key={section.id} section={section} decimals={report.displayDecimals} onOpen={onOpen} />
                    ))}
                </Stack>
            </Columns>
        </div>
    );
}

function TotalCard({ report }: { readonly report: Report }): ReactNode {
    const t = useGradesT();
    const percent = usePercent(report.displayDecimals);
    const isFinal = report.official !== null;
    const shown = isFinal ? report.official : report.running;

    return (
        <Card title={t(isFinal ? 'grades.course_total' : 'grades.total_so_far')}>
            <Stack gap={3}>
                <bdi dir="ltr" className="k-total">
                    {percent(shown)}
                </bdi>
                {shown === null ? null : <ProgressBar label={t('grades.course_total')} value={Number(shown) / 100} size="lg" />}
                {report.letter === null ? null : (
                    <p>
                        <strong>{report.letter}</strong> {report.isPass === null ? null : <Badge tone={report.isPass ? 'success' : 'danger'}>{t(report.isPass ? 'grades.passed' : 'grades.failed')}</Badge>}
                    </p>
                )}
                <p className="k-note">{t('grades.counted', { count: report.counted, total: report.total })}</p>
                {isFinal || report.final === null || report.counted === report.total ? null : <p className="k-note">{t('grades.if_zero', { percent: percent(report.final) })}</p>}
                {report.isUpdating ? <p className="k-note">{t('grades.updating')}</p> : null}
            </Stack>
        </Card>
    );
}

type SectionCardProps = Pick<ReportViewProps, 'onOpen'> & {
    readonly section: ReportSection;
    readonly decimals: number;
};

function SectionCard({ section, decimals, onOpen }: SectionCardProps): ReactNode {
    const t = useGradesT();
    const percent = usePercent(decimals);
    const { title, share } = section;

    return (
        <Card
            flush
            title={title === null ? t('grades.no_category') : share === null ? title : `${title} · ${t('grades.of_course', { percent: percent(share) })}`}
            action={section.percent === null ? null : <strong>{percent(section.percent)}</strong>}
        >
            {section.items.length === 0 ? null : (
                <ul className="k-links k-report">
                    {section.items.map((item) => (
                        <ReportLine key={item.id} item={item} onOpen={onOpen} />
                    ))}
                </ul>
            )}
        </Card>
    );
}

function ReportLine({ item, onOpen }: { readonly item: ReportItem } & Pick<ReportViewProps, 'onOpen'>): ReactNode {
    const t = useGradesT();
    const { date } = useFormat();
    const isWaiting = item.points === null && item.flags.length === 0;

    return (
        <li className="k-report__item">
            <div className="k-report__name">
                <strong>{item.title}</strong>
                <span className="k-note">
                    {[
                        item.releasedAt === null || !item.isShown ? null : t('grades.released_at', { date: date(item.releasedAt) }),
                        item.isExtraCredit ? t('grades.field.extra') : null,
                        item.countsTowardsTotal ? null : t('grades.does_not_count'),
                        item.contribution === null ? null : t('grades.adds', { points: item.contribution }),
                        onOpen === undefined || item.isShown ? null : t('grades.not_released'),
                    ]
                        .filter((text) => text !== null)
                        .join(' · ')}
                </span>
                {item.reason === null ? null : <span className="k-note">{t('grades.reason_is', { reason: item.reason })}</span>}
                {item.feedback === null ? null : (
                    <p className="k-feedback" dir="auto">
                        {item.feedback}
                    </p>
                )}
            </div>
            <span className="k-report__mark">
                <Flags flags={item.flags} />
                {isWaiting && onOpen === undefined ? <span className="k-note">{t('grades.no_mark_yet')}</span> : <Fraction points={markText(item)} max={item.maxPoints} />}
                {onOpen === undefined ? null : (
                    <Button
                        size="sm"
                        variant="ghost"
                        icon="edit"
                        aria-label={t('grades.mark_details', { name: item.title })}
                        onClick={() => {
                            onOpen(item);
                        }}
                    />
                )}
            </span>
        </li>
    );
}
