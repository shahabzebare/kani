<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\AccountKeys;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\UploadedPerson;

/**
 * How the Sis module turns the rows of an uploaded file into accounts. The rules are those of the account form, for the
 * person who uploaded the file: nobody gets further with a file than by hand.
 *
 * People are matched by student number, staff number or username, never by name or email. A file can't give a role or a
 * password, can't change a number, a status or a contact that is there already, and can't touch an account that the
 * student system manages. New accounts wait to be activated.
 */
interface UploadsAccounts
{
    /**
     * What identifies a person, cleaned. Two rows of one file that share a number are about the same person.
     */
    public function keys(UploadedPerson $person): AccountKeys;

    /**
     * What would happen, without changing anything. Give it a few hundred people at a time.
     *
     * @param  list<UploadedPerson>  $people  each only once in the whole file
     * @return list<AccountPlan> in the same order
     */
    public function check(array $people, int $staffId): array;

    /**
     * Carries out what check() found. When something has changed since, so that the outcome would be another one, it
     * leaves that person alone and answers with an error. Call it inside a transaction.
     *
     * @param  list<UploadedPerson>  $people
     * @param  list<string>  $seen  the fingerprint of each plan that somebody has agreed to
     * @return list<AccountPlan> in the same order, with the ids of new accounts
     */
    public function save(array $people, array $seen, int $staffId): array;
}
