# Installing Seyal

Everything you need to install, configure and run Seyal. Back to the [README](../README.md).

- [Requirements](#requirements)
- [Quick start (try it in 5 minutes)](#quick-start-try-it-in-5-minutes)
- [Installation](#installation): [Windows](#windows) · [Linux](#linux) · [macOS](#macos) · [Shared hosting](#shared-hosting-hostinger-cpanel) · [Web installer](#4-run-the-web-installer-database-details) · [After installation](#5-after-installation)
- [Scheduler](#scheduler-reminders-digests-leave-credits-backups) · [Email](#email-setup) · [Microsoft Teams](#microsoft-teams-setup)
- [Demo data](#demo-data) · [Upgrading](#upgrading)
- [Security checklist](#security-checklist) · [Troubleshooting](#troubleshooting)

---

## Requirements

| Component | Minimum | Notes |
|---|---|---|
| PHP | **8.1** (8.2 / 8.3 recommended) | Extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `zlib`. Optional: `curl` (faster Teams posts). |
| Database | **MySQL 5.7+** or **MariaDB 10.3+** | `utf8mb4` is used throughout. |
| Web server | **Apache 2.4** or **LiteSpeed** (uses the bundled `.htaccess` files) — or **Nginx** with the config below | |
| Browser | Any current Chrome, Edge, Firefox or Safari | |
| Disk | ~15 MB for the app, plus space for uploads and backups | |

Check your PHP version and extensions from a terminal:

```bash
php -v
php -m | grep -Ei "pdo_mysql|mbstring|openssl|fileinfo|zip|zlib|curl"
```

(On Windows PowerShell use `php -m | Select-String "pdo_mysql|mbstring|openssl|fileinfo|zip|zlib|curl"`.)

---

## Quick start (try it in 5 minutes)

If you already have **PHP 8.1+** and a **MySQL/MariaDB** server running, you can try the app without configuring a web server:

```bash
git clone https://github.com/siprabin/seyal.git
cd seyal
php -S 127.0.0.1:8000 server.php
```

Open **http://127.0.0.1:8000** and follow the installer ([step 4](#4-run-the-web-installer-database-details)).

> ⚠️ PHP's built-in server is for **trying the app on your own computer only**. It handles one request at a time. `server.php` blocks the private folders that `.htaccess` normally protects, but for real use — and always for anything reachable from other computers — set up Apache, LiteSpeed or Nginx as described below.

---

## Installation

### 1. Get the code

**With git:**

```bash
git clone https://github.com/siprabin/seyal.git
```

**Without git:** on the GitHub page click **Code → Download ZIP** and extract it.

You can install it at the web root (`https://seyal.example.com/`) or in a sub-folder (`https://example.com/seyal/`) — the app detects its own path.

### 2. Prepare the database

The app needs one empty MySQL/MariaDB database and a user that can use it.

> **Shortcut:** if the database user you give the installer has permission to create databases (for example `root` on XAMPP or MAMP), the installer creates the database for you and you can skip this step.

Otherwise, open a MySQL prompt and run the following, choosing your own password:

```bash
# Linux / macOS (Homebrew MariaDB uses your login for root via the socket)
sudo mysql
# Windows (XAMPP): C:\xampp\mysql\bin\mysql.exe -u root -p
```

```sql
CREATE DATABASE seyal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'seyal_user'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT ALL PRIVILEGES ON seyal.* TO 'seyal_user'@'localhost';
FLUSH PRIVILEGES;
```

Write down the four values — you will type them into the installer:

| Value | Example |
|---|---|
| Database name | `seyal` |
| Username | `seyal_user` |
| Password | `choose-a-strong-password` |
| Host / port | `localhost` / `3306` |

You can also do this in **phpMyAdmin** (*Databases → Create database* with collation `utf8mb4_unicode_ci`, then *User accounts → Add user account*) or in your hosting control panel.

### 3. Set up the web server

Pick your platform. Each section ends with the URL to open for [step 4](#4-run-the-web-installer-database-details).

#### Windows

**Option A — XAMPP (recommended)**

1. Download and install **XAMPP** with PHP 8.1 or newer from [apachefriends.org](https://www.apachefriends.org/).
2. Open the **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
3. Copy the project folder to `C:\xampp\htdocs\seyal` (any folder name works).
4. Make sure these PHP extensions are enabled in `C:\xampp\php\php.ini` (remove the leading `;` if present), then restart Apache:
   ```ini
   extension=fileinfo
   extension=mbstring
   extension=openssl
   extension=pdo_mysql
   extension=zip
   ```
5. Optional, for larger attachments, in the same `php.ini`:
   ```ini
   upload_max_filesize = 20M
   post_max_size = 25M
   ```
6. Open **http://localhost/seyal/**

XAMPP's database login is usually user `root` with an **empty password**, host `localhost`, port `3306`.

*To use it from other computers in your office:* allow Apache through Windows Defender Firewall (*Allow an app through firewall → Apache HTTP Server*), find this PC's IP with `ipconfig`, and open `http://<that-IP>/seyal/`.

**Option B — Laragon or WampServer**

Both work the same way: put the folder in the web root (`C:\laragon\www\seyal` or `C:\wamp64\www\seyal`), start Apache + MySQL, enable the extensions above, and open `http://localhost/seyal/`.

**Option C — PHP only (evaluation):** install PHP from [windows.php.net](https://windows.php.net/download/) and MySQL/MariaDB, then use the [Quick start](#quick-start-try-it-in-5-minutes) command.

#### Linux

The examples use **Ubuntu / Debian** and **Apache**; Fedora/RHEL and Nginx follow.

**1. Install the packages**

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php libapache2-mod-php \
    php-mysql php-mbstring php-xml php-zip php-curl unzip
sudo systemctl enable --now apache2 mariadb
sudo mysql_secure_installation      # recommended
```

**2. Put the app in place**

```bash
sudo git clone https://github.com/siprabin/seyal.git /var/www/seyal
# or: sudo unzip seyal.zip -d /var/www/ && sudo mv /var/www/<extracted-folder> /var/www/seyal
```

**3. Give the web server write access** to the three folders the app writes to:

```bash
cd /var/www/seyal
sudo chown -R www-data:www-data config uploads storage
sudo chmod -R 775 config uploads storage
```

**4. Create the database** as shown in [step 2](#2-prepare-the-database) (`sudo mysql`).

**5. Configure Apache.** Create `/etc/apache2/sites-available/seyal.conf`:

```apache
<VirtualHost *:80>
    ServerName seyal.example.com
    DocumentRoot /var/www/seyal

    <Directory /var/www/seyal>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/seyal-error.log
    CustomLog ${APACHE_LOG_DIR}/seyal-access.log combined
</VirtualHost>
```

`AllowOverride All` is important — the app relies on its `.htaccess` files to keep `config/`, `storage/`, `uploads/` and the source folders private.

```bash
sudo a2ensite seyal
sudo a2enmod headers
sudo a2dissite 000-default      # only if this is the only site on the server
sudo systemctl reload apache2
```

**6. Enable HTTPS** (strongly recommended on any server reachable from the internet):

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d seyal.example.com
```

**7.** Open **https://seyal.example.com/**

<details>
<summary><b>Fedora / RHEL / Rocky / AlmaLinux</b></summary>

```bash
sudo dnf install -y httpd mariadb-server php php-mysqlnd php-mbstring php-xml php-zip php-curl unzip
sudo systemctl enable --now httpd mariadb
sudo git clone https://github.com/siprabin/seyal.git /var/www/seyal
cd /var/www/seyal
sudo chown -R apache:apache config uploads storage
sudo chmod -R 775 config uploads storage

# SELinux: allow writes to the data folders, and outgoing connections for email and Teams
sudo chcon -R -t httpd_sys_rw_content_t config uploads storage
sudo setsebool -P httpd_can_network_connect 1
```

Create `/etc/httpd/conf.d/seyal.conf` with the same `<VirtualHost>` block as above (log paths `/var/log/httpd/...`), then `sudo systemctl reload httpd`. Open port 80/443 with `sudo firewall-cmd --permanent --add-service={http,https} && sudo firewall-cmd --reload`.
</details>

<details>
<summary><b>Nginx + PHP-FPM</b></summary>

Nginx does not read `.htaccess`, so the private folders must be blocked in the server block:

```nginx
server {
    listen 80;
    server_name seyal.example.com;
    root /var/www/seyal;
    index index.php;
    client_max_body_size 25m;

    # Keep configuration, data and source folders private
    location ~ ^/(app|config|lib|lang|pages|views|storage|uploads|tools|install/migrations)(/|$) { return 404; }
    location ~ (^|/)\. { return 404; }
    location ~ \.(sql|gz|log|md|ini|bak)$ { return 404; }
    location = /server.php { return 404; }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # adjust to your PHP version
    }
}
```

Install with `sudo apt install nginx php-fpm php-mysql php-mbstring php-xml php-zip php-curl`, set `upload_max_filesize = 20M` and `post_max_size = 25M` in `/etc/php/8.3/fpm/php.ini`, give `www-data` write access to `config uploads storage` as above, then `sudo systemctl reload nginx php8.3-fpm`.
</details>

#### macOS

**Option A — Homebrew (recommended for developers)**

```bash
# 1. Install PHP and MariaDB (installs Homebrew first if needed: https://brew.sh)
brew install php mariadb
brew services start mariadb

# 2. Create a database user (Homebrew's MariaDB lets your macOS account in as root via the socket)
sudo mysql -u root
#    → run the SQL from step 2, then type: exit

# 3. Get the code and run it
git clone https://github.com/siprabin/seyal.git ~/seyal
cd ~/seyal
php -S 127.0.0.1:8000 server.php
```

Open **http://127.0.0.1:8000**. This is fine for one person on one Mac. To share it on your network, use Option B or install Apache with `brew install httpd` and point a virtual host at the folder with `AllowOverride All` (see the Linux Apache example).

**Option B — MAMP or XAMPP for macOS**

1. Install **[MAMP](https://www.mamp.info/)** (or XAMPP for macOS) and start the servers.
2. Copy the folder into the web root: MAMP → `/Applications/MAMP/htdocs/seyal`, XAMPP → `/Applications/XAMPP/htdocs/seyal`.
3. Open `http://localhost:8888/seyal/` (MAMP) or `http://localhost/seyal/` (XAMPP).

MAMP's database login is user `root`, password `root`, host `localhost`, port **`8889`**.

If the installer says a folder is not writable, run in the project folder:

```bash
chmod -R 775 config uploads storage
```

#### Shared hosting (Hostinger, cPanel)

1. **PHP version:** set PHP **8.2 or newer** (Hostinger: *hPanel → Advanced → PHP Configuration*; cPanel: *Select PHP Version* / *MultiPHP Manager*). Make sure `pdo_mysql`, `mbstring`, `fileinfo` and `zip` are ticked.
2. **Database:** create a database and a user and assign the user to the database (Hostinger: *hPanel → Databases → MySQL Databases*; cPanel: *MySQL Database Wizard*). Note the full names — hosts add a prefix such as `u123456789_seyal`.
3. **Upload:** in *File Manager*, open `public_html` (or a sub-folder such as `public_html/seyal`), upload the ZIP and *Extract* it. Make sure the files (`index.php`, `app/`, `install/` …) end up directly in that folder, not in a nested folder.
4. **Permissions:** if needed, set `config/`, `uploads/` and `storage/` (and its sub-folders) to `755`.
5. **SSL:** turn on the free SSL certificate (Hostinger: *Security → SSL*; cPanel: *SSL/TLS Status → Run AutoSSL*).
6. Open `https://yourdomain.com/` (or `/seyal/`).

On shared hosting the database host is almost always **`localhost`**, port **`3306`**.

### 4. Run the web installer (database details)

Open the app's URL. Because it is not installed yet, you are taken to `install/` automatically. The installer has four steps.

**Step 1 — Server check**

Every row must show **OK** (fileinfo is recommended but optional). If a row fails, the message tells you what to fix — usually enabling a PHP extension or making `config/`, `uploads/` or `storage/logs/` writable. Click **Check again** after fixing.

**Step 2 — Database**

| Field | What to enter |
|---|---|
| **Host** | Where MySQL runs. `localhost` for XAMPP, MAMP, Homebrew, most Linux servers and shared hosting. Use the server name or IP for a separate database server. If `localhost` gives *"No such file or directory"*, use **`127.0.0.1`** instead. |
| **Port** | `3306` (MAMP: `8889`). |
| **Database name** | The database from [step 2](#2-prepare-the-database), e.g. `seyal` (on shared hosting the full prefixed name, e.g. `u123456789_seyal`). |
| **Username** | The database user, e.g. `seyal_user` (XAMPP: `root`; MAMP: `root`). |
| **Password** | That user's password (XAMPP: leave empty; MAMP: `root`). |

Click **Test connection** first. It changes nothing and tells you exactly what's wrong:

| Result | Meaning |
|---|---|
| ✅ *Connected … ready to install* | All good — click **Connect & continue**. |
| ⚠️ *Database does not exist yet* | The installer will try to create it. If your user can't create databases, create it first (step 2). |
| ❌ *Wrong username or password* | Check the user and password; on shared hosting include the prefix. |
| ❌ *Cannot reach the server* | MySQL is not running, or the host/port is wrong. |
| ❌ *No access to that database* | Grant the user privileges on the database (step 2, `GRANT …`). |
| ❌ *Already contains this app's tables* | Use an empty database, or remove the old tables first. |

The password is used only to connect and to write `config/config.php`; it is never shown again.

**Step 3 — Company & Super Admin**

Enter your company name, the first administrator's name, email and password (min. 8 characters), the country (it sets the payroll currency, financial year and usual working week; choosing one also suggests its time zone), the default language and the time zone. Click **Install**. The installer creates all tables and the Super Admin account.

**Step 4 — Finished**

The database details are saved in **`config/config.php`** together with a random secret key used to encrypt stored passwords (SMTP, Teams) and employee HR details and documents. Keep this file private and back it up: without the key, that data cannot be read, even from a backup. The installer locks itself once this file exists.

Click **Go to login** and sign in with the Super Admin email and password.

<details>
<summary><b>Changing the database details later</b></summary>

Edit `config/config.php`:

```php
<?php
return array (
  'db' => array (
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'seyal',
    'user' => 'seyal_user',
    'pass' => 'choose-a-strong-password',
  ),
  'app_key'  => '…keep the existing value…',   // changing it makes saved SMTP/Teams passwords and employee HR details unreadable
  'base_url' => 'https://seyal.example.com',      // used in emails sent by the scheduler
  'debug'    => false,                          // true shows error details — never on a live site
);
```

To reinstall from scratch: delete `config/config.php`, empty the database, and open the app again.
</details>

### 5. After installation

Log in as the Super Admin and work through this list:

1. **Settings → General**: company name, time zone, date format, default language.
2. **Settings → Email**: SMTP details, then **Send test** ([details](#email-setup)). Needed for invites, password resets, daily reports, leave and payslip notices.
3. **Departments** and **Users**: add people, give each a role and set **Reports to** (their direct manager). Check the **Org Chart**.
4. **Clients** and **Projects**: create projects, add team members, then tasks.
5. **Settings → Daily work**: working days, reminder times and location; set up the [scheduler](#scheduler-reminders-digests-leave-credits-backups).
6. **HR and payroll** (if you use them): on the HR person's user page set **HR access** (*View HR records*, *View and manage HR records* or *Manage HR records and payroll*). Then fill in **Settings → HR & Payroll** (legal name, address, logo, statutory codes, pay day, offer letter) and the leave types and holidays under **Leave** and **Attendance**, and add each person's salary under **Salaries**.
7. **Settings → Microsoft Teams**: optional ([details](#microsoft-teams-setup)).
8. **Settings → Backup**: check that *Make a backup automatically every night* is on.
9. Optional: delete `install/index.php`. The installer is already locked, so this is extra caution. **Keep the `install/migrations/` folder**: updates need it.

---

## Scheduler (reminders, digests, leave credits, backups)

Reminder emails, manager digests, Teams summaries, auto-closing forgotten days, leave credits and the nightly backup are run by `cron.php`.

Out of the box a **built-in scheduler** runs these jobs while people are using the app. For jobs to run **on time even when nobody is logged in**, run `cron.php` every 5 minutes:

**Linux**

```bash
sudo crontab -u www-data -e        # use "apache" on Fedora/RHEL
```
```cron
*/5 * * * * /usr/bin/php /var/www/seyal/cron.php > /dev/null 2>&1
```

Run it as the web server user so the backup files it creates stay readable by the app.

**macOS**

```bash
crontab -e
```
```cron
*/5 * * * * /opt/homebrew/bin/php /Users/<you>/seyal/cron.php > /dev/null 2>&1
```

(Intel Macs: `/usr/local/bin/php`; MAMP: `/Applications/MAMP/bin/php/php8.x.x/bin/php`.)

**Windows** — in an *administrator* Command Prompt (adjust paths):

```bat
schtasks /create /tn "Seyal Scheduler" /sc minute /mo 5 /ru SYSTEM ^
  /tr "\"C:\xampp\php\php.exe\" \"C:\xampp\htdocs\seyal\cron.php\""
```

Or use *Task Scheduler → Create Task → Triggers: Daily, repeat every 5 minutes → Actions: Start a program* `C:\xampp\php\php.exe` with argument `"C:\xampp\htdocs\seyal\cron.php"`.

**Shared hosting** — *hPanel → Advanced → Cron Jobs* (or cPanel *Cron Jobs*), every 5 minutes:

```
/usr/bin/php /home/<user>/domains/<domain>/public_html/cron.php
```

**URL-based cron services** — use the secret URL shown in *Settings → Daily work* (`https://…/cron.php?key=…`).

You can see when the scheduler last ran, and every email and Teams post it sent, under **Settings → System**.

---

## Email setup

*Settings → Email*, then **Send test**:

| Provider | Host | Port | Encryption | Username / password |
|---|---|---|---|---|
| Gmail / Google Workspace | `smtp.gmail.com` | 587 | TLS | Your address + an **App Password** (Google Account → Security → 2-Step Verification → App passwords) |
| Microsoft 365 / Outlook | `smtp.office365.com` | 587 | TLS | Mailbox address + password (SMTP AUTH must be enabled for the mailbox) |
| Hostinger | `smtp.hostinger.com` | 465 | SSL | Mailbox address + password |
| cPanel hosting | `mail.yourdomain.com` | 465 | SSL | Mailbox address + password |

The SMTP password is stored encrypted. If *Send test* fails, the exact error from the mail server is shown.

---

## Microsoft Teams setup

1. In Teams, open the channel where reports should appear → **•••** → **Workflows**.
2. Choose **"Post to a channel when a webhook request is received"**, give it a name, confirm the team and channel, and create it.
3. Copy the URL Teams shows, paste it into **Settings → Microsoft Teams**, click **Save**, then **Send a test message**.

Posts appear "via Workflows" under the name of the person who created the workflow. If that person leaves the organisation, create the workflow again and paste the new URL.

---

## Demo data

**Settings → Demo data → Load demo data** creates a sample company: 3 departments, 9 people, 3 clients, 4 projects with tasks and subtasks, a week of daily work logs with AI usage, task ratings, weekly reviews, two appraisals and a client portal login.

All demo accounts use the password **`Demo@1234`**:

| Login | Role |
|---|---|
| `priya@demo.local` | Senior Management |
| `karthik@demo.local`, `anitha@demo.local` | Department Head |
| `divya@demo.local`, `lakshmi@demo.local` | Project Manager / Team Lead |
| `arun@demo.local`, `meena@demo.local`, `suresh@demo.local`, `ravi@demo.local` | Team Member |
| `client@demo.local` | Client portal (read-only) |

Several demo users start in another language (Anitha Hindi, Meena Tamil, Suresh Kannada, Ravi Telugu, Lakshmi Malayalam). To try HR and payroll, give one of them **HR access** on their user page and add a few salaries. **Wipe demo data** removes only demo records; anything you created yourself stays.

> Do not leave demo data loaded on a public server: the demo password is published here.

---

## Upgrading

1. **Back up** — *Settings → Backup → Back up now* (download the file) and *Download attachments (ZIP)*.
2. **Replace the files** with the new version — `git pull`, or copy the new files over the old ones. **Keep** `config/config.php`, `uploads/` and `storage/`.
   Example for Windows/XAMPP:
   ```powershell
   robocopy "C:\path\to\new-version" "C:\xampp\htdocs\seyal" /E /XD config uploads storage
   ```
   Linux/macOS:
   ```bash
   rsync -a --exclude config/config.php --exclude uploads/ --exclude storage/ new-version/ /var/www/seyal/
   ```
3. **Log in as Super Admin.** If the new version includes database changes you are taken to *Settings → System*; click **Run database updates**. Until then, other users see an "update in progress" message.
4. Hard-refresh your browser (**Ctrl+F5** / **Cmd+Shift+R**).

---

## Security checklist

- [ ] Serve the app over **HTTPS** (also needed for location capture, and for installing it as an app on Android).
- [ ] Use **Apache/LiteSpeed with `AllowOverride All`** or the **Nginx rules above**, so `config/`, `storage/`, `uploads/` and source folders are not reachable from the web. Test it: `https://your-site/config/config.php` must return **403 or 404**.
- [ ] Use a dedicated database user with rights to this database only — not `root` — on any shared or public server.
- [ ] Keep `'debug' => false` in `config/config.php`.
- [ ] Back up `config/config.php` (it holds the encryption key for passwords, employee details, salaries and payslips) along with your database backups.
- [ ] Give **HR access** only to the people who handle employee records, and **payroll access** only to those who handle salaries. Delete HR and payroll exports (bank sheets, registers) once used.
- [ ] Check the statutory rates and tax slabs with your accountant before the first real payroll.
- [ ] Wipe demo data before going live.
- [ ] Optionally delete `install/index.php` after installation.

Found a security issue? Please report it privately via **[fluxosoft.com/contact](https://fluxosoft.com/contact)** rather than in a public GitHub issue.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| The installer says a folder is not writable | Linux: `sudo chown -R www-data:www-data config uploads storage` (or `apache:apache`), plus `chmod -R 775`. macOS: `chmod -R 775 config uploads storage`. Shared hosting: set the folders to `755` in File Manager. |
| *SQLSTATE[HY000] [2002] No such file or directory* | Use `127.0.0.1` instead of `localhost` as the database host. |
| *SQLSTATE[HY000] [2002] Connection refused* | MySQL/MariaDB isn't running, or the port is wrong (MAMP uses `8889`). |
| *Access denied for user* | Wrong username/password, or the user has no rights on the database — see [step 2](#2-prepare-the-database). On shared hosting include the account prefix. |
| *could not find driver* | Enable the `pdo_mysql` PHP extension. |
| Pages show a directory listing or `config/config.php` can be downloaded | `.htaccess` is being ignored — set `AllowOverride All` (Apache) or add the Nginx rules. |
| Blank page or "Something went wrong" | Check `storage/logs/php-error.log`. Temporarily set `'debug' => true` in `config/config.php` to see details, then set it back. |
| Uploads fail | Make `uploads/` writable and raise `upload_max_filesize` / `post_max_size` in `php.ini`. |
| Password-reset or report emails don't arrive | *Settings → Email → Send test* shows the SMTP error. Check spam. Gmail needs an App Password. |
| Reminders and digests don't arrive on time | Set up the [cron job](#scheduler-reminders-digests-leave-credits-backups). *Settings → System* shows when it last ran. |
| Teams post fails | *Settings → Microsoft Teams → Send a test message* shows the error. Recreate the workflow if it was deleted. |
| Excel export downloads a CSV instead | Enable the `zip` PHP extension. |
| Locked out after wrong passwords | Wait 15 minutes, or ask an admin to set a new password. |
| An employee can't see their score | By design, until an appraisal covering the period is **published**. |
| Location is not captured at Start / Close Day | 1) *Settings → Daily work → Location* must be **Ask** or **Required** (it is **Off** by default). 2) The site must be opened over **https://** (or `localhost`) — browsers never share location on `http://` addresses. 3) The person must allow location in the browser (🔒 icon by the address bar → *Location → Allow*) and have location switched on in their phone. 4) Days started before the setting was switched on have no start location. In Team Day, a grey icon means the browser was asked but did not share it; no icon means location was not requested. |
| Nobody can start their day after choosing *Required* location | The site is probably not on HTTPS (see above). Switch to **Ask** until HTTPS is set up. |
| Team members don't see *Add task* | Switch on **Team members can add their own tasks** in the project's settings, and make sure they are on the project's team list. |
| Other users see "The system is being updated" | A Super Admin needs to open *Settings → System* and click **Run database updates**. |
| Payroll cannot be approved | Lock that month's attendance first (*Attendance → Lock month*), then work the payroll out again. |
| An HR user does not see Salaries or Payroll | Their HR access must be *Manage HR records and payroll* (set on their user page by the Super Admin). |
| An employee does not see a payslip | Payslips appear once that month's payroll is **locked**. |

Still stuck? **[Contact us for installation support](https://fluxosoft.com/contact)**.
