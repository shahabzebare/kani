# Single sign-on: Microsoft 365, Google and OpenID Connect

Spec ID: 100 | Status: Draft | Version scope: later | Depends on: 001 (accounts and login), 002 (roles and permissions), 005 (SIS sync, which creates most accounts), 050 (notifications), 060 (audit log), 061 (site administration, encrypted secrets)

## 1. Summary

Students and staff sign in with the Microsoft 365 or Google Workspace account their university already issued, or with any standards-compliant OpenID Connect provider, instead of a separate Kani password. Kani links each external identity to exactly one Kani account, matches it to accounts the SIS already created (by verified email or by student or staff number), and creates new accounts only when an admin allows it. Domain and tenant restrictions keep outsiders out, and a field map decides which profile fields the provider may fill.

**Why later.** [kani-mapping](../../moodle-research/kani-mapping.md) section 3 lists Microsoft and Google login as item 1 after v1: lecturers expect it, but SIS-created or local accounts with passwords (001) are enough for a one-course pilot. It should ship in the first release after the pilot gate (roadmap week 20+), before a second department joins, because every extra department multiplies password-reset load on department offices. 001 already reserves `users.password` as nullable and sketches `user_identities` for this spec.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| site_admin | Adds, configures, tests, enables, disables and deletes providers; sets domain and tenant rules, account policy, field map and password-login policy; unlinks any identity; sees every SSO audit row |
| registrar | Views providers (read-only); links or unlinks identities for any account except site admins; resolves "ambiguous match" and "names to review" queues |
| org_manager | Links or unlinks identities for accounts in their org unit subtree (same scope as 001 password reset); no provider settings |
| org_viewer | Sees whether an account in their subtree has linked identities (provider and last use only) |
| teacher, assistant, student | Sign in with a provider; see, add and remove their own linked identities, subject to the password-login policy |
| guest (not signed in) | Sees the provider buttons on the sign-in page |

## 3. User stories

### US-1 Sign in with my university Microsoft account (P1)
As a student whose account was created by the SIS, I want to press "Sign in with Microsoft" and use my `@uoz.edu.krd` account so that I never need a separate Kani password.

Acceptance scenarios:
1. Given provider "Microsoft 365" (type `microsoft`, tenant `1b2c...`, allowed domains `uoz.edu.krd`, account policy `match_only`, match rule `email`) and an active Kani account `s21034` with verified email `ahmed.ali@uoz.edu.krd` and no linked identity, When I sign in at Microsoft as `ahmed.ali@uoz.edu.krd` (object id `9f1e...`), Then a `user_identities` row (`provider` Microsoft 365, `subject` `1b2c...:9f1e...`, `linked_via` `auto_match`) is created, I land on my dashboard, and an audit row `auth.identity_linked` is written.
2. Given the identity from scenario 1 exists, When I sign in again tomorrow, Then Kani finds me by `(provider, subject)` alone, without looking at the email, and updates `last_used_at`.
3. Given my Microsoft email changes to `ahmed.a@uoz.edu.krd` (rename by university IT), When I sign in, Then I still reach account `s21034` because the subject did not change, and `email_last_seen` becomes `ahmed.a@uoz.edu.krd`.
4. Given a SIS-created account in status `pending` (no password yet) with email `new.student@uoz.edu.krd`, When that student signs in with Microsoft, Then the identity is linked, the account becomes `active` (001 state machine: pending to active), and no activation link is needed.
5. Given I am signed in to Microsoft in this browser already, When I press the button, Then Microsoft shows its account picker (`prompt=select_account`), so a shared lab computer never signs me in as the previous person silently.

### US-2 Keep outsiders out (P1)
As a site admin, I want only accounts from our tenant and domains to get in so that a personal Outlook or Gmail account can never reach Kani.

Acceptance scenarios:
1. Given the Microsoft provider is bound to tenant `1b2c...`, When someone signs in with a personal `@outlook.com` Microsoft account (tenant `9188040d-6c67-4c5b-b112-36a304b66dad`), Then sign-in is refused with "This account is not from an allowed organisation." and `UserLoginFailed` with reason `sso_tenant_not_allowed` is recorded.
2. Given the Google provider has hosted domain `uod.ac` and allowed domains `uod.ac, staff.uod.ac`, When someone signs in with `someone@gmail.com`, Then sign-in is refused with the same message and reason `sso_domain_not_allowed`.
3. Given allowed domains `*.uoz.edu.krd`, When `lecturer@law.uoz.edu.krd` signs in, Then the domain check passes; When `x@uoz.edu.krd.evil.com` signs in, Then it fails (match is anchored at the end and requires a dot boundary).
4. Given a Google token with `email_verified = false`, When it arrives, Then it is refused with reason `sso_email_unverified` even if the domain is allowed.

### US-3 Match an existing account by student number (P1)
As a registrar at a university whose student emails do not match Kani records, I want SSO to match accounts by student number from a directory attribute so that linking still works.

Acceptance scenarios:
1. Given the provider's match rule is `student_number` from claim `employeeid`, and Kani account `s21034` has student number `21034`, When a Microsoft sign-in arrives with `employeeid = "21034"`, Then the identity is linked to `s21034`.
2. Given the claim value is `"٢١٠٣٤"` (Arabic-Indic digits) or `" 21034 "`, When it is matched, Then it is normalised to `21034` first (001 identifier normalisation).
3. Given the claim is missing from the token, When the sign-in arrives, Then sign-in is refused with "We could not match your account. Contact your department office." and reason `sso_match_claim_missing`; no fallback to email happens unless the provider lists `email` as the second match rule.

### US-4 Refuse ambiguous or unsafe matches (P1)
As a site admin, I want Kani to stop rather than guess when a sign-in matches more than one account so that nobody is ever signed in to someone else's account.

Acceptance scenarios:
1. Given two non-anonymised accounts both have email `shared@uoz.edu.krd` (imported data), When that person signs in with Microsoft, Then sign-in is refused with "We could not match your account. Contact your department office.", reason `sso_ambiguous_match`, and an entry appears in Administration > Single sign-on > Match problems with both account links.
2. Given the matched account is `suspended` or `archived`, When the sign-in arrives, Then the generic invalid-login message is shown, reason `inactive`, and no identity is linked (Kani differs from Moodle, which re-points the link to another account with the same email).
3. Given the matched account holds the `site_admin` role, When automatic linking would happen, Then it does not; the admin must link the identity from their own signed-in session (US-7).

### US-5 Confirm a link when the account already has a password (P1)
As a lecturer who already uses a Kani password, I want Kani to ask me to prove I own the Kani account before it links Google to it so that a wrong email in a directory cannot hand my account to someone else.

Acceptance scenarios:
1. Given provider setting `auto_link_accounts_with_password = false` (default) and my account has a password, When I sign in with Google as `dr.lana@uod.ac` (verified, allowed domain) for the first time, Then I see "An account with this email already exists. Enter your Kani password once to link Google to it.", with a password field and "Send me a link instead".
2. When I enter the correct password, Then the identity is linked (`linked_via` `password_confirmed`) and I am signed in; a wrong password counts towards lockout (001 FR-024).
3. When I choose "Send me a link instead", Then a single-use `sso_link` token valid 30 minutes is sent to my verified email and WhatsApp; opening it links the identity and signs me in.
4. Given the pending link token is older than 30 minutes, When I open it, Then I see "This link has expired. Sign in with Google again to get a new one."

### US-6 Create accounts on first sign-in (P2)
As a site admin of a training centre with no SIS, I want Kani to create an account the first time an allowed user signs in so that I do not have to upload users.

Acceptance scenarios:
1. Given provider account policy `create`, default home org unit "Continuing Education Centre", and no account matches `trainee@centre.edu.krd`, When that person signs in, Then an `active` account is created with `managed_by = sso`, username `trainee` (or `trainee2` if taken), email verified, names from the field map, password NULL, and an audit row `auth.account_created_by_sso`.
2. Given the provider returned only Latin names (`given_name` "Rebin", `family_name` "Hassan"), When the account is created, Then `given_name_latin` and `family_name_latin` hold them, `given_name` holds "Rebin" as a placeholder, and the account appears in the "Names to review" list for the registrar.
3. Given account policy `match_only` (the default), When no account matches, Then sign-in is refused with "No Kani account was found for this sign-in. Contact your department office." and reason `sso_no_account`.
4. Given account policy `create` but the token's domain is not allowed, When it arrives, Then nothing is created (domain check runs before creation).

### US-7 Link and unlink my own identities (P2)
As a user, I want to see which external accounts can sign in to my Kani account and add or remove them so that I stay in control.

Acceptance scenarios:
1. Given I am signed in, When I open Profile > Security > Sign-in methods, Then I see "Password: set" (or "not set") and one row per identity with provider name, email at last use, linked date and last used date.
2. When I press "Link Google account" and complete Google sign-in as `ahmed.ali@uoz.edu.krd`, Then the identity is linked to my current account (`linked_via` `user_link`) and I get an email "Google was linked to your Kani account".
3. Given that Google identity is already linked to another Kani account, When I try to link it, Then I see "This Google account is already linked to another Kani account." and nothing changes.
4. Given my account has no password and one identity, When I press "Remove", Then removal is refused with "Set a password first or link another sign-in method, or you will be locked out."
5. Given a site admin is viewing as me (001 login-as), When they open Sign-in methods, Then link and remove buttons are hidden and direct requests return 403.

### US-8 Department office fixes a link (P2)
As an org_manager, I want to remove a wrong link or link an identity to the right student so that I can fix "Microsoft signs me in as my brother" cases at the counter.

Acceptance scenarios:
1. Given student `s21034` in my department has an identity `1b2c...:9f1e...`, When I press "Unlink" with reason "Wrong person, ticket 6120", Then the row is deleted, the student's sessions that were started with that identity end, and audit row `auth.identity_unlinked` stores the reason.
2. Given I paste a subject value and pick provider "Microsoft 365" on student `s21035`'s page, When I save, Then the identity is linked (`linked_via` `admin_link`, `linked_by` me) unless that subject is linked elsewhere.
3. Given the student belongs to another department, When I try either action, Then I get 403.

### US-9 Add and test a provider (P1)
As a site admin, I want to add Microsoft 365 by entering the tenant id, client id and client secret, and test it before students see the button so that a wrong setting never locks out a class.

Acceptance scenarios:
1. Given I choose "Add provider > Microsoft 365" and enter tenant id `1b2c...`, client id and secret, When I save, Then Kani fetches `https://login.microsoftonline.com/1b2c.../v2.0/.well-known/openid-configuration`, stores the discovered endpoints, and the provider is saved with `enabled = false`.
2. When I press "Test sign-in" and sign in with my own Microsoft account, Then I see the claims received (names, email, `oid`, `tid`, `employeeid` if present), which Kani field each maps to, the match rule result ("would link to account s21034" or "no match") and the domain check result, and I am not signed in or linked.
3. Given the discovery URL returns an error or the issuer in the document differs from the expected issuer, When I save, Then the save fails with "Could not read the provider's configuration: {reason}".
4. Given the provider is tested and I press "Enable", Then the button appears on the sign-in page for every locale in the order set by `sort_order`.

### US-10 Get warned before the client secret expires (P2)
As a site admin, I want a reminder before the Microsoft client secret expires so that sign-in does not break on the first exam day.

Acceptance scenarios:
1. Given `client_secret_expires_at = 2027-09-01`, When the daily check runs on 2027-08-02, Then every site admin gets an in-app and email notification "The Microsoft 365 client secret expires on 1 Sep 2027." and the health check (061) shows a warning.
2. Given the provider returns `invalid_client` at token exchange, When a sign-in fails this way 3 times in 10 minutes, Then site admins are notified once per hour at most, and students see "Microsoft sign-in is not working right now. Use your Kani password or contact the help desk."

### US-11 Require single sign-on for linked accounts (P3)
As a site admin, I want to switch off password sign-in for accounts that have a linked identity so that staff use the university's multi-factor sign-in.

Acceptance scenarios:
1. Given site setting `sso.password_login` = `unlinked_only` and lecturer `lana` has a linked identity, When she enters her username and correct password, Then sign-in is refused with "Use 'Sign in with Microsoft' for this account." and no failure is counted towards lockout.
2. Given the same setting, When a site admin signs in with a password, Then it works (site admins are always exempt, so a broken provider cannot lock everyone out).
3. Given the same setting, When a linked user requests a password reset, Then no reset link is sent and the generic text is shown (001 FR-040 behaviour), and the page also shows "If you normally use Microsoft, sign in with Microsoft."

### US-12 Sign out properly on a shared computer (P2)
As a student using a university lab computer, I want "Sign out" to also sign me out of Microsoft when I choose so that the next student cannot use my session.

Acceptance scenarios:
1. Given I signed in with Microsoft and the provider has an `end_session_endpoint`, When I press "Sign out", Then Kani ends its session and shows "You are signed out of Kani. Also sign out of Microsoft on this computer?" with "Sign out of Microsoft" (primary) and "Not now".
2. When I choose "Sign out of Microsoft", Then I am redirected to the provider's end-session endpoint with `post_logout_redirect_uri` set to Kani's sign-in page and the `id_token_hint` from my sign-in.

### US-13 Import Moodle linked logins (P2)
As a migration engineer, I want Moodle's OAuth 2 linked logins carried over so that students who used "Log in with Microsoft" in Moodle keep doing so in Kani.

Acceptance scenarios:
1. Given a Moodle `auth_oauth2_linked_login` row with issuer "Microsoft", `username` `ahmed.ali@uoz.edu.krd`, empty `confirmtoken`, When the import runs, Then no identity is created directly (Moodle stores email, not the immutable id), and the user's email is marked verified so that their first Kani sign-in auto-matches (US-1).
2. Given a Moodle linked login whose `confirmtoken` is not empty (pending), When the import runs, Then it is skipped and counted in the report.

## 4. Functional requirements

### 4.1 Providers

- FR-001: Site admins MUST be able to configure any number of providers of type `microsoft`, `google` or `oidc`. Each provider MUST have a unique slug used in URLs (`/auth/sso/{slug}/redirect`, `/auth/sso/{slug}/callback`).
  Moodle: `core\oauth2\issuer` (`public/lib/classes/oauth2/issuer.php`) with service templates in `public/lib/classes/oauth2/service/` (`google`, `microsoft`, `facebook`, `linkedin`, `nextcloud`, `clever`, `custom`); admin UI `public/admin/tool/oauth2/issuers.php`. Kani differs: three types only; Facebook, LinkedIn, Nextcloud and Clever are not university identity sources.
- FR-002: A `microsoft` provider MUST require a tenant id (GUID) or verified domain and MUST use the tenant-specific authority `https://login.microsoftonline.com/{tenant}/v2.0`. The `common`, `organizations` and `consumers` authorities MUST be rejected.
  Moodle: the Microsoft template uses `baseurl` `https://login.microsoftonline.com/common/v2.0` (`service/microsoft.php` `init()`), which accepts personal Microsoft accounts and every other organisation; only `alloweddomains` on the email limits it. Kani differs: the tenant is the primary boundary.
- FR-003: A `google` provider MUST use issuer `https://accounts.google.com` and SHOULD set a hosted domain; when set, the `hd` request parameter MUST be sent and the `hd` claim MUST equal one of the configured hosted domains.
  Moodle: Google template sets only `loginparamsoffline` `access_type=offline&prompt=consent` (`service/google.php`); no `hd` check.
- FR-004: An `oidc` provider MUST be configured from an issuer URL; Kani MUST fetch `{issuer}/.well-known/openid-configuration`, MUST require `https`, and MUST check that the document's `issuer` equals the configured URL (after removing one trailing slash).
  Moodle: `core\oauth2\discovery\openidconnect::get_discovery_endpoint_url()` appends `.well-known/openid-configuration` and stores every `*_endpoint` key; `issuer::validate_baseurl()` requires SSL. It does not compare the `issuer` value.
- FR-005: Discovered endpoints and the JWKS URL MUST be stored on the provider and refreshed by a daily job and on "Re-read configuration". JWKS keys MUST be cached in Redis for 24 hours and refetched once when an ID token's `kid` is unknown.
- FR-006: Each provider MUST have: localised button label (locale map over the 5 locales, falling back to the default locale), icon choice (`microsoft`, `google`, `generic`), `sort_order`, `enabled`, `show_on_login_page`.
  Moodle: `name`, `loginpagename`, `image`, `sortorder`, `enabled`, `showonloginpage` (`EVERYWHERE`, `LOGINONLY`, `SERVICEONLY`, `SMTPWITHXOAUTH2`). Kani differs: login only; no service or SMTP use in this spec.
- FR-007: The client secret MUST be stored as a `secret` value encrypted with the university's key, never sent to the browser, logged or placed in job payloads (061 FR-051, FR-052). The form MUST show "set" with an 8-hex fingerprint.
  Moodle: `oauth2_issuer.clientsecret` is plain text (`docs/moodle-research/database/01-users-roles-enrolment.md`, problem 9).
- FR-008: A provider MAY record `client_secret_expires_at`; a daily job MUST notify site admins 30 days and 7 days before, and on the day (US-10).
- FR-009: A provider MUST NOT be enabled until a test sign-in (FR-012) has succeeded since its last change to client id, secret, tenant, issuer URL or match rules. Disabling MUST be possible at any time.
- FR-010: Disabling a provider MUST hide its button and refuse its callbacks; existing identities MUST be kept. Deleting MUST be allowed only when no identity references it (otherwise "Disable instead"); Kani differs: Moodle's `api::delete_issuer()` deletes endpoints and the system account and relies on orphan cleanup of linked logins (`auth_oauth2\api::clean_orphaned_linked_logins()`).
- FR-011: Every provider change MUST be audited with masked secrets (061 FR-004).
- FR-012: "Test sign-in" MUST run the full flow (FR-013 to FR-019) with a test flag, then show the claims, the mapped values, the domain and tenant results, and the match result, without creating sessions, identities or accounts. Claims shown MUST be cleared from the session after display.
  Moodle: `public/auth/oauth2/test.php` signs in to the provider and prints the raw userinfo response.

### 4.2 Sign-in protocol

- FR-013: Sign-in MUST use the OpenID Connect authorization code flow with PKCE (`S256`), a random `state` (at least 128 bits) bound to the session, and a random `nonce` stored in the session and checked in the ID token.
  Moodle: `oauth2_client::get_login_url()` (`public/lib/oauthlib.php`) sends `state` = the local return URL (which carries the `sesskey` checked by `auth/oauth2/login.php`), no PKCE and no nonce. Kani differs: PKCE and nonce are standard protection against code interception and replay.
- FR-014: The `state` MUST be single-use and expire after 10 minutes; a callback with an unknown, used or expired state MUST show "Your sign-in took too long or was opened twice. Try again." and record reason `sso_state_invalid`.
- FR-015: The callback MUST exchange the code at the token endpoint server-to-server with a 10-second timeout, and MUST validate the ID token: signature against the provider's JWKS (RS256 or ES256 only; `none` and HS* rejected), `iss` equals the provider issuer (for `microsoft`, `https://login.microsoftonline.com/{tid}/v2.0` with `tid` equal to the configured tenant), `aud` contains the client id, `exp` in the future, `iat` not more than 5 minutes in the future, `nonce` matches.
  Moodle: never reads the ID token; it calls the userinfo endpoint with the access token (`core\oauth2\client::get_raw_userinfo()`) and trusts the JSON. Kani differs: identity comes from the signed ID token; the userinfo endpoint MAY be called only to fill extra profile fields.
- FR-016: The subject MUST be: for `microsoft`, `{tid}:{oid}`; for `google` and `oidc`, the `sub` claim. Email, `preferred_username` and `upn` MUST NOT be used as the subject.
  Moodle: the linked login key is `auth_oauth2_linked_login.username`, which is the mapped `username` field or, when the mapping has none, the email (`client::map_userinfo_to_fields()`: "if empty username and not empty email then username = email"). Neither the Microsoft nor the OIDC default mapping maps `sub` to `username`, so links are keyed on a mutable email.
- FR-017: Login requests MUST send `prompt=select_account` by default (provider setting, values `select_account`, `login`, none) and `ui_locales` with the user's current locale when the provider supports it.
  Moodle: `client::get_additional_login_parameters()` replaces `{lang}` placeholders in `loginparams`.
- FR-018: Kani MUST NOT store access or refresh tokens for sign-in. It MUST keep the ID token only in the session (for `id_token_hint` at sign-out) and discard it at sign-out.
  Moodle: stores per-user refresh tokens (`oauth2_refresh_token`) for autorefresh clients and system tokens (`oauth2_access_token`, `oauth2_system_account`) for repositories. Not needed for login.
- FR-019: The callback route MUST be rate-limited to 20 requests per minute per IP and MUST NOT be reachable for disabled providers.

### 4.3 Trust checks

- FR-020: After token validation, Kani MUST apply in order: tenant check (`microsoft`: `tid` equals the configured tenant), hosted domain check (`google`: `hd` in configured list when set), email verification check (FR-021), domain check (FR-022). The first failure MUST stop the flow with the reason codes in section 5.4.
- FR-021: An email claim MUST be treated as verified only when: `google` and `email_verified = true`; `oidc` and `email_verified = true`; `microsoft` and the email's domain is in the provider's allowed domains (which the admin declares as verified domains of the tenant). Otherwise the email MUST NOT be used for matching or account creation.
  Kani differs: Moodle never reads `email_verified` (no occurrence in `public/lib/classes/oauth2/` or `public/auth/oauth2/`); its own form warns "Disabling email verification can potentially allow a user to authenticate as another user" (`tool_oauth2` string `acceptrisk_help`).
- FR-022: When allowed domains are set, the email's domain MUST match one entry case-insensitively, after trimming spaces. An entry `*.example.edu` MUST match `x.example.edu` and deeper subdomains but not `example.edu` itself; a plain entry MUST match exactly. When no allowed domains are set on a `microsoft` provider, the tenant check alone applies.
  Moodle: `issuer::is_valid_login_domain()` splits `alloweddomains` on `,` without trimming and calls `ip_utils::is_domain_in_allowed_list()`, which turns `*` into `.*` with an end anchor. Kani adds trimming and states the wildcard rule.

### 4.4 Account resolution

- FR-023: If an identity with `(provider, subject)` exists, Kani MUST resolve the user from it and MUST NOT run matching again. The user MUST be `active` (or `pending`, which becomes `active`, FR-030); `suspended` and `archived` MUST fail with the generic invalid-login message (001 FR-016).
  Moodle: `auth_oauth2\api::match_username_to_user()` then, for a suspended user, looks up a non-suspended account with the same email and re-points the linked login to it (`auth_oauth2\auth::complete_login()`). Kani differs: never re-point silently; a suspended person stays out.
- FR-024: If no identity exists, Kani MUST try the provider's match rules in order (1 or 2 rules, each one of `email`, `student_number`, `staff_number`, `username`, `sis_person_id`, with a source claim name). A rule MUST be skipped when its claim is missing or empty; `email` MUST be skipped when the email is not verified (FR-021).
- FR-025: A rule MUST match only non-anonymised accounts in status `pending`, `active`, `suspended` or `archived` with exactly the normalised value (001 section 5.2 for numbers and usernames; case-insensitive for email). Exactly 1 hit is a match; 0 hits moves to the next rule; 2 or more hits MUST stop with `sso_ambiguous_match` and record a match problem (FR-036).
  Moodle: `\core_user::get_user_by_email($email, '*', null, IGNORE_MULTIPLE)` returns an arbitrary one of several accounts with the same email.
- FR-026: A matched account that is `suspended` or `archived` MUST fail with the generic message and MUST NOT be linked.
- FR-027: A matched account MUST be linked automatically (`linked_via` `auto_match`) when all of: the account has no password, or the provider setting `auto_link_accounts_with_password` is on; the account holds no site role; the match came from a verified email or from a numeric/identifier claim that the provider is configured to trust. Otherwise Kani MUST ask for confirmation (FR-028).
  Moodle: with `requireconfirmation` on (default), `send_confirm_link_login_email()` emails a 32-character token valid 30 minutes (`CONFIRMTOKEN_EXPIRES = 'PT30M'`); with it off, `link_login()` links on email match alone.
- FR-028: Confirmation MUST offer (a) entering the Kani password of the matched account, counted by 001 lockout rules, and (b) a single-use `sso_link` token valid 30 minutes sent to the account's verified email and WhatsApp (001 `account_tokens`). The pending identity (provider, subject, email) MUST be stored in the token's payload and in the session, never in the URL.
- FR-029: If no rule matches and the provider's account policy is `create`, Kani MUST create an account (FR-031); if the policy is `match_only` (default) it MUST stop with `sso_no_account`.
  Moodle: creates accounts unless the global `authpreventaccountcreation` (default 0) is on (`complete_login()`; `admin/settings/plugins.php`). Kani differs: per provider, and off by default, because SIS sync owns account creation at universities.
- FR-030: Linking or resolving a `pending` account MUST set it `active` and invalidate any open activation token (001 FR-048).
- FR-031: Account creation MUST: set `managed_by = sso`, `home_org_unit_id` = the provider's default org unit (required when policy is `create`), `password` NULL, `email` and `email_verified_at` from the verified email, names per FR-034, username = email local part normalised to 001 FR-002 rules with a numeric suffix (`2`, `3`, ...) on collision, and add the account to "Names to review" when Arabic-script names are missing.
  Moodle: `api::create_new_confirmed_account()` uses the provider `username` as Moodle username and refuses with `accountexists` when that username is taken by another account (`complete_login()`). Kani differs: usernames are generated, never refused.
- FR-032: Every successful SSO sign-in MUST then follow 001 FR-017: regenerate the session, record `last_login_at` and `last_login_ip`, fire `UserLoggedIn` with `method = sso` and the provider id, and honour `must_change_password` only for accounts that sign in with a password.

### 4.5 Field mapping

- FR-033: Each provider MUST have a field map from claims to these Kani fields only: `email`, `given_name_latin`, `family_name_latin`, `given_name`, `family_name`, `phone`, `locale`, `photo`. Each entry MUST have an update policy: `on_create` (only when creating the account), `if_empty` (fill when the Kani value is empty), `always` (overwrite on every sign-in).
  Moodle: `oauth2_user_field_mapping` (external claim to Moodle field, `user_field_mapping::get_user_fields()` = `AUTHSYNCFIELDS` + `picture` + `username` + profile fields), with per-field lock settings `field_lock_*` = `unlocked`, `unlockedifempty`, `locked` (`auth_oauth2\auth::update_user()`); nested claims use `a-b-c` and `a[0]` syntax (`client::map_userinfo_to_fields()`).
- FR-034: Default maps MUST be: Microsoft `given_name` to `given_name_latin` (`on_create`), `family_name` to `family_name_latin` (`on_create`), verified `email` to `email` (`if_empty`); Google the same plus `picture` to `photo` (`if_empty`); OIDC the same as Google. `locale` MUST be mapped only when the value is one of the 5 Kani locale codes after normalising `ar-IQ` to `ar` and `ckb-IQ` to `ckb`.
  Moodle defaults: Microsoft `sub` to `idnumber`, `given_name` to `firstname`, `family_name` to `lastname`, `email`, `displayName` to `alternatename`, `officeLocation` to `address`, `mobilePhone` to `phone1`, `locale` to `lang` (`service/microsoft.php` `create_field_mappings()`); OIDC `given_name`, `middle_name`, `family_name`, `email`, `nickname`, `picture`, `address`, `phone`, `locale` (`discovery/openidconnect.php`).
- FR-035: The field map MUST NOT change any field while `managed_by = sis` (001 FR-012), and MUST NOT change student number, staff number, `sis_person_id`, username, status or home org unit for any account. Every field change MUST be written as `AccountUpdated` with before and after (001).
  Moodle: `update_user()` updates only when `user.auth = 'oauth2'`, so linked logins on manual accounts never sync. Kani uses `managed_by` for the same protection.

### 4.6 Identity management

- FR-036: Kani MUST keep a "Match problems" list (ambiguous matches and missing match claims, grouped by provider and claim value, last 90 days) for registrar and site admin, with links to the candidate accounts.
- FR-037: Users MUST be able to link a provider to their signed-in account (US-7). Linking MUST fail when the subject is already linked to any account, and MUST NOT run while logged in as another user or in student view.
  Moodle: `auth_oauth2\api::link_login()` throws `alreadylinked` and `notwhileloggedinas`; page `public/auth/oauth2/linkedlogins.php`; capability `auth/oauth2:managelinkedlogins` (archetype `user`, `public/auth/oauth2/db/access.php`).
- FR-038: Users MUST be able to remove their own identity unless it would leave the account with no password and no other identity, or the password-login policy (FR-043) would leave them no way in.
- FR-039: Registrar (site) and org_manager (subtree, target holds no site or org-unit role, same as 001 password reset) MUST be able to unlink with a reason (5 to 500 characters) and link a known subject to an account. Unlinking MUST end the sessions that were started through that identity.
- FR-040: Linking and unlinking MUST notify the account owner by email (and WhatsApp when verified) as a security message that the user cannot turn off.
- FR-041: Each identity MUST record `email_at_link`, `email_last_seen`, `linked_via`, `linked_by`, `linked_at`, `last_used_at`.
- FR-042: The database MUST enforce one account per external identity: UNIQUE (`auth_provider_id`, `subject`). A user MAY have several identities, including several from the same provider.
  Moodle: `auth_oauth2_linked_login` is unique on (`userid`, `issuerid`, `username`) (`public/auth/oauth2/db/install.xml`), so the database allows one external login on two Moodle accounts; only `linked_login::has_existing_issuer_match()` in PHP prevents it.

### 4.7 Password login policy and sign-out

- FR-043: Site setting `sso.password_login` MUST have values `everyone` (default), `unlinked_only` (accounts with an identity cannot use a password) and `site_admins_only`. Site admins MUST always be able to use a password. When blocked, the sign-in form MUST show "Use 'Sign in with {provider}' for this account." only after a correct password, to avoid revealing which accounts are linked; a wrong password shows the generic message.
  Moodle: `auth_oauth2\auth::prevent_local_passwords()` returns true and `can_change_password()`/`can_reset_password()` false, but only for accounts whose `auth` is `oauth2`; one account has one `auth` value even with several linked logins (`docs/moodle-research/database/01-users-roles-enrolment.md`, problem 12).
- FR-044: Accounts with no password MUST NOT receive password-reset links unless an admin sets a temporary password (001 FR-048). The forgot-password page MUST show "If you use Microsoft or Google to sign in, use that button instead."
- FR-045: When a provider exposes `end_session_endpoint`, sign-out of an SSO session MUST offer provider sign-out (US-12) using `id_token_hint` and a registered `post_logout_redirect_uri`. Kani MUST NOT claim the user is signed out of the provider unless that redirect completed.
  Moodle: `oauth2_client::log_out()` only clears the token in the Moodle session.
- FR-046: The sign-in page MUST show provider buttons above the password form when at least one provider is enabled, and MAY hide the password form behind "Sign in with a username and password" when setting `sso.primary_login` is on (default off).
  Moodle: `auth_oauth2\auth::loginpage_idp_list()` lists issuers where `is_available_for_login()`.

### 4.8 Failure handling

- FR-047: Every failed SSO attempt MUST fire `UserLoginFailed` with a reason from section 5.4 and the provider id. User-facing messages MUST NOT reveal which account a token matched, except the confirmation screen of FR-028, which names the matched account's masked email (`a***@uoz.edu.krd`).
  Moodle: `complete_login()` triggers `\core\event\user_login_failed` with `AUTH_LOGIN_NOUSER`, `AUTH_LOGIN_SUSPENDED`, `AUTH_LOGIN_UNAUTHORISED` or `AUTH_LOGIN_FAILED`; the `accountexists` string tells the person an account with that username exists.
- FR-048: Provider errors (`error` parameter on the callback, token endpoint failure, JWKS failure) MUST show a localised message with a support reference id, and MUST fall back to offering password sign-in when the account policy allows passwords.
- FR-049: When 3 or more `invalid_client` or JWKS failures happen for one provider within 10 minutes, Kani MUST notify site admins (at most once per hour per provider) and show the provider as "error" in the health check (061).

### 4.9 LDAP and Active Directory (alternative, not built here)

- FR-050: This spec MUST NOT implement LDAP. Universities with on-premises Active Directory and no Microsoft 365 SHOULD sync accounts through SIS sync (005) and use Kani passwords until an LDAP spec exists. If Microsoft Entra Connect syncs their AD to Microsoft 365, the `microsoft` provider covers them.
  Moodle (for the later LDAP spec): `public/auth/ldap/auth.php` binds as the user (`user_login()`), syncs users in a scheduled task (`sync_users_update_callback()`) by loading all usernames into a temporary table, and when a user disappears from LDAP it keeps, suspends or fully deletes the account (`removeuser` = `AUTH_REMOVEUSER_KEEP`, `AUTH_REMOVEUSER_SUSPEND`, `AUTH_REMOVEUSER_FULLDELETE`); its only mass-removal guard is "the LDAP result is empty". It also supports NTLM single sign-on (`ntlmsso_magic()`), password expiry warnings and role mapping from LDAP groups (`sync_roles()`). A Kani LDAP spec would reuse 005's 5% / 50-row removal hold and never delete.

## 5. Business rules and calculations

### 5.1 Sign-in decision

```mermaid
stateDiagram-v2
    [*] --> Callback
    Callback --> Refused: state invalid / token invalid
    Callback --> TrustChecks: ID token valid
    TrustChecks --> Refused: tenant / hd / email / domain fails
    TrustChecks --> KnownIdentity: (provider, subject) linked
    TrustChecks --> Matching: no identity
    KnownIdentity --> SignedIn: account active or pending
    KnownIdentity --> Refused: suspended / archived / password policy n/a
    Matching --> Refused: 2+ hits (ambiguous)
    Matching --> Refused: hit is suspended / archived
    Matching --> AutoLink: 1 hit and FR-027 holds
    Matching --> Confirm: 1 hit and FR-027 fails
    Matching --> Create: 0 hits and policy create
    Matching --> Refused: 0 hits and policy match_only
    Confirm --> SignedIn: password correct / link token opened
    Confirm --> Refused: token expired / lockout
    AutoLink --> SignedIn
    Create --> SignedIn
    SignedIn --> [*]
```

### 5.2 Normalisation

| Value | Rule |
| --- | --- |
| Email from claim | trim, lowercase, NFKC; domain = part after the last `@` |
| Number claims (`student_number`, `staff_number`) | 001 section 5.2 `normalise_identifier` (Arabic-Indic digits to Western, trim, lowercase) |
| Allowed domain entry | trim, lowercase; `*.` prefix = any subdomain at a dot boundary |
| Subject | stored exactly as built (FR-016), case-sensitive |
| Locale claim | lowercase, `_` to `-`, then map `ar-*` to `ar`, `ckb-*` to `ckb`, `ku`, `kmr`, `kmr-latn` to `kmr`, `en-*` to `en`; anything else ignored |

### 5.3 Defaults and limits

| Item | Default | Limits |
| --- | --- | --- |
| Account policy | `match_only` | `match_only`, `create` |
| Match rules | `email` | 1 or 2 rules |
| `auto_link_accounts_with_password` | false | |
| `prompt` | `select_account` | `select_account`, `login`, none |
| State lifetime | 10 min | fixed |
| `sso_link` token lifetime | 30 min | fixed (same as Moodle `CONFIRMTOKEN_EXPIRES`) |
| ID token clock skew | 5 min | fixed |
| Token endpoint timeout | 10 s | fixed |
| JWKS cache | 24 h | refetch once on unknown `kid` |
| Callback rate limit | 20 per minute per IP | |
| Secret expiry reminders | 30 days, 7 days, day of | |
| Match problems list | last 90 days | |
| `sso.password_login` | `everyone` | `everyone`, `unlinked_only`, `site_admins_only` |
| Providers | no limit | slug `^[a-z0-9-]{2,40}$` |

### 5.4 Failure reasons

`sso_state_invalid`, `sso_provider_error`, `sso_token_invalid`, `sso_tenant_not_allowed`, `sso_hd_not_allowed`, `sso_email_unverified`, `sso_domain_not_allowed`, `sso_match_claim_missing`, `sso_ambiguous_match`, `sso_no_account`, `sso_password_login_blocked`, `inactive`, `sso_link_expired`, `sso_provider_disabled`. These extend 001's `UserLoginFailed` reasons.

## 6. Permissions

New abilities (added to 002's `Ability` enum and default map):

| Action | Ability | Roles allowed | Scope |
| --- | --- | --- | --- |
| Add, edit, test, enable, disable, delete providers; set `sso.*` settings | `sso.providers.manage` | site_admin | site |
| View provider list and settings (no secrets) | `sso.providers.view` | site_admin, registrar | site |
| View match problems and names-to-review list | `sso.problems.view` | site_admin, registrar | site |
| Link or unlink an identity on another account | `users.manage` (001) plus `sso.identities.manage` | site_admin, registrar | site (not site admins, except by site_admin) |
| | | org_manager | home org unit in subtree; target holds no site or org-unit role |
| See another account's identities (provider, email last seen, last used) | `users.view` (002) | site_admin, registrar, org_manager, org_viewer | site / subtree |
| Link and remove own identities | none (own account) | any active account, not during login-as or student view | own |
| Sign in with a provider | none | guest | n/a |

## 7. Data model

PostgreSQL, one database per university, no university column.

### 7.1 `auth_providers`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| slug | text NOT NULL | UNIQUE; CHECK `slug ~ '^[a-z0-9-]{2,40}$'` |
| type | text NOT NULL | CHECK in (`microsoft`, `google`, `oidc`) |
| label | jsonb NOT NULL | locale map `{"en": "Microsoft 365", "ckb": "..."}`; JSONB matches 061's `locale_map` type, always read whole |
| icon | text NOT NULL DEFAULT 'generic' | CHECK in (`microsoft`, `google`, `generic`) |
| issuer_url | text NOT NULL | https only; for `microsoft` built from the tenant |
| tenant_id | text NULL | required when `type = 'microsoft'`; CHECK `type <> 'microsoft' OR tenant_id IS NOT NULL` |
| hosted_domains | text[] NOT NULL DEFAULT '{}' | Google `hd` values |
| client_id | text NOT NULL | |
| client_secret_encrypted | text NOT NULL | Laravel encrypter ciphertext |
| client_secret_fingerprint | char(8) NOT NULL | first 8 hex of SHA-256 of the secret, for display and audit |
| client_secret_expires_at | timestamptz NULL | |
| scopes | text NOT NULL DEFAULT 'openid profile email' | |
| prompt | text NULL DEFAULT 'select_account' | CHECK in (`select_account`, `login`) or NULL |
| endpoints | jsonb NOT NULL DEFAULT '{}' | discovered `authorization_endpoint`, `token_endpoint`, `userinfo_endpoint`, `jwks_uri`, `end_session_endpoint`; JSONB because the set comes from the provider and is replaced whole |
| endpoints_fetched_at | timestamptz NULL | |
| allowed_domains | text[] NOT NULL DEFAULT '{}' | lowercased; entries may start with `*.` |
| account_policy | text NOT NULL DEFAULT 'match_only' | CHECK in (`match_only`, `create`) |
| default_org_unit_id | bigint NULL FK `org_units(id)` ON DELETE RESTRICT | CHECK `account_policy <> 'create' OR default_org_unit_id IS NOT NULL` |
| match_rules | jsonb NOT NULL DEFAULT '[{"field":"email","claim":"email"}]' | array of 1 or 2 `{field, claim}`; validated by `MatchRuleData` DTO; CHECK `jsonb_array_length(match_rules) BETWEEN 1 AND 2` |
| trust_identifier_claims | boolean NOT NULL DEFAULT false | allows FR-027 auto-link on number claims |
| auto_link_accounts_with_password | boolean NOT NULL DEFAULT false | |
| field_map | jsonb NOT NULL | array of `{claim, field, policy}`; validated by `FieldMapData` DTO; JSONB because it is small configuration read whole with the provider |
| enabled | boolean NOT NULL DEFAULT false | |
| show_on_login_page | boolean NOT NULL DEFAULT true | |
| sort_order | smallint NOT NULL DEFAULT 0 | |
| config_changed_at | timestamptz NOT NULL | set when FR-009 fields change |
| last_tested_at | timestamptz NULL | CHECK `NOT enabled OR (last_tested_at IS NOT NULL AND last_tested_at >= config_changed_at)` |
| last_error_at | timestamptz NULL | |
| last_error | text NULL | CHECK length <= 500 |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Index: (`enabled`, `sort_order`).

### 7.2 `user_identities` (replaces the sketch in 001 section 7.5)

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE CASCADE | index |
| auth_provider_id | bigint NOT NULL FK `auth_providers(id)` ON DELETE RESTRICT | |
| subject | text NOT NULL | FR-016; CHECK length 1 to 255 |
| email_at_link | citext NULL | |
| email_last_seen | citext NULL | |
| linked_via | text NOT NULL | CHECK in (`auto_match`, `password_confirmed`, `link_token`, `user_link`, `admin_link`, `created`, `moodle_import`) |
| linked_by | bigint NULL FK `users(id)` ON DELETE SET NULL | admin for `admin_link` |
| linked_at | timestamptz NOT NULL | |
| last_used_at | timestamptz NULL | written at most once per 5 minutes |

UNIQUE (`auth_provider_id`, `subject`). Index (`user_id`).

### 7.3 `sso_match_problems`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| auth_provider_id | bigint NOT NULL FK `auth_providers(id)` ON DELETE CASCADE | |
| kind | text NOT NULL | CHECK in (`ambiguous`, `claim_missing`) |
| match_field | text NOT NULL | |
| value_hash | char(64) NOT NULL | SHA-256 of the normalised value (no plain email stored) |
| value_masked | text NOT NULL | `a***@uoz.edu.krd`, `2***4` |
| candidate_user_ids | bigint[] NOT NULL DEFAULT '{}' | |
| occurrences | integer NOT NULL DEFAULT 1 | |
| first_seen_at, last_seen_at | timestamptz NOT NULL | |
| resolved_at | timestamptz NULL | |
| resolved_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |

UNIQUE (`auth_provider_id`, `kind`, `value_hash`) WHERE `resolved_at IS NULL`. Rows older than 90 days and resolved are deleted by a daily job.

### 7.4 Columns and values needed in v1 tables

| Table | Change |
| --- | --- |
| `users.managed_by` (001) | add `sso` to the CHECK |
| `account_tokens.purpose` (001) | add `sso_link`; `payload` holds `{provider_id, subject, email}` as encrypted text |
| `user_sessions` (001) | add `auth_method text NOT NULL DEFAULT 'password'` CHECK in (`password`, `sso`, `remember`) and `user_identity_id bigint NULL FK user_identities(id) ON DELETE SET NULL` for FR-039 and US-12 |
| `settings` (061) | new group `sso`: `password_login` (enum, `everyone`), `primary_login` (bool, false) |

### 7.5 Diagram

```mermaid
erDiagram
    org_units ||--o{ auth_providers : "default unit for created accounts"
    auth_providers ||--o{ user_identities : issues
    users ||--o{ user_identities : "signs in with"
    auth_providers ||--o{ sso_match_problems : records
    user_identities ||--o{ user_sessions : "started"
    users ||--o{ account_tokens : "sso_link tokens"
    auth_providers {
        bigint id PK
        text slug UK
        text type
        text tenant_id
        text[] allowed_domains
        text account_policy
        jsonb match_rules
        jsonb field_map
        boolean enabled
    }
    user_identities {
        bigint id PK
        bigint user_id FK
        bigint auth_provider_id FK
        text subject
        text linked_via
        timestamptz last_used_at
    }
    sso_match_problems {
        bigint id PK
        bigint auth_provider_id FK
        text kind
        char value_hash
        bigint[] candidate_user_ids
    }
```

### 7.6 Code shape

| Piece | Name |
| --- | --- |
| Actions | `CreateAuthProvider`, `UpdateAuthProvider`, `RefreshProviderConfiguration`, `TestAuthProvider`, `EnableAuthProvider`, `DisableAuthProvider`, `DeleteAuthProvider`, `StartSsoSignIn`, `CompleteSsoSignIn`, `ResolveSsoAccount`, `LinkIdentity`, `ConfirmIdentityLinkWithPassword`, `ConfirmIdentityLinkWithToken`, `UnlinkIdentity`, `CreateAccountFromSso`, `ApplySsoFieldMap`, `RecordMatchProblem`, `ResolveMatchProblem`, `StartProviderSignOut` |
| Query builders | `AuthProviderQueryBuilder` (`enabled()`, `forLoginPage()`), `UserIdentityQueryBuilder` (`forProviderSubject()`, `forUser()`), `UserQueryBuilder::matchForSso(MatchRuleData, string)` (001) |
| DTOs | `AuthProviderData`, `MatchRuleData`, `FieldMapData`, `SsoClaimsData` (validated claims), `SsoResolutionData` (outcome + reason) |
| Services | `OidcClient` (discovery, PKCE, token exchange; built on Laravel Socialite drivers `microsoft`, `google` and a generic OIDC driver), `IdTokenValidator` (JWKS, `firebase/php-jwt` or `lcobucci/jwt`), `DomainMatcher`, `ClaimNormaliser` |
| Jobs | `RefreshProviderConfigurationsJob` (daily), `CheckClientSecretExpiryJob` (daily), `PruneMatchProblemsJob` (daily) |

## 8. Events, notifications and audit

| Domain event | Notified | Channel | Audit (060 key) |
| --- | --- | --- | --- |
| `UserLoggedIn` (method `sso`, provider) | user on new device (001 FR-069) | in-app, email | No (sessions) |
| `UserLoginFailed` (reasons 5.4) | nobody | none | No; counted in metrics; `sso_ambiguous_match` and `sso_match_claim_missing` write `sso_match_problems` |
| `IdentityLinked` (linked_via) | account owner | email, WhatsApp (security, not optional) | `auth.identity_linked` |
| `IdentityUnlinked` (reason, actor) | account owner | email, WhatsApp (security) | `auth.identity_unlinked` |
| `IdentityLinkRequested` | account owner | email, WhatsApp link (`sso_link` token) | No |
| `AccountCreatedBySso` | nobody | none | `auth.account_created_by_sso` |
| `AccountUpdated` from field map | nobody | none | `user.updated` with before/after, origin `sso` |
| `AuthProviderCreated`, `AuthProviderUpdated`, `AuthProviderEnabled`, `AuthProviderDisabled`, `AuthProviderDeleted` | site admins (enable/disable only) | in-app | `admin.sso_provider_changed` (secrets masked) |
| `AuthProviderTested` (result) | nobody | none | `admin.sso_provider_tested` |
| `AuthProviderFailing` | site admins, max 1 per hour per provider | in-app, email | `admin.sso_provider_failing` |
| `ClientSecretExpiring` | site admins | in-app, email | No |
| `MatchProblemResolved` | nobody | none | `auth.sso_match_problem_resolved` |

New notification types for 050's catalogue: `account.identity_linked` (critical, email F, WhatsApp On), `account.identity_unlinked` (critical, email F, WhatsApp On), `admin.sso_provider_failing` (critical, email F), `admin.sso_secret_expiring` (normal, email On).

Moodle: emails for link confirmation and account confirmation are sent directly with `email_to_user()` "to ensure its not routed to a popup" (`auth_oauth2\api::send_confirm_link_login_email()`, `send_confirm_account_email()`); events `\core\event\user_loggedin`, `\core\event\user_login_failed`; `auth_oauth2\api::user_deleted()` removes linked logins on user deletion.

## 9. Interface notes

| Screen | Notes |
| --- | --- |
| Sign in | Provider buttons first, full width on phones, in `sort_order`, label in the current locale ("Sign in with Microsoft" style), brand icon at the inline start. Divider "or". Password form below, or behind a link when `sso.primary_login` is on. Same in Classic and Modern. Buttons are links with `rel="nofollow"`; no JavaScript needed. |
| Confirm link | Masked email of the matched account, provider name, password field (`dir="ltr"`), "Send me a link instead", "Cancel". |
| Sign-out prompt | Card "You are signed out of Kani" with "Sign out of Microsoft" (primary) and "Not now". |
| Profile > Security > Sign-in methods | Password row (Set / Change / not set). Identity rows: provider icon and label, `email_last_seen` in `<bdi>` and `dir="ltr"`, linked date, last used date. "Link {provider}" per enabled provider. Classic: table. Modern: cards. |
| Admin > Single sign-on > Providers | List with status chips (Draft, Enabled, Disabled, Error), last tested, secret expiry. Wizard per type: Microsoft asks tenant id, client id, secret, expiry date, and shows the redirect URI to copy (`https://{host}/auth/sso/{slug}/callback`) and the post-logout URI. |
| Provider detail | Tabs: Connection, Domains, Matching and accounts, Field map, Test, Audit. Field map editor: rows claim, Kani field (picker), policy (On create / If empty / Always). |
| Test result | Two columns: claim and value (Plex Mono, `dir="ltr"`), mapped field; result cards for tenant, domain, email verified, match. |
| Match problems | Table: provider, kind, masked value, candidates (links), occurrences, last seen, "Mark resolved". |
| Account (admin) | New "Sign-in methods" panel on 001's account page with Unlink (reason dialog) and "Link identity" (provider + subject). |

RTL: logical properties; email addresses, subjects and URLs always `dir="ltr"` inside `<bdi>`. All dates per 001 locale rules with Western digits. Error messages translated in all 5 locales; provider names (Microsoft, Google) are not translated.

## 10. Performance and Octane notes

- Sign-in callback budget: 1 query for the provider (cached in Redis per provider id for 10 minutes, busted by provider Actions), 1 for the identity lookup by unique index, at most 2 for matching (each by unique or partial unique index), 1 insert for the identity, then 001's 3 sign-in queries. JWKS and discovery come from Redis.
- Exam spike: 3,000 students signing in within 5 minutes via SSO costs no password hashing; the cost moves to the token exchange (one outbound HTTPS call, about 150 to 400 ms to Microsoft). Use a shared Guzzle client with connection reuse; run the token exchange in the request (it must finish before redirect), with the 10-second timeout. k6 test: mock IdP at 50 sign-ins per second.
- `last_used_at` written at most every 5 minutes per identity (Redis guard key), like 001 `last_seen_at`.
- Secret decryption happens per request when needed; the decrypted secret is never stored in a static property or singleton.
- Octane safety: `OidcClient` and `IdTokenValidator` are stateless; state, nonce, PKCE verifier and the ID token live in the session; no per-request data in static properties. Moodle's `auth_oauth2\auth` keeps `private static $userinfo` and `$userpicture` between calls, which would leak between requests under a long-running worker; Kani MUST NOT copy that pattern.
- Jobs run on the default queue, never the exam queue.

## 11. Edge cases

| Case | Expected behaviour |
| --- | --- |
| Student shares a lab PC; previous student still signed in to Microsoft | `prompt=select_account` forces the picker; sign-out prompt offers provider sign-out (US-12). |
| University renames a student's Microsoft email | Same `oid`, same identity; `email_last_seen` updated; Kani email changes only if the field map policy is `always` and the account is not SIS-managed. |
| Student leaves and IT deletes, then recreates, their Microsoft account | New `oid`, so a new subject; matching runs again; if the account has the old identity, both rows exist until an admin unlinks the old one. |
| Two Kani accounts share one email (imported) | `sso_ambiguous_match`, match problem recorded; registrar fixes emails or links manually. |
| A university uses two Microsoft tenants (staff and students) | Two `microsoft` providers, one per tenant, with separate buttons or the same label. |
| Provider returns names in Arabic script | Field map can target `given_name`/`family_name` directly; SIS-managed accounts ignore it. |
| Provider down during an exam | Error page offers password sign-in for accounts with a password; department office can issue a temporary password (001 US-4). Recommend `sso.password_login = everyone` during the first term. |
| Matched account is `pending` with an open activation link | Link, activate, invalidate the activation token. |
| Matched account is the last site admin | Never auto-linked (FR-027); admin links from their own session. |
| ID token `kid` not in cached JWKS | Refetch JWKS once; if still missing, `sso_token_invalid`. |
| Clock skew between Kani and provider | 5-minute allowance on `iat` and `nbf`; `exp` strict. |
| Callback opened in a second tab | State is single-use; second tab shows "opened twice". |
| User links Google while a site admin is viewing as them | Refused (login-as is read-only, 001 FR-071). |
| Provider disabled while users hold identities | Buttons hidden, callbacks refused, identities kept; accounts without a password need a temporary password or a re-enabled provider. |
| `employeeid` claim holds `S-21034` but Kani has `21034` | No match; the admin fixes the claim source or data; Kani does not strip prefixes. |
| User removes their only identity on an account with no password | Refused (FR-038). |
| Subject longer than 255 characters (non-standard OIDC) | Refused with `sso_token_invalid` and logged. |

## 12. Out of scope (for this spec)

| Item | Where |
| --- | --- |
| LDAP / Active Directory bind and sync, NTLM | Later LDAP spec (not numbered); FR-050 gives the Moodle evidence |
| SAML 2.0 (Shibboleth, ADFS) | Later; add only if a university has SAML-only identity |
| Facebook, LinkedIn, Apple, other social logins | Not planned (not university identities) |
| Using provider tokens for OneDrive, Google Drive or SMTP (Moodle system accounts, `oauth2_system_account`, `SMTPWITHXOAUTH2`) | Later integrations spec |
| Kani as an OAuth 2 / OIDC provider for other apps (Moodle 5.3 `oauth2_server_*`) | Later public API spec |
| Kani-side multi-factor authentication | Later MFA spec; SSO users rely on the provider's MFA |
| SCIM provisioning from Entra ID or Google | Later; SIS sync owns provisioning |
| Group or role mapping from provider claims | Later; roles come from 002 and SIS |
| Single logout pushed from the provider (front-channel or back-channel logout) | Later |

## 13. Moodle import mapping

| Moodle | Kani | Rule |
| --- | --- | --- |
| `oauth2_issuer` with `servicetype = microsoft` | `auth_providers` draft, `type = microsoft` | Tenant cannot be derived from `common`; importer asks for it. Client id copied; secret copied only if the admin confirms; `enabled = false` until tested |
| `oauth2_issuer` `google` | draft `type = google` | `alloweddomains` copied to `allowed_domains` and proposed as `hosted_domains` |
| `oauth2_issuer` custom with OIDC discovery | draft `type = oidc` | `baseurl` to `issuer_url` |
| `oauth2_issuer` Facebook, LinkedIn, Nextcloud, Clever, IMS OBv2.1 | not imported | Listed in the report |
| `oauth2_issuer.alloweddomains` | `allowed_domains` | split on `,`, trimmed, lowercased |
| `oauth2_issuer.requireconfirmation = 1` | `auto_link_accounts_with_password = false` | |
| `oauth2_user_field_mapping` | `field_map` | Only targets in FR-033; `firstname` to `given_name_latin`, `lastname` to `family_name_latin`, `email`, `phone1` to `phone`, `lang` to `locale`, `picture` to `photo`; others reported; policies from `auth_oauth2/field_lock_*` (`unlocked` to `always`, `unlockedifempty` to `if_empty`, `locked` to `on_create`) |
| `auth_oauth2_linked_login` (confirmed) | no identity row; `users.email_verified_at` set when the linked `email` equals the user's email | Moodle keys links by email or mapped username, not by `oid`/`sub`, so Kani re-links on first sign-in (US-13) |
| `auth_oauth2_linked_login` (pending `confirmtoken`) | skipped | counted |
| `user.auth = 'oauth2'` | `password` NULL (001 import already does this) | |
| `oauth2_refresh_token`, `oauth2_access_token`, `oauth2_system_account` | not imported | |
| `auth_ldap` settings | not imported | Reported for the later LDAP spec |

## 14. Open questions

1. Which pilot universities use Microsoft 365, which use Google Workspace, and which only on-premises AD? (Guess: Microsoft 365 for staff at most; students vary.) This decides whether LDAP needs a spec soon.
2. Do student Microsoft accounts carry the student number in a claim (`employeeid` or an extension attribute)? If yes, `student_number` is a safer match rule than email.
3. Should `auto_link_accounts_with_password` default to true for a `microsoft` provider bound to the university tenant? The spec says false (safer, one extra step per lecturer).
4. Is `sso.password_login = unlinked_only` wanted for staff in the first year? The spec keeps `everyone` as the default because WAHA and provider outages must not lock out an exam.
5. Should registrar be allowed to manage providers? The spec says site_admin only.
6. Who in BadinanSoft cloud registers the Entra and Google apps: one multi-tenant BadinanSoft app with per-university tenant restriction, or one app per university? The spec supports both (client id per provider); a shared app is simpler to run, a per-university app keeps secrets with the university.
7. Should accounts created by SSO (policy `create`) be limited to a guest-like state until a registrar approves them? The spec creates them `active` with no course memberships.

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 001 | Section 7.5: replace the `user_identities` sketch with section 7.2 here (FK `auth_provider_id` instead of a `provider` text column, `linked_via`, `email_last_seen`). |
| 001 | `users.managed_by` CHECK: add `sso`. |
| 001 | `account_tokens.purpose` CHECK: add `sso_link`. |
| 001 | `user_sessions`: add `auth_method` and `user_identity_id` (section 7.4). |
| 001 | `UserLoginFailed` reasons: add section 5.4 values; `UserLoggedIn` gets `method` and `provider_id`. |
| 001 | FR-040 (password reset): accounts with no password receive no reset link; forgot-password page shows the SSO hint (FR-044). |
| 002 | Ability enum: add `sso.providers.manage`, `sso.providers.view`, `sso.problems.view`, `sso.identities.manage` with the defaults in section 6. |
| 050 | Notification catalogue: add the 4 types in section 8. |
| 060 | `AuditEvent` enum: add `auth.identity_linked`, `auth.identity_unlinked`, `auth.account_created_by_sso`, `auth.sso_match_problem_resolved`, `admin.sso_provider_changed`, `admin.sso_provider_tested`, `admin.sso_provider_failing`. |
| 061 | Setting group `sso` (`password_login`, `primary_login`); health check entries for provider errors and secret expiry; Administration navigation item "Single sign-on". |
