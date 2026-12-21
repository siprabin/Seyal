# Contributing to Seyal

Contributions are welcome — bug reports, translations, documentation and code.

1. Fork the repository and create a branch: `git checkout -b fix/short-description`.
2. Keep the project's approach: plain PHP 8.1+, no Composer or Node build step, prepared statements for every query, `e()` for every value printed in HTML, and `t('…')` for every piece of UI text.
3. For database changes, add a new numbered file in `install/migrations/` (never edit an existing one).
4. Run the checks:
   ```bash
   find . -name "*.php" -not -path "./lib/*" -exec php -l {} \; | grep -v "No syntax errors"
   php tools/i18n_check.php
   ```
5. Open a pull request describing what changed and how you tested it.

Please don't commit `config/config.php`, uploads, logs or backups (they're in `.gitignore`).

---

## Project structure

```
index.php              Front controller (every page is index.php?p=…)
cron.php               Scheduler entry point
server.php             Router for PHP's built-in server (evaluation only)
install/               Web installer + database migrations (keep migrations/)
app/                   Core: database, auth, permissions, analytics, HR, leave, salary, payroll, mail, i18n, backup
app/countries/         Payroll country packs (India, Gulf, generic)
pages/                 One controller per section (projects, tasks, myday, leave, payroll, letters, …)
views/                 HTML templates
lang/                  Translations (hi, ta, kn, te, ml, ar, de, es)
assets/                CSS, JavaScript, bundled libraries and fonts
assets/img/            Seyal logo (SVG), favicon and phone home-screen icons
manifest.webmanifest   Lets phones install Seyal on the home screen like an app
lib/PHPMailer/         Email library (bundled)
tools/i18n_check.php   Translation checker
docs/                  Installation guide and user guide
docs/screenshots/      README screenshots and the GitHub social preview image (not used by the app)
config/config.php      Created by the installer (database login + secret key) — never commit it
uploads/               Task attachments and encrypted employee documents (not web-accessible)
storage/logs/          PHP error log
storage/backups/       Database backups (not web-accessible)
```

Database changes are plain SQL files in `install/migrations/`, applied in order by the installer or by *Settings → System → Run database updates*.

---

## Translations

**Improving a translation or adding a language**

1. Copy an existing file, e.g. `lang/de.php` → `lang/fr.php`, and translate the right-hand side. Keep placeholders such as `:name` and `:date` unchanged.
2. Add the language to `SUPPORTED_LANGS` (and `LANG_ENGLISH_NAMES`, and `RTL_LANGS` if it is right-to-left) in `app/i18n.php`, and to `$installLangs` in `install/index.php`.
3. Check completeness and placeholders:
   ```bash
   php tools/i18n_check.php              # summary for all languages
   php tools/i18n_check.php --lang=fr    # list missing strings
   ```

The translations were prepared by the project authors; reviews and corrections from native speakers are very welcome.
