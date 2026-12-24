import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type ModuleWords = typeof en;

/** The words of this module and the shared ones. */
export function useCommunicationT(): Translate<SharedKey | keyof ModuleWords> {
    return useModuleT<ModuleWords>();
}
