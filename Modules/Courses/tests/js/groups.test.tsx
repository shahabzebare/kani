import { fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { router } from '../../../../resources/gallery/inertia';
import { coursePage, CourseGroups, CourseMembers, GroupMembers } from '../../../../resources/gallery/pages/Courses';
import { renderPage } from '../../../../tests/js/render';
import { findNumbers } from '../../resources/js/components/findNumbers';
import Groups from '../../resources/js/pages/Groups';
import Members from '../../resources/js/pages/Members';

/** The open dialog, or the page. */
function front(): Pick<typeof screen, 'getByRole' | 'getAllByRole' | 'getByLabelText' | 'getByText'> {
    return within(screen.queryByRole('dialog') ?? document.body);
}

const press = (name: string | RegExp): void => {
    fireEvent.click(front().getByRole('button', { name }));
};
const choose = (name: string): void => {
    fireEvent.click(screen.getByRole('menuitem', { name }));
};
const type = (label: string, value: string): void => {
    fireEvent.change(front().getByLabelText(label), { target: { value } });
};
const names = (): readonly (string | null)[] => screen.getAllByRole('rowheader').map(({ textContent }) => textContent);

afterEach(() => {
    vi.restoreAllMocks();
});

describe('the groups of a course', () => {
    it('makes, renames and deletes a group', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<CourseGroups />);
        expect(names()).toEqual(['Lab 1', 'Lab 2']);

        press('New group');
        type('Name of the group', 'Lab 3');
        press('Save');
        expect(post).toHaveBeenLastCalledWith('/courses/1/groups', { name: 'Lab 3' }, undefined);
        press('Cancel');

        press(/^Actions for .*Lab 1/);
        choose('Rename');
        type('Name of the group', 'Section A');
        press('Save');
        expect(post).toHaveBeenLastCalledWith('/groups/1', { name: 'Section A' }, expect.anything());
        press('Cancel');

        press(/^Actions for .*Lab 2/);
        choose('Delete');
        press('Delete');
        expect(remove).toHaveBeenCalledWith('/groups/2', expect.anything());
    });

    it('leads to the people of a group, and to those without one', async () => {
        await renderPage(<CourseGroups />);

        expect(screen.getByRole('link', { name: 'Lab 1' }).getAttribute('href')).toContain('courses/1/members?group=1');
        expect(screen.getByText('Students without a group: 3')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Show them' }).getAttribute('href')).toContain('members?group=0');
    });

    it.each([
        [true, /^Put people into groups/, 1],
        [false, 'The teachers of this course have not made any groups.', 0],
    ])('explains a course without groups (may make them: %s)', async (canManage, text, buttons) => {
        await renderPage(<Groups course={coursePage('en').course} groups={[]} withoutGroup={0} canManage={canManage} />);

        expect(screen.getByText(text)).toBeDefined();
        expect(screen.queryAllByRole('button', { name: 'New group' })).toHaveLength(buttons);
    });
});

describe('the participants of one group', () => {
    it('keeps the group in the address with the other filters', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<GroupMembers />);

        press(/^Student/);
        type('Group', '0');
        type('Group', '');

        expect(visit.mock.calls.map(([url]) => url)).toEqual(['/courses/1/members?role=student&group=1', '/courses/1/members?group=0', '/courses/1/members']);
    });

    it('marks the own group and offers everyone', async () => {
        await renderPage(<CourseMembers />);
        const options = within(screen.getByLabelText('Group')).getAllByRole('option');

        expect(options.map(({ textContent }) => textContent?.replaceAll(/[\u2066-\u2069]/g, ''))).toEqual(['Everyone', 'Lab 1 (your group)', 'Lab 2', 'Without a group']);
        expect(screen.queryByRole('button', { name: 'Add to group' })).toBeNull();
    });

    it('adds the people who are ticked', async () => {
        const reload = vi.spyOn(router, 'reload').mockReturnValue(undefined);
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<GroupMembers />);

        press('Add to group');
        expect(reload).toHaveBeenCalledWith({ only: ['candidates'] });
        expect(front().getByRole<HTMLButtonElement>('button', { name: 'Add to group' }).disabled).toBe(true);

        type('Name or student number', '20261002');
        expect(front().getAllByRole('checkbox')).toHaveLength(3);
        fireEvent.click(front().getByLabelText(/^Lana/));
        type('Name or student number', '');
        fireEvent.click(front().getByLabelText('Only people without a group'));
        fireEvent.click(front().getByLabelText('Select all (2)'));
        press('Add 3');
        expect(post).toHaveBeenCalledWith('/groups/1/members', { memberIds: [2, 5, 4] }, expect.anything());

        fireEvent.click(front().getByLabelText('Select all (2)'));
        expect(front().getByRole('button', { name: 'Add 1' })).toBeDefined();
        type('Name or student number', 'nobody');
        expect(front().getByRole('status').textContent).toContain('Nobody to show');
    });

    it('selects people from a pasted list and says who is missing', async () => {
        await renderPage(<GroupMembers />);

        press('Add to group');
        type('Student numbers or usernames', '20261002\n٢٠٢٦١٠٠٤\n20269999');
        press('Select these people');

        expect(front().getByRole('button', { name: 'Add 2' })).toBeDefined();
        expect(front().getByText(/^Not in this course, or in the group already/).textContent).toContain('20269999');
    });

    it('waits for the people and shows a long list in part', async () => {
        const { unmount } = await renderPage(<Page />);
        press('Add to group');
        expect(front().getByRole('status').getAttribute('aria-busy')).toBe('true');
        unmount();

        await renderPage(<Page candidates={Array.from({ length: 120 }, (_, id) => ({ id, name: `Student ${id}`, initials: 'S', role: 'student', username: `s${id}`, studentNumber: null, hasGroup: false }))} />);
        press('Add to group');
        expect(front().getAllByRole('checkbox')).toHaveLength(102);
        expect(front().getByText('The first 100 of 120 are shown. Search to find the others.')).toBeDefined();
    });

    it('moves somebody to another group and takes somebody out', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<GroupMembers />);

        press(/^Actions for .*Avin/);
        choose('Move to another group');
        press('Move');
        expect(post).toHaveBeenCalledWith('/groups/1/members/1', { groupId: 2 }, expect.anything());
        press('Cancel');

        press(/^Actions for .*Avin/);
        choose('Remove from group');
        expect(remove).toHaveBeenCalledWith('/groups/1/members/1', expect.anything());
    });

    it('says that a group is empty', async () => {
        await renderPage(<Page candidates={[]} isEmpty />);

        expect(screen.getByText('Nobody is in this group yet')).toBeDefined();
        expect(screen.getAllByRole('button', { name: 'Add to group' })).toHaveLength(1);
    });
});

function Page({ candidates, isEmpty = false }: Pick<Parameters<typeof Members>[0], 'candidates'> & { readonly isEmpty?: boolean }): ReturnType<typeof Members> {
    return (
        <Members
            course={coursePage('en').course}
            members={[]}
            pages={{ page: 1, perPage: 50, total: 0 }}
            filter={{ search: null, role: null }}
            counts={{ teacher: 0, assistant: 0, student: isEmpty ? 0 : 1, viewer: 0 }}
            groups={{ groups: [{ id: 1, name: 'Lab 1', isOwn: false }], selected: 1, offersNoGroup: true }}
            groupsUrl="/courses/1/groups"
            {...(candidates === undefined ? {} : { candidates })}
            showsIdentity
            roles={['student']}
            activationUrl={null}
        />
    );
}

it('finds people by number or username, and a number wins', () => {
    const people = [
        { id: 1, username: 'avin', studentNumber: '77' },
        { id: 2, username: '77', studentNumber: null },
        { id: 3, username: 'Zana', studentNumber: 'CS-3' },
    ];

    expect(findNumbers('77, zana؛ cs-3\n\nnobody 77', people)).toEqual({ ids: [1, 3, 3], missing: ['nobody'] });
});
