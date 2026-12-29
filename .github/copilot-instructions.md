# Copilot Instructions — SEDGA Registration

Registration site for the annual SEDGA golf tournament: a multi-step registration wizard (personal info → cart → preview → submit) with reCAPTCHA, plus officer/admin pages for editing registrations and running reports.

## Stack & running

- Plain PHP (no framework, no Composer) + vanilla JavaScript + MySQL via `mysqli`. Bootstrap 5.3 and Font Awesome are loaded from CDNs. There is **no build step**; files deploy as-is to shared hosting.
- Run locally with `php -S localhost:8000` from the repo root and open `/registration/index.php`. All PHP files use relative includes (`../includes/...`, `../html/...`), so the directory layout must be preserved.
- `npm test` invokes mocha, but no test suite currently exists — verification is manual in the browser (see `instructions/*.md` for examples of manual test walkthroughs).
- No linters are configured.

## Architecture

### Page composition via PHP includes
Pages are assembled from partials. `registration/index.php` is the public entry point:
`html/header.php` → `registration/landing-page.php` → `registration/modal-registration.php` → `registration/modal-success.php` → `html/footer.php`.
`modal-registration.php` in turn includes the wizard step indicator, cart card, and one `*-accordion.php` partial per form section (personal info, golf info, GHIN, emergency contact, payment, security verification). Admin pages (`admin/edit.php`) follow the same pattern.

### Single frontend script
Nearly all client logic lives in `js/registration-scripts.js` (~4,000 lines): cart management, wizard navigation, field validation, past-winner detection, form data persistence for "Edit Details", and `fetch()` calls to the JSON endpoints. `html/header.php` sets `window.SEDGA_API_BASE` from `$_SERVER['SCRIPT_NAME']` so JS can build endpoint URLs regardless of deploy path.

### JSON API endpoints
`registration/insert-registration.php`, `admin/get-registration.php`, `admin/update-registration.php`, and `admin/export-registration.php` all follow the same pattern — copy it when adding endpoints:

1. `header('Content-Type: application/json; charset=utf-8')`
2. `require_once '../includes/config.php'` and `require_once '../includes/env.php'`
3. A local `json_response($success, $message, $extra, $statusCode)` helper that echoes JSON and exits
4. Reject non-POST requests, decode the raw JSON body, validate required fields
5. `new mysqli(...)` + `set_charset('utf8mb4')`, prepared statements only, writes wrapped in a transaction

### Zeffy payment handoff
Setting `ZEFFY_FORM_URL` (an `https://…zeffy.com/…` address) in `.env` switches it on; `ZEFFY_FORM_NAME` is optional (default `SEDGA Registration`). `includes/zeffy.php` builds the link with `registrationId` and `formName` query parameters. The public payment section requires either "Pay now through Zeffy" or "Register now and pay later" (`paymentTiming`: `now` / `later`). Only pay-now shows the success modal's "Go to Zeffy" button; both choices receive the email's `{{zeffyLink}}` and `{{paymentChoice}}`. The choice is carried in the payload and email, not a new database column; both registrations remain Pending. `admin/edit.php` sets `$showLegacyPayment` to keep the legacy fields visible and optional. With the URL blank, the legacy section is shown and required.

### Database
- Two main tables: `registrations` (one row per registrant, keyed by `registration_id` plus a random hex `secure_id`) and `registrations_items` (cart line items). Updates replace items via DELETE-then-INSERT (`admin/update-registration.php`).
- Sequential registration IDs come from a counter row in `installation_table` (`BusinessUnit = 'SEDGA'`, `FieldName = 'RegisterID'`), read and incremented inside the insert transaction. It is reset each year.
- Schema/SQL reference files live in `specs/Tables/` (local-only, gitignored).

### Yearly data files
`data/prices-data.json` (event categories + optional services) and `data/winners-data.json` (past winners, used to auto-flag returning champions) are fetched client-side by `registration-scripts.js` and loaded server-side via `data/prices-loader.php`. They are replaced each tournament year; prior years are archived in `specs/archived/`.

## Conventions

- **Secrets are gitignored and must never be committed**: `includes/config.php` (defines `$db_host`, `$db_username`, `$db_password`, `$db_name`) and `.env` (parsed by `includes/env.php` into `$_ENV`; holds `RECAPTCHA_SITE_KEY` / `RECAPTCHA_SECRET_KEY`). reCAPTCHA verification in `insert-registration.php` is skipped entirely when either key is empty — preserve that conditional so local dev works without keys.
- `includes/*-inc.php` files (states, countries, gender, phone types, organizations, payment types, etc.) are HTML `<select>`/`<option>` partials included inline inside form accordions — not functions or classes.
- Naming: form field IDs and JSON payload keys are camelCase (`firstName`, `zipCode`, `recaptchaToken`); DB columns are snake_case (`first_name`, `zip_code`). Endpoints map between them explicitly.
- Escape all user data in HTML/email output with the `html_escape()` helper (wraps `htmlspecialchars` with `ENT_QUOTES`).
- Local-only, gitignored areas: `specs/`, `instructions/`, `testing/`, and the `*-demo*` files (`registration/index-demo.php`, `html/header-demo.php`, `js/registration-scripts-demo.js`, `js/demo.php`). These are scratch/sandbox copies — changes there never ship; make real changes in the non-demo files.
- The confirmation email HTML is configured in `data/registration-email.json` and rendered server-side by `build_registration_email()` in `insert-registration.php`. Update its tournament details and payment information each year. Its `body` array is concatenated in order; placeholders are `{{registrationId}}`, `{{cartTotal}}`, `{{cartRows}}`, `{{zeffyLink}}` (empty when Zeffy is off), and the registration fields `{{firstName}}`, `{{lastName}}`, `{{email}}`, `{{phone}}`, `{{address}}`, `{{city}}`, `{{state}}`, `{{zipCode}}`, `{{country}}`, `{{emergencyName}}`, `{{emergencyEmail}}`, and `{{emergencyPhone}}`. Values are HTML-escaped; `{{cartRows}}` supplies the formatted table rows.
