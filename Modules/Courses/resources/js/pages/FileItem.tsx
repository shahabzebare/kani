import type { ReactNode } from 'react';

import { ButtonAnchor, FileRow, Row, type UploadedFile } from '@/ui';

import { ItemPage } from '../components/ItemPage';
import type { ItemPageProps } from '../components/types';
import { useCourseT } from '../components/words';

type FileItemProps = ItemPageProps & {
    readonly file: UploadedFile;
};

export default function FileItem({ file, ...props }: FileItemProps): ReactNode {
    const t = useCourseT();
    const isImage = file.canPreview && file.mimeType.startsWith('image/');

    return (
        <ItemPage {...props}>
            {isImage ? <img className="k-picture" src={file.url} alt={props.item.title} /> : null}
            <FileRow name={file.name} bytes={file.sizeBytes} />
            <Row>
                {file.canPreview ? (
                    <ButtonAnchor variant="primary" icon="external" href={file.url} target="_blank" rel="noopener">
                        {t('courses.item.open')}
                    </ButtonAnchor>
                ) : null}
                <ButtonAnchor variant={file.canPreview ? 'secondary' : 'primary'} icon="download" href={`${file.url}?download=1`}>
                    {t('courses.item.download')}
                </ButtonAnchor>
            </Row>
        </ItemPage>
    );
}
