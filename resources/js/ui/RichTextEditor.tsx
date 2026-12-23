import { Image } from '@tiptap/extension-image';
import { TableKit } from '@tiptap/extension-table';
import { EditorContent, useEditor, useEditorState, type Editor, type Extensions } from '@tiptap/react';
import { StarterKit } from '@tiptap/starter-kit';
import { useRef, useState, type ReactNode } from 'react';

import { useT, type SharedKey } from '@/i18n';
import { cx } from '@/lib/cx';
import { uploadFile } from '@/lib/upload';

import { Button } from './Button';
import { Dialog } from './Dialog';
import { TextField } from './Field';
import { Icon, type IconName } from './Icon';
import { useToast } from './Toast';

interface RichTextEditorProps {
    readonly labelledBy: string;
    readonly value: string;
    readonly onChange: (html: string) => void;
    readonly full: boolean;
}

/** Only the formatting that the server keeps. */
function extensions(full: boolean): Extensions {
    return [
        StarterKit.configure({ heading: { levels: [2, 3] }, link: { openOnClick: false, defaultProtocol: 'https' } }),
        ...(full ? [Image, TableKit.configure({ table: { resizable: false } })] : []),
    ];
}

export function RichTextEditor({ labelledBy, value, onChange, full }: RichTextEditorProps): ReactNode {
    const editor = useEditor({
        extensions: extensions(full),
        content: value,
        // Each paragraph follows the language it is written in.
        textDirection: 'auto',
        editorProps: {
            attributes: {
                class: cx('k-prose k-editor__text', full && 'k-editor__text--tall'),
                role: 'textbox',
                'aria-multiline': 'true',
                'aria-labelledby': labelledBy,
            },
        },
        onUpdate: ({ editor: current }) => {
            onChange(current.isEmpty ? '' : current.getHTML());
        },
    });

    return (
        <div className="k-editor">
            <Toolbar editor={editor} full={full} />
            <EditorContent editor={editor} />
        </div>
    );
}

interface Tool {
    readonly key: Extract<SharedKey, `editor.${string}`>;
    readonly icon: IconName;
    readonly active: boolean;
    readonly run: () => void;
}

function Toolbar({ editor, full }: { readonly editor: Editor; readonly full: boolean }): ReactNode {
    const t = useT();
    const [linking, setLinking] = useState(false);
    const active = useEditorState({
        editor,
        selector: ({ editor: current }) => ({
            heading: current.isActive('heading'),
            bold: current.isActive('bold'),
            italic: current.isActive('italic'),
            list: current.isActive('bulletList'),
            numbers: current.isActive('orderedList'),
            quote: current.isActive('blockquote'),
            link: current.isActive('link'),
        }),
    });
    const chain = (): ReturnType<Editor['chain']> => editor.chain().focus();

    const tools: readonly Tool[] = [
        { key: 'editor.heading', icon: 'heading', active: active.heading, run: () => chain().toggleHeading({ level: 2 }).run() },
        { key: 'editor.bold', icon: 'bold', active: active.bold, run: () => chain().toggleBold().run() },
        { key: 'editor.italic', icon: 'italic', active: active.italic, run: () => chain().toggleItalic().run() },
        { key: 'editor.list', icon: 'list', active: active.list, run: () => chain().toggleBulletList().run() },
        { key: 'editor.numbers', icon: 'numbers', active: active.numbers, run: () => chain().toggleOrderedList().run() },
        { key: 'editor.quote', icon: 'quote', active: active.quote, run: () => chain().toggleBlockquote().run() },
        {
            key: 'editor.link',
            icon: 'link',
            active: active.link,
            run: () => {
                setLinking(true);
            },
        },
    ];

    return (
        <div className="k-editor__tools" role="toolbar" aria-label={t('editor.toolbar')}>
            {tools.map(({ key, icon, active: pressed, run }) => (
                <button key={key} type="button" className="k-editor__tool" aria-label={t(key)} title={t(key)} aria-pressed={pressed} onClick={run}>
                    <Icon name={icon} size="sm" />
                </button>
            ))}
            {full ? (
                <>
                    <ImageTool editor={editor} />
                    <button
                        type="button"
                        className="k-editor__tool"
                        aria-label={t('editor.table')}
                        title={t('editor.table')}
                        onClick={() => {
                            chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run();
                        }}
                    >
                        <Icon name="table" size="sm" />
                    </button>
                </>
            ) : null}
            {linking ? (
                <LinkDialog
                    editor={editor}
                    onClose={() => {
                        setLinking(false);
                    }}
                />
            ) : null}
        </div>
    );
}

function ImageTool({ editor }: { readonly editor: Editor }): ReactNode {
    const t = useT();
    const toast = useToast();
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);

    const insert = (file: File | undefined): void => {
        if (file === undefined) {
            return;
        }

        setBusy(true);
        uploadFile(file)
            .then(
                ({ id, name }) => {
                    editor
                        .chain()
                        .focus()
                        .setImage({ src: `/files/${id}`, alt: name.replace(/\.[^.]+$/, '') })
                        .run();
                },
                (error: unknown) => {
                    toast({ text: error instanceof Error && error.message !== '' ? error.message : t('ui.upload_failed'), icon: 'warning' });
                },
            )
            .finally(() => {
                setBusy(false);
            });
    };

    return (
        <>
            <button
                type="button"
                className="k-editor__tool"
                aria-label={t('editor.image')}
                title={t('editor.image')}
                aria-busy={busy || undefined}
                disabled={busy}
                onClick={() => input.current?.click()}
            >
                {busy ? <span className="k-spinner" aria-hidden="true" /> : <Icon name="image" size="sm" />}
            </button>
            <input
                ref={input}
                hidden
                type="file"
                accept="image/png,image/jpeg,image/gif,image/webp"
                aria-label={t('editor.image')}
                onChange={(event) => {
                    insert(event.target.files?.[0]);
                    event.target.value = '';
                }}
            />
        </>
    );
}

function LinkDialog({ editor, onClose }: { readonly editor: Editor; readonly onClose: () => void }): ReactNode {
    const t = useT();
    const current: unknown = editor.getAttributes('link')['href'];
    const [address, setAddress] = useState(typeof current === 'string' ? current : '');

    const apply = (): void => {
        const typed = address.trim();
        const chain = editor.chain().focus().extendMarkRange('link');

        if (typed === '') {
            chain.unsetLink().run();
        } else {
            const href = /^[a-z][a-z0-9+.-]*:/i.test(typed) ? typed : `https://${typed}`;

            if (editor.state.selection.empty && !editor.isActive('link')) {
                chain.insertContent([{ type: 'text', text: typed, marks: [{ type: 'link', attrs: { href } }] }]).run();
            } else {
                chain.setLink({ href }).run();
            }
        }

        onClose();
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('editor.link')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" onClick={apply}>
                        {address.trim() === '' && current !== undefined ? t('editor.link_remove') : t('ui.save')}
                    </Button>
                </>
            }
        >
            <TextField
                wide
                type="url"
                label={t('editor.link_address')}
                value={address}
                onChange={(event) => {
                    setAddress(event.target.value);
                }}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        // The dialog stands inside the page's own form.
                        event.preventDefault();
                        apply();
                    }
                }}
            />
        </Dialog>
    );
}
