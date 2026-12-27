import { useEffect, useState, type ReactNode } from 'react';

import { useT } from '@/i18n';

import { Avatar } from './Avatar';
import { IconButton } from './Button';
import { TextField } from './Field';
import { Stack } from './Layout';

import './people.css';

export interface Person {
    readonly id: number;
    readonly name: string;
    readonly initials: string;
    /** The student number or the username. */
    readonly detail: string;
    /** True for somebody who is in the course already and can't be chosen. */
    readonly isMember?: boolean;
}

interface PeoplePickerProps {
    readonly label: string;
    /** Answers `?search=` with a list of people. */
    readonly searchUrl: string;
    readonly chosen: readonly Person[];
    readonly onChange: (people: readonly Person[]) => void;
}

const typingPause = 250;

function isPerson(value: unknown): value is Person {
    return typeof value === 'object' && value !== null && 'id' in value && 'name' in value && 'initials' in value;
}

async function findPeople(url: string, search: string, signal: AbortSignal): Promise<readonly Person[]> {
    const response = await fetch(`${url}?${new URLSearchParams({ search }).toString()}`, { signal, headers: { Accept: 'application/json' } });
    const people: unknown = response.ok ? await response.json() : [];

    return Array.isArray(people) ? people.filter(isPerson) : [];
}

/** Type a name, press the person. Works for one person and for a whole class. */
export function PeoplePicker({ label, searchUrl, chosen, onChange }: PeoplePickerProps): ReactNode {
    const t = useT();
    const [text, setText] = useState('');
    const [result, setResult] = useState<{ readonly search: string; readonly people: readonly Person[] } | null>(null);
    const search = text.trim();

    useEffect(() => {
        if (search === '') {
            return undefined;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            findPeople(searchUrl, search, controller.signal).then(
                (people) => {
                    setResult({ search, people });
                },
                () => {
                    // Typing on cancels the search before it. A lost connection shows its own notice.
                },
            );
        }, typingPause);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [search, searchUrl]);

    const found = search === '' ? [] : (result?.people ?? []).filter(({ id }) => chosen.every((person) => person.id !== id));

    return (
        <Stack gap={2}>
            {chosen.map((person) => (
                <div key={person.id} className="k-picked">
                    <PersonText person={person} detail={person.detail} />
                    <IconButton
                        icon="close"
                        label={t('ui.people_remove', { name: person.name })}
                        onClick={() => {
                            onChange(chosen.filter(({ id }) => id !== person.id));
                        }}
                    />
                </div>
            ))}
            <TextField
                wide
                type="search"
                label={label}
                hint={t('ui.people_hint')}
                autoComplete="off"
                value={text}
                onKeyDown={(event) => {
                    // Enter would send the form around this field.
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    }
                }}
                onChange={(event) => {
                    setText(event.target.value);
                }}
            />
            <div role="status">{search !== '' && result?.search === search && result.people.length === 0 ? t('ui.people_none') : null}</div>
            {found.map((person) => (
                <button
                    key={person.id}
                    type="button"
                    className="k-picked"
                    disabled={person.isMember === true}
                    onClick={() => {
                        onChange([...chosen, person]);
                        setText('');
                    }}
                >
                    <PersonText person={person} detail={person.isMember === true ? t('ui.people_already') : person.detail} />
                </button>
            ))}
        </Stack>
    );
}

function PersonText({ person, detail }: { readonly person: Person; readonly detail: string }): ReactNode {
    return (
        <>
            <Avatar name={person.name} initials={person.initials} size="sm" />
            <span className="k-picked__name">
                {person.name}
                <span className="k-picked__detail">
                    <bdi>{detail}</bdi>
                </span>
            </span>
        </>
    );
}
