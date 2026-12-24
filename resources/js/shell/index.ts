import { AppShell } from './AppShell';
import { ErrorShell } from './ErrorShell';
import { FocusShell } from './FocusShell';
import { Providers } from './Providers';

export { useAppearance } from './appearance';
export { FocusBar } from './FocusShell';
export type { NavItem, NavSection, SharedProps, ShellStyle, ShellUser, Theme } from './types';

/** Every page gets this unless it sets its own `layout`. */
export const appLayout = [Providers, AppShell];

/** `QuizAttempt.layout = focusLayout` */
export const focusLayout = [Providers, FocusShell];

export const errorLayout = [Providers, ErrorShell];
