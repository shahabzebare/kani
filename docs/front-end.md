# Front end

React and Inertia, in strict TypeScript. The only other runtime library is TipTap, for writing formatted text, and it loads only when someone writes. Pages use shared parts and rarely need CSS of their own.

```
resources/js/ui/       shared components, one import: import { Button, Card } from '@/ui'
resources/js/shell/    the frame around pages, in the Classic and Modern styles
resources/js/i18n/     translations, dates and numbers
resources/css/         design tokens, fonts and base styles
resources/gallery/     every component with sample data, no server needed
Modules/*/resources/js/pages/   pages of a module
```

## Write a page

```tsx
import type { ReactNode } from 'react';

import { useFormat, useModuleT } from '@/i18n';
import { Card, PageHeader, Stack } from '@/ui';

import type en from '../../../lang/en.json';

export default function Index({ dueAt }: { readonly dueAt: string }): ReactNode {
    const t = useModuleT<typeof en>();
    const { deadline } = useFormat();

    return (
        <Stack>
            <PageHeader title={t('courses.title')} />
            <Card title={t('courses.next')}>{deadline(dueAt)}</Card>
        </Stack>
    );
}
```

- Every page gets the app shell. For quiz attempts and sign-in, set `Index.layout = focusLayout`.
- `useAppearance().style` says which style the person chose. Most pages don't need to know.
- Link with `AppLink`. It loads the next page on hover, or on press when the phone saves data. Pass `prefetch={false}` for a page that must be fresh.
- Build forms with `useForm` inside `Form`, and pass `errors.field` to the field. `Narrow` and `Grid` set the width, `Details` lists labels with values.
- Give a `DataTable` the `cards` prop when phones should show each row as a card.
- Put a sample of each new page in `resources/gallery/pages`. The page tests of a module, in `Modules/*/tests/js`, render the same samples in every language.
- Show a toast from PHP with `Inertia::flash('toast', $text)`.
- A page inside a course starts with `CourseFrame`. Give it the `course` prop from the server's `CourseHeader` contract, and either `tab` (the key of the course tab) or `title` (a page one step further in, such as an assignment).
- Write formatted text with `EditorField` and show it with `Prose`. The server must clean the text with the `RichText` contract before it is saved.
- Take files with `useUploads` and `UploadField`. Files are sent as soon as they are chosen. Save the ids in `uploads.files` with the form.

## Rules

- Compose functions. No classes and no `extends`; the linter enforces it.
- Use design tokens, never raw colours. Use logical properties, never left or right. The linter enforces both.
- Brick (`--accent`) is only for the brand, "New" and the AI helper. Overdue uses the warning colour and the word.
- Built style sheets load in any order. The line in `app.blade.php` that names the `@layer` order must stay before them.
- Digits are Western in every language. Format with `useFormat`, never `toLocaleString`.
- Plurals are `one|other`. Arabic has six forms, in this order: `zero|one|two|few|many|other`. Read them with `t.plural(key, count)`.
- Titles, names and other words that people wrote can be in any language. Put them in `<bdi>`, or `Prose` for formatted text, or their letters and digits change places. `joinFacts([name, term])` does it for facts on one line and leaves out what is missing.
- Load a late part with `lazy` and `loadWhenOnline`, so that a lost connection doesn't break the page.
- Kani also runs from the home screen of a phone. What sticks to an edge of the screen adds `--safe-top`, `--safe-bottom` or `--safe-inline`. What sticks below the top bar uses `--k-top-bar`.
- `npm run test:size` fails when a first visit gets too heavy. Load rare, large parts with `lazy`, as the shell does with search.

## Commands

| Command | Does |
|---|---|
| `npm run gallery` | Opens the components with controls for style, theme and language |
| `npm run test:lint` | Lints TypeScript and CSS |
| `npm run test:types` | Checks types |
| `npm run test:unit` | Runs the browser-side tests |
| `npm run build && npm run test:size` | Builds, then checks download sizes |
