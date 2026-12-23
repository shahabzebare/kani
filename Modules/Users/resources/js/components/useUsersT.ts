import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type UsersMessages = typeof en;

export type UsersT = Translate<SharedKey | Extract<keyof UsersMessages, string>>;

/** The shared texts and the texts of this module. */
export function useUsersT(): UsersT {
    return useModuleT<UsersMessages>();
}
