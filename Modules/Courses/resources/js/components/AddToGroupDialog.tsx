import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { matchesSearch } from '@/lib/search';
import { Alert, Button, Checkbox, Dialog, Loading, Skeleton, Stack, TextArea, TextField } from '@/ui';

import { findNumbers } from './findNumbers';
import type { Role } from './types';
import { useCourseT } from './words';

import './item.css';

/** GroupCandidateData on the server. */
export interface Candidate {
    readonly id: number;
    readonly name: string;
    readonly initials: string;
    readonly role: Role;
    readonly username: string;
    readonly studentNumber: string | null;
    readonly hasGroup: boolean;
}

interface AddToGroupDialogProps {
    readonly group: { readonly id: number; readonly name: string };
    /** Undefined while they load. */
    readonly candidates: readonly Candidate[] | undefined;
    readonly onClose: () => void;
}

/** A longer list is slow on a phone, and nobody reads it. Searching finds the rest. */
const shownAtOnce = 100;

/** Everyone in the course who isn't in the group yet, to tick one by one, all at once, or from a pasted list. */
export function AddToGroupDialog({ group, candidates, onClose }: AddToGroupDialogProps): ReactNode {
    const t = useCourseT();
    const { number } = useFormat();
    const [chosen, setChosen] = useState<ReadonlySet<number>>(new Set());
    const [search, setSearch] = useState('');
    const [onlyWithout, setOnlyWithout] = useState(false);
    const [pasted, setPasted] = useState('');
    const [missing, setMissing] = useState<readonly string[]>([]);
    const form = useForm({});

    const found = (candidates ?? []).filter(
        ({ name, username, studentNumber, hasGroup }) => !(onlyWithout && hasGroup) && (search.trim() === '' || matchesSearch([name, username, studentNumber].join(' '), search.trim())),
    );
    const allChosen = found.length > 0 && found.every(({ id }) => chosen.has(id));

    const choose = (ids: readonly number[], isChosen: boolean): void => {
        setChosen((current) => {
            const changed = new Set(ids);

            return new Set([...[...current].filter((id) => !changed.has(id)), ...(isChosen ? ids : [])]);
        });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.groups.add_title', { name: group.name })}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        disabled={chosen.size === 0}
                        busyLabel={form.processing && t('ui.saving')}
                        onClick={() => {
                            form.transform(() => ({ memberIds: [...chosen] }));
                            form.post(`/groups/${group.id}/members`, { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        {chosen.size === 0 ? t('courses.groups.add') : t('courses.groups.add_count', { count: number(chosen.size) })}
                    </Button>
                </>
            }
        >
            {candidates === undefined ? (
                <Loading label={t('courses.groups.add')}>
                    <Stack gap={2}>
                        <Skeleton height={44} />
                        <Skeleton height={44} />
                        <Skeleton height={44} />
                    </Stack>
                </Loading>
            ) : (
                <Stack gap={4}>
                    <TextField
                        wide
                        type="search"
                        label={t('courses.groups.find')}
                        value={search}
                        onChange={(event) => {
                            setSearch(event.target.value);
                        }}
                    />
                    <Checkbox
                        label={t('courses.groups.only_without')}
                        checked={onlyWithout}
                        onChange={(event) => {
                            setOnlyWithout(event.target.checked);
                        }}
                    />
                    <details className="k-more">
                        <summary>{t('courses.groups.paste')}</summary>
                        <div className="k-more__body">
                            <TextArea
                                wide
                                dir="ltr"
                                label={t('courses.groups.paste_label')}
                                hint={t('courses.groups.paste_hint')}
                                value={pasted}
                                onChange={(event) => {
                                    setPasted(event.target.value);
                                }}
                            />
                            <Button
                                disabled={pasted.trim() === ''}
                                onClick={() => {
                                    const result = findNumbers(pasted, candidates);
                                    choose(result.ids, true);
                                    setMissing(result.missing);
                                    setPasted('');
                                }}
                            >
                                {t('courses.groups.paste_use')}
                            </Button>
                        </div>
                    </details>
                    {missing.length === 0 ? null : <Alert tone="warning" title={t('courses.groups.paste_missing', { numbers: missing.join(', ') })} />}
                    {found.length === 0 ? (
                        <p role="status">{t('courses.groups.nobody')}</p>
                    ) : (
                        <div>
                            <Checkbox
                                label={<strong>{t('courses.groups.select_all', { count: number(found.length) })}</strong>}
                                checked={allChosen}
                                onChange={(event) => {
                                    choose(
                                        found.map(({ id }) => id),
                                        event.target.checked,
                                    );
                                }}
                            />
                            {found.slice(0, shownAtOnce).map(({ id, name, role, username, studentNumber }) => (
                                <Checkbox
                                    key={id}
                                    label={<bdi>{name}</bdi>}
                                    hint={role === 'student' ? <bdi dir="ltr">{studentNumber ?? username}</bdi> : t(`courses.role.${role}`)}
                                    checked={chosen.has(id)}
                                    onChange={(event) => {
                                        choose([id], event.target.checked);
                                    }}
                                />
                            ))}
                            {found.length > shownAtOnce ? <p>{t('courses.groups.more', { shown: number(shownAtOnce), total: number(found.length) })}</p> : null}
                        </div>
                    )}
                </Stack>
            )}
        </Dialog>
    );
}
