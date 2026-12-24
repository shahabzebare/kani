import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { ChoiceGroup, UploadField, type Uploads } from '@/ui';

import { useCommunicationT } from './words';

interface AttachmentsProps {
    readonly uploads: Uploads;
    readonly maxBytes: number;
    readonly error: string | undefined;
}

/** Files on an announcement or a post. */
export function Attachments({ uploads, maxBytes, error }: AttachmentsProps): ReactNode {
    const t = useCommunicationT();
    const { fileSize } = useFormat();

    return (
        <ChoiceGroup legend={t('communication.files')}>
            <UploadField multiple uploads={uploads} maxBytes={maxBytes} rule={t('ui.any_file', { max: fileSize(maxBytes) })} error={error} />
        </ChoiceGroup>
    );
}
