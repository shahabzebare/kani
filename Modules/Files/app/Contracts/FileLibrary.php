<?php

declare(strict_types=1);

namespace Modules\Files\Contracts;

use Illuminate\Validation\ValidationException;
use Modules\Files\Data\FileData;

/**
 * How other modules keep files.
 *
 * The browser uploads first and gets an id. The form then sends the ids, and the module that saves the form calls
 * attach() and writes its own link table in the same transaction. Uploads that no form saves disappear after a day.
 */
interface FileLibrary
{
    /**
     * Keeps this person's uploads for good.
     *
     * @param  list<string>  $ids
     * @param  string  $linkedAs  the link table, the same name GrantsFileAccess::linkedAs() returns
     * @return array<string, FileData> keyed by file id, in the order of $ids
     *
     * @throws ValidationException when one of them is not an open upload of this person
     */
    public function attach(array $ids, string $linkedAs, int $userId): array;

    /**
     * Keeps a file that the server made or found itself, such as an image inside an imported file. The caller decides
     * which types are allowed.
     *
     * @param  string  $path  a local file, which stays where it is
     * @param  string  $linkedAs  see attach()
     */
    public function add(string $path, string $name, string $linkedAs, int $userId): FileData;

    /**
     * Writes the contents to a local file, for code that has to read them.
     */
    public function copyTo(string $id, string $path): void;

    /**
     * Two files with the same hash have the same contents. Unknown ids are left out of the result.
     *
     * @param  list<string>  $ids
     * @return array<string, string> SHA-256, keyed by file id
     */
    public function hashes(array $ids): array;

    /**
     * Unknown ids are left out of the result.
     *
     * @param  list<string>  $ids
     * @return array<string, FileData> keyed by file id, in the order of $ids
     */
    public function findMany(array $ids): array;

    /**
     * Makes new files with the same contents. No bytes are copied.
     *
     * @param  list<string>  $ids
     * @return array<string, string> new file id, keyed by the old one
     */
    public function duplicate(array $ids, int $userId): array;

    /**
     * Deletes files and, through the foreign key, their rows in the link tables. Deleting what a file is linked to
     * doesn't delete the file, so call this first.
     *
     * @param  list<string>  $ids
     */
    public function delete(array $ids): void;

    /**
     * Opens files one after another, for an archive of many. Files that can't be read, or that a scan found infected, are
     * left out. Close each stream before you ask for the next one.
     *
     * @param  list<string>  $ids
     * @return iterable<string, resource> keyed by file id, in the order of $ids
     */
    public function streams(array $ids): iterable;

    /**
     * The largest upload of the site, in bytes.
     */
    public function maxBytes(): int;
}
