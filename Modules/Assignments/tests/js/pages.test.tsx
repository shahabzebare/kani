import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Assignments';
import { renderPage } from '../../../../tests/js/render';
import Extensions from '../../resources/js/pages/Extensions';
import Grader from '../../resources/js/pages/Grader';
import Queue from '../../resources/js/pages/Queue';
import Show from '../../resources/js/pages/Show';

const { sampleAssignment, queueProps, graderProps, extensionsProps, ...allPages } = pages;
const { AssignmentExtensions, AssignmentList, EditAssignment, GradeStudent, GradingQueue, LateRulesOfAssignment, ReturnedWork, StudentAssignment, SubmittedWork, TeacherAssignment } = pages;

const post = (): MockInstance<typeof router.post> => vi.spyOn(router, 'post').mockReturnValue(undefined);
const put = (): MockInstance<typeof router.put> => vi.spyOn(router, 'put').mockReturnValue(undefined);
const button = (name: string | RegExp): HTMLElement => screen.getByRole('button', { name });
const press = (name: string | RegExp): void => {
    fireEvent.click(button(name));
};
const type = (label: string | RegExp, value: string): void => {
    fireEvent.change(screen.getByLabelText(label), { target: { value } });
};
const points = (student: string): HTMLElement => screen.getByLabelText(`Grade for ${student}`);
const openMenu = (student: string): void => {
    press(`Actions for ${student}`);
};

function answers(options: unknown): options is { readonly onError: (errors: Readonly<Record<string, string>>) => void; readonly onFinish: () => void } {
    return typeof options === 'object' && options !== null && 'onError' in options;
}

beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'], now: new Date('2026-12-22T21:59:00+03:00') });
});

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('every page', () => {
    const all = Object.entries(allPages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/assignments\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('a student', () => {
    it('sees the time that is left and the late rules', async () => {
        await renderPage(<StudentAssignment />);

        expect(screen.getByText('5 days left')).toBeDefined();
        expect(screen.getByText('Up to 1 day late: −5% · Up to 3 days late: −15% · Later than that: −50%')).toBeDefined();
    });

    it('sees the word Overdue after the deadline, until the work is in', async () => {
        vi.setSystemTime(new Date('2026-12-28T12:00:00+03:00'));
        const { unmount } = await renderPage(<StudentAssignment />);
        expect(screen.getByText('Overdue')).toBeDefined();
        unmount();

        await renderPage(<SubmittedWork />);
        expect(screen.queryByText('Overdue')).toBeNull();
    });

    it('saves a draft without the statement, and submits only with it', async () => {
        const send = post();
        await renderPage(<StudentAssignment />);

        press('Save draft');
        expect(send).toHaveBeenCalledWith(
            '/assignments/7/submission',
            expect.objectContaining({ version: 3, fileIds: ['f1'], submit: false, acceptStatement: false }),
            expect.anything(),
        );

        expect(button('Submit assignment')).toHaveProperty('disabled', true);
        fireEvent.click(screen.getByLabelText(/my own work/));
        press('Submit assignment');
        expect(send).toHaveBeenCalledOnce();
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Submit assignment' }));

        expect(send).toHaveBeenLastCalledWith('/assignments/7/submission', expect.objectContaining({ submit: true, acceptStatement: true }), expect.anything());
    });

    it('sees why the server refused', async () => {
        await renderPage(<StudentAssignment />, { props: { errors: { submission: 'This work was changed on another device.', acceptStatement: 'Confirm this.' } } });

        expect(screen.getAllByRole('alert').map(({ textContent }) => textContent)).toEqual(['This work was changed on another device.', 'Confirm this.']);
    });

    it('asks before it deletes a draft', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<StudentAssignment />);

        press('Delete draft');
        expect(remove).not.toHaveBeenCalled();
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete draft' }));

        expect(remove).toHaveBeenCalledWith('/assignments/7/submission', expect.anything());
    });

    it('gets a receipt and can no longer change the work', async () => {
        const writeText = vi.fn<(text: string) => Promise<void>>().mockResolvedValue(undefined);
        vi.stubGlobal('navigator', { clipboard: { writeText } });
        await renderPage(<SubmittedWork />);

        expect(screen.getByText('26 hours late')).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Submit assignment' })).toBeNull();
        press('Copy');

        expect(writeText).toHaveBeenCalledWith('7KQ2-M4XD');
        expect(await screen.findByText('Receipt code copied')).toBeDefined();
        vi.unstubAllGlobals();
    });

    it('sees how lateness changed the grade', async () => {
        const { container } = await renderPage(<ReturnedWork />);

        expect(container.querySelector('.k-grade')?.textContent).toBe('15 / 2075%');
        expect(screen.getByText('18 for your work, −3 because it was 26 hours late.')).toBeDefined();
    });
});

describe('the grading queue', () => {
    it('saves only the grades that changed, with the version the page showed', async () => {
        const send = put();
        await renderPage(<GradingQueue />);
        expect(screen.queryByRole('button', { name: 'Save grades' })).toBeNull();

        fireEvent.change(points('Zana Ahmed'), { target: { value: '17,5' } });
        fireEvent.change(points('Lana Yousif'), { target: { value: '12' } });
        fireEvent.change(points('Avin Mohammed'), { target: { value: '18' } });
        expect(screen.getByText('2 grades not saved')).toBeDefined();
        press('Save grades');

        expect(send).toHaveBeenCalledWith(
            '/assignments/7/grades',
            {
                rows: [
                    { studentId: 2, version: 2, points: '17,5' },
                    { studentId: 3, version: 0, points: '12' },
                ],
            },
            expect.anything(),
        );
    });

    it('stops a grade above the maximum before it is sent', async () => {
        const send = put();
        await renderPage(<GradingQueue />);

        fireEvent.change(points('Lana Yousif'), { target: { value: '25' } });
        fireEvent.keyDown(points('Lana Yousif'), { key: 'Enter' });

        expect(screen.getByText('Enter a number from 0 to 20.')).toBeDefined();
        expect(button('Save grades')).toHaveProperty('disabled', true);
        expect(send).not.toHaveBeenCalled();
    });

    it('keeps what the server refused, next to the reason', async () => {
        const send = vi.spyOn(router, 'put').mockImplementation((_url, _data, options?: unknown) => {
            if (answers(options)) {
                options.onError({ 'rows.3': 'Hana changed this grade to 9.' });
                options.onFinish();
            }
        });
        await renderPage(<GradingQueue />);

        fireEvent.change(points('Zana Ahmed'), { target: { value: '17' } });
        fireEvent.change(points('Lana Yousif'), { target: { value: '12' } });
        fireEvent.keyDown(points('Lana Yousif'), { key: 'Enter' });

        expect(send).toHaveBeenCalledOnce();
        expect(await screen.findByText('Hana changed this grade to 9.')).toBeDefined();
        expect(points('Lana Yousif')).toHaveProperty('value', '12');
        expect(points('Zana Ahmed')).toHaveProperty('value', '16');
        press('Undo');
        expect(points('Lana Yousif')).toHaveProperty('value', '');
    });

    it('works with one group at a time', async () => {
        const send = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        const page = queueProps('en');
        await renderPage(<Queue {...page} filter={{ ...page.filter, group: 2 }} groups={{ ...page.groups, selected: 2 }} />);

        fireEvent.change(screen.getByLabelText('Group'), { target: { value: '1' } });
        expect(visit).toHaveBeenCalledWith('/assignments/7/submissions?group=1', expect.anything());
        expect(screen.getByRole('link', { name: 'Grade next' }).getAttribute('href')).toContain('?filter=needs_grading&group=2');
        expect(screen.getByRole('link', { name: 'Download all' }).getAttribute('href')).toBe('/assignments/7/submissions/download?group=2');

        press('Release 1 grade');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Release 1 grade' }));
        expect(send).toHaveBeenCalledWith('/assignments/7/releases', { group: 2 }, expect.anything());
    });

    it('asks before it releases every grade, and releases one at once', async () => {
        const send = post();
        await renderPage(<GradingQueue />);

        press('Release 1 grade');
        expect(send).not.toHaveBeenCalled();
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Release 1 grade' }));
        expect(send).toHaveBeenCalledWith('/assignments/7/releases', { group: null }, expect.anything());

        openMenu('Zana Ahmed');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Release grade' }));
        expect(send).toHaveBeenLastCalledWith('/assignments/7/releases', { studentIds: [2] }, expect.anything());
    });

    it('locks, unlocks and gives work back', async () => {
        const send = post();
        const lock = put();
        const unlock = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<GradingQueue />);

        openMenu('Lana Yousif');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Lock submission' }));
        expect(lock).toHaveBeenCalledWith('/assignments/7/locks', { studentIds: [3] }, expect.anything());

        openMenu('Dr. Hana Jalal');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Unlock submission' }));
        expect(unlock).toHaveBeenCalledWith('/assignments/7/locks', expect.objectContaining({ data: { studentIds: [5] } }));

        openMenu('Lana Yousif');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Let them submit again' }));
        expect(send).toHaveBeenCalledWith('/assignments/7/returns', { studentIds: [3] }, expect.anything());
    });

    it('filters, sorts and searches through the address', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<GradingQueue />);

        press('Late · 1');
        expect(visit).toHaveBeenLastCalledWith('/assignments/7/submissions?filter=late', expect.anything());
        type('Order', 'submitted');
        expect(visit).toHaveBeenLastCalledWith('/assignments/7/submissions?sort=submitted', expect.anything());
        type('Search by name or number', ' lana ');
        press('Search');
        expect(visit).toHaveBeenLastCalledWith('/assignments/7/submissions?search=lana', expect.anything());
    });

    it('only shows the grades to people who may not change them, and when they are final', async () => {
        const { unmount } = await renderPage(<Queue {...queueProps('en')} canGrade={false} canRelease={false} />);
        expect(screen.queryByLabelText('Grade for Avin Mohammed')).toBeNull();
        expect(screen.queryByRole('button', { name: /Actions for|Release/ })).toBeNull();
        unmount();

        await renderPage(<Queue {...queueProps('en')} assignment={{ ...sampleAssignment('en'), gradesAreFinal: true }} />);
        expect(screen.queryByLabelText('Grade for Avin Mohammed')).toBeNull();
        expect(screen.getByText('The grades of this assignment are locked in the gradebook.')).toBeDefined();
    });
});

describe('the grader', () => {
    it('shows the result of the penalty while someone types', async () => {
        const send = post();
        await renderPage(<GradeStudent />);
        expect(screen.queryByText(/Final grade/)).toBeNull();

        type('Grade out of 20', '18');
        expect(screen.getByText('Final grade 15 of 20')).toBeDefined();
        type('Grade out of 20', '2');
        expect(screen.getByText('Final grade 0 of 20')).toBeDefined();
        press('Save and next');

        expect(send).toHaveBeenCalledWith('/assignments/7/submissions/3', expect.objectContaining({ points: '2', version: 0, notify: true, next: true }), expect.anything());
        press('Save');
        expect(send).toHaveBeenLastCalledWith('/assignments/7/submissions/3', expect.objectContaining({ next: false }), expect.anything());
    });

    it('does not carry a typed grade over to the next student', async () => {
        const props = graderProps('en');
        const { rerender } = await renderPage(<Grader {...props} />);
        type('Grade out of 20', '18');
        const { Providers } = await import('@/shell/Providers');

        rerender(
            <Providers>
                <Grader {...props} student={{ ...props.student, id: 4, name: 'Dilan Omar' }} />
            </Providers>,
        );

        await waitFor(() => {
            expect(screen.getByLabelText('Grade out of 20')).toHaveProperty('value', '');
        });
    });

    it('says when the gradebook has another grade, and shows no form to readers', async () => {
        const { unmount } = await renderPage(<Grader {...graderProps('en')} overridePoints={19} />);
        expect(screen.getByText('The gradebook shows 19')).toBeDefined();
        unmount();

        await renderPage(<Grader {...graderProps('en')} canGrade={false} />);
        expect(screen.queryByRole('button', { name: 'Save' })).toBeNull();
    });

    it('lets a phone switch between the work and the grade', async () => {
        const { container } = await renderPage(<GradeStudent />);

        press('Grade');
        expect(container.querySelector('.k-grader')?.getAttribute('data-pane')).toBe('grade');
    });
});

describe('the settings', () => {
    it('asks what happens to given grades only when lateness changes', async () => {
        const send = post();
        await renderPage(<EditAssignment />);
        expect(screen.queryByText(/grades you have given already/)).toBeNull();

        type('Due', '2026-12-30T23:59');
        fireEvent.click(screen.getByLabelText('Leave them as they are'));
        press('Save');

        expect(send).toHaveBeenCalledWith('/assignments/7', expect.objectContaining({ dueAt: '2026-12-30T23:59', recalculate: false, maxPoints: 20, allowedExtensions: ['pdf', 'docx'] }), undefined);
    });

    it('hides what does not apply', async () => {
        await renderPage(<EditAssignment />);

        fireEvent.click(screen.getByLabelText('Files'));
        expect(screen.queryByLabelText('Number of files')).toBeNull();
        fireEvent.click(screen.getByLabelText(/^Give points/));
        expect(screen.queryByLabelText('Full points')).toBeNull();
        expect(screen.queryByLabelText(/Take points off/)).toBeNull();
    });
});

describe('late rules', () => {
    it('adds, changes and removes steps', async () => {
        const send = post();
        await renderPage(<LateRulesOfAssignment />);

        press('Add step');
        expect(button('Save')).toHaveProperty('disabled', true);
        const added = within(screen.getByRole('group', { name: 'Step 2' }));
        fireEvent.change(added.getByLabelText('Up to this late'), { target: { value: '1' } });
        fireEvent.change(added.getByLabelText('Points lost (%)'), { target: { value: '5' } });
        expect(screen.getByText('Up to 2 hours late: 0% · Up to 1 day late: −5% · Later than that: −10%')).toBeDefined();
        press('Remove step 1');
        press('Save');

        expect(send).toHaveBeenCalledWith('/late-rules/assignment/7', { steps: [{ upToMinutes: 1440, percent: 5 }], finalPercent: 10 }, expect.anything());
    });

    it('says what applies after the rules are removed', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<LateRulesOfAssignment />);

        press('Remove these rules');
        const dialog = within(screen.getByRole('dialog'));
        expect(dialog.getByText(/These will apply then\. Up to 1 day late/)).toBeDefined();
        fireEvent.click(dialog.getByRole('button', { name: 'Remove these rules' }));

        expect(remove).toHaveBeenCalledWith('/late-rules/assignment/7', expect.anything());
    });
});

describe('teacher overviews', () => {
    it('lead to the submissions', async () => {
        const { unmount } = await renderPage(<TeacherAssignment />);
        expect(screen.getByRole('link', { name: 'Open submissions' }).getAttribute('href')).toContain('submissions');
        unmount();

        await renderPage(<AssignmentList />);
        expect(screen.getByRole('link', { name: 'Assignment 4: Library schema' }).getAttribute('href')).toContain('submissions');
    });
});

const send = (): void => {
    fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Save extension' }));
};

describe('extensions', () => {
    it('gives students who are found by name more time', async () => {
        const saved = post();
        vi.stubGlobal('fetch', vi.fn<() => Promise<Response>>().mockImplementation(async () => Promise.resolve(Response.json([{ id: 9, name: 'Avin Karim', initials: 'A', detail: '20261009' }]))));
        await renderPage(<AssignmentExtensions />);

        press('Give more time');
        expect(within(screen.getByRole('dialog')).getByRole('button', { name: 'Save extension' })).toHaveProperty('disabled', true);
        type('Find a student', 'avin');
        fireEvent.click(await screen.findByRole('button', { name: /Avin Karim/ }));
        type('New due date', '2026-12-31T12:00');
        type('Reason', 'Medical report');
        send();

        expect(saved).toHaveBeenCalledWith('/assignments/7/extensions', { dueAt: '2026-12-31T12:00', reason: 'Medical report', studentIds: [9] }, expect.anything());
        vi.unstubAllGlobals();
    });

    it('gives a group more time, and changes what somebody has', async () => {
        const saved = post();
        await renderPage(<AssignmentExtensions />);

        press('Give more time');
        fireEvent.click(screen.getByLabelText('A group', { selector: 'input' }));
        fireEvent.change(within(screen.getByRole('dialog')).getByRole('combobox'), { target: { value: '2' } });
        send();
        expect(saved).toHaveBeenLastCalledWith('/assignments/7/extensions', { dueAt: '2026-12-27T23:59', reason: '', groupId: 2 }, expect.anything());
        press('Cancel');

        press('Actions for Mr. Dilshad Mustafa');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Change' }));
        expect(screen.queryByLabelText('Find a student')).toBeNull();
        send();
        expect(saved).toHaveBeenLastCalledWith('/assignments/7/extensions', { dueAt: '2026-12-30T23:59', reason: 'Has a medical report', studentIds: [4] }, expect.anything());
    });

    it('asks before it takes one back, and says what happens to the work', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<AssignmentExtensions />);

        press('Actions for Mr. Dilshad Mustafa');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Remove extension' }));
        expect(remove).not.toHaveBeenCalled();
        expect(screen.getByRole('dialog').textContent).toContain('Work that was handed in stays');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Remove extension' }));

        expect(remove).toHaveBeenCalledWith('/assignments/7/extensions/1', expect.anything());
    });

    it('starts with the student the teacher came from', async () => {
        await renderPage(<Extensions {...extensionsProps('en')} extensions={[]} chosen={[{ id: 3, name: 'Lana Ali', initials: 'L', detail: '' }]} />, { props: { errors: { studentIds: 'Choose again.' } } });

        expect(within(screen.getByRole('dialog')).getByText('Lana Ali')).toBeDefined();
        expect(within(screen.getByRole('dialog')).getByRole('alert').textContent).toContain('Choose again.');
    });

    it.each([
        [{ dueAt: null }, /has no due date/],
        [{ gradesAreFinal: true }, /are final/],
    ])('offers nothing when it would change nothing: %o', async (changes, reason) => {
        const props = extensionsProps('en');
        await renderPage(<Extensions {...props} assignment={{ ...props.assignment, ...changes }} />);

        expect(screen.getByText(reason)).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Give more time' })).toBeNull();
    });

    it('is one press away from the work of a student', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<GradingQueue />);
        expect(screen.getByText(/^Extended until/)).toBeDefined();

        openMenu('Lana Yousif');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Give more time' }));

        expect(visit).toHaveBeenCalledWith('/assignments/7/extensions?student=3');
    });

    it('is named beside the date of the student', async () => {
        const assignment = { ...sampleAssignment('en'), isExtended: true };
        const { unmount } = await renderPage(
            <Show course={queueProps('en').course} assignment={assignment} showsInstructions instructions={null} files={[]} editUrl={null} own={null} grading={null} />,
        );
        expect(screen.getByText('Extended')).toBeDefined();
        unmount();

        await renderPage(<Grader {...graderProps('en')} assignment={assignment} />);
        expect(screen.getByText(/^Extended until/)).toBeDefined();
    });
});
