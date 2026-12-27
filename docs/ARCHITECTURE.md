# How the system is built

## One request

1. The web server sends every request that is not a real file to `public/index.php`.
2. `App::handle` finds the route, checks the form token on every POST, then checks the person's role.
3. A controller reads and checks the form, then calls a service or the database.
4. A template is filled in and sent back with security headers.

`App::handle` takes a `Request` and returns a `Response`, so the tests send requests through the whole app without a web server.

## Decisions

**No framework.** The system is small enough to read in full. The cost is that parts such as routing are written here, so they need their own tests.

**Points are worked out on the server.** The page shows a live score, but the browser only sends subjects and grades. `Qualification::points` turns each grade into points when results are saved.

**The database ranks.** The ranking query takes each applicant's six best results with `ROW_NUMBER` and orders the totals with `RANK`. `Score` does the same sum for a single applicant. A test compares the two on 25 random sets of results, so they cannot drift apart unnoticed.

**The database protects the rules.** One application per person, one grade per subject and the point limits are database constraints. The code checks them first to give a clear message.

**Submitted means fixed.** Every change to the programme, results, documents or identity details first locks the application and checks that it is still a draft. Only a phone number and address can be updated later. An administrator can return it for corrections, which makes it a draft again and records why.

**Decisions name a version.** The decision form carries the number of the latest history entry. If anything has changed since the page was opened, the decision is refused and the administrator is asked to read it again.

**Filling the last seat.** Accepting someone locks the programme's row and then counts its accepted applicants. Connections use `READ COMMITTED`, because with the MySQL default the count could still use older data after waiting for the lock.

**Drafts and documents are private.** Administrators see an application only after it is submitted. Uploads are checked by content, renamed, stored outside the public folder and sent through a permission check.

**Email links.** New accounts confirm their address first. Only a hash of each link is stored, and each works once. A new password also ends every other session.

**Login limits.** Five wrong passwords pause one account from one address for 15 minutes. Higher limits apply to an account or address overall. Each attempt is counted before the password is checked, so many guesses sent at once cannot slip under the limit. Resetting the password by email lifts the pause.

## Running at a larger scale

It is designed for one university on one server. That choice covers the usual questions:

| Concern | Now | If it grows |
|---|---|---|
| More than one web server | Not needed | Move sessions and uploads to shared storage |
| Caching and a content network | The browser caches fonts and styles | Add a content network for `public/assets` |
| Background jobs | Emails are sent during the request | Add a queue |
| Request limits | On sign-in, registration and password resets | Add limits at the web server |
| Splitting the database | Not needed | Archive past intakes first |
