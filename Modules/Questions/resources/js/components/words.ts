import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type ModuleWords = typeof en;

export type QuestionWords = Translate<SharedKey | keyof ModuleWords>;

/** The words of this module and the shared ones. */
export function useQuestionT(): QuestionWords {
    return useModuleT<ModuleWords>();
}
