import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { ActivityText, Button, Card, ConfirmDialog, CourseFrame, EmptyState, Icon, isIconName, Row, type CourseHeader } from '@/ui';

import { useCourseT } from '../components/words';

import '../components/item.css';

/** BinEntryData on the server. */
interface BinEntry {
    readonly id: number;
    readonly isSection: boolean;
    readonly title: string | null;
    readonly icon: string;
    /** How many items come back with a section. */
    readonly itemCount: number;
    readonly deletedAt: string;
    readonly goneAt: string;
}

interface RecycleBinProps {
    readonly course: CourseHeader;
    readonly entries: readonly BinEntry[];
    readonly days: number;
}

export default function RecycleBin({ course, entries, days }: RecycleBinProps): ReactNode {
    const t = useCourseT();
    const { date } = useFormat();
    const [leaving, setLeaving] = useState<BinEntry | null>(null);
    const title = (entry: BinEntry): string => entry.title ?? t('courses.move_section');
    const path = ({ isSection, id }: BinEntry): string => `/${isSection ? 'sections' : 'content'}/${id}`;

    return (
        <CourseFrame course={course} title={t('courses.bin.title')}>
            {entries.length === 0 ? null : <p>{t.plural('courses.bin.text', days)}</p>}
            {entries.length === 0 ? (
                <EmptyState title={t('courses.bin.empty')}>{t.plural('courses.bin.text', days)}</EmptyState>
            ) : (
                <Card title={t('courses.bin.title')} flush>
                    {entries.map((entry) => (
                        <div key={path(entry)} className="k-bin-row">
                            <Icon name={isIconName(entry.icon) ? entry.icon : 'file'} />
                            <ActivityText
                                title={entry.isSection && entry.itemCount > 0 ? `${title(entry)} · ${t.plural('courses.items', entry.itemCount)}` : title(entry)}
                                meta={t('courses.bin.gone', { date: date(entry.deletedAt), gone: date(entry.goneAt) })}
                            />
                            <Row gap={2}>
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        router.post(`${path(entry)}/restore`, {}, { preserveScroll: true });
                                    }}
                                >
                                    {t('courses.bin.restore')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => {
                                        setLeaving(entry);
                                    }}
                                >
                                    {t('courses.bin.forever')}
                                </Button>
                            </Row>
                        </div>
                    ))}
                </Card>
            )}
            {leaving === null ? null : (
                <ConfirmDialog
                    open
                    destructive
                    onClose={() => {
                        setLeaving(null);
                    }}
                    title={t('courses.bin.forever_title', { name: title(leaving) })}
                    description={t('courses.bin.forever_text')}
                    confirmLabel={t('courses.bin.forever')}
                    onConfirm={() => {
                        router.delete(`${path(leaving)}/forever`, { preserveScroll: true });
                        setLeaving(null);
                    }}
                />
            )}
        </CourseFrame>
    );
}
