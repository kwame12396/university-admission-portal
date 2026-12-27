# Rules

This page lists what the system allows, where each rule is enforced and which test checks it. An empty Test cell means no automated test covers that rule yet. **Database** means that a constraint also refuses bad data, even if the code has a mistake.

## How the score works

Each grade is worth points. The score is the total of the six best subjects, so the highest possible is 6 × 8 = 48.

| BGCSE, IGCSE and other qualifications | A* | A | B | C | D | E | F | G | U |
|---|---|---|---|---|---|---|---|---|---|
| **Points** | 8 | 7 | 6 | 5 | 4 | 3 | 2 | 1 | 0 |

| IB and Matric level | 7 | 6 | 5 | 4 | 3 | 2 | 1 |
|---|---|---|---|---|---|---|---|
| **Points** | 8 | 7 | 6 | 5 | 4 | 3 | 0 |

> **The second table is an assumption made for this project.** It gives every qualification the same highest score. It is not an official conversion. A real university would need to replace it with its own table in [`src/Domain/Qualification.php`](../src/Domain/Qualification.php).

**Example.** An applicant with BGCSE grades A*, A, A, B, B, C and D has seven subjects. The six best are worth 8 + 7 + 7 + 6 + 6 + 5 = **39**. The D is not counted.

| # | Rule | Enforced in | Test |
|---|---|---|---|
| S1 | Only the six best subjects count | `Score`, `Applications` | `testOnlyTheSixBestCount` |
| S2 | Points are worked out by the server. Points sent by a browser are ignored | `Applications::readResults` | `testReadsResultsAndIgnoresPointsFromTheBrowser` |
| S3 | Every qualification has the same highest score | `Qualification` | `testEveryQualificationReachesTheSameMaximum` |
| S4 | A grade must belong to the qualification | `Qualification` | `testGradesBelongToTheirQualification` |
| S5 | Equal scores share a position | `Applications::ranking` | `testRankingOrdersByScoreAndSharesPositions` |
| S6 | A subject can be entered once | Database, `Applications` | `testExplainsBadRows` |
| S7 | Two versions of one subject cannot both be entered | `Qualification::clash` | `testTwoVersionsOfOneSubjectAreRefused` |

These subjects cannot be combined:

| Qualification | Keep one of |
|---|---|
| IGCSE | Mathematics (Core), Mathematics (Extended) |
| IB | Mathematics: Analysis & Approaches, Mathematics: Applications & Interpretation |
| Matric | Mathematics, Mathematical Literacy, Technical Mathematics |
| Matric | English Home Language, English First Additional Language |
| Matric | Afrikaans Home Language, Afrikaans First Additional Language |

Applicants in the same position are listed by submission date, earliest first. That order is only for display.

## Life of an application

```mermaid
stateDiagram-v2
    [*] --> Draft: applicant chooses a programme
    Draft --> Pending: applicant submits
    Pending --> Review: start review
    Pending --> Draft: return for corrections
    Review --> Draft: return for corrections
    Review --> Accepted: a seat is free
    Review --> Rejected
    Accepted --> Review: reopen
    Rejected --> Review: reopen
```

| # | Rule | Enforced in | Test |
|---|---|---|---|
| A1 | One application for each person | Database | |
| A2 | Only open programmes can be chosen. Someone correcting a returned application can keep a programme that has closed | `Applications::saveChoice` | `testClosedAndUnknownProgrammesAreRefused`, `testAReturnedApplicationCanBeSubmittedAfterItsProgrammeCloses` |
| A3 | Submitting needs personal details, 5 to 12 results, an ID and a certificate | `Applications::missing` | `testRegistersAppliesAndSubmits` |
| A4 | After submitting, the programme, results and documents are fixed | `Applications` | `testNothingChangesAfterSubmitting` |
| A5 | After submitting, only the phone number and address can change | `Applications::saveProfile` | `testOnlyContactDetailsCanChangeAfterSubmitting` |
| A6 | Changing the qualification clears the results. An uploaded certificate becomes "Other document" | `Applications::saveChoice` | `testChangingQualificationClearsOldResults` |
| A7 | Applicants must be at least 14 | `ApplicantController` | `testImpossibleBirthDatesAreRefused` |
| A8 | The first submission date is kept when an application is sent again | `Applications::submit` | |

## Decisions

| # | Rule | Enforced in | Test |
|---|---|---|---|
| D1 | Accepting and rejecting are only possible from Under review | `Status` | `testDecisionsOnlyFollowAReview` |
| D2 | Returning an application needs a message | `Applications::changeStatus` | `testReturningNeedsAMessageAndLetsTheApplicantEdit` |
| D3 | A programme never accepts more applicants than it has seats, even if two people decide at once | `Applications::changeStatus` | `testSeatsCannotBeOverfilled` |
| D4 | A decision is refused if the application changed after the page was opened | `Applications::changeStatus` | `testAnOutOfDatePageCannotUndoADecision` |
| D5 | Every change is recorded with the person, time and message | `Applications` | `testReviewAcceptAndReopen` |
| D6 | The system never accepts or rejects anyone by itself. A minimum score is only a mark on the page | `AdminController` | |
| D7 | A minimum score is 0 to 48, and seats are 0 to 5,000. Either can be left empty | `AdminController`. The score is also in the database | `testProgrammeLimitsAreChecked` |

## Documents

| # | Rule | Enforced in | Test |
|---|---|---|---|
| F1 | PDF, JPG or PNG, checked by reading the content | `Uploads` | `testUploadsCheckContentNotTheName` |
| F2 | Up to 5 MB each, and 10 for each application | `Uploads`, `Applications::addDocument` | |
| F3 | Applicants can open only their own | `ApplicantController::download` | `testDocumentsAreCheckedPrivateAndRemovable` |
| F4 | Administrators can open them only after the application is submitted | `ApplicantController::download` | |

| Type | Needed? |
|---|---|
| National ID or passport | Yes |
| Certificate | Yes |
| Transcript, birth certificate, other | No |

## Who can do what

| | Visitor | Applicant | Administrator |
|---|---|---|---|
| See open programmes | Yes | Yes | Yes |
| Make and submit an application | | Their own | |
| Read an application | | Their own | Once it is submitted |
| Change results or documents | | Their own, while it is a draft | |
| Change a status | | Only by submitting | Yes |
| Change programme settings | | | Yes |

## Emails

| When | Who gets it |
|---|---|
| Someone registers | The applicant, with a link to confirm the address |
| Someone asks to reset a password | That person |
| An application is submitted | The applicant |
| An administrator changes the status | The applicant. The email asks them to sign in, and leaves out the message |

Administrators are not emailed about new applications. They appear on **Overview**.
