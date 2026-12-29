# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Registration site for the annual SEDGA golf tournament: a multi-step registration wizard (personal info → cart → preview → submit) with reCAPTCHA, plus officer/admin pages for editing registrations, changing registration status, and exporting/reporting.

## Stack & running

- Plain PHP (no framework, no Composer) + vanilla JavaScript + MySQL via `mysqli`. Bootstrap 5.3 and Font Awesome come from CDNs. **No build step**; files deploy as-is to shared hosting.
- Run locally: `php -S localhost:8000` from the repo root, then open `/registration/index.php`. All PHP uses relative includes (`../includes/...`, `../html/...`), so the directory layout must be preserved and pages must be served from their own directory.
- Syntax-check a PHP file with `php -l path/to/file.php`.
- `npm test` runs mocha, but no test suite exists and no linters are configured. Verification is manual in the browser (`instructions/*.md` has examples of manual test walkthroughs).
- Local dev needs the gitignored `includes/config.php` (defines `$db_host`, `$db_username`, `$db_password`, `$db_name`), `includes/env.php` (parses `.env` into `$_ENV`), and `.env` (`RECAPTCHA_SITE_KEY` / `RECAPTCHA_SECRET_KEY`). Never commit these.

## Architecture

### Page composition via PHP includes
Pages are assembled from partials. `registration/index.php` is the public entry point:
`html/header.php` → `registration/landing-page.php` → `registration/modal-registration.php` → `registration/modal-success.php` → `html/footer.php`.
`modal-registration.php` includes the wizard step indicator, cart card, and one `*-accordion.php` partial per form section (personal info, golf info, GHIN, emergency contact, payment, security verification). Admin pages (`admin/edit.php`, `admin/officer-status.php`) follow the same pattern. `registration/by_*.php` are report table partials.

`includes/*-inc.php` files (states, countries, gender, phone types, organizations, payment types, etc.) are HTML `<select>`/`<option>` partials included inline in form accordions — not functions or classes.

### Single frontend script
Nearly all client logic lives in `js/registration-scripts.js` (~3,100 lines): cart management, wizard navigation, field validation, past-winner detection, form-data persistence for "Edit Details", and `fetch()` calls to the JSON endpoints. `html/header.php` sets `window.SEDGA_API_BASE` from `$_SERVER['SCRIPT_NAME']` so JS can build endpoint URLs regardless of deploy path. `js/registration-edit.js` backs the admin edit page.

### JSON API endpoints
`registration/insert-registration.php`, `admin/get-registration.php`, and `admin/update-registration.php` share one pattern — copy it when adding endpoints:

1. `header('Content-Type: application/json; charset=utf-8')`
2. `require_once '../includes/config.php'` and `require_once '../includes/env.php'`
3. A local `json_response($success, $message, $extra, $statusCode)` helper that echoes JSON and exits
4. Reject non-POST requests, decode the raw JSON body, validate required fields
5. `new mysqli(...)` + `set_charset('utf8mb4')`, prepared statements only, writes wrapped in a transaction

`admin/export-registration.php` instead streams CSV. Helpers like `json_response()` and `html_escape()` are defined locally in each file (there is no shared helper include) — use `html_escape()` (`htmlspecialchars` with `ENT_QUOTES`) for all user data in HTML/email output.

reCAPTCHA verification in `insert-registration.php` is skipped when either reCAPTCHA key is empty — preserve that so local dev works without keys.

### Zeffy payment handoff
Setting `ZEFFY_FORM_URL` (an `https://…zeffy.com/…` address) in `.env` switches it on; `ZEFFY_FORM_NAME` is optional (default `SEDGA Registration`). `includes/zeffy.php` builds the link with `registrationId` and `formName` query parameters. The public payment section requires either "Pay now through Zeffy" or "Register now and pay later" (`paymentTiming`: `now` / `later`). Only pay-now shows the success modal's "Go to Zeffy" button; both choices receive the email's `{{zeffyLink}}` and `{{paymentChoice}}`. The choice is carried in the payload and email, not a new database column; both registrations remain Pending. `admin/edit.php` sets `$showLegacyPayment` to keep the legacy fields visible and optional. With the URL blank, the legacy section is shown and required.

### Database
- `registrations` (one row per registrant, keyed by `registration_id` plus a random hex `secure_id`) and `registrations_items` (cart line items). Updates replace items via DELETE-then-INSERT (`admin/update-registration.php`).
- `registration_status` is a lookup table (`status` code → `description`, e.g. P = Pending, R, W) joined for display/export; officers bulk-update status in `admin/officer-status.php`.
- Sequential registration IDs come from a counter row in `installation_table` (`BusinessUnit = 'SEDGA'`, `FieldName = 'RegisterID'`), read and incremented inside the insert transaction; reset each year.
- Schema/SQL reference files live in `specs/Tables/` (local-only, gitignored).

### Yearly data files (updated each tournament year)
- `data/prices-data.json` (event categories + optional services) and `data/winners-data.json` (past winners, used to auto-flag returning champions) are fetched client-side by `registration-scripts.js`; prices are also loaded server-side via `data/prices-loader.php`. Prior years are archived in `data/archived/` and `specs/archived/`.
- `data/registration-email.json` holds the confirmation-email HTML, rendered by `build_registration_email()` in `insert-registration.php`. Its `body` array is concatenated in order. Placeholders: `{{registrationId}}`, `{{cartTotal}}`, `{{cartRows}}` (pre-formatted table rows), `{{zeffyLink}}` (payment link, empty when Zeffy is off), plus registration fields `{{firstName}}`, `{{lastName}}`, `{{email}}`, `{{phone}}`, `{{address}}`, `{{city}}`, `{{state}}`, `{{zipCode}}`, `{{country}}`, `{{emergencyName}}`, `{{emergencyEmail}}`, `{{emergencyPhone}}`. Values are HTML-escaped. Update tournament details and payment info here each year.

## Conventions

- Form field IDs and JSON payload keys are camelCase (`firstName`, `zipCode`, `recaptchaToken`); DB columns are snake_case (`first_name`, `zip_code`). Endpoints map between them explicitly.
- Local-only / scratch areas: `specs/`, `instructions/`, `testing/`, and the `*-demo*` files (`registration/index-demo.php`, `html/header-demo.php`, `js/registration-scripts-demo.js`, `js/demo.php`). Changes there never ship — make real changes in the non-demo files.
- `registration/results.php` is a test page that dumps POST data, not part of the real flow.
- `.github/copilot-instructions.md` mirrors this guidance for Copilot; keep the two in sync when conventions change.
