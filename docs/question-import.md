# Question import

A teacher brings Moodle XML or GIFT files into the question bank of a course. The code is in `Modules/Questions`: readers in `app/Import`, steps in `app/Actions`.

## Steps

1. `StartImport` takes the upload. `RunReadImport` reads it on the `imports` queue.
2. If the file isn't Unicode and doesn't say what it is, the teacher picks the text that looks right.
3. The preview lists every question with a status and notes. Nothing is in the bank yet.
4. `ConfirmImport` starts `RunWriteImport`, which writes all chosen questions in one transaction.
5. `UndoImport` takes them out again for 30 days. Questions that a quiz uses or that somebody changed stay.

`RunDeleteOldImports` deletes imports that nobody finished after 7 days.

## What comes in

| In the file | In Kani |
|---|---|
| Single and multiple choice, true or false, short answer, numerical, essay | The same type |
| Matching, Cloze, calculated, drag and drop, plugins | Not imported. Listed with the reason |
| Categories | Made below the chosen category, or sent to an existing one |
| Images in the file (PNG, JPEG, GIF, WebP, up to 5 MB) | Kept once, however many questions show them |
| Images on other sites, videos | A link, with a note |
| Hidden or draft | Draft |
| Hints, penalties, numbering style, general messages for right and wrong | Left out. Hints and messages get a note |

Every question of a file gets a row in `question_import_items`, also when it can't be imported. If you add a case that loses something, add an `ImportNote` with a text in all five languages.

## Files are not trusted

- A file with a DOCTYPE is refused before its contents are read, so entities never expand. The network is off for the parser.
- HTML goes through `MoodleHtml` and then through the same `RichText` cleaner as text from the editor.
- The type of an image is read from its contents. SVG is refused.
- The uploaded file can't be downloaded again and is deleted after reading.
- Cells of the CSV list can't start a formula in Excel.
- Limits: 50 MB for Moodle XML, 5 MB for GIFT, 5,000 questions.

## Speed

Measured on 4 cores with 5,000 questions, 200 images and 46 MB: reading took 19 s with 76 MB of memory, writing took 2.4 s. The queue allows 300 s and 256 MB. PHP needs the `dom`, `xmlreader`, `fileinfo` and `intl` extensions.
