# Database reference

The database has 8 tables, all created by [`database/schema.sql`](../database/schema.sql). It needs MariaDB 10.4 or MySQL 8.0.16 or newer, because older versions of MySQL ignore `CHECK` rules.

- Text is stored as `utf8mb4`, so names in any language are kept as typed.
- Times are stored in Botswana time. The app sets the time zone on every connection.
- The connection uses strict mode, so a value that is too long or out of range is refused instead of being cut short.

The code checks every rule first, to give a clear message. The constraints below are the last line of defence.

## Diagram

Only keys are shown. Each table is described in full below.

```mermaid
erDiagram
    users ||--o| applicant_profiles : "has details"
    users ||--o| applications : "makes"
    programmes ||--o{ applications : "receives"
    applications ||--o{ results : "lists"
    applications ||--o{ documents : "includes"
    applications ||--o{ status_history : "records"
    users |o--o{ status_history : "made"
    users {
        int id PK
        varchar email UK
        char reset_token_hash UK
    }
    login_attempts {
        int id PK
    }
    applicant_profiles {
        int user_id PK, FK
    }
    programmes {
        int id PK
        varchar name UK
    }
    applications {
        int id PK
        int user_id FK, UK
        int programme_id FK
    }
    results {
        int id PK
        int application_id FK
    }
    documents {
        int id PK
        int application_id FK
    }
    status_history {
        int id PK
        int application_id FK
        int changed_by FK
    }
```

## People and accounts

### `users`

One row for each person who can sign in.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number |
| `email` | VARCHAR(150) | No |  | The address used to sign in, in lower case |
| `password_hash` | VARCHAR(255) | No |  | bcrypt hash. The password itself is never stored |
| `role` | ENUM | No | `applicant` | `applicant` or `admin` |
| `full_name` | VARCHAR(120) | No |  | Name as it appears on the ID |
| `status` | ENUM | No | `pending` | `pending` until the email address is confirmed, then `active` |
| `session_version` | INT UNSIGNED | No | `1` | Goes up by one when the password changes, which signs out every other device |
| `reset_token_hash` | CHAR(64) | Yes |  | SHA-256 hash of the current emailed link, for confirming or resetting |
| `reset_expires_at` | DATETIME | Yes |  | When that link stops working |
| `link_sent_at` | DATETIME | Yes |  | When the last link was emailed. Limits people to one every five minutes |
| `created_at` | DATETIME | No | Time of saving | When the account was made |

- Unique: `email`, `reset_token_hash`.

### `login_attempts`

Counts sign-in attempts and registrations, to slow down guessing. Rows older than a day are deleted whenever someone signs in.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number |
| `email` | VARCHAR(150) | No |  | The address that was typed, even if it has no account. Registrations are stored as `:register` |
| `ip_address` | VARCHAR(45) | No |  | Where the attempt came from |
| `attempted_at` | DATETIME | No | Time of saving | When it happened |

- Index for searching: `email`, `attempted_at`.
- Index for searching: `ip_address`, `attempted_at`.

### `applicant_profiles`

Personal details. The identity details are fixed once the application is submitted.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `user_id` | INT UNSIGNED | No |  | The account. Also the key of this table, so each person has one profile |
| `phone` | VARCHAR(20) | No |  | Contact number. Can always be changed |
| `date_of_birth` | DATE | No |  | The code requires an age of at least 14 |
| `nationality` | VARCHAR(60) | No |  | As typed |
| `id_number` | VARCHAR(30) | No |  | National ID or passport number |
| `address` | VARCHAR(300) | No |  | Postal address. Can always be changed |

- `user_id` points to `users`: deleted with it.

## Programmes

### `programmes`

The programmes people can apply for. The installer fills this from `Catalogue`.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number |
| `faculty` | VARCHAR(80) | No |  | Faculty name, used for grouping |
| `name` | VARCHAR(120) | No |  | Programme name |
| `min_points` | TINYINT UNSIGNED | Yes |  | Lowest suggested score. Empty means none |
| `seats` | SMALLINT UNSIGNED | Yes |  | Most applicants who can be accepted. Empty means no limit |
| `is_open` | TINYINT(1) | No | `1` | 1 if new applicants can choose it, 0 if not |

- Unique: `name`.
- Index for searching: `faculty`, `name`.
- Check: `min_points BETWEEN 0 AND 48`.

## Applications

### `applications`

One application for each person. The unique `user_id` is what limits each person to one.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number. Shown as a reference such as `APP-00001` |
| `user_id` | INT UNSIGNED | No |  | The applicant |
| `programme_id` | INT UNSIGNED | No |  | The chosen programme |
| `qualification` | ENUM | No |  | `BGCSE`, `IGCSE`, `IB`, `Matric` or `Other` |
| `qualification_name` | VARCHAR(100) | No | Empty text | Only used when the qualification is `Other` |
| `status` | ENUM | No | `draft` | `draft`, `pending`, `review`, `accepted` or `rejected` |
| `submitted_at` | DATETIME | Yes |  | First submission. It stays the same if the application is returned and sent again |
| `created_at` | DATETIME | No | Time of saving | When it was started |

- Unique: `user_id`.
- Index for searching: `programme_id`, `status`.
- Index for searching: `status`, `submitted_at`.
- `user_id` points to `users`: deleted with it.
- `programme_id` points to `programmes`: it cannot be deleted while this row exists.

### `results`

One row for each subject.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number |
| `application_id` | INT UNSIGNED | No |  | The application |
| `subject` | VARCHAR(100) | No |  | A subject from the list for that qualification |
| `grade` | VARCHAR(2) | No |  | A grade that qualification uses |
| `points` | TINYINT UNSIGNED | No |  | 0 to 8, worked out by the server |

- Unique together: `application_id`, `subject`.
- `application_id` points to `applications`: deleted with it.
- Check: `points <= 8`.

### `documents`

Details of uploaded files. The files are in `storage/uploads`.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number |
| `application_id` | INT UNSIGNED | No |  | The application |
| `type` | ENUM | No |  | `id`, `certificate`, `transcript`, `birth` or `other` |
| `stored_name` | VARCHAR(80) | No |  | Random file name on the server |
| `original_name` | VARCHAR(200) | No |  | Name shown when it is downloaded |
| `mime` | VARCHAR(60) | No |  | File type, found by reading the content |
| `uploaded_at` | DATETIME | No | Time of saving | When it was uploaded |

- Index for searching: `application_id`, `type`.
- `application_id` points to `applications`: deleted with it.

### `status_history`

Every change of status, with who made it. Rows are only added, never changed. The newest `id` is also the version number that a decision must name.

| Column | Type | Empty? | Default | Meaning |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | Automatic | Row number |
| `application_id` | INT UNSIGNED | No |  | The application |
| `status` | ENUM | No |  | The new status. `draft` means it was returned for corrections |
| `message` | VARCHAR(2000) | No | Empty text | What the administrator wrote to the applicant |
| `changed_by` | INT UNSIGNED | Yes |  | Who made the change |
| `created_at` | DATETIME | No | Time of saving | When it happened |

- Index for searching: `application_id`, `id`.
- `application_id` points to `applications`: deleted with it.
- `changed_by` points to `users`: emptied when it is deleted.

## How the ranking query works

`Applications::ranking` does the work in the database:

1. `ROW_NUMBER` puts each applicant's results in order, best first.
2. The first six are added up to give the score.
3. `RANK` puts the scores in order. Equal scores share a position, and the next position is skipped: 1, 2, 2, 4.

`testDatabaseScoreAgreesWithTheScoreShown` checks that this gives the same score as `Score::total`, which is used on the applicant's pages.

## What happens when something is deleted

- Deleting a user deletes their profile, application, results, document details and history. The app has no button for this.
- Uploaded files are not in the database, so they must be deleted from `storage/uploads` as well. Look up `stored_name` before deleting the row.
- Deleting an administrator keeps the decisions they made, without their name.
- A programme with applications cannot be deleted. Close it instead.

## Changing the structure

There is no migration tool. `bin/install.php` creates the tables only when the database is empty, and never changes existing ones. If you edit `schema.sql`, write the matching `ALTER TABLE` statements for databases already in use, and update this page. A test fails if a column is missing here.
