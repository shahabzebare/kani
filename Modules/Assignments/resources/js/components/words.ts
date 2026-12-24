import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type ModuleWords = typeof en;

export type AssignmentWords = Translate<SharedKey | keyof ModuleWords>;

/** The words of this module and the shared ones. */
export function useAssignmentT(): AssignmentWords {
    return useModuleT<ModuleWords>();
}
