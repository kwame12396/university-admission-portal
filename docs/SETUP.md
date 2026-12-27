# Setup and maintenance

- [What you need](#what-you-need)
- [Try it with Docker](#try-it-with-docker)
- [Install it with XAMPP](#install-it-with-xampp)
- [The installer](#the-installer)
- [Settings](#settings)
- [Going online](#going-online)
- [Backing up and restoring](#backing-up-and-restoring)
- [Changing the programme list](#changing-the-programme-list)
- [Regular tasks](#regular-tasks)
- [Moving to a newer version](#moving-to-a-newer-version)
- [Fixing problems](#fixing-problems)

## What you need

| | Needed | Tested with |
|---|---|---|
| PHP | 8.2 or newer, with `pdo_mysql`, `mbstring` and `fileinfo` | 8.2 and 8.4 |
| Database | MariaDB 10.4 or newer, or MySQL 8.0.16 or newer | MariaDB 10.4 and MySQL 8.4 |
| Web server | Apache with `mod_rewrite` and `AllowOverride All` | Apache in XAMPP and Docker |

Composer is only needed for running the tests. Another web server can work if it sends every request that is not a real file in `public` to `public/index.php`, but this has not been tested.

## Try it with Docker

```
docker compose up -d --build
docker compose exec app php bin/install.php --demo
```

Open <http://localhost:8080>. The installer prints one password that works for all the demo accounts:

| Sign in as | To see |
|---|---|
| `admin@example.com` | Six submitted applications for BSc Computer Science, which has a minimum score of 30 and 2 seats |
| `applicant@example.com` | An application under review |
| `draft@example.com` | An unfinished application |
| `applicant2@example.com` to `applicant6@example.com` | Pending, accepted and rejected applications |

| To | Run |
|---|---|
| Read the emails it would have sent | `docker compose exec app sh -c 'cat storage/mail/*'` |
| See errors | `docker compose logs app` |
| Start the demo again | `docker compose exec app php bin/install.php --reset --demo` |
| Stop it and keep the data | `docker compose down` |
| Stop it and delete the data | `docker compose down -v` |

The Docker files are for trying the system out. They use a simple database password and accept connections only from your own computer.

## Install it with XAMPP

1. Put the project folder in `htdocs`.
2. Start Apache and MySQL in the XAMPP control panel.
3. Copy `.env.example` to `.env` and set `APP_URL` to the address of the folder, such as `http://localhost/university-admission-portal`.
4. Fill in the database settings. A new XAMPP uses the user `root` with no password.
5. In the project folder, run `php bin/install.php --demo`. If Windows cannot find `php`, use `C:\xampp\php\php.exe`.
6. Open the address from step 3.

The `.htaccess` file in the main folder sends every request to `public`, so settings, code and uploads cannot be opened in a browser.

## The installer

`php bin/install.php` creates the database, its tables and the list of programmes. If tables already exist, it leaves them as they are.

| Option | What it does |
|---|---|
| `--admin=name@example.com` | Creates an administrator and prints a link for choosing a password. The link works for one hour |
| `--name="Full Name"` | The administrator's name. The installer asks if you leave it out |
| `--demo` | Adds invented people and applications. The database must be empty |
| `--reset` | **Deletes every table and all the data in it first** |

`--demo` and `--reset` are refused unless `APP_ENV` is `local`.

Run it again with `--admin` to add another administrator. If the link runs out, use the forgotten password page with the same email.

## Settings

Settings come from the `.env` file. A real environment variable with the same name is used instead if there is one, which is how the Docker setup works.

| Setting | Meaning | Example |
|---|---|---|
| `APP_ENV` | `local` shows error details in the browser. Any other value is treated as production | `production` |
| `APP_URL` | The address people type, with no slash at the end. It is used in emailed links, and an `https://` address also turns on secure cookies | `https://admissions.example.com` |
| `DB_HOST` | Database server. The default is `127.0.0.1` | `127.0.0.1` |
| `DB_PORT` | Database port. The default is `3306` | `3306` |
| `DB_NAME` | Database name: letters, numbers and underscores | `admission_portal` |
| `DB_USER` | Database user | `admission_app` |
| `DB_PASS` | Database password | |
| `MAIL_DRIVER` | `log` saves emails as text files in `storage/mail`. `mail` sends them with PHP's `mail()` | `mail` |
| `MAIL_FROM` | The sender's address. Needed when `MAIL_DRIVER` is `mail` | `admissions@example.com` |
| `STORAGE_PATH` | Optional. A different folder for `uploads` and `mail`, which must already exist inside it | `/srv/admissions` |

`DEMO_PASSWORD` is read by the installer only. It sets the demo password instead of making a random one.

The time zone is Botswana (`Africa/Gaborone`). It is set in `public/index.php` and `bin/install.php`.

## Going online

### 1. Create a database user

Give the system its own user, which can reach only this database. The installer needs to create tables:

```sql
CREATE DATABASE admission_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'admission_app'@'127.0.0.1' IDENTIFIED BY 'choose a long password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES
  ON admission_portal.* TO 'admission_app'@'127.0.0.1';
```

After installing, take away what the running system does not use:

```sql
REVOKE CREATE, DROP, ALTER, INDEX, REFERENCES ON admission_portal.* FROM 'admission_app'@'127.0.0.1';
```

### 2. Point Apache at the public folder

```apache
<VirtualHost *:443>
    ServerName admissions.example.com
    DocumentRoot /var/www/admissions/public

    <Directory /var/www/admissions/public>
        AllowOverride All
        Require all granted
    </Directory>

    SSLEngine on
    SSLCertificateFile    /path/to/certificate.pem
    SSLCertificateKeyFile /path/to/key.pem
</VirtualHost>
```

Send visitors from `http://` to `https://` as well.

### 3. Set PHP limits

Documents can be 5 MB, and PHP often allows only 2 MB. In `php.ini`:

```ini
upload_max_filesize = 10M
post_max_size = 12M
expose_php = Off
```

### 4. Let the web server write to storage

Only `storage/uploads` and `storage/mail` need this. On Debian or Ubuntu:

```
chown -R www-data:www-data storage
```

### 5. Check before you open it

- [ ] `APP_ENV` is `production` and `APP_URL` starts with `https://`
- [ ] The administrator was made with `--admin`, and there are no demo accounts
- [ ] `MAIL_DRIVER` is `mail`, `MAIL_FROM` is set and a password reset email arrives
- [ ] Opening `/.env` and `/database/schema.sql` in a browser gives "not found"
- [ ] A 4 MB PDF can be uploaded and downloaded
- [ ] A backup has been made and restored once

## Backing up and restoring

Two things hold all the data: the database and `storage/uploads`. Copy both at about the same time.

**Back up**

```
mysqldump --single-transaction -u USER -p admission_portal > admissions-2027-01-08.sql
tar -czf uploads-2027-01-08.tar.gz storage/uploads
```

**Restore** into an empty database:

```
mysql -u USER -p admission_portal < admissions-2027-01-08.sql
tar -xzf uploads-2027-01-08.tar.gz
```

Backups hold personal information. Encrypt them, limit who can open them, and decide when to delete old ones. Keep a private copy of `.env` too, but not in the same place.

With Docker, run `docker compose exec db mariadb-dump --single-transaction -uroot -p admission_portal`, and use `docker compose cp app:/var/www/app/storage/uploads ./uploads` for the files.

## Changing the programme list

The installer adds 87 example programmes in 10 faculties from [`src/Domain/Catalogue.php`](../src/Domain/Catalogue.php).

- **Before installing,** edit that file to use your own list.
- **Afterwards,** change the `programmes` table. Make a backup first.

```sql
INSERT INTO programmes (faculty, name) VALUES ('Faculty of Science', 'BSc Data Science');
UPDATE programmes SET name = 'BSc Computing' WHERE name = 'BSc Computer Science';
```

Use the faculty name exactly as it is written on the other programmes. To stop offering a programme, close it on the **Programmes** page. It cannot be deleted while it has applications.

## Regular tasks

| How often | Task |
|---|---|
| Every day | Automatic backup |
| Every week | Look at the PHP error log |
| Every month | Install updates for PHP, the database and the server |
| Every term | Try restoring a backup |
| Every year | Decide how long to keep old applications and their documents. Nothing is deleted automatically |

## Moving to a newer version

1. Read [CHANGELOG.md](../CHANGELOG.md).
2. Back up the database and uploads.
3. Replace the code, but keep `.env` and `storage`.
4. If the changelog mentions a database change, run the SQL it gives. There is no automatic migration.
5. Sign in and open one application.

Data from version 1 cannot be brought over, because the database layout is different.

## Fixing problems

Errors go to the PHP error log. In XAMPP this is usually `C:\xampp\apache\logs\error.log` or `C:\xampp\php\logs\php_error_log`.

| What you see | Likely cause | What to do |
|---|---|---|
| "The system is not available" | The database is off, or `.env` is missing or wrong | Start the database, check the `DB_` settings, then run the installer |
| "Missing setting" from the installer | There is no `.env` file | Copy `.env.example` to `.env` |
| "Database problem" from the installer | Wrong password, or the user may not create tables | Read the rest of the message and check the user's permissions |
| The first page opens, but every other page is "not found" | `mod_rewrite` is off or `AllowOverride` is not `All` | Turn both on and restart Apache |
| Pages open without any styling | `APP_URL` does not match the real address | Correct it, including the folder name |
| Signing in returns to the sign-in page | `APP_URL` says `https://` but the page was opened with `http://`, so the browser drops the secure cookie | Use the same address in both places |
| "This page was open too long" | The session ended, or cookies are blocked | Refresh the page and try again |
| "That upload is too large" or "larger than 5 MB" for a small file | PHP's own limit is lower | Raise `upload_max_filesize` and `post_max_size` |
| "Something went wrong" when uploading | The web server cannot write to `storage/uploads` | Correct the folder's permissions |
| Emails do not arrive | `MAIL_DRIVER` is still `log`, or the server cannot send mail | Look in `storage/mail`, then test the server's mail setup |
| Many people are told there were too many attempts | They share one network address, or a proxy in front hides their real ones | Wait 15 minutes. Behind a proxy, set up Apache's `mod_remoteip` |
| The only administrator is locked out | Forgotten password | Use the reset page. If email is not working, run the installer with `--admin` and another address |
