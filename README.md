# SecureHire

Symfony application where companies book security audits from vetted researchers, follow the mission and download the report.

The specification (in French) is in [docs/Cahier_des_charges_SecureHire.pdf](docs/Cahier_des_charges_SecureHire.pdf).

## Requirements

| Tool | Version |
|---|---|
| PHP | 8.2 or later, with `ctype`, `gd`, `iconv`, `intl`, `mbstring`, `pdo_mysql` |
| MariaDB | 10.4 (the one included in XAMPP works) |
| Composer | 2 |
| [Symfony CLI](https://symfony.com/download) | 5 |
| [Mailpit](https://mailpit.axllent.org) | Any recent version |

With XAMPP, enable `gd` by removing the `;` in front of `extension=gd` in `C:\xampp\php\php.ini`.
On Windows, install Mailpit with `winget install axllent.mailpit`.

## Installation

### 1. Get the code

```bash
git clone https://github.com/faresgara/SecureHire.git
cd SecureHire
composer install
```

### 2. Create the databases

Start MariaDB, then run this SQL as an administrator, for example in the SQL tab of phpMyAdmin. Replace `YOUR_PASSWORD` with a password made of letters and digits.

```sql
CREATE DATABASE securehire CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE securehire_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'securehire'@'localhost' IDENTIFIED BY 'YOUR_PASSWORD';
GRANT ALL PRIVILEGES ON securehire.* TO 'securehire'@'localhost';
GRANT ALL PRIVILEGES ON securehire_test.* TO 'securehire'@'localhost';
```

If the login is refused later, repeat the last three lines with `'127.0.0.1'` instead of `'localhost'`.

### 3. Add your local settings

Generate a secret:

```bash
php -r "echo bin2hex(random_bytes(32));"
```

Create `.env.local`. Git ignores it, so your password stays on your machine:

```dotenv
APP_SECRET=the_generated_secret
DATABASE_URL="mysql://securehire:YOUR_PASSWORD@127.0.0.1:3306/securehire?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
```

Create `.env.test.local` with the same `DATABASE_URL` line. Symfony adds `_test` to the database name when the tests run.

### 4. Create the tables and load the demo data

```bash
composer db:demo
```

Run it again after pulling changes that modify the database. It erases the content of the `securehire` database and the uploaded files in `storage/` before loading the demo data.

### 5. Start the application

```bash
mailpit
```

In a second terminal:

```bash
symfony serve
```

- Application: the address printed by the command, usually http://127.0.0.1:8000
- Emails sent by the application: http://127.0.0.1:8025

## Demo accounts

Every account uses the password `Demo-SecureHire-2027!`.

| Role | Email |
|---|---|
| Administrator | `admin@securehire.test` |
| Clients | `client1@securehire.test` to `client8@securehire.test` |
| Approved researchers | `researcher1@securehire.test` to `researcher3@securehire.test` |
| Pending researcher | `researcher4@securehire.test` |
| Rejected researcher | `researcher5@securehire.test` |
| Suspended researcher | `researcher6@securehire.test` |

These people and companies are fictional. The password is public, so never load the demo data on a hosted site.

## Quality checks

| Command | What it checks |
|---|---|
| `composer check` | Everything below |
| `composer audit` | Dependencies with known vulnerabilities |
| `composer cs` | Code style (`composer cs:fix` corrects it) |
| `composer stan` | Static analysis with PHPStan |
| `composer lint` | Configuration, templates and service container |
| `composer test` | PHPUnit tests |

GitHub Actions runs the same checks on every push.

## Front-end rules

The Content Security Policy is strict, and the browser blocks anything that breaks these rules:

- No inline JavaScript or CSS: no `onclick`, `style` attribute or `<style>` block.
- JavaScript goes in `assets/`, and stylesheets are loaded with `<link>`.
- No external CDN. Add libraries with `php bin/console importmap:require`.
