# Changelog

## 2.0.1

### Added

- User guide, setup guide, rules, database and route references, security and development pages
- A test that compares the documentation with the code

### Fixed

- The installer showed a stack trace when `.env` was missing. It now says what to do.

The database has not changed.

## 2.0.0

Rewritten from the start. Version 1 is still available under the `v1.0.0` tag. The database layout is different, so version 1 data does not carry over.

### Security problems fixed

- The forgotten password page showed the reset link to whoever asked for it, so anyone could take over an account. Links are now emailed, stored as hashes and work once.
- The administrator account had a published default password. The installer now creates administrators with a link for choosing their own.
- A database setup page was open to the public.
- Uploads were saved in the public folder and checked only by file name. They are now checked by content, renamed and kept private.
- Forms had no protection against requests sent from other sites, and administrator sign-in had no attempt limit.
- Names in the spreadsheet download could run as formulas.

### Bugs fixed

- The same subject could be entered more than once and counted each time.
- Subjects, programmes and document types were not checked, so any value could be stored.
- IB and Matric applicants had to use letter grades.
- Some programmes were listed under the wrong faculty.
- One person could end up with two applications.

### Added

- Qualification types with their own subjects and grades
- Return for corrections, reopening and a status history
- Minimum scores, seat limits and an open or closed setting for each programme
- Email confirmation and status emails
- Phone layout and keyboard support
- Installer, Docker setup, automatic tests and static analysis

### Removed

- Postgraduate programmes. Scoring uses school results, which do not suit them.
- Files that did not belong in the project, including sample uploads and a university's image.
