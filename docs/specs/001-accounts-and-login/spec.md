# Accounts and login

Spec ID: 001 | Status: Draft | Version scope: v1 | Depends on: none (002 Roles and permissions decides who may perform the admin actions here; the notifications spec delivers email and WhatsApp messages; the audit log spec stores audit rows)

## 1. Summary

Every person in Kani has one account: a username, Iraqi multi-part names in Arabic script with an optional Latin form, optional student and staff numbers, an optional email and phone, and a home org unit. People sign in with a username, student or staff number, or email, plus a password. Kani enforces a password policy, slows down and locks out password guessing, and lets people recover access by email, by WhatsApp, or through their department office. Admins create, find, suspend, archive and anonymise accounts, and a site admin can view Kani as another user in a read-only, audited "login as" mode. Microsoft and Google login come later; the tables here are designed so they slot in without changes.

## 2. Users and roles

| Role (from database/01) | What they do in this feature |
| --- | --- |
| site_admin | Everything below for every account; sets the site password, lockout and session policy; the only role that can "login as", anonymise or hard-delete |
| registrar | Creates and edits accounts, resets passwords, suspends, unsuspends, archives, unlocks, exports user lists, for every account except site admins and registrars |
| org_manager | Same as registrar, but only for accounts whose home org unit is inside their org unit subtree, and never for accounts that hold any site or org-unit role |
| org_viewer | Can view and search accounts in their subtree; no changes |
| teacher, assistant | Sign in, manage their own profile; see limited profile data of their course members (rules in 002) |
| student | Signs in, manages own profile, recovers own password |
| guest (not signed in) | Sees the login page, forgot-password page and the language switcher only |

## 3. User stories

### US-1 Sign in with my student number (P1)
As a student, I want to sign in with my student number or username and my password so that I can reach my courses from my phone.

Acceptance scenarios:
1. Given an active account with username `s21034` and student number `21034`, When I enter `21034` and the correct password, Then I am signed in, a new session id is issued, and I land on my dashboard.
2. Given the same account, When I enter `S21034 ` (capital letter, trailing space), Then the identifier is trimmed and lowercased and I am signed in.
3. Given the same account, When my Arabic keyboard sends `٢١٠٣٤` (Arabic-Indic digits), Then it is normalised to `21034` and I am signed in.
4. Given an account with email `ahmed@uoz.edu.krd` that is unique on the site, When I enter `Ahmed@UOZ.edu.krd`, Then I am signed in.
5. Given a wrong password, an unknown identifier, or a suspended account, When I submit, Then I see the same message "Invalid login, please try again" with no hint about which part was wrong, and the response time does not differ by more than 50 ms between the three cases (a dummy hash check runs for unknown users).
6. Given I was on `/courses/412/assignments/9` when my session expired, When I sign in again, Then I return to that page; a `return_to` pointing to another host is ignored and I go to my dashboard.

### US-2 Change a temporary password on first sign-in (P1)
As a new student who received a temporary password from the department office, I want to be made to set my own password on first sign-in so that nobody else knows it.

Acceptance scenarios:
1. Given my account has `must_change_password = true`, When I sign in, Then every page except "Change password" and "Sign out" redirects to "Change password" with the message "You must change your password to continue."
2. Given I am on that page, When I enter a new password equal to the temporary one, Then I see "The new password must be different from the current one."
3. Given I enter a valid new password twice, When I save, Then the flag is cleared, my other sessions end, and I continue to my dashboard.

### US-3 Reset my forgotten password by email or WhatsApp (P1)
As a student who forgot my password, I want a reset link sent to the email or WhatsApp number on my account so that I can get back in without visiting the office.

Acceptance scenarios:
1. Given an active account with a verified phone `+9647501234567` (WhatsApp allowed) and no email, When I submit my student number on "Forgot password", Then a WhatsApp message with a one-time link is queued, and the page shows the generic text "If an account matches, we have sent a reset link to the contact details on file. If nothing arrives in 10 minutes, contact your department office."
2. Given an account with both a verified email and a verified WhatsApp phone, When I request a reset, Then the same link is sent on both channels.
3. Given an unknown identifier, When I submit, Then I see exactly the same text and no message is sent.
4. Given I received a link 61 minutes ago and the site reset lifetime is 60 minutes, When I open it, Then I see "This link has expired. Request a new one." with a button to the forgot-password page.
5. Given a valid link, When I set a new password that passes the policy, Then the link stops working, all my sessions and API tokens are ended, any lockout is cleared, and I am signed in.
6. Given I already requested a reset 3 times in the last 60 minutes, When I request again, Then no new message is sent and the page still shows the generic text.

### US-4 Department office resets a student's password (P1)
As an org_manager (department office), I want to reset a student's password and print a temporary one so that students without working email or WhatsApp can get back in.

Acceptance scenarios:
1. Given I am org_manager for "Department of Computer Science" and the student's home org unit is that department, When I choose "Reset password > Temporary password", Then Kani shows a 10-character temporary password once (alphabet without `0 O o 1 l I`), sets `must_change_password = true`, ends all the student's sessions, and writes an audit row.
2. Given the same, When I choose "Reset password > Send link", Then the student receives the same link as US-3 on every verified channel.
3. Given the student belongs to "Department of Physics", When I open their account, Then the reset action is not offered and a direct request returns 403.
4. Given the target account holds org_manager anywhere, When I (org_manager) try to reset it, Then the request returns 403.
5. Given a temporary password issued 8 days ago and not yet used, When the student signs in with it, Then sign-in fails with the generic message (temporary passwords expire after 7 days).

### US-5 Slow down password guessing (P1)
As a site admin, I want repeated wrong passwords to lock an account briefly so that guessing is impractical, without letting anyone lock out a whole class before an exam.

Acceptance scenarios:
1. Given the defaults (threshold 10 failures in 15 minutes, lock 15 minutes), When 10 wrong passwords are entered for `s21034` within 15 minutes, Then the account is locked until 15 minutes after the 10th failure and the owner is notified on their verified channels.
2. Given the account is locked, When the correct password is entered, Then sign-in fails with "Too many attempts. Try again in 15 minutes." (the same text appears for unknown identifiers that hit the throttle).
3. Given 9 failures at 08:00 to 08:05 and no more until 08:21, When a 10th failure happens at 08:21, Then the counter restarted at 08:20 (window passed) and the account is not locked.
4. Given a locked account, When the owner completes a password reset, or a registrar presses "Unlock", Then the lock and counter are cleared.
5. Given one IP address makes 5 failed attempts for the same identifier within 1 minute, When it tries a 6th, Then that IP plus identifier is throttled for 1 minute regardless of the account lock state.

### US-6 Change my password (P1)
As any user, I want to change my password and choose to sign out my other devices so that I stay in control after using a lab computer.

Acceptance scenarios:
1. Given I enter a wrong current password, When I save, Then I see "Current password is incorrect" and the failure counts towards lockout.
2. Given the site password history limit is 3 and I try my previous password, When I save, Then I see "You have used this password recently. Choose another."
3. Given I save a valid new password, When the change succeeds, Then all my other sessions end (site setting "sign out other sessions on password change", default on) and I stay signed in on this device.

### US-7 Choose my language, time zone and look (P1)
As a user, I want to pick my interface language, time zone, theme and interface style so that Kani reads naturally to me.

Acceptance scenarios:
1. Given I choose Sorani (`ckb`), When the page reloads, Then the interface is right-to-left, all numbers, dates and times use Western digits, and my choice is saved to my account and used on every device.
2. Given the site time zone is `Asia/Baghdad` and I set mine to `Europe/Berlin`, When I view a deadline stored as `2027-01-10 21:00 UTC`, Then I see `10 Jan 2027, 22:00` with the label `(Europe/Berlin)`; a user on the site zone sees `11 Jan 2027, 00:00` with no label.
3. Given the site admin has forced the site time zone, When I open preferences, Then the time zone field is shown read-only with the forced zone.
4. Given I am not signed in, When I pick Kurmanji on the login page, Then the login pages switch to Kurmanji and, after I sign in, my saved account language wins.

### US-8 Keep my contact details current (P2)
As a user, I want to update my email, phone and photo so that reset links and notifications reach me.

Acceptance scenarios:
1. Given I change my email to `new@uod.ac`, When I save, Then the old email stays active and a confirmation link is sent to the new address; the change applies only after I open the link within 24 hours.
2. Given I add phone `0750 123 4567`, When I save, Then it is stored as `+9647501234567`, a 6-digit code is sent by WhatsApp, and the phone becomes verified only after I enter the code (3 tries, 10 minutes).
3. Given my names and student number come from the SIS, When I open my profile, Then those fields are read-only with the note "Managed by the student information system."

### US-9 Create an account with an Iraqi name (P1)
As a registrar, I want to create an account with four Arabic-script name parts and an optional Latin form so that names match the university's official records.

Acceptance scenarios:
1. Given I enter given name `ئاکام`, father `محمد`, grandfather `علی`, family `زاخۆیی`, Latin `Akam Mohammed Ali Zakhoyi`, username `akam.m`, home unit "Department of Law", When I save with "Send activation link", Then the account is created with status `pending` and an activation link valid for 7 days is sent on every channel given.
2. Given the username `akam.m` already exists, When I save, Then I see "This username is taken" and nothing is created.
3. Given I enter only a given name, When I save, Then I see "Father's name is required" (minimum is given name plus father's name).
4. Given site name format "three parts", When the account is shown in an Arabic-script locale, Then the display name is `ئاکام محمد زاخۆیی`; in English it is `Akam Mohammed Zakhoyi`.

### US-10 Find accounts fast (P1)
As a registrar, I want to search by any name part in either script, by student or staff number, username, email or phone so that I can answer a student at the counter in seconds.

Acceptance scenarios:
1. Given a user named `أحمد` stored with hamza, When I search `احمد`, Then the user is found (Arabic letter variants are normalised).
2. Given a user with family name containing `ك` (Arabic kaf), When I search with `ک` (Kurdish keheh), Then the user is found.
3. Given 30,000 accounts, When I search `21034`, Then results return in under 300 ms at p95.
4. Given filters status `suspended` and home unit "College of Engineering", When I apply them, Then only suspended accounts in that college and its departments are listed, and "Export" downloads the same list as XLSX.

### US-11 Suspend and restore an account (P1)
As a registrar, I want to suspend an account so that the person cannot sign in while a case is open, without losing any data.

Acceptance scenarios:
1. Given an active student signed in on two devices, When I suspend with reason "Unpaid fees hold", Then both sessions end within the next request, sign-in shows the generic invalid-login message, and course memberships, grades and submissions are unchanged.
2. Given I try to suspend my own account or a site admin's account, When I submit, Then the action is refused.
3. Given a suspended account, When I press "Restore", Then status returns to `active` and the person can sign in with the same password.

### US-12 Archive and anonymise (P2)
As a site admin, I want to archive graduates and anonymise accounts on a lawful erasure request so that records stay correct without keeping personal data longer than needed.

Acceptance scenarios:
1. Given a graduated student, When a registrar archives the account, Then sign-in is blocked, the account disappears from pickers and participant lists of active courses, and all grades, submissions and attempts stay linked to it.
2. Given an archived account, When a site admin anonymises it and types the confirmation word, Then names become `Former user 48213` (the account id), email, phone, photo, preferences and Latin names are cleared, student and staff numbers are kept only if the site setting "Keep numbers on anonymise" is on (default on, transcripts need them), and the action cannot be undone.
3. Given an account created by mistake 2 days ago with no course activity and no audit rows as actor, When a site admin chooses "Delete permanently", Then the row is removed. Given any academic record exists, Then "Delete permanently" is not offered.

### US-13 Login as a user for support (P2)
As a site admin, I want to see Kani exactly as a given user sees it so that I can solve "I can't see my quiz" calls quickly.

Acceptance scenarios:
1. Given I am a site admin, When I choose "Login as" on student `s21034` and enter the reason "Ticket 5512", Then I see Kani as that student with a persistent banner "Viewing as Ahmed Mohammed Ali (read-only). Return to my account." and an audit row is written.
2. Given I am viewing as the student, When I try to submit an assignment, start a quiz attempt, post, change a password or any other change, Then the request is refused with "Read-only while viewing as another user".
3. Given I press "Return to my account", Then I am back in my own session without signing in again, and the end time is audited.
4. Given 60 minutes pass, When I make my next request, Then the login-as ends automatically and I return to my own session.
5. Given the target is another site admin, or an archived or anonymised account, When I try, Then "Login as" is not offered and a direct request returns 403.

### US-14 See and end my sessions (P3)
As a user, I want to see where I am signed in and end other sessions so that a forgotten lab computer does not stay signed in.

Acceptance scenarios:
1. Given I am signed in on my phone and a lab PC, When I open "Devices", Then I see 2 rows with device type, browser, IP and last activity time, and the current one is marked.
2. Given I press "Sign out" on the lab PC row, Then that session ends at its next request.

### US-15 Keep my Moodle password after migration (P1)
As a student whose account was imported from the university's Moodle, I want my old password to work so that migration does not mean a mass password reset.

Acceptance scenarios:
1. Given an imported hash starting with `$6$rounds=10000$` (Moodle SHA-512 crypt), When I sign in with the right password, Then sign-in succeeds and the hash is replaced with a current Kani hash in the same request.
2. Given an imported bcrypt hash `$2y$10$...`, When I sign in, Then it succeeds and is rehashed if the cost differs from Kani's.
3. Given the Moodle site used password peppers and the pepper was supplied at import, When I sign in, Then the password is checked as password + pepper; if no pepper was supplied, my account was imported with `must_reset_password` and I am asked to use "Forgot password".

## 4. Functional requirements

### 4.1 Account record and names

- FR-001: The system MUST store exactly one account row per person, identified by `id`, with a unique `username`.
- FR-002: Usernames MUST be 2 to 100 characters, lowercase ASCII letters, digits and `. _ @ -`, starting with a letter or digit. Input MUST be trimmed, lowercased and have Arabic-Indic and Extended Arabic-Indic digits converted to Western digits before validation and lookup.
  Moodle: `clean_param_value_username()` in `public/lib/classes/param.php` keeps `[-.@_a-z0-9]` and lowercases; `user/editadvanced_form.php` rejects uppercase and taken usernames. Kani adds digit normalisation because Arabic and Kurdish phone keyboards send Arabic-Indic digits.
- FR-003: An account MUST have `given_name` and `father_name` in Arabic script; `grandfather_name` and `family_name` are optional. Each part MAY have a Latin form (`*_latin`). Each part MUST be 1 to 100 characters after trimming and collapsing inner spaces.
  Kani differs: Moodle has `firstname`/`lastname` (100 chars each) plus `middlename`, `alternatename` and phonetic names (`public/lib/db/install.xml`, table `user`), and requires first name, last name and email (`user_not_fully_set_up()` in `public/lib/moodlelib.php`). Iraqi official names are three or four parts (own, father, grandfather, family or tribe) and arrive in Arabic script from the SIS.
- FR-004: The system MUST compute display names from the parts using the site setting `name_format` (`two` = given + father; `three` = given + father + family, or grandfather when family is empty; `full` = all parts present). Default `three`.
- FR-005: In Arabic-script locales (`ar`, `ckb`, `kmr-Arab`) the Arabic-script parts MUST be shown. In Latin-script locales (`kmr`, `en`) the Latin parts MUST be shown when `given_name_latin` is present, otherwise the Arabic-script parts.
  Moodle: `fullnamedisplay` setting in `public/admin/settings/users.php` (default `language`), rendered by `fullname()`.
- FR-006: Default sort order for people lists MUST be given, father, grandfather, family name using the ICU collation for the viewer's script. Kani differs: Moodle sorts by last name; Iraqi class lists are sorted by first name.
- FR-007: The account MAY hold a `student_number` and a `staff_number`, each unique when present, 1 to 40 characters from `A-Z a-z 0-9 . _ / -`, stored with Western digits. A person who is both staff and student (a lecturer doing a master's degree) MUST be able to hold both on one account.
  Kani differs: Moodle has one non-unique `idnumber` (index `idnumber`, `UNIQUE="false"`), which lets SIS matching hit duplicates.
- FR-008: The account MAY hold `sis_person_id`, the SIS's stable person key, unique when present. SIS sync MUST match on it, never on names or email.
- FR-009: Email MUST be optional. When present it MUST be a valid address, compared case-insensitively, and unique among non-anonymised accounts.
  Kani differs: Moodle requires email and, with `allowaccountssameemail` off (default), blocks duplicates case-insensitively (`user/editadvanced_form.php`). Many students in the region have no working university email.
- FR-010: Phone MUST be optional, stored in E.164 (`+9647501234567`). Local input `0750 123 4567`, `750 123 4567` and `00964...` MUST normalise to E.164 with default country Iraq (+964). Phone MUST NOT be unique (families share phones).
- FR-011: Every account MUST have a `home_org_unit_id` (nullable only for site-level service accounts) used to scope org_manager and org_viewer actions (002).
- FR-012: Fields supplied by SIS sync (names, numbers, `sis_person_id`, home org unit, and email when the SIS sends one) MUST be read-only in the interface while `managed_by = sis`; registrars and site admins MAY unlock a single account by setting `managed_by = manual`, which is audited.
  Moodle: per-auth-plugin field locks `field_lock_*` (`public/lib/authlib.php`, `auth_plugin_base`).
- FR-013: The account MUST have a `status`: `pending`, `active`, `suspended`, `archived` (state machine in "Business rules", 5.1). Only `active` accounts can sign in.
- FR-014: Users MAY upload a profile photo (JPEG, PNG or WebP, at most 2 MB, at least 128 x 128 px). The system MUST crop it square, strip metadata, and store 64 px and 256 px versions. Site setting `allow_profile_photos` (default on) MAY disable uploads.
  Moodle: `disableuserimages` in `public/admin/settings/security.php`.

### 4.2 Sign-in

- FR-015: The sign-in form MUST accept one identifier field and a password. The identifier MUST be resolved in this order: username, student number, staff number, email (email only when exactly one non-anonymised account has it).
  Moodle: `authenticate_user_login()` in `public/lib/moodlelib.php` tries username, then email when `authloginviaemail` is on and the email is unique (`count($users) === 1`).
- FR-016: Wrong password, unknown identifier, `pending`, `suspended` and `archived` accounts MUST all return the same message and HTTP status. For unknown identifiers the system MUST still run one password hash verification against a fixed dummy hash.
  Moodle: `login/index.php` shows `invalidlogin` for every failure except lockout and reCAPTCHA; suspended users get `AUTH_LOGIN_SUSPENDED` but the same visible text.
- FR-017: On success the system MUST regenerate the session id, record `last_login_at` and `last_login_ip`, reset the failure counter, and fire `UserLoggedIn`.
  Moodle: `\core\session\manager::login_user()` calls `session_regenerate_id(true)`; `login_attempt_valid()` in `public/lib/authlib.php` unlocks; `complete_user_login()` triggers `\core\event\user_loggedin`.
- FR-018: The sign-in form MUST be CSRF-protected. Moodle: `\core\session\manager::validate_login_token()`.
- FR-019: After sign-in the user MUST go to the saved `return_to` path only if it is a relative path on this site; otherwise to their home page.
  Moodle: `core_login_get_return_url()` in `public/login/lib.php` accepts `wantsurl` only when it starts with `$CFG->wwwroot`.
- FR-020: When `must_change_password` is true, every route except change password, sign out and language switch MUST redirect to change password.
  Moodle: user preference `auth_forcepasswordchange`, enforced in `complete_user_login()`; a password of `changeme` sets it in `auth/manual/auth.php` `user_login()`.
- FR-021: When the site setting `check_policy_on_login` is on (default off) and a correct password fails the current policy, the system MUST set `must_change_password = true` and fire `PasswordPolicyFailedOnLogin`.
  Moodle: `passwordpolicycheckonlogin` in `authenticate_user_login()` sets `auth_forcepasswordchange` and triggers `\core\event\user_password_policy_failed`.
- FR-022: The login page MUST offer a "Show password" toggle and a language switcher with all 5 locales, and MUST NOT remember the username in a cookie unless the user ticks "Remember my username" (site setting `remember_username`: `off`, `optional` default, `always`).
  Moodle: `rememberusername` (default 2 = optional) in `public/admin/settings/security.php`.

### 4.3 Throttling and lockout

- FR-023: The system MUST throttle by IP plus normalised identifier: at most 5 failed attempts per minute; further attempts get "Too many attempts. Try again in N minutes." without checking the password.
- FR-024: The system MUST lock an account after `lockout_threshold` failed password checks within `lockout_window`, for `lockout_duration`. Defaults: 10, 15 minutes, 15 minutes. Allowed threshold values: 0 (off), 5, 10, 20, 50. Duration MUST be at least 1 minute; 0 is not allowed (no permanent locks).
  Moodle: `login_attempt_failed()` and `login_lock_account()` in `public/lib/authlib.php`; defaults `lockoutthreshold` 0 (off), `lockoutwindow` 1800 s, `lockoutduration` 1800 s, where duration 0 means locked forever. Kani differs: on by default, shorter, never permanent, because a permanent or long lock lets anyone lock a student out before an exam.
- FR-025: The failure counter MUST restart when the previous failure is older than the window (`now - last_failure > window` sets count to 0 before adding 1).
  Moodle: `if (time() - $last > $CFG->lockoutwindow) $count = 0;` in `login_attempt_failed()`.
- FR-026: Counter updates MUST be atomic (Redis `INCR` with TTL), so parallel requests cannot undercount. Moodle: takes a lock `core_failed_login_count_lock` per user for up to 10 s.
- FR-027: When an account becomes locked (not on repeat locks while already locked) the system MUST notify the owner on every verified channel with the unlock time and a link to reset the password.
  Moodle: `login_lock_account()` emails an unlock link with a 15-character secret (`login/unlock_account.php`). Kani differs: the reset link is the unlock path, so there is one recovery flow.
- FR-028: A lock MUST be cleared by: expiry, a successful password reset, an admin "Unlock", or a successful password change.
  Moodle: `core_login_process_password_set()` and `login/change_password.php` both call `login_unlock_account()`.
- FR-029: Site admins MAY mark an account `lockout_exempt` (service accounts). Moodle: preference `login_lockout_ignored`.
- FR-030: Lockout and throttling MUST NOT reveal whether an identifier exists: unknown identifiers that hit the IP throttle get the same "Too many attempts" text.

### 4.4 Passwords

- FR-031: Password rules MUST be: length 8 to 128 Unicode characters by default (site minimum configurable 8 to 64); not equal (case-insensitive) to the username, student number, staff number, email local part or phone digits; not in the bundled list of 10,000 common passwords; not among the last `password_history` passwords (default 0 = off, maximum 10).
  Moodle: `\core\authentication\password::get_policy_errors()` checks `minpasswordlength` (8), `minpassworddigits` (1), `minpasswordlower` (1), `minpasswordupper` (1), `minpasswordnonalphanum` (1), `maxconsecutiveidentchars` (0); `MAX_PASSWORD_CHARACTERS` is 128; reuse via `\core\user::is_previously_used_password()` with `passwordreuselimit` (0).
- FR-032: Character-class rules (digits, lower, upper, symbols) MUST be off by default and MAY be enabled by the site admin. Kani differs: Arabic and Kurdish letters have no upper or lower case, so Moodle's default `[[:upper:]]` and `[[:lower:]]` rules force students to use Latin letters; length plus a common-password list is the stronger rule (NIST SP 800-63B).
- FR-033: Before hashing and before verifying, passwords MUST be normalised to Unicode NFKC and Arabic-Indic digits converted to Western digits. For imported Moodle hashes the system MUST verify the raw password first, then the normalised one.
- FR-034: New passwords MUST be hashed with Laravel's configured hasher (bcrypt cost 10 or argon2id, decided by load test, see "Performance and Octane notes"). On successful sign-in the system MUST rehash when the stored hash uses another algorithm or cost.
  Moodle: `\core\authentication\password::validate()` rehashes legacy bcrypt to SHA-512 crypt (`$6$rounds=10000$`) and rehashes when a newer pepper exists.
- FR-035: The password checker MUST verify `$6$` (SHA-512 crypt) and `$2y$` (bcrypt) hashes with PHP `password_verify()` directly, bypassing Laravel's bcrypt algorithm guard, so imported Moodle hashes work. When an import supplied Moodle peppers, it MUST also try password + each pepper, newest first.
- FR-036: Change password MUST require the current password (except when forced after a temporary password, where the temporary password was just entered), the new password twice, a new password different from the current one, and policy compliance.
  Moodle: `login/change_password_form.php` `validation()` errors `invalidlogin`, `passwordsdiffer`, `mustchangepassword`, `errorpasswordreused`, policy message.
- FR-037: After any password change the system MUST end all other sessions when site setting `logout_on_password_change` is on (default on); otherwise offer a "Sign out other devices" checkbox. API tokens MUST be revoked on password reset and on admin reset, and MAY be revoked on voluntary change via a checkbox.
  Moodle: `passwordchangelogout` (default 1) and `passwordchangetokendeletion` (default 0); the user can tick `logoutothersessions` and `signoutofotherservices`.
- FR-038: Password changes MUST record `password_changed_at` and add the old hash to history when history is on. Moodle: `auth_manual_passwordupdatetime` preference; `add_password_history()` stores a fresh SHA-512 hash and trims to the limit.
- FR-039: Password expiry MUST NOT exist in v1. Kani differs: Moodle manual auth supports `expiration` and `expirationtime` (default 30 days when enabled); forced periodic changes lower security and cause support calls.

### 4.5 Password reset

- FR-040: Self-service reset MUST take one identifier (FR-015 resolution), never reveal whether it matched, and send a single-use link on every verified channel of an `active` account: email if `email_verified_at` is set, WhatsApp if `phone_verified_at` is set and `whatsapp_allowed` is true.
  Moodle: `core_login_process_password_reset()` in `public/login/lib.php`; with `protectusernames` on (default 1) it shows `emailpasswordconfirmmaybesent` whatever happened. Kani differs: always protected, and WhatsApp is a channel.
- FR-041: Reset tokens MUST be 32 random bytes, sent once in the link, and stored only as a SHA-256 hash. Kani differs: Moodle stores the plain 32-character token in `user_password_resets.token`.
- FR-042: A new request MUST replace any open token for the account. At most 3 reset messages per account per 60 minutes and 10 per IP per 60 minutes; further requests silently send nothing.
  Moodle: `core_login_generate_password_reset()` deletes old tokens; a valid open request is re-sent once (`timererequested`), then `PWRESET_STATUS_ALREADYSENT` stops more emails.
- FR-043: Reset links MUST expire after `reset_link_lifetime` (default 60 minutes; allowed 15, 30, 60, 120, 240). Kani differs: Moodle default `pwresettime` is 30 minutes; WhatsApp and university mail servers in the region often deliver late.
- FR-044: Completing a reset MUST: delete the token, set the new password, add history, clear `must_change_password`, clear any lock, end all sessions and API tokens, sign the user in, and fire `PasswordReset`.
  Moodle: `core_login_process_password_set()` does the same set (minus token revocation unless configured) and calls `complete_user_login()`.
- FR-045: Accounts with no verified channel MUST get no message; the generic text tells them to contact their department office.
- FR-046: Admin reset (registrar, org_manager in scope, site_admin) MUST offer two methods: "Send link" (as FR-040, bypassing the per-account rate limit once) and "Temporary password" (10 characters from `ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789`, shown once, valid 7 days, forces change on first use). Both MUST end all sessions and API tokens and write an audit row.
  Kani differs: Moodle's admin path generates a password and emails it in plain text (`setnew_password_and_mail()` in `public/lib/moodlelib.php`); the department-office path does not exist.
- FR-047: Temporary passwords and activation links MUST NOT be sent by email or WhatsApp in plain text as passwords; only links are sent. Printed slips MAY carry the temporary password.

### 4.6 Account lifecycle

- FR-048: Creating an account MUST offer: "Send activation link" (status `pending`, link valid 7 days, user sets own password) or "Set temporary password" (status `active`, `must_change_password = true`).
  Moodle: `createpassword` option queues `send_new_user_passwords_task` which emails a generated plain-text password.
- FR-049: Activation links MUST be resendable by registrar or org_manager in scope; a resend invalidates the previous link.
- FR-050: Suspending MUST require a reason (1 to 500 characters), set `suspended_at`, `suspended_by`, end all sessions and revoke API tokens. An actor MUST NOT suspend themselves or a site admin.
  Moodle: `admin/user.php` suspend action skips site admins and self and calls `destroy_user_sessions()`; `user/editadvanced.php` forces logout when `suspended` changes to 1.
- FR-051: Restoring a suspended account MUST set status `active` and keep the password.
- FR-052: Archiving MUST set status `archived`, end sessions, revoke tokens, hide the account from user pickers and from participant lists of non-archived courses, and keep every course membership, grade, submission and attempt.
  Kani differs: Moodle `delete_user()` calls `grade_user_delete()` (grades removed; only history kept), `enrol_user_delete()`, `role_unassign_all()`, and deletes group and cohort memberships, preferences and password history. Universities must keep graduates' grades.
- FR-053: Anonymising MUST be site_admin only, allowed only on `archived` accounts, require typing the word shown, and irreversibly replace names with `Former user {id}` (all parts and Latin parts set to null except `given_name`), clear email, phone, photo, preferences, `sis_person_id`, and username (set to `former-{id}`); keep student and staff numbers only if `keep_numbers_on_anonymise` is on (default on). It MUST set `anonymised_at`.
  Moodle: `delete_user()` rewrites username to `email.timestamp`, email to `md5(username)`, clears `idnumber`.
- FR-054: Permanent deletion MUST be site_admin only and allowed only when the account has no course membership with any activity, no submissions, attempts or grades, and no audit rows as actor. Otherwise the action MUST NOT be offered.
- FR-055: The system MUST always keep at least one `active` site admin: suspending, archiving, anonymising, deleting or demoting the last one MUST be refused (rule shared with 002).
  Moodle: `delete_user()` refuses local site admins; `admin/roles/admins.php` refuses removing yourself.

### 4.7 Profile and preferences

- FR-056: Users MUST be able to edit their own email, phone, photo, locale, time zone (unless forced), theme (`paper`, `night`, `system`), interface style (`classic`, `modern`) and home page (`dashboard`, `my_courses`).
  Moodle: `public/user/edit.php`, `user/language.php`, `user/defaulthomepage.php`; preferences as strings in `user_preferences`.
- FR-057: Email changes MUST be confirmed through a link to the new address valid 24 hours; until confirmed the old email stays. Moodle: `emailchangeconfirmation` (default 1), preference `newemail` with `newemailattemptsleft` = 3 (`user/emailupdate.php`).
- FR-058: Phone changes MUST be verified with a 6-digit WhatsApp code (3 attempts, 10 minutes, at most 3 codes per hour). An unverified phone MUST NOT be used for reset.
- FR-059: Locale MUST be one of `ckb` (Sorani), `kmr-Arab` (Badini), `kmr` (Kurmanji, Latin), `ar`, `en`. Resolution order: signed-in user's `locale` > locale chosen on the login page (session) > best match from `Accept-Language` > site default locale.
  Moodle: `user.lang` (default `en`); `$SESSION->lang` is cleared on login so the user's language wins (`login/index.php`, `set_login_session_preferences()`).
- FR-060: Time zone MUST be an IANA name or null (null = site zone). Site default `Asia/Baghdad`. Site setting `force_timezone` MAY override every user. All timestamps MUST be stored as UTC `timestamptz` and shown in the effective zone; a zone label MUST be shown when the effective zone differs from the site zone.
  Moodle: `user.timezone` default `99` = server zone; `$CFG->forcetimezone` overrides (`\core_date::get_user_timezone()` in `public/lib/classes/date.php`).
- FR-061: All numbers, dates and times MUST use Western digits in every locale (for example `Intl` locale `ar-IQ-u-nu-latn`, `ckb-u-nu-latn`).
- FR-062: Profile visibility: other users MUST see only display name and photo, unless 002 grants them identity fields (student number, email, phone) for people in their courses or scope.
  Moodle: `showuseridentity`, `hiddenuserfields`, `moodle/site:viewuseridentity` (teacher, editingteacher, manager).

### 4.8 Sessions

- FR-063: Sessions MUST be stored in Redis with idle timeout `session_idle_minutes` (default 480, matching Moodle's `sessiontimeout` 8 hours) and a warning 20 minutes before expiry offering "Stay signed in".
  Moodle: `sessiontimeout` 8 h, `sessiontimeoutwarning` 20 min (`public/admin/settings/server.php`).
- FR-064: The system MUST keep a `user_sessions` metadata row per session (no payload) so it can list, end one, end all, and enforce limits.
- FR-065: Site setting `max_sessions_per_user` (default 0 = unlimited) MUST, when above 0, end the oldest sessions after a new sign-in. Moodle: `apply_concurrent_login_limit()` sorts by `timecreated` and destroys the oldest beyond `limitconcurrentlogins`.
- FR-066: "Keep me signed in" MAY be offered (site setting, default off) with a 14-day remember token; it MUST be off on accounts with any site or org-unit role. Kani differs: Moodle has no remember-me; shared lab computers make it risky by default.
- FR-067: Sign out MUST invalidate the session and its `user_sessions` row and fire `UserLoggedOut`.
- FR-068: Users SHOULD see their sessions and end any one (US-14).
- FR-069: The system SHOULD notify a user (in-app and email) when they sign in from a device and IP not seen in the last 90 days. Moodle: `complete_user_login()` queues `\core\task\send_login_notifications` when the IP changed and the username cookie differs.

### 4.9 Login as

- FR-070: Only site admins MUST be able to start login-as in v1. The target MUST be `active`, not the actor, not a site admin, and not anonymised. A reason (3 to 200 characters) MUST be given.
  Moodle: `\core\session\loginas_helper::get_context_user_can_login_as()` allows site admins any user except deleted, self, or when already logged in as; non-admins need `moodle/user:loginas` (manager archetype) and can never target admins; course-level login-as requires the target to be enrolled and, in separate groups mode, in a shared group.
- FR-071: While logged in as, every state-changing request (any non-GET request except "Return to my account" and sign out) MUST be refused with 403 and the message "Read-only while viewing as another user". Kani differs: Moodle lets the admin act fully as the user, including submitting work, which later causes disputes.
- FR-072: Login-as MUST NOT be nestable, MUST end after 60 minutes, and MUST end on sign out.
- FR-073: "Return to my account" MUST restore the actor's own session without signing in again. Kani differs: Moodle's `course/loginas.php` calls `require_logout()` and sends the admin back to the login page.
- FR-074: Every audit row and domain event written during login-as MUST carry `real_actor_id` (the admin) as well as `actor_id` (the target). Moodle: `logstore_standard_log.realuserid` "real user id when logged-in-as"; event `\core\event\user_loggedinas`.
- FR-075: A banner MUST be visible on every page during login-as, in both interface styles, with the target's name and the return button.

## 5. Business rules and calculations

### 5.1 Account status

```mermaid
stateDiagram-v2
    [*] --> pending: created with activation link
    [*] --> active: created with temporary password, SIS or import
    pending --> active: user sets password via link
    pending --> archived: registrar archives unused account
    active --> suspended: suspend (reason required)
    suspended --> active: restore
    active --> archived: archive
    suspended --> archived: archive
    archived --> active: restore (site_admin or registrar)
    archived --> anonymised: anonymise (site_admin, irreversible)
    anonymised --> [*]
```

`anonymised` is not a status value; it is `status = archived` plus `anonymised_at IS NOT NULL`. Only `active` can sign in. The lock (section 5.3) is a separate flag on `active` accounts and is not a status.

### 5.2 Identifier normalisation

`normalise_identifier(s) = lower(convert_digits(trim(nfkc(s))))`, where `convert_digits` maps U+0660 to U+0669 and U+06F0 to U+06F9 to `0` to `9`.

### 5.3 Lockout

On each failed password check for account `a` at time `t`:

```
if a.lockout_exempt or threshold == 0: stop
if t - last_failure(a) > window: count = 0
count = count + 1; last_failure(a) = t
if count >= threshold and not locked(a):
    a.locked_until = t + duration; notify owner
```

Counters live in Redis key `login:fail:{user_id}` with TTL = window. `locked_until` is stored on the account so admins can see it. `locked(a) = locked_until > now()`.

IP throttle: key `login:ip:{ip}:{sha1(identifier)}`, 5 failures per 60 seconds (Laravel `RateLimiter`).

### 5.4 Reset and activation lifetimes

| Item | Default | Allowed | Single use | Stored as |
| --- | --- | --- | --- | --- |
| Self-service reset link | 60 min | 15, 30, 60, 120, 240 min | Yes | SHA-256 of token |
| Admin "send link" reset | same as above | same | Yes | SHA-256 |
| Temporary password | 7 days | fixed | Until changed | Password hash + `temp_password_expires_at` |
| Activation link | 7 days | fixed | Yes | SHA-256 |
| Email change link | 24 h | fixed | Yes | SHA-256 |
| Phone code | 10 min, 3 tries | fixed | Yes | SHA-256 of code |

Rate limits: reset 3 per account per 60 min, 10 per IP per 60 min; phone codes 3 per account per 60 min.

### 5.5 Display name

```
parts(locale) = latin parts if locale in {kmr, en} and given_name_latin not null, else arabic parts
two   = given + father
three = given + father + (family ?? grandfather)
full  = given + father + grandfather? + family?
```

Empty parts are skipped; parts joined by one space.

### 5.6 Search normalisation

`name_search` is maintained by the Actions that change names or identifiers: NFKC, remove tatweel U+0640 and harakat U+064B to U+0652 and U+0670, map `أ إ آ ٱ` to `ا`, `ى` and `ي` to `ی` (U+06CC), `ك` to `ک` (U+06A9), `ة` to `ه`, Arabic-Indic digits to Western, Latin to lowercase, collapse spaces. It concatenates all name parts in both scripts, username, numbers, email and phone digits. Search input goes through the same function, then a trigram match.

### 5.7 Time zone

Iraq uses UTC+3 with no daylight saving since 2008. Storage is UTC. Effective zone = `force_timezone ?? user.timezone ?? site_timezone`.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Sign in, sign out, change own password, reset own password | any account | own |
| Edit own email, phone, photo, preferences | any active account | own |
| Edit own names and numbers | nobody (SIS or admin owns them) | n/a |
| View account details (names, numbers, contacts, status, last login) | site_admin, registrar | site |
| | org_manager, org_viewer | home org unit in their subtree |
| Create account | site_admin, registrar | site |
| | org_manager | home org unit in subtree |
| Edit another account's names, numbers, contacts, home unit | site_admin, registrar | site (not site admins or registrars, except by site_admin) |
| | org_manager | subtree; target holds no site or org-unit role |
| Reset password (link or temporary), resend activation, unlock | same as edit | same |
| Suspend, restore | same as edit | same; never self, never a site admin |
| Archive | site_admin, registrar | site |
| Anonymise, permanent delete | site_admin | site |
| Set `lockout_exempt`, unlock SIS field lock | site_admin (exempt); site_admin, registrar (field lock) | site |
| Export user list (XLSX) | site_admin, registrar | site |
| | org_manager | subtree |
| Login as | site_admin | site; target not a site admin |
| Change site password, lockout and session settings | site_admin | site |

## 7. Data model

PostgreSQL. One database per university; no university column. Extensions: `citext`, `pg_trgm`.

### 7.1 `users`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| username | citext NOT NULL | UNIQUE; CHECK `username ~ '^[a-z0-9][a-z0-9._@-]{1,99}$'` |
| password | text NULL | NULL for pending, SSO-only (later) and anonymised accounts |
| must_change_password | boolean NOT NULL DEFAULT false | |
| temp_password_expires_at | timestamptz NULL | set with a temporary password |
| password_changed_at | timestamptz NULL | |
| given_name | text NOT NULL | CHECK length 1 to 100 |
| father_name | text NULL | required by validation unless anonymised; CHECK length <= 100 |
| grandfather_name, family_name | text NULL | CHECK length <= 100 |
| given_name_latin, father_name_latin, grandfather_name_latin, family_name_latin | text NULL | CHECK length <= 100 |
| name_search | text NOT NULL DEFAULT '' | GIN `gin_trgm_ops` index |
| student_number | text NULL | partial UNIQUE where not null; CHECK `~ '^[A-Za-z0-9._/-]{1,40}$'` |
| staff_number | text NULL | same rules |
| sis_person_id | text NULL | partial UNIQUE where not null |
| email | citext NULL | partial UNIQUE `WHERE anonymised_at IS NULL AND email IS NOT NULL` |
| email_verified_at | timestamptz NULL | |
| phone | text NULL | CHECK `phone ~ '^\+[1-9][0-9]{7,14}$'`; index |
| phone_verified_at | timestamptz NULL | |
| whatsapp_allowed | boolean NOT NULL DEFAULT true | |
| home_org_unit_id | bigint NULL FK `org_units(id)` ON DELETE RESTRICT | index |
| managed_by | text NOT NULL DEFAULT 'manual' | CHECK in (`manual`, `csv`, `sis`, `moodle_import`) |
| status | text NOT NULL DEFAULT 'active' | CHECK in (`pending`, `active`, `suspended`, `archived`); index (`status`) |
| status_reason | text NULL | CHECK length <= 500 |
| status_changed_at | timestamptz NULL | |
| status_changed_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| locked_until | timestamptz NULL | |
| lockout_exempt | boolean NOT NULL DEFAULT false | |
| locale | text NULL | CHECK in (`ckb`, `kmr-Arab`, `kmr`, `ar`, `en`); NULL = site default |
| timezone | text NULL | IANA name validated in the Action; NULL = site zone |
| preferences | jsonb NOT NULL DEFAULT '{}' | keys `theme`, `interface_style`, `home_page`; validated by a laravel-data DTO. JSONB because the set grows with each UI release and is always read whole |
| photo_path | text NULL | storage key of the 256 px version |
| last_login_at | timestamptz NULL | |
| last_login_ip | inet NULL | |
| last_seen_at | timestamptz NULL | updated at most every 5 minutes |
| anonymised_at | timestamptz NULL | CHECK `anonymised_at IS NULL OR status = 'archived'` |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Indexes: (`home_org_unit_id`, `status`); (`status`, `last_seen_at`); trigram on `name_search`.

No `deleted_at`: accounts are archived and anonymised, never soft-deleted, because grades, submissions and attempts point at them with `ON DELETE RESTRICT`.

### 7.2 `password_history`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE CASCADE | index (`user_id`, `created_at` DESC) |
| hash | text NOT NULL | |
| created_at | timestamptz NOT NULL | |

Trimmed to the history limit by the Action that adds a row.

### 7.3 `account_tokens`

One table for reset links, activation links, email-change links and phone codes.

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE CASCADE | |
| purpose | text NOT NULL | CHECK in (`password_reset`, `activation`, `email_change`, `phone_verify`) |
| token_hash | char(64) NOT NULL | UNIQUE (SHA-256 hex) |
| payload | text NULL | new email or new phone for change purposes |
| channels | text[] NOT NULL DEFAULT '{}' | channels used, for support |
| attempts_left | smallint NULL | phone codes only |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | set for admin-initiated tokens |
| requested_ip | inet NULL | |
| expires_at | timestamptz NOT NULL | |
| used_at | timestamptz NULL | |
| created_at | timestamptz NOT NULL | |

Partial UNIQUE (`user_id`, `purpose`) `WHERE used_at IS NULL` (one open token per purpose). Scheduled job deletes rows 7 days after expiry.

### 7.4 `user_sessions`

| Column | Type | Rules |
| --- | --- | --- |
| id | char(64) PK | SHA-256 of the session id (the raw id never stored) |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE CASCADE | index |
| impersonator_id | bigint NULL FK `users(id)` ON DELETE SET NULL | set during login-as |
| ip | inet NULL | |
| user_agent | text NULL | truncated to 500 chars |
| created_at | timestamptz NOT NULL | |
| last_activity_at | timestamptz NOT NULL | updated at most every 5 minutes |

### 7.5 `user_identities` (created by the SSO spec, shown so the account table fits)

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE CASCADE | index |
| provider | text NOT NULL | CHECK in (`microsoft`, `google`, later `saml`, `ldap`) |
| subject | text NOT NULL | provider's stable id (`oid` or `sub`) |
| email_at_link | citext NULL | |
| linked_at, last_used_at | timestamptz | |

UNIQUE (`provider`, `subject`). An account can have a password, identities, or both; `users.password` is already nullable.

### 7.6 Site settings used here

Stored in the settings store owned by the admin spec: `name_format`, `remember_username`, `lockout_threshold`, `lockout_window_minutes`, `lockout_duration_minutes`, `password_min_length`, `password_require_classes` (array), `password_history`, `check_policy_on_login`, `logout_on_password_change`, `reset_link_lifetime_minutes`, `session_idle_minutes`, `max_sessions_per_user`, `remember_me_enabled`, `site_timezone`, `force_timezone`, `site_locale`, `allow_profile_photos`, `keep_numbers_on_anonymise`.

### 7.7 Diagram

```mermaid
erDiagram
    org_units ||--o{ users : "home of"
    users ||--o{ password_history : had
    users ||--o{ account_tokens : receives
    users ||--o{ user_sessions : opens
    users ||--o{ user_identities : "logs in with"
    users {
        bigint id PK
        citext username UK
        text given_name
        text father_name
        text student_number UK
        text staff_number UK
        citext email
        text phone
        bigint home_org_unit_id FK
        text status
        timestamptz locked_until
        timestamptz anonymised_at
    }
    account_tokens {
        bigint id PK
        bigint user_id FK
        text purpose
        char token_hash UK
        timestamptz expires_at
        timestamptz used_at
    }
    user_sessions {
        char id PK
        bigint user_id FK
        bigint impersonator_id FK
        timestamptz last_activity_at
    }
    user_identities {
        bigint id PK
        bigint user_id FK
        text provider
        text subject
    }
    password_history {
        bigint id PK
        bigint user_id FK
        text hash
    }
```

### 7.8 Code shape

| Piece | Name |
| --- | --- |
| Actions | `AuthenticateUser`, `ChangePassword`, `RequestPasswordReset`, `CompletePasswordReset`, `AdminResetPassword`, `CreateAccount`, `UpdateAccount`, `UpdateOwnProfile`, `ConfirmEmailChange`, `VerifyPhone`, `SuspendAccount`, `RestoreAccount`, `ArchiveAccount`, `AnonymiseAccount`, `DeleteAccountPermanently`, `UnlockAccount`, `StartLoginAs`, `EndLoginAs`, `EndSession` |
| Query builder | `UserQueryBuilder` with `active()`, `inOrgSubtree(OrgUnit)`, `search(string)`, `byIdentifier(string)` |
| DTOs | `AccountData`, `NameData`, `PreferencesData`, `PasswordPolicyData` |
| Services | `IdentifierNormaliser`, `PasswordPolicy`, `LegacyAwareHasher`, `DisplayName`, `NameSearchNormaliser`, `SessionRegistry` |

## 8. Events, notifications and audit

| Domain event (fired from the Action) | Notified | Channel | Audit row |
| --- | --- | --- | --- |
| `UserLoggedIn` | user, only for a new device (FR-069) | in-app, email | No (sign-in log in `user_sessions`) |
| `UserLoginFailed` (reason: `bad_password`, `unknown`, `inactive`, `locked`, `throttled`) | nobody | none | No; counted in metrics |
| `UserLoggedOut` | nobody | none | No |
| `AccountLocked` | user | email, WhatsApp (security messages bypass user notification preferences) | Yes |
| `AccountUnlocked` (by admin) | nobody | none | Yes |
| `PasswordResetRequested` | user | email and/or WhatsApp link | No |
| `PasswordReset` | user | email and/or WhatsApp "your password was changed" | Yes |
| `PasswordChanged` | user | email "your password was changed" | Yes |
| `AdminPasswordReset` (method) | user (link method only) | email, WhatsApp | Yes (actor, target, method) |
| `PasswordPolicyFailedOnLogin` | nobody | none | Yes |
| `AccountCreated` | user (activation link) | email, WhatsApp | Yes |
| `AccountUpdated` (changed fields, never password) | user, when email or phone changed | old email | Yes, with before/after for names, numbers, home unit, `managed_by` |
| `EmailChangeConfirmed`, `PhoneVerified` | nobody | none | Yes |
| `AccountSuspended`, `AccountRestored`, `AccountArchived` | nobody | none | Yes, with reason |
| `AccountAnonymised`, `AccountDeleted` | nobody | none | Yes (no personal data in the row beyond the id) |
| `LoginAsStarted`, `LoginAsEnded` (reason, duration, end cause) | nobody | none | Yes |
| `SessionEnded` (by user or admin) | nobody | none | No |

Security messages (lock, reset, password changed) are sent directly and cannot be turned off by the user, matching Moodle's choice to call `email_to_user()` directly "to ensure it's not routed to a popup" (`login_lock_account()`, `send_password_change_confirmation_email()`). WhatsApp delivery goes through the notification spec's WAHA queue with email as fallback.

## 9. Interface notes

| Screen | Notes |
| --- | --- |
| Sign in | One column, phone-first. Kani logo, language switcher (5 locales, each in its own script) at the top. Identifier field label "Username, student number or email"; identifier and password inputs use `dir="ltr"`, `autocomplete="username"` / `current-password`, `inputmode="text"` even in RTL pages. Show-password toggle. Remember-username checkbox per setting. Links: "Forgot password?". Errors appear above the form and are announced to screen readers. Same in Classic and Modern. |
| Forgot password | One identifier field; after submit always the same confirmation text. |
| Reset / activation | New password twice, live policy hints (length, not your username), "Sign out of all devices" note. |
| Forced change | Same form plus notice; no navigation. |
| Profile (own) | Sections: Name and numbers (read-only), Contact (email, phone with verify), Photo, Preferences (language, time zone, theme, style, home page), Security (change password, devices). Classic: left sidebar of sections. Modern: cards. |
| Admin: Users | Search box (any part, any script, numbers), filters (status, home unit tree picker, role, last seen, locked), table with name, numbers, home unit, status, last seen. Row actions: view, edit, reset password, suspend or restore, archive, login as. Bulk: export XLSX, suspend, archive. Classic: full table. Modern: list with command palette action "Find user". Phone width: card per user. |
| Admin: Account | Tabs Profile, Courses, Roles (from 002), Sessions, Audit. Status badge; lock badge with "Unlock". |
| Temporary password result | Shown once in large Plex Mono, with "Print slip" (A6 slip: university name, display name, username, temporary password, expiry date, URL). |
| Login-as banner | Fixed top bar in the design system's warning banner style (not brick, which is reserved for brand moments and AI): "Viewing as {name} (read-only). Return to my account." |

RTL: logical CSS properties only. Mixed-direction strings (Arabic name next to Latin username) wrapped in `<bdi>`. All dates `10 Jan 2027, 22:00` style per locale, Western digits. Badini (`kmr-Arab`) and Sorani text need native proofreading (brief open question).

## 10. Performance and Octane notes

- Sign-in: at most 3 queries (resolve identifier by unique index, insert `user_sessions`, update `last_login_*`), plus Redis for throttle counters.
- Exam spike: 3,000 students may sign in within 5 minutes before an exam (10 per second, peaks to 50 per second). bcrypt cost 12 costs about 250 ms CPU per hash, so 50 per second needs about 12 cores. Use bcrypt cost 10 (about 60 ms) or argon2id tuned to under 80 ms, and confirm with the k6 test. First sign-in of imported Moodle users adds one rehash.
- `last_seen_at` and `user_sessions.last_activity_at` are written at most every 5 minutes per session (Redis guard key), so page views do not cause write storms.
- User search: one query using the trigram index on `name_search` plus optional filters; `inOrgSubtree` uses the ltree index from 002. Pagination by keyset on (`given_name`, `id`).
- Password hashing, email and WhatsApp sends run on the default queue, never the exam queue.
- Octane safety: no request or user data in static properties or singletons. The current user, impersonation state and locale are resolved per request (scoped bindings). `IdentifierNormaliser`, `PasswordPolicy` and `NameSearchNormaliser` are stateless. The common-password list loads once per worker as an immutable set.

## 11. Edge cases

| Case | Expected behaviour |
| --- | --- |
| Two accounts share an email (imported) | Email cannot be used as a sign-in identifier for either; the import report lists them; reset by email still works via username or number. |
| Family members share one phone | Allowed; reset is per account identifier, so each person gets their own link on the same phone. |
| Student types username with Arabic-Indic digits | Normalised (FR-002). |
| Password contains Arabic-Indic digits | Normalised to Western before hashing; imported hashes checked raw first (FR-033). |
| Suspended user is mid-quiz | Session ends on next request; the quiz attempt's autosaved answers stay (quiz spec decides submission). |
| Account archived while teacher is grading | Grades and submissions stay; the student shows as "Archived" in the grading queue. |
| Pending account never activated | Activation link expires after 7 days; a registrar can resend or archive. |
| Lock reached during an exam | Lock lasts 15 minutes by default; department office can unlock instantly. |
| Reset requested for suspended or archived account | No message sent; generic text shown. |
| Admin changes own password | Their other sessions end; the current one stays (Moodle does the same in `user/editadvanced.php`). |
| SIS sends a name change for a `managed_by = manual` account | SIS sync does not overwrite; it reports the conflict (SIS spec). |
| Display name with no Latin parts in English UI | Arabic-script name shown, wrapped in `<bdi>`. |
| Site switches `name_format` | Display names change immediately (computed); `name_search` unaffected. |
| Login-as target is suspended mid-session | Login-as ends; admin returns to own session. |
| Clock skew on servers | All expiry checks use the database time (`now()`), not PHP time. |
| Moodle account with `auth = nologin` imported | Imported as `suspended` with reason "Imported from Moodle as no-login". |
| Last site admin tries to archive self | Refused (FR-055). |

## 12. Out of scope for v1

| Item | Later spec |
| --- | --- |
| Microsoft and Google login (OAuth 2 / OIDC), account linking, allowed domains | SSO spec (first item in the "later" list); tables already fit (7.5) |
| LDAP / Active Directory, SAML | Later; moves up if the pilot runs on-premises AD only |
| Multi-factor authentication (TOTP for admins) | Later; Fortify columns can be added without changing this spec. Moodle reference only: `public/admin/tool/mfa/` (factors totp, webauthn, email, sms, token, iprange, grace, role, cohort) |
| Self-registration, email confirmation of new signups, reCAPTCHA | Training-centre market only |
| Custom profile fields | Later |
| Site policy acceptance | Later |
| Password expiry | Not planned (FR-039) |
| CSV/XLSX user upload | User import spec (v1, separate) |
| SIS account sync | SIS sync spec (v1, separate) |
| Login as by registrar or org_manager, course-level login as | Later, if pilot asks |
| API tokens UI (personal access tokens) | API spec |
| Hijri or Kurdish calendar display | Later |

## 13. Moodle import mapping

| Moodle (`user` table and related) | Kani | Rule |
| --- | --- | --- |
| `username` | `username` | Already lowercase; if it breaks Kani's pattern, replace with `m{id}` and report |
| `password` starting `$6$` or `$2y$` | `password` | Kept; verified by `LegacyAwareHasher`, rehashed on first sign-in |
| `password` = `not cached`, 32-hex MD5, empty | `password` = NULL | Account flagged for reset; report count |
| Site `$CFG->passwordpeppers` | import secret | If the importer is given the peppers, passwords keep working; otherwise peppered accounts are flagged for reset |
| `firstname`, `lastname` | `given_name`, `family_name` | Cannot be split reliably (Moodle sites in the region often put given + father in `firstname`); imported as-is, `father_name` left NULL, account listed in "names to review"; SIS sync later overwrites |
| `middlename`, `alternatename` | `father_name` (if empty), else ignored | Admin can choose in the import wizard |
| `idnumber` | `student_number` or `staff_number` | Admin chooses by role or pattern; duplicates reported, not imported |
| `email` | `email` | Blank, `*@unknownemail.invalid`, or duplicates set to NULL and reported; `email_verified_at` = import time when `confirmed = 1` |
| `phone1`, `phone2` | `phone` | Normalised to E.164 (+964 default); invalid dropped; not verified |
| `institution`, `department` | `home_org_unit_id` | Mapped through the category to org unit mapping table (002) where text matches; else NULL and reported |
| `lang` | `locale` | `ar` to `ar`, `ckb` to `ckb`, `ku` to `kmr`, `en*` to `en`, others NULL |
| `timezone` | `timezone` | `99` to NULL; IANA names kept |
| `suspended = 1` or `auth = nologin` | `status = suspended` | Reason "Imported from Moodle" |
| `deleted = 1` | not imported | Unless the course import needs the row for historic grades, then `archived` + anonymised |
| `auth = oauth2` + `auth_oauth2_linked_login` | `user_identities` (when SSO spec ships) | `password` NULL |
| `lastaccess`, `lastlogin` | `last_seen_at`, `last_login_at` | Unix seconds to `timestamptz` |
| preference `auth_forcepasswordchange` | `must_change_password` | |
| preference `login_lockout*` | ignored | Locks are not carried over |
| `user_preferences` (`theme`, editor, forum) | ignored | |
| `picture` + user context file `icon/f3` | photo | Optional in import |
| `user_password_history`, `user_password_resets`, `sessions` | ignored | |

## 14. Open questions

1. Locale codes: is `kmr-Arab` acceptable for Badini, and `kmr` for Latin Kurmanji? (guess; the database research left codes open)
2. Should org_manager (department office) be allowed to reset passwords, or only registrar? This spec assumes yes, scoped to their subtree.
3. Name format default `three` (given + father + family): confirm with the pilot registrar; some universities print given + father + grandfather.
4. Is WhatsApp acceptable as a password-reset channel given WAHA's ban risk? This spec keeps email in parallel and the department office as fallback.
5. Keep student numbers on anonymise (default on): confirm with the registrar and any legal advice.
6. Lockout defaults (10 failures / 15 minutes / 15 minutes): acceptable for exam periods?
7. Should "login as" allow changes when the admin explicitly turns on a per-session "allow changes" switch? This spec says no in v1.
8. Is "Keep me signed in" wanted at all? Default off.
9. Password hasher: bcrypt cost 10 versus argon2id; decide after the k6 sign-in spike test.
