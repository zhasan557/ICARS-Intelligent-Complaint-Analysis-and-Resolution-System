# ICARS - Intelligent Complaint Analysis and Resolution System
SE331 Capstone, Fall 2026, Daffodil International University.

## Setup (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\icars`. Requires PHP 8.1+ with `pdo_mysql` and `mbstring` (both on by default in XAMPP).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. phpMyAdmin (http://localhost/phpmyadmin):
   - **Fresh install:** Import `database/schema.sql`, then `database/seed.sql`.
   - **Upgrading (keeps your data):** import the missing migrations in order: `003_milestone3_complaints.sql` (from Milestone 2), `004_milestone4_management.sql` (from Milestone 3), `005_milestone5_ai_logging.sql` (from Milestone 4). Both are safe to re-run. Migration 004 carries your existing complaint history into the new `complaint_history` table.
   - *Optional demo data:* import `database/sample_complaints.sql` (8 sample complaints for user@icars.test).
4. `config/config.php` is preconfigured for XAMPP defaults (root, empty password). Edit if yours differ.
5. Open http://localhost/icars/

## Demo accounts (development only - delete before real deployment)
| Role  | Email               | Password       | Notes                    |
|-------|---------------------|----------------|--------------------------|
| admin | admin@icars.test    | Admin@12345    |                          |
| staff | staff@icars.test    | Staff@12345    | IT Support               |
| staff | staff2@icars.test   | Staff2@12345   | Facilities & Maintenance |
| user  | user@icars.test     | User@12345     |                          |
| user  | inactive@icars.test | Inactive@123   | disabled: login must fail|

## Milestone 3 notes
- Uploads are stored in `storage/uploads/` (outside the web root, denied by `.htaccess`) and served only through `api/complaints/attachment.php` after an ownership check.
- Limits (5 MB per file, 3 files, jpg/jpeg/png/pdf/docx) are in `config/config.php` -> `upload`. PHP's own limits must be at least as high: XAMPP's default `upload_max_filesize=40M` / `post_max_size=40M` is fine.
- The PHP `fileinfo` extension is required (on by default in XAMPP). Enabling `zip` additionally lets the app verify .docx contents.
- The submit form uses JavaScript (AJAX); there is no non-JS fallback.

## Milestone 4 notes (tracking & administration)
- Lifecycle (enforced on the server, `COMPLAINT_TRANSITIONS` in `includes/constants.php`): Submitted -> Under Review / Assigned / Closed; Under Review -> Assigned / Closed; Assigned -> In Progress / Under Review / Closed; In Progress -> Resolved / Under Review; Resolved -> Closed / Reopened; Closed -> Reopened; Reopened -> Under Review / Assigned / In Progress.
- "Assigned" is reached only through the **Assign** action (it needs a staff member). Resolved / Closed / Reopened require a note, which the complainant can see.
- Every status change, assignment and classification correction writes a `complaint_history` row (and an `audit_logs` row). Classification corrections are *internal*: users never see them.
- Admin pages: `admin/complaints.php` (list + filters), `admin/complaint.php?id=N` (manage). Users still use `user/complaints.php` and `complaints/view.php?id=N`.
- Staff can be assigned complaints but cannot open them yet: the staff workspace comes with FR-09.

## Milestone 5: configuring the AI API (XAMPP)
**Where the real API key goes:** `C:\xampp\htdocs\icars\config\config.php`, in the `'ai'` section (near the bottom).
1. If `config.php` does not exist, copy `config\config.example.php` to `config\config.php` (the example file only holds placeholders; never put a real key in it).
2. Open `config.php` in a text editor and set the four values. The example defaults to Groq:
   `'provider' => 'groq'`, `'api_url' => 'https://api.groq.com/openai/v1/chat/completions'`, `'api_key'` (your Groq API key), and `'model'` (the exact model id enabled for your Groq account).
   You can create a key in the Groq console and choose a currently available model from your account. The same Chat Completions adapter also supports `openai_compatible` and `anthropic` configurations.
3. Save. PHP re-reads the file within about 3 seconds (OPcache); restarting Apache from the XAMPP Control Panel makes it immediate.
4. Log in as admin -> **AI Status** -> **Test connection**. The page shows only whether a key is configured, never the key.
5. HTTPS certificate error on Windows? Download a `cacert.pem` bundle (https://curl.se/ca/cacert.pem), save it as `C:\xampp\php\extras\ssl\cacert.pem`, set `curl.cainfo` and `openssl.cafile` to that path in `C:\xampp\php\php.ini`, restart Apache (or set `'ca_bundle'` in config.php).
The key is used only by PHP on the server. Optional: `AI_API_URL`, `AI_API_KEY`, `AI_MODEL`, `AI_PROVIDER` environment variables override config.php when your host defines them.
Run the AI layer tests (no key or internet needed): `C:\xampp\php\php.exe tests\ai\run_tests.php`. Details: `docs/AI_LAYER.md`.
