import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type NotificationMessages = typeof en;

export type NotificationsT = Translate<SharedKey | Extract<keyof NotificationMessages, string>>;

/** The shared texts and the texts of this module. */
export function useNotificationsT(): NotificationsT {
    return useModuleT<NotificationMessages>();
}
