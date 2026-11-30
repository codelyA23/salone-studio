# Salone Studio | Group project

Salone Studio extends the Assignment 1 PHP learning portal inspired by Django Girls Freetown. The group version adds member profiles, workshops, a resource library, a discussion board, mentorship and an admin panel. The original sign-up, login, logout, four lessons and saved progress are part of the same site.

[Open the live demonstration](https://salone-studio.vercel.app/) · [Five-page A3 submission portfolio](docs/Project%202%20A3%20Portfolio.pdf) · [System overview and rehearsal](docs/Salone%20Studio%20System%20Overview.pdf) · [Document guide](docs/README.md)

## Run with XAMPP

1. Copy the contents of this folder into `C:\xampp\htdocs\salone-studio-group`, including the `.htaccess` files.
2. In the XAMPP Control Panel, open Apache → Config → PHP (php.ini). Make sure `extension=gd` is enabled for profile photos. PHP also needs `pdo_mysql` and `mbstring`. Restart Apache if you changed PHP settings.
3. Start Apache and MySQL. In [phpMyAdmin](http://localhost/phpmyadmin/), import `database/schema.sql`, then `database/community.sql`. The scripts create and populate the separate `salone_studio_group` database. Repeat imports preserve existing group records and resource edits.
4. Open [Salone Studio](http://localhost/salone-studio-group/) and create your account. XAMPP's default MySQL credentials are configured in `config/database.php`. For a different local setup, use an ignored `config/database.local.php` that returns an array of overrides.

## Set up your administrator

Create the account through the usual sign-up page. Then run this from PowerShell, replacing the example email with that account's email.

```powershell
& C:\xampp\php\php.exe C:\xampp\htdocs\salone-studio-group\bin\grant-admin.php 'you@example.com'
```

Sign in and open **Admin panel** from the workspace menu. Use **Events** to add a sample workshop with a future GMT start time. Under **Members**, approve an existing member as a mentor with their agreement. A separate learner account can now reserve a workshop place, post and reply in the forum, and send a mentorship request. The admin can record attendance after the workshop starts and export the engagement report as CSV. The starter resources are ready to browse after import.

## Continue with existing Assignment 1 accounts

For a fresh classroom demo, sign up using the group site. To carry over existing accounts and progress, use phpMyAdmin to export **data only** for `users`, `progress` and `activity` from `salone_studio`. Import the inserts into a newly initialized, empty `salone_studio_group` in that order, preserving user IDs. Leave out login attempts, session files and database-selection statements. Group profiles and admin permissions are set up independently. The group site uses its own session directory and ignores copied runtime data.

## Verify the installation

```powershell
& C:\xampp\php\php.exe C:\xampp\htdocs\salone-studio-group\tests\smoke.php
```

The smoke suite exercises the original authentication and lesson workflows against Apache and MySQL. Run it against a local test installation.

Salone Studio uses PHP-rendered HTML, local CSS and the inherited illustrations. The current submission body is the five-page landscape A3 portfolio in docs/, covering all six brief sections without a cover page. The A4 report and four A3 display sheets are supplementary reading/display copies. The overview and editable responsibility record allocate presentation and review tasks; each member must record their actual completed work. Earlier assignment documents remain historical material. Logo attribution and project context are on the About page.

## Container deployment

The Dockerfile packages Apache, PHP, GD, mbstring and PDO MySQL. Import the source repository into Vercel using the Container preset. Set the environment values from .env.example using your database connection settings. Use an external MySQL-compatible database with verified TLS and STUDIO_SESSION_DRIVER=database. The hosted session records are shared across application instances.

Create the database on the provider first, then run bin/setup.php with those environment settings. The command imports the three schemas into the selected database. The existing phpMyAdmin imports remain available for XAMPP. Run tests/session-storage.php to check session persistence and expiry against a local test database.

The repository contains source, schema and documentation. Local sessions, database dumps and private connection overrides are excluded. The screenshot records are demonstration data for the coursework display.

## Sources

The Django Girls logo is from the organisation's [resources repository](https://github.com/DjangoGirls/resources). The [Freetown workshop page](https://djangogirls.org/de/freetown1/) provides the local context. Lesson guides link to their publishers. The page layouts, original illustration and PHP implementation belong to this student project.
