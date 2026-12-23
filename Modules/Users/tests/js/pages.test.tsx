import { act, fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Accounts';
import { renderPage } from '../../../../tests/js/render';
import { AccountActions } from '../../resources/js/components/AccountActions';
import { GiveRoleDialog } from '../../resources/js/components/GiveRoleDialog';
import SetPassword from '../../resources/js/pages/SetPassword';

const { AdminAccess, AdminAccount, AdminAccountForm, AdminAccounts, AdminRoles, AdminUnits, OwnPassword, OwnProfile, OwnSettings, SignInPage } = pages;

afterEach(() => {
    vi.restoreAllMocks();
});

const post = (): MockInstance<typeof router.post> => vi.spyOn(router, 'post').mockReturnValue(undefined);
const type = (label: string, value: string): void => {
    fireEvent.change(screen.getByLabelText(label), { target: { value } });
};
const press = (name: string): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};

describe('every page', () => {
    const all = Object.entries(pages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(container.textContent).not.toMatch(/users\.[a-z]|undefined|:[a-z]+\b/);
    });
});

describe('sign-in pages', () => {
    it('sends what was typed', async () => {
        const send = post();
        await renderPage(<SignInPage />);

        type('Username, student number or email', 's20261001');
        type('Password', 'secret words');
        press('Sign in');

        expect(send).toHaveBeenCalledWith('/dashboard', { identifier: 's20261001', password: 'secret words' }, expect.anything());
    });

    it('shows and hides the password', async () => {
        await renderPage(<SignInPage />);

        fireEvent.click(screen.getByLabelText('Show password'));
        expect(screen.getByLabelText('Password').getAttribute('type')).toBe('text');

        fireEvent.click(screen.getByLabelText('Show password'));
        expect(screen.getByLabelText('Password').getAttribute('type')).toBe('password');
    });

    it('ties the error to the field', async () => {
        await renderPage(<SignInPage />, { props: { errors: { identifier: 'Wrong username or password.' } } });

        expect(screen.getByLabelText('Username, student number or email').getAttribute('aria-invalid')).toBe('true');
        expect(screen.getByText('Wrong username or password.')).toBeDefined();
    });

    it('offers a new link when the old one ended', async () => {
        await renderPage(<SetPassword saveUrl={null} forgottenPasswordUrl="/forgot-password" isNewAccount={false} minLength={8} />);

        expect(screen.queryByRole('textbox')).toBeNull();
        expect(screen.getByRole('link', { name: 'Get a new link' }).getAttribute('href')).toContain('forgot-password');
    });
});

describe('the list of users', () => {
    it('searches and filters through the address', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<AdminAccounts />);

        expect(screen.getByText('1,945 accounts')).toBeDefined();
        type('Search', 'avin');
        press('Search');

        expect(visit).toHaveBeenCalledWith(expect.stringContaining('search=avin'), expect.anything());
    });
});

describe('an account', () => {
    it('asks for a reason before it suspends', async () => {
        const send = post();
        await renderPage(<AccountActions url="/admin/users/7" name="Avin" username="avin" actions={['suspend']} />);

        press('Actions');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Suspend' }));
        const dialog = within(screen.getByRole('dialog'));
        const confirm = dialog.getByRole('button', { name: 'Suspend' });
        expect(confirm).toHaveProperty('disabled', true);

        type('Reason', 'Fees not paid');
        fireEvent.click(confirm);

        expect(send).toHaveBeenCalledWith('/admin/users/7/suspend', { reason: 'Fees not paid' }, expect.anything());
    });

    it('asks to type the username before it removes personal data', async () => {
        const send = post();
        await renderPage(<AccountActions url="/admin/users/7" name="Avin" username="avin" actions={['anonymise']} />);

        press('Actions');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Remove personal data' }));
        const dialog = within(screen.getByRole('dialog'));
        const confirm = dialog.getByRole('button', { name: 'Remove personal data' });

        fireEvent.change(dialog.getByRole('textbox'), { target: { value: 'avi' } });
        expect(confirm).toHaveProperty('disabled', true);
        fireEvent.change(dialog.getByRole('textbox'), { target: { value: 'avin' } });
        fireEvent.click(confirm);

        expect(send).toHaveBeenCalledWith('/admin/users/7/anonymise', {}, expect.anything());
    });

    it('deletes with a delete request, and shows no menu without actions', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        const { unmount } = await renderPage(<AccountActions url="/admin/users/7" name="Avin" username="avin" actions={['delete']} />);

        press('Actions');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Delete' }));
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete' }));
        expect(remove).toHaveBeenCalledWith('/admin/users/7', expect.anything());
        unmount();

        await renderPage(<AccountActions url="/admin/users/7" name="Avin" username="avin" actions={[]} />);
        expect(screen.queryByRole('button')).toBeNull();
    });

    it('asks for the unit of a unit role', async () => {
        const send = post();
        await renderPage(<GiveRoleDialog url="/admin/users/7/roles" roles={['registrar', 'org_viewer']} units={[{ id: 3, name: 'Law', depth: 1 }]} onClose={vi.fn<() => void>()} />);
        const give = screen.getByRole('button', { name: 'Give a role' });

        fireEvent.click(screen.getByLabelText(/Unit viewer/));
        expect(give).toHaveProperty('disabled', true);
        type('Unit', '3');
        fireEvent.click(give);

        expect(send).toHaveBeenCalledWith('/admin/users/7/roles', { role: 'org_viewer', orgUnitId: 3 }, expect.anything());
    });

    it('offers no new role to a suspended account', async () => {
        await renderPage(<AdminAccount />);

        expect(screen.queryByRole('button', { name: 'Give a role' })).toBeNull();
    });

    it('shows a temporary password once', async () => {
        await renderPage(<AdminAccount />, { flash: { temporaryPassword: 'KMRT4827QX' } });

        expect(screen.getByRole('dialog').textContent).toContain('KMRT4827QX');
        await act(async () => {
            fireEvent(screen.getByRole('dialog'), new Event('cancel', { cancelable: true }));
            await Promise.resolve();
        });
        expect(screen.queryByText('KMRT4827QX')).toBeNull();
    });

    it('sends the choice between a password and a link', async () => {
        const send = post();
        await renderPage(<AdminAccountForm />);

        fireEvent.click(screen.getByLabelText(/link/i));
        press('Create account');

        expect(send).toHaveBeenCalledWith('/users', expect.objectContaining({ sendsLink: true, locale: null }), undefined);
    });
});

describe('roles, access and units', () => {
    it('says in words why a person may do something', async () => {
        await renderPage(<AdminAccess />);

        expect(screen.getByText('Yes, they can')).toBeDefined();
    });

    it('asks before it removes a role', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<AdminRoles />);

        fireEvent.click(screen.getAllByRole('button', { name: /Remove/ })[0] ?? document.body);
        expect(remove).not.toHaveBeenCalled();
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: /Remove/ }));

        expect(remove).toHaveBeenCalledOnce();
    });

    it('offers only the parents that take the type of a new unit', async () => {
        const send = post();
        await renderPage(<AdminUnits />);

        press('Add unit');
        const dialog = within(screen.getByRole('dialog'));
        fireEvent.change(dialog.getByLabelText('Type'), { target: { value: 'college' } });
        const parents = within(dialog.getByLabelText('Part of')).getAllByRole('option');
        expect(parents.map((option) => option.textContent.trim())).toEqual(['Choose a unit', 'Sample University']);

        fireEvent.change(dialog.getByLabelText('Part of'), { target: { value: '1' } });
        fireEvent.click(dialog.getByRole('button', { name: 'Add unit' }));
        expect(send).toHaveBeenCalledWith('/units', expect.objectContaining({ type: 'college', parentId: 1 }), expect.anything());
    });
});

describe('own pages', () => {
    it('signs out one other device, never this one', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<OwnSettings />);

        fireEvent.click(screen.getByRole('button', { name: 'Sign out on Firefox · Windows' }));

        expect(remove).toHaveBeenCalledWith('/settings/b', expect.anything());
        expect(screen.queryByRole('button', { name: 'Sign out on Chrome · Android' })).toBeNull();
    });

    it('asks for the password to change the email', async () => {
        const send = post();
        await renderPage(<OwnProfile />);

        press('Change email');
        type('New email', 'new@example.edu');
        type('Your password', 'secret words');
        fireEvent.click(within(screen.getByRole('dialog')).getAllByRole('button').at(-1) ?? document.body);

        expect(send).toHaveBeenCalledOnce();
        expect(JSON.stringify(send.mock.calls)).toContain('new@example.edu');
    });

    it('sends the current and the new password', async () => {
        const send = post();
        await renderPage(<OwnPassword />);

        type('Current password', 'old words');
        type('New password', 'new secret words');
        type('New password again', 'new secret words');
        press('Save password');

        expect(send).toHaveBeenCalledWith('/settings', { currentPassword: 'old words', password: 'new secret words', passwordAgain: 'new secret words' }, undefined);
    });
});
