// Rich text editor (Tiptap, MIT extensions only). Loaded on demand by dk.js.
// Modules can add extensions: window.dk.editorExtensions.push(MyExtension)
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import TextAlign from '@tiptap/extension-text-align';
import Image from '@tiptap/extension-image';
import { TableKit } from '@tiptap/extension-table';
import Youtube from '@tiptap/extension-youtube';

export function createEditor({ element, content, placeholder, onUpdate, onState }) {
    return new Editor({
        element,
        content: content || '',
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
            }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            Image,
            TableKit.configure({ table: { resizable: false } }),
            Youtube.configure({ nocookie: true, width: 640, height: 360 }),
            ...(window.dk?.editorExtensions ?? []),
        ],
        editorProps: {
            attributes: {
                class: 'dk-prose min-h-40 px-3 py-2 focus:outline-none',
                'aria-label': placeholder || 'Editor',
                role: 'textbox',
                'aria-multiline': 'true',
            },
        },
        onUpdate: ({ editor }) => onUpdate(editor.isEmpty ? '' : editor.getHTML()),
        onTransaction: ({ editor }) => onState(editor),
    });
}
