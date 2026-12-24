import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type ModuleWords = typeof en;

export type GradesKey = SharedKey | keyof ModuleWords;

export type GradesWords = Translate<GradesKey>;

/** The words of this module and the shared ones. */
export function useGradesT(): GradesWords {
    return useModuleT<ModuleWords>();
}
