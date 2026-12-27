# Uploading people from a CSV file

For a university without a connected student system. Everybody who may add accounts can upload a list under Administration, "Upload people". New accounts have no password. Staff activate them together afterwards, see [Activating many accounts](activation.md).

## How it works

1. **Upload.** The file is read on the `imports` queue and then deleted. Its rows stay in `user_upload_rows`.
2. **Answer, if Kani has to ask.** Which text looks right, when the file is not in Unicode. What each column holds, when no title is a number or username that Kani knows.
3. **Check.** Every row says what it would do: new, changes, no change or a problem, with a sentence for each note. Staff can say how the file is read and check it again as often as they like. No account has changed yet.
4. **Save.** Staff say whether people who are in Kani already are changed too, and that rows with problems stay out.
5. **Correct.** The rows with problems can be downloaded, corrected and uploaded again.

`Modules/Sis` reads the file and has the pages. `Modules\Users\Contracts\UploadsAccounts` decides what a row does to an account, by the same rules as the account form.

## Rules that keep it safe

- **A file never gives out rights.** Kani ignores columns for roles, status and passwords. A password column is emptied before anything is stored.
- **The rights of the person who uploaded the file count, again when it is saved.** A unit manager can't add or change anybody outside their units. They learn that a number is taken, but not by whom. Nobody else can save the file.
- **Accounts from the student system don't change**, nor do statuses and usernames.
- **Only what staff have seen is saved.** Each row keeps a fingerprint of its plan. If the account changed in the meantime, the row is left out and says so.
- **The same file twice changes nothing.** People are found by student number, staff number or username, never by name or email. After a stop, saving goes on with the rows that are missing.
- **Empty cells erase nothing.** Email and phone are only filled in where Kani has none, because people can change those themselves. A number that Kani has is never replaced.
- **The lists that staff download can't start a formula in Excel.** Cells such as `=1+1` and numbers that Excel would change get a `'` in front, which Kani removes when the file comes back.
- **Nothing stays for long.** An upload is deleted after 7 days, or 30 days after it was saved. When an account is erased, its rows go too.

## What real files look like

| In the file | What Kani does |
|---|---|
| Commas, semicolons, tabs or `sep=;` | Finds the separator that fits the titles |
| UTF-8 or UTF-16 | Reads it |
| Arabic Windows or ISO letters | Shows the start of the file in each and asks |
| Titles in English, Arabic or Kurdish, with other kinds of ی, ک and ه | Recognises them, see `UploadField::titles()` |
| The name of the university above the titles | Looks for the titles in the first 10 rows |
| One column with the whole name | Splits it into own, father's, grandfather's and family name. "عبد الله" and "نور الدين" stay together |
| `٢٠٢٤٠٠١`, `2,024,001`, `2024001.0`, `="0012"` | Reads the number |
| `241` where Kani has `00241` | Stops the row, and offers to add the zeros when nearly all numbers have the same length |
| `2.02E+11` | Stops the row, because the last digits are gone |
| `????` in a name | Stops the row, because the letters are gone |
| An Excel workbook, whatever its name | Says how to save it as CSV |

A file can have 10 MB and 20,000 rows.

## Speed

With 20,000 invented people in 40 departments, on a 4-core cloud machine, reading and checking took 6 seconds and saving 6 seconds, with at most 97 MB of memory. Checking the same file again took 9 seconds. The number of queries grows with groups of 500 rows, not with rows.

## Tables

`user_uploads` and `user_upload_rows` replace `user_import_batches` and `user_import_rows` in the [reference schema](database/schema/additions/A02-user-upload.sql). Differences: no path or hash of the file, because it is deleted once it is read. No initial passwords. Planned action and result are one status. A row has a fingerprint, and `user_id` has no foreign key.

## Left out

Courses and groups in the file, Excel workbooks, the language of a person, and undoing an upload.
