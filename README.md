# University Admission Portal

A web system for university applications. Applicants choose a programme, enter their school results, upload documents and follow their status. Administrators review each application and see applicants ranked by score.

Built with PHP, MySQL and plain JavaScript. There is no framework and nothing to install to run it beyond PHP and a database.

![An applicant's results page. Each block is one point, and the score updates as grades are chosen](docs/images/results.png)

This is a student project with example programmes. It does not belong to any university.

## Main features

**For applicants**

- 87 undergraduate programmes in 10 faculties
- BGCSE, IGCSE, IB, Matric and other qualifications, each with its own subjects and grades
- A score that updates while grades are being chosen
- Saved drafts, with a list of what is still missing
- ID, certificate and other uploads as PDF, JPG or PNG
- Status tracking, with an email at each change

**For administrators**

- Search, filters and a spreadsheet download
- Review, accept, reject, reopen or return for corrections, with a message to the applicant
- A ranking for each programme
- Optional minimum scores and seat limits, and the choice to open or close each programme
- A history of every status change and who made it

![The ranking page for one programme](docs/images/ranking.png)

## How the score works

Each grade is worth points. The score is the total of the six best subjects, so the highest possible is 6 × 8 = 48.

| Letter grade | A* | A | B | C | D | E | F | G | U |
|---|---|---|---|---|---|---|---|---|---|
| **Points** | 8 | 7 | 6 | 5 | 4 | 3 | 2 | 1 | 0 |

| IB or Matric level | 7 | 6 | 5 | 4 | 3 | 2 | 1 |
|---|---|---|---|---|---|---|---|
| **Points** | 8 | 7 | 6 | 5 | 4 | 3 | 0 |

The second table is this project's own assumption, made so that every qualification has the same maximum. It is not an official conversion. The tables are in `src/Domain/Qualification.php`.

Applicants need at least five subjects to submit. Two versions of one subject, such as IGCSE Mathematics Core and Extended, cannot both be entered. Equal scores share a position in the ranking. The ranking does not check subject requirements for a programme, and it never accepts or rejects anyone by itself.

## Documentation

| Page | What it covers |
|---|---|
| [User guide](docs/USER-GUIDE.md) | Step by step for applicants and administrators, with pictures |
| [Setup and maintenance](docs/SETUP.md) | Installing, settings, going online, backups and fixing problems |
| [Rules](docs/RULES.md) | What the system allows, and the test that proves each rule |
| [Architecture](docs/ARCHITECTURE.md) | How the code is organised and the main decisions |
| [Development](docs/DEVELOPMENT.md) | Running the tests, adding a page and code style |
| [Database reference](docs/DATABASE.md) | Every table and column, with diagrams |
| [Pages and routes](docs/ROUTES.md) | Every address, its fields and who may use it |
| [Security](docs/SECURITY.md) | How accounts and records are protected |

A test compares these pages with the code, so a missing route, column or setting fails the build. [CHANGELOG.md](CHANGELOG.md) lists what changed from version 1.

## Try it with Docker

```
docker compose up -d --build
docker compose exec app php bin/install.php --demo
```

Open <http://localhost:8080>. The second command prints the demo password. The people in the demo are invented.

Emails are not sent while you try it out. To read them, run:

```
docker compose exec app sh -c 'cat storage/mail/*'
```

## Set it up with XAMPP

You need PHP 8.2 or newer, and MariaDB 10.4 or MySQL 8.0.16 or newer.

1. Put this folder in `htdocs`.
2. Copy `.env.example` to `.env`. Set `APP_URL` to the address of the folder, such as `http://localhost/university-admission-portal`, and fill in the database details.
3. Run `php bin/install.php --demo` to create the database with demo data.
4. Open the address you set in `APP_URL`.

For real use, leave out `--demo` and create an administrator instead:

```
php bin/install.php --admin=name@example.com --name="Full Name"
```

This prints a link for choosing a password. No account is created with a default password.

While `MAIL_DRIVER=log`, emails are saved as text files in `storage/mail` instead of being sent. New applicants find their confirmation link there.

## Before putting it online

Follow the [checklist in the setup guide](docs/SETUP.md#going-online). It covers the web server, database permissions, upload limits, email and backups.

## Tests

```
composer install
composer test
composer analyse
```

The tests wipe their own database, which must have a name ending in `_test`. Set `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USER` and `TEST_DB_PASS` if yours are different from the XAMPP defaults. GitHub runs the same checks on every push, against MariaDB 10.4 and MySQL 8.4.

## Project structure

```
bin/install.php    creates the database, an administrator or the demo data
database/          schema.sql
public/            the only folder the web server shows: index.php, styles, script, fonts
src/
  Routes.php       every URL and which roles may use it
  App.php          turns a request into a response
  Controllers/     read the form, call a service, choose a page
  Services/        applications, ranking, sign-in, demo data
  Domain/          scoring, qualifications, statuses and the programme list
  Core/            database, sessions, forms, uploads and other shared parts
docs/              the documentation
templates/         the pages
tests/             unit tests and whole-request tests
```

## Known limits

- One application for each person, with one programme choice.
- Results are typed in by the applicant. An administrator has to compare them with the certificate.
- Emails are sent during the request, so a slow mail server slows the page.
- Someone using many addresses can still pause sign-in for one account for 15 minutes at a time.
- There is no two-step sign-in, and no separate intake for each year.
