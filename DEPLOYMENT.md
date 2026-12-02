# Linux deployment

This project is a PHP/MySQL application. The archive script packages the
application files without Git metadata, local environment files, build output,
or `two_step.sql` (a database dump that may contain application data). It keeps
`two-step-clean.sql`, the clean schema/reference-data initializer.

## Create the ZIP

From the project directory on Linux:

```bash
chmod +x scripts/package-linux.sh
./scripts/package-linux.sh
```

The script writes a timestamped `two-step-linux-*.zip` in `/tmp` by default.
To choose another output directory outside the project:

```bash
./scripts/package-linux.sh /tmp
```

Copy the archive to the server, for example:

```bash
scp /tmp/two-step-linux-YYYYMMDD-HHMMSS.zip user@your-server:/tmp/
```

## Deploy on Fedora or Red Hat-compatible Linux

Copy both the ZIP and the standalone deployment script to the server:

```bash
scp /tmp/two-step-linux-YYYYMMDD-HHMMSS.zip scripts/deploy-redhat.sh user@your-server:/tmp/
```

Then run the script as root on the server:

```bash
chmod +x /tmp/deploy-redhat.sh
sudo /tmp/deploy-redhat.sh /tmp/two-step-linux-YYYYMMDD-HHMMSS.zip
```

It installs Apache, PHP with MySQL and multibyte-string support, MariaDB, and
`unzip`; deploys the application to `/var/www/html/two-step`; enables Apache
and MariaDB; and configures SELinux so Apache can write image uploads when
SELinux is enabled. It does not create the application database or credentials
and does not change firewall rules.

Create the database and application user using the SQL in [Create the database](#create-the-database)
below, then configure the database environment variables in
`/etc/httpd/conf.d/two-step-db.conf`:

```apache
SetEnv TWO_STEP_DB_HOST localhost
SetEnv TWO_STEP_DB_USER two_step_app
SetEnv TWO_STEP_DB_PASSWORD "your-strong-password"
SetEnv TWO_STEP_DB_NAME two_step
```

Protect the credentials file and restart Apache:

```bash
sudo chown root:root /etc/httpd/conf.d/two-step-db.conf
sudo chmod 600 /etc/httpd/conf.d/two-step-db.conf
sudo systemctl restart httpd
```

Open HTTP/HTTPS in the server firewall as needed, and use HTTPS for production.

## Install prerequisites

These example commands target Debian/Ubuntu with Apache and MariaDB:

```bash
sudo apt update
sudo apt install apache2 mariadb-server php libapache2-mod-php php-mysql unzip
```

The application needs PHP with `mysqli`. Make sure Apache is configured to
serve PHP files before continuing.

## Create the database

Create a dedicated database and account rather than using MySQL's root account:

```bash
sudo mariadb
```

At the MariaDB prompt, substitute a strong unique password:

```sql
CREATE DATABASE two_step CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER 'two_step_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON two_step.* TO 'two_step_app'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Import the clean schema into the new, empty database:

```bash
mariadb -u two_step_app -p two_step < /path/to/two-step-clean.sql
```

The SQL file creates the tables and reference data. It does not import the
catalog, carts, or orders from the legacy dump.

If upgrading an existing database, back it up and run
[`migrations/20261202_drop_status_description.sql`](./migrations/20261202_drop_status_description.sql)
once before deploying the updated application.
Also run [`migrations/20261202_variant_image_path.sql`](./migrations/20261202_variant_image_path.sql)
once before deploying this version. It copies each shoe's current image to its variants,
then removes `shoe.image_path`; use Inventory > Manage to upload distinct color/size
images where needed.

## Install the application

For an Apache setup whose document root is `/var/www/html`:

```bash
sudo mkdir -p /var/www/html/two-step
sudo unzip /tmp/two-step-linux-YYYYMMDD-HHMMSS.zip -d /var/www/html/two-step
sudo chown -R root:www-data /var/www/html/two-step
sudo find /var/www/html/two-step -type d -exec chmod 755 {} \;
sudo find /var/www/html/two-step -type f -exec chmod 644 {} \;
sudo chmod 775 /var/www/html/two-step/images
```

The `images` directory needs to be writable by Apache because staff image
uploads are stored there. Restrict its ownership and permissions further if
your server uses a different deployment model.

## Configure database credentials

Set these variables in the Apache/PHP environment, using the database account
created above:

```text
TWO_STEP_DB_HOST=localhost
TWO_STEP_DB_USER=two_step_app
TWO_STEP_DB_PASSWORD=your-strong-password
TWO_STEP_DB_NAME=two_step
```

For Apache with `mod_php`, create
`/etc/apache2/conf-available/two-step-db.conf` with:

```apache
SetEnv TWO_STEP_DB_HOST localhost
SetEnv TWO_STEP_DB_USER two_step_app
SetEnv TWO_STEP_DB_PASSWORD "your-strong-password"
SetEnv TWO_STEP_DB_NAME two_step
```

Keep that file out of the web document root and readable only by
administrators. Enable it and reload Apache:

```bash
sudo chown root:root /etc/apache2/conf-available/two-step-db.conf
sudo chmod 600 /etc/apache2/conf-available/two-step-db.conf
sudo a2enconf two-step-db
sudo systemctl reload apache2
```

For PHP-FPM, define the variables in the relevant FPM pool configuration and
restart the pool. Do not put credentials in the ZIP or commit them to the
repository.

The application will report which required database environment variables are
missing, or fail with a database connection error if the connection cannot be
established.

## Verify

Restart Apache (and PHP-FPM if used), then visit the deployed site, for example:

```text
http://your-server/two-step/
```

Test a customer sign-up, login, and image upload. Confirm the administrator
login credentials for the seeded administrator account before exposing
administrative pages publicly, and use HTTPS for any production deployment.
