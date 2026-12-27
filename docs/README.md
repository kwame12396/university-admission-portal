# Documentation

Start with the page that matches what you want to do.

| I want to | Read |
|---|---|
| Apply, or review applications | [User guide](USER-GUIDE.md) |
| Install it, put it online, back it up or fix a problem | [Setup and maintenance](SETUP.md) |
| Know how scores work and exactly what the system allows | [Rules](RULES.md) |
| Understand how the code is organised and the main decisions | [Architecture](ARCHITECTURE.md) |
| Change the code or run the tests | [Development](DEVELOPMENT.md) |
| Look up a table or column | [Database reference](DATABASE.md) |
| Look up a page address, its fields and who may use it | [Pages and routes](ROUTES.md) |
| Check how accounts and documents are protected | [Security](SECURITY.md) |

[CHANGELOG.md](../CHANGELOG.md) lists what changed between versions.

## Words used

| Word | Meaning |
|---|---|
| **Applicant** | Someone applying to the university |
| **Administrator** | A member of staff who reviews applications. The code calls this role `admin` |
| **Programme** | A degree someone can apply for |
| **Qualification** | The school examination an applicant took, such as BGCSE |
| **Points** | What one grade is worth, from 0 to 8 |
| **Score** | The points of the six best subjects added up, out of 48 |
| **Minimum score** | A score below which an applicant is marked. It never rejects anyone by itself |
| **Seats** | The most applicants a programme can accept |
| **Draft** | An application that has not been submitted, or was returned for corrections |

BGCSE is the Botswana General Certificate of Secondary Education. IGCSE is the International General Certificate of Secondary Education. IB is the International Baccalaureate. Matric is South Africa's National Senior Certificate.

## Keeping this up to date

`tests/Unit/DocumentationTest.php` compares these pages with the code. The tests fail if a route, column or setting is not described here, or if a link is broken. It cannot check whether an explanation is still true, so read the matching page whenever you change how something works.
