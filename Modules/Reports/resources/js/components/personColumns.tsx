import type { ReactNode } from 'react';

import { AppLink, Code, type Column } from '@/ui';

import type { Person } from './types';
import type { ReportsWords } from './words';

interface PersonRow {
    readonly person: Person;
}

function PersonName({ name, url }: Person): ReactNode {
    const text = <bdi>{name}</bdi>;

    return url === null ? text : <AppLink href={url}>{text}</AppLink>;
}

/** The name, and the student number where the reader may see it. */
export function personColumns<Line extends PersonRow>(t: ReportsWords, rows: readonly Line[]): readonly [Column<Line>, ...Column<Line>[]] {
    const name: Column<Line> = { key: 'name', header: t('reports.student'), cell: ({ person }) => <PersonName {...person} /> };
    const id: Column<Line> = { key: 'id', header: t('reports.number'), kind: 'id', cell: ({ person }) => <Code>{person.studentNumber ?? ''}</Code> };

    return rows.some(({ person }) => person.studentNumber !== null) ? [name, id] : [name];
}
