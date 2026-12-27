# Pages and routes

Every address in the system is listed in [`src/Routes.php`](../src/Routes.php). This page says what each one does and who may use it. The system returns web pages, not JSON.

## How requests work

- **Forms.** Every POST must include the hidden `_csrf` field from the page. Without it the answer is 419.
- **Success.** A saved form answers 303 and sends the browser to another page, so refreshing never sends it twice.
- **Mistakes.** A form with errors answers 422 and shows the form again with a message beside each field.
- **Broken rules.** An action the rules do not allow, such as changing a submitted application, returns to the previous page with a message.
- **Signed out.** Pages that need an account send visitors to `/sign-in`.
- **`{id}`** is a whole number above zero. Anything else is a 404.

"Signed in" means an applicant or an administrator.

## For everyone

| Method | Path | Who | What it does | Code |
|---|---|---|---|---|
| GET | `/` | Anyone | Start page | `AuthController::start` |
| GET | `/programmes` | Anyone | Programmes that are open now, by faculty | `AuthController::programmes` |
| GET | `/sign-in` | Anyone | Sign-in form | `AuthController::signIn` |
| POST | `/sign-in` | Anyone | Signs in. Fields: `email`, `password` | `AuthController::login` |
| GET | `/register` | Anyone | Registration form | `AuthController::register` |
| POST | `/register` | Anyone | Creates an applicant account and emails a confirmation link. Fields: `full_name`, `email`, `password`, `password_confirm` | `AuthController::saveRegistration` |
| GET | `/confirm-email` | Anyone | Page with a button to confirm an address. Query: `token` | `AuthController::confirm` |
| POST | `/confirm-email` | Anyone | Activates the account. Field: `token` | `AuthController::saveConfirm` |
| GET | `/forgot-password` | Anyone | Form for asking for a reset link | `AuthController::forgot` |
| POST | `/forgot-password` | Anyone | Emails a reset link. Field: `email`. The answer is the same whether or not the account exists | `AuthController::sendReset` |
| GET | `/reset-password` | Anyone | Form for a new password. Query: `token` | `AuthController::reset` |
| POST | `/reset-password` | Anyone | Saves the new password. Fields: `token`, `password`, `password_confirm` | `AuthController::saveReset` |

## For everyone signed in

| Method | Path | Who | What it does | Code |
|---|---|---|---|---|
| GET | `/home` | Signed in | Goes to `/overview` or `/admin`, depending on the role | `AuthController::home` |
| GET | `/account` | Signed in | Shows the email address and the password form | `AuthController::account` |
| POST | `/account` | Signed in | Changes the password. Fields: `current_password`, `password`, `password_confirm` | `AuthController::changePassword` |
| POST | `/sign-out` | Signed in | Signs out | `AuthController::logout` |
| GET | `/documents/{id}` | Signed in | Downloads a document. Applicants can open their own. Administrators can open those of submitted applications | `ApplicantController::download` |

## For applicants

| Method | Path | Who | What it does | Code |
|---|---|---|---|---|
| GET | `/overview` | Applicant | Status, what is left to do, score and history | `ApplicantController::overview` |
| GET | `/profile` | Applicant | Personal details | `ApplicantController::profile` |
| POST | `/profile` | Applicant | Saves them. Fields: `phone`, `address`, and before submitting also `date_of_birth`, `nationality`, `id_number` | `ApplicantController::saveProfile` |
| GET | `/application` | Applicant | Programme and qualification | `ApplicantController::choice` |
| POST | `/application` | Applicant | Saves the choice. Fields: `programme_id`, `qualification`, `qualification_name` | `ApplicantController::saveChoice` |
| GET | `/application/results` | Applicant | Results form with the live score | `ApplicantController::results` |
| POST | `/application/results` | Applicant | Replaces all results. Field: `results`, a list of `subject` and `grade` | `ApplicantController::saveResults` |
| GET | `/application/documents` | Applicant | Uploaded and missing documents | `ApplicantController::documents` |
| POST | `/application/documents` | Applicant | Uploads one. Fields: `type`, `document` | `ApplicantController::addDocument` |
| POST | `/application/documents/{id}/remove` | Applicant | Removes one | `ApplicantController::removeDocument` |
| GET | `/application/submit` | Applicant | Everything on one page, to check | `ApplicantController::check` |
| POST | `/application/submit` | Applicant | Submits the application | `ApplicantController::submit` |

## For administrators

| Method | Path | Who | What it does | Code |
|---|---|---|---|---|
| GET | `/admin` | Administrator | Counts by status, and programmes waiting for decisions | `AdminController::overview` |
| GET | `/admin/applications` | Administrator | Submitted applications, 25 to a page. Query: `q`, `status`, `programme`, `page` | `AdminController::applications` |
| GET | `/admin/applications/export` | Administrator | Downloads the same list as CSV, with the same filters | `AdminController::export` |
| GET | `/admin/applications/{id}` | Administrator | One application | `AdminController::application` |
| POST | `/admin/applications/{id}/status` | Administrator | Changes the status. Fields: `to` (`review`, `accepted`, `rejected` or `draft`), `message`, `version` | `AdminController::changeStatus` |
| GET | `/admin/ranking` | Administrator | Ranking for one programme. Query: `programme` | `AdminController::ranking` |
| GET | `/admin/programmes` | Administrator | Every programme and its settings. Query: `faculty`, the group to show open | `AdminController::programmes` |
| POST | `/admin/programmes/{id}` | Administrator | Saves one. Fields: `min_points`, `seats`, `is_open` | `AdminController::saveProgramme` |

## Status codes

| Code | When |
|---|---|
| 200 | The page or file was found |
| 303 | A form was saved, a rule stopped the action, or the person needs to sign in |
| 403 | The page is for another role |
| 404 | No such page or record, or a draft that administrators may not see |
| 405 | The address exists, but not for this method |
| 419 | The form token is missing or out of date |
| 422 | The form has mistakes, the application changed in the meantime, or a reset link has expired |
| 500 | An unexpected error. Details go to the PHP error log |
| 503 | The database or settings are not ready |

## Adding a route

See [DEVELOPMENT.md](DEVELOPMENT.md#adding-a-page). A test fails if a route is missing from this page or lists the wrong roles.
