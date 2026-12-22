import { cleanup } from '@testing-library/react';
import { afterEach, vi } from 'vitest';

// The gallery's stand-in answers for the server.
vi.mock('@inertiajs/react', () => import('../../resources/gallery/inertia'));

// jsdom has no modal dialogs.
HTMLDialogElement.prototype.showModal = function showModal(this: HTMLDialogElement): void {
    this.open = true;
};
HTMLDialogElement.prototype.close = function close(this: HTMLDialogElement): void {
    this.open = false;
};
Element.prototype.scrollIntoView = (): void => undefined;
globalThis.scrollTo = (): void => undefined;

afterEach(() => {
    cleanup();
});
