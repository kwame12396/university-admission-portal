# Security

This page explains what the system protects, how it does it and what it does not cover.

## Reporting a problem

Please do not describe a security problem in a public issue. Open an issue that says only that you have found one, and the maintainer will arrange a private way to share the details.

## What is protected

| Information | Who can read it |
|---|---|
| Personal details, results and documents | The applicant, and administrators once the application is submitted |
| Messages from administrators | The applicant and administrators |
| Passwords and link codes | Nobody. Only hashes are stored |

## How each risk is handled

| Risk | Protection | Code |
|---|---|---|
| Guessing passwords | Limits on attempts, described below. At least 10 characters, with common passwords refused | `LoginThrottle`, `PasswordPolicy` |
| Stolen database | Passwords use bcrypt at cost 12. Emailed links are stored as SHA-256 hashes | `PasswordPolicy`, `Auth` |
| Finding out who has an account | Sign-in and password reset give the same answers for unknown addresses, and sign-in does the same amount of work | `Auth` |
| Taking over a session | A new session number at sign-in, cookies that scripts cannot read, an hour's idle limit, and sign-out everywhere after a password change | `Session` |
| SQL injection | Every value is a bound parameter | `Db` |
| Scripts in text (XSS) | Every value is escaped in templates. The Content Security Policy blocks inline scripts and other sites | `helpers.php`, `App` |
| Forms sent from other sites (CSRF) | A secret token on every POST. Nothing is changed by opening a link | `App::dispatch` |
| Opening other people's records | Applicants reach only their own application. Documents are checked one by one. The answer is "not found", so numbers cannot be probed | `Applications`, `ApplicantController::download` |
| Harmful uploads | Checked by content and size, renamed, stored outside the public folder and sent as a download with the right ending | `Uploads` |
| Formulas in the CSV file | Cells that start like a formula are quoted | `Response::csv` |
| Being shown inside another site | Framing is refused | `App::securityHeaders` |
| Changing a result after submitting | Every change first checks that the application is still a draft | `Applications::lockDraft` |
| Private messages in email | Status emails do not include the administrator's message | `Applications::changeStatus` |
| Flooding someone's inbox | One link for each account every five minutes | `Auth` |
| Two people acting at once | Rows are locked, and decisions name the version that was read | `Applications` |

Registration does say when an email address is already used, because people need to know why it failed.

## Sign-in limits

All limits look at the last 15 minutes, except registration.

| Limit | Number |
|---|---|
| Wrong passwords for one account from one address | 5 |
| Attempts on one account from anywhere | 30 |
| Attempts from one address on any accounts | 30 |
| Registrations from one address in an hour | 60 |

A successful sign-in clears the count for that person and address. A password reset clears it for the account.

## Headers sent with every page

`Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` and `Cache-Control: no-store`. `Strict-Transport-Security` is added when `APP_URL` starts with `https://`. These come from `App::securityHeaders`, and `testEveryResponseHasSecurityHeaders` checks them.

## Record of decisions

Every submission and change of status is kept in `status_history`, with the person, time and message. The app only adds to it. Sign-ins and downloads are not recorded, except for the attempt counts used by the limits above.

## What is not covered

- There is no two-step sign-in.
- Someone using many addresses can still pause sign-in for one account for 15 minutes at a time.
- Uploaded files are not scanned for viruses.
- Results are typed by the applicant and are not checked with an examination body.
- There is no button for locking or deleting an account.
- Files and database rows are not encrypted by the app. Use disk encryption on the server if you need it.
- The person who runs the server can read and change everything in the database.

[SETUP.md](SETUP.md#going-online) has the checklist for a safe installation.
