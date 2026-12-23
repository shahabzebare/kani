import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Courses';
import { renderPage } from '../../../../tests/js/render';
import CoursePage from '../../resources/js/pages/Course';
import FileForm from '../../resources/js/pages/FileForm';

const { AddLink, Course, CourseEditing, CourseMembers, CourseBin, EditCourseSettings, EveryCourse, NewCourse, TermList, WatchVideo } = pages;
const { coursePage, ...allPages } = pages;

const press = (name: string | RegExp): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};
const choose = (name: string): void => {
    fireEvent.click(screen.getByRole('menuitem', { name }));
};
const type = (label: string, value: string): void => {
    fireEvent.change(screen.getByLabelText(label), { target: { value } });
};

function refuses(options: unknown): options is { readonly onError: (errors: Readonly<Record<string, string>>) => void } {
    return typeof options === 'object' && options !== null && 'onError' in options;
}

async function openEditing(): Promise<void> {
    await renderPage(<CourseEditing />);
    await screen.findByText('You are editing this course');
}

/** jsdom has no layout, so each row gets a place of its own. */
function layOut(rows: Readonly<Record<string, readonly [top: number, height: number]>>): void {
    vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function place(this: HTMLElement): DOMRect {
        const { item, section } = this.dataset;
        const [top, height] = rows[item === undefined ? `section-${section ?? ''}` : `item-${item}`] ?? [0, 0];

        return DOMRect.fromRect({ y: top, height });
    });
    HTMLElement.prototype.setPointerCapture = (): void => undefined;
}

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    sessionStorage.clear();
});

describe('every page', () => {
    const all = Object.entries(allPages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/courses\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('reading a course', () => {
    it('opens the current week and closes the others', async () => {
        const { container } = await renderPage(<Course />);
        const open = [...container.querySelectorAll('details')].map((section) => [section.querySelector('h2')?.textContent, section.open]);

        expect(open).toEqual([
            ['General', true],
            ['Functional dependencies', false],
            ['Normalization', true],
            ['Week 13', false],
        ]);
        expect(screen.getByText('This week')).toBeDefined();
        expect(screen.getByText('20 Dec to 26 Dec · 3 items')).toBeDefined();
    });

    it('opens a link to another site outside the app', async () => {
        await renderPage(<Course />);
        const link = screen.getByRole('link', { name: /PostgreSQL/ });

        expect(link.getAttribute('href')).toBe('https://www.postgresql.org/docs/');
        expect(link.getAttribute('target')).toBe('_blank');
    });

    it('offers a student nothing to edit', async () => {
        await renderPage(<CoursePage {...coursePage('en')} mode="view" canEdit={false} seesHidden={false} />);

        expect(screen.queryByRole('link', { name: 'Edit course' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'View as student' })).toBeNull();
        expect(screen.getByText('Not available')).toBeDefined();
    });

    it('says what to do when the course is empty', async () => {
        await renderPage(<CoursePage {...coursePage('en')} sections={[]} mode="view" />);

        expect(screen.getByRole('link', { name: 'Add content' }).getAttribute('href')).toContain('course?mode=edit');
    });

    it('shows the way back from the student view', async () => {
        await renderPage(<CoursePage {...coursePage('en')} mode="student" />);

        expect(screen.getByRole('link', { name: 'Back to my view' })).toBeDefined();
    });
});

describe('editing a course', () => {
    it('hides an item and marks a section', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await openEditing();

        press('Actions for Reading list');
        choose('Hide from students');
        press('Actions for Normalization');
        choose('Highlight as current');

        expect(put.mock.calls.map(([url, data]) => [url, data])).toEqual([
            ['/content/1/visible', { visible: false }],
            ['/sections/12/highlighted', { highlighted: true }],
        ]);
    });

    it('moves an item without dragging', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await openEditing();

        // Pressing the handle with the keyboard opens the same dialog as the menu.
        press('Move “Reading list”');
        const dialog = within(screen.getByRole('dialog'));
        fireEvent.change(dialog.getByLabelText('Section'), { target: { value: '12' } });
        fireEvent.change(dialog.getByLabelText('Place'), { target: { value: '1' } });
        fireEvent.click(dialog.getByRole('button', { name: 'Move' }));

        expect(put).toHaveBeenCalledWith('/content/1/position', { sectionId: 12, position: 1 }, expect.anything());
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('moves a section without dragging', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await openEditing();

        press('Actions for Week 13');
        choose('Move to…');
        fireEvent.change(screen.getByLabelText('Place'), { target: { value: '1' } });
        press('Move');

        expect(put).toHaveBeenCalledWith('/sections/13/position', { position: 1 }, expect.anything());
    });

    it('drags an item to another section', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await openEditing();
        layOut({ 'section-1': [100, 100], 'item-1': [140, 40], 'section-11': [200, 100], 'item-2': [240, 40], 'section-12': [300, 200], 'item-3': [340, 40], 'item-4': [380, 40], 'item-5': [420, 40], 'section-13': [500, 100], 'item-6': [540, 40] });
        const handle = screen.getByRole('button', { name: 'Move “Reading list”' });

        fireEvent.pointerDown(handle, { button: 0, clientY: 160 });
        fireEvent.pointerMove(handle, { clientY: 162 });
        expect(document.querySelector('.k-drop-line')).toBeNull();

        fireEvent.pointerMove(handle, { clientY: 390 });
        expect(document.querySelector('.k-drop-line')).not.toBeNull();
        fireEvent.pointerUp(handle);
        fireEvent.click(handle);

        expect(put).toHaveBeenCalledExactlyOnceWith('/content/1/position', { sectionId: 12, position: 1 }, expect.anything());
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('drags a section, but never above the general one', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await openEditing();
        layOut({ 'section-1': [100, 100], 'section-11': [200, 100], 'section-12': [300, 200], 'section-13': [500, 100] });
        const handle = screen.getByRole('button', { name: 'Move “Week 13”' });

        fireEvent.pointerDown(handle, { button: 0, clientY: 550 });
        fireEvent.pointerMove(handle, { clientY: 95 });
        fireEvent.pointerUp(handle);

        expect(put).toHaveBeenCalledExactlyOnceWith('/sections/13/position', { position: 1 }, expect.anything());
    });

    it('stops dragging with Escape', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await openEditing();
        layOut({ 'section-1': [100, 100], 'section-11': [200, 100], 'section-12': [300, 200], 'section-13': [500, 100] });
        const handle = screen.getByRole('button', { name: 'Move “Week 13”' });

        fireEvent.pointerDown(handle, { button: 0, clientY: 550 });
        fireEvent.pointerMove(handle, { clientY: 220 });
        fireEvent.keyDown(globalThis.window, { key: 'Escape' });
        fireEvent.pointerUp(handle);

        expect(put).not.toHaveBeenCalled();
    });

    it('asks before it deletes a section with something in it', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await openEditing();

        press('Actions for Normalization');
        choose('Delete');
        expect(remove).not.toHaveBeenCalled();

        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete' }));
        expect(remove).toHaveBeenCalledWith('/sections/12', expect.anything());
    });

    it('offers every type, and remembers the section for the way back', async () => {
        await openEditing();
        press('Add to Normalization');

        const link = within(screen.getByRole('dialog')).getByRole('link', { name: /^File/ });
        expect(link.getAttribute('href')).toContain('sections/12/add/file');
        fireEvent.click(link);
        expect(sessionStorage.getItem('kani.course.section')).toBe('12');
    });

    it('adds a section, copies an item and closes a section', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await openEditing();

        press('Add section');
        press('Actions for Reading list');
        choose('Duplicate');
        expect(post.mock.calls.map(([url]) => url)).toEqual(['/courses/1/sections', '/content/1/duplicate']);

        const toggle = within(screen.getByRole('region', { name: 'General' })).getByRole('button', { name: /^General/ });
        fireEvent.click(toggle);
        expect(toggle.getAttribute('aria-expanded')).toBe('false');
        expect(screen.queryByText('Reading list')).toBeNull();
    });
});

describe('forms', () => {
    it('sends a link', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<AddLink />);

        type('Web address', 'https://example.org');
        type('Title', 'Example');
        press('Save');

        expect(post).toHaveBeenCalledWith(
            '/course',
            { url: 'https://example.org', openIn: 'new_tab', details: { title: 'Example', description: '', showDescription: false, isVisible: true } },
            undefined,
        );
    });

    it('shows the error beside a nested field', async () => {
        await renderPage(<AddLink />, { props: { errors: { 'details.title': 'Fill this in.' } } });

        expect(screen.getByLabelText('Title').getAttribute('aria-invalid')).toBe('true');
    });

    it('names a single file after itself', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const page = pages.coursePage('en');
        const file = { id: 'a', name: 'Week 1.slides.pdf', sizeBytes: 10, mimeType: 'application/pdf', canPreview: true, url: '/files/a' };
        await renderPage(<FileForm course={page.course} item={null} action="/sections/1/files" file={file} maxBytes={100} />);

        press('Save');

        expect(post.mock.calls[0]).toMatchObject(['/sections/1/files', { fileIds: ['a'], details: { title: 'Week 1.slides' } }, undefined]);
    });

    it('sets the dates and sections of a new course from its term', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NewCourse />);

        type('Course title', 'Databases');
        type('Term', '');
        expect(screen.getByLabelText<HTMLInputElement>('Number of sections').value).toBe('4');
        type('Term', '1');
        press('Create course');

        expect(post.mock.calls[0]).toMatchObject([
            '/courses',
            { sectionCount: 16, teacherIds: [], settings: { title: 'Databases', termId: 1, startsOn: '2026-10-04', endsOn: '2027-01-21' } },
            undefined,
        ]);
    });

    it('asks before it deletes a course', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<EditCourseSettings />);

        press('Delete course');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete course' }));

        expect(remove).toHaveBeenCalledWith('/courses/1');
    });
});

describe('lists', () => {
    it('filters all courses through the address', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<EveryCourse />);

        type('Search by code or title', ' cs ');
        press('Search');
        type('Department', '3');
        press('Archived');

        expect(visit.mock.calls.map(([url]) => url)).toEqual(['/admin/courses?search=cs', '/admin/courses?unit=3', '/admin/courses?status=archived']);
    });

    it('restores and deletes for good from the recycle bin', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<CourseBin />);

        fireEvent.click(screen.getAllByRole('button', { name: 'Restore' })[0] ?? document.body);
        fireEvent.click(screen.getAllByRole('button', { name: 'Delete for good' })[1] ?? document.body);
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete for good' }));

        expect(post).toHaveBeenCalledWith('/sections/1/restore', {}, expect.anything());
        expect(remove).toHaveBeenCalledWith('/content/2/forever', expect.anything());
    });

    it('adds a term with the reader’s language first', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<TermList />);

        press('New term');
        const dialog = within(screen.getByRole('dialog'));
        const [first] = dialog.getAllByRole('textbox');
        expect(first?.getAttribute('lang')).toBe('en');
        fireEvent.change(first ?? document.body, { target: { value: 'Spring' } });
        fireEvent.click(dialog.getByRole('button', { name: 'Save' }));

        expect(post.mock.calls[0]).toMatchObject(['/admin/terms', { name: { en: 'Spring' } }, {}]);
    });

    it('says why a term can’t be deleted', async () => {
        vi.spyOn(router, 'delete').mockImplementation((_url, options) => {
            if (refuses(options)) {
                options.onError({ term: 'Courses use this term.' });
            }
        });
        await renderPage(<TermList />);

        press('Actions for Autumn 2026');
        choose('Delete');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete' }));

        expect(screen.getByRole('alert').textContent).toContain('Courses use this term.');
    });
});

describe('participants', () => {
    it('finds people while typing and adds them', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const people = [
            { id: 7, name: 'Zilan Ahmed', initials: 'Z', detail: 's7', isMember: false },
            { id: 8, name: 'Zilan Omar', initials: 'Z', detail: 's8', isMember: true },
        ];
        const fetched = vi.fn<(url: string) => Promise<Response>>().mockImplementation(async () => Promise.resolve(Response.json(people)));
        vi.stubGlobal('fetch', fetched);
        await renderPage(<CourseMembers />);

        press('Add people');
        const dialog = within(screen.getByRole('dialog'));
        fireEvent.change(dialog.getByLabelText('Search people'), { target: { value: 'zilan' } });
        const person = await dialog.findByRole('button', { name: /Zilan Ahmed/ });
        expect(fetched.mock.calls[0]?.[0]).toBe('/courses/1/members/candidates?search=zilan');
        expect(dialog.getByRole<HTMLButtonElement>('button', { name: /Zilan Omar/ }).disabled).toBe(true);

        fireEvent.click(person);
        fireEvent.click(dialog.getByRole('button', { name: 'Add people' }));

        expect(post).toHaveBeenCalledWith('/courses/1/members', { role: 'student', userIds: [7] }, expect.anything());
    });

    it('suspends one person', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<CourseMembers />);

        press(/^Actions for Zana/);
        choose('Suspend');

        await waitFor(() => {
            expect(put).toHaveBeenCalledWith('/members/4', { isSuspended: true }, expect.anything());
        });
    });
});

it('loads nothing from YouTube until play is pressed', async () => {
    const { container } = await renderPage(<WatchVideo />);
    expect(container.querySelector('iframe')).toBeNull();

    press(/Play video/);
    expect(container.querySelector('iframe')?.src).toContain('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
});
