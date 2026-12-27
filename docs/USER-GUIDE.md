# User guide

- [Your account](#your-account)
- [Applicants](#applicants)
- [Administrators](#administrators)
- [Common questions](#common-questions)

This is a student project with example programmes. It does not belong to any university and does not take real applications. The people in the pictures are invented.

## Your account

- **Creating one.** Choose **Create an account** and use your name as it appears on your ID. Open the link in the email and choose **Confirm email address**. The link works for three days. If it has expired, sign in with your password and a new one is sent.
- **Forgotten password.** Choose **Reset a forgotten password** on the sign-in page. The link in the email works once, for one hour. You can ask for one email every five minutes.
- **Changing your password.** Open **Account**. Other devices are signed out when you save.
- **Choosing a password.** Use at least 10 characters. A short phrase is easier to remember than a complicated word. Very common passwords are refused.
- **Too many wrong passwords.** After five, sign-in pauses for 15 minutes. Resetting your password ends the pause.
- **Being signed out.** This happens after an hour without opening a page or saving. Anything you saved is kept.

Administrators cannot register. The person who runs the server creates their accounts.

## Applicants

You need:

- your results for at least five subjects
- your national ID or passport, scanned or photographed
- your certificate

You can stop at any point and come back later. **Your application** always lists what is left to do.

![An unfinished application and what is still to do](images/overview.png)

### 1. Fill in your personal details

Check your date of birth and ID number carefully. After you submit, you can change only your phone number and address. You must be at least 14.

### 2. Choose a programme and qualification

You can apply for one programme. If your qualification is not in the list, choose **Another qualification** and type its name.

Changing your qualification later clears your results, because each one has its own subjects and grades. A certificate you have already uploaded is kept as "Other document", so you need to upload the right one.

### 3. Enter your results

![The results page with the score filling up](images/results.png)

Choose each subject and grade. Each column in the picture is one of your six best subjects, and the score changes as you go. You can enter up to 12 subjects. Extra subjects never lower your score.

You cannot enter two versions of the same subject, such as Mathematics (Core) and Mathematics (Extended). Keep the better one.

[RULES.md](RULES.md#how-the-score-works) shows what each grade is worth.

### 4. Upload your documents

![The documents page](images/documents.png)

Your ID and certificate are needed. A transcript, birth certificate and other documents are optional. Files can be PDF, JPG or PNG, up to 5 MB each, and 10 in total.

If a photo is too large, take it again at a lower quality or save it as a PDF.

### 5. Check and submit

Read everything once more, then choose **Submit application**. After this, your programme, results and documents are fixed. You receive an email to say it has arrived.

### 6. Follow your application

| Status | Means |
|---|---|
| **Draft** | Not submitted, or returned to you for corrections |
| **Pending** | Submitted and waiting for an administrator |
| **Under review** | An administrator is looking at it |
| **Accepted** | You have been offered a place |
| **Rejected** | You have not been offered a place |

You get an email whenever the status changes. Sign in to read the message, because the email does not include it.

**If it is returned for corrections,** the message says what to change. Correct it and submit it again. You keep your first submission date, and you can keep your programme even if it has closed since.

## Administrators

### Overview

The first page counts applications by status and lists the programmes with applicants still waiting for a decision. You never see drafts.

### Finding applications

![The list of applications](images/applications.png)

On **Applications**, search by name or email, or choose a status and programme. **Download these (CSV)** saves the same list for Excel or another spreadsheet program, with the reference, name, email, programme, faculty, qualification, score, status and submission time.

### Reviewing one

![One application, with its score, results and decision form](images/application.png)

1. Choose **Start review**.
2. Open the certificate and compare it with the results. **Applicants type their own results, so this step matters.**
3. Compare the ID with the personal details.
4. Look at the score and the position in the ranking.
5. Write a message if one is needed, then choose a decision.

| Decision | Available when | What happens |
|---|---|---|
| **Start review** | Pending | The status becomes Under review |
| **Accept** | Under review | Takes a seat. Refused if the programme has none left |
| **Reject** | Under review | A message is optional, but helpful |
| **Return for corrections** | Pending or under review | Needs a message. The application goes back to the applicant, and you cannot open it until it is submitted again |
| **Reopen** | Accepted or rejected | Goes back to Under review. An accepted applicant's seat becomes free |

The applicant is emailed after every change. The email does not include your message.

If someone else changes the application while you are reading it, your decision is refused and your message is kept. Read the page again, then decide.

**History** shows every change, with who made it and what they wrote.

### Ranking

![The ranking for one programme](images/ranking.png)

Choose a programme to see its applicants in order of score. Equal scores share a position. The ranking uses scores only. It does not know which subjects a programme needs, so check those yourself.

### Programmes

![Programme settings](images/programmes.png)

Open a faculty to see its programmes. Each row has its own **Save** button.

- **Minimum score** marks applicants who are below it. They can still be accepted.
- **Seats** stops you accepting too many. Making it smaller than the number already accepted does not remove anyone.
- **Open** decides whether new applicants can choose it. Applications already submitted are not affected. Someone with an unfinished application has to choose another programme.

Adding or renaming programmes is done in the database. See [SETUP.md](SETUP.md#changing-the-programme-list).

## Common questions

**I did not get an email.** Look in the spam folder and wait five minutes before asking again.

**I made a mistake and have already submitted.** Contact the admissions office. An administrator can return the application to you.

**I want to apply for a second programme.** This is not possible. Each person has one application. Before you submit, you can change the programme as often as you like.

**My file is refused.** The type is checked by reading the file, so renaming it does not help. Save it again as a PDF, JPG or PNG.

**It says the page was open too long.** Go back, refresh the page and send the form again.
