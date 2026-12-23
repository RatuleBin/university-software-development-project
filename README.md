# City University Bangladesh — CSE Portal

A self-contained WordPress theme for the City University Bangladesh Computer Science & Engineering
student and academic management portal. It uses the official university logo and Bangladesh taka
for fee records, with no plugins, build step or external application services.

It keeps the same data model, features and visual language as the original Next.js app:

| Module | Front-end | wp-admin |
| --- | --- | --- |
| Dashboard | `front-page.php` | CityU Portal → Dashboard |
| Students | Student directory page template + `single-cse_student.php` profile | Students menu (add/edit, meta boxes) |
| Attendance | Register with Present/Late/Absent segmented controls | CityU Portal → Attendance |
| Marks & results | Subject overview + entry sheet | CityU Portal → Marks |
| Timetable | Weekly grid per class | CityU Portal → Timetable page template |
| Notice board | Notices + composer | Notices menu |
| Fee ledger | Ledger + payment recording | CityU Portal → Fees |

## Install

1. Copy (or unzip) the `cse-student-management` folder into `wp-content/themes/`.
2. In **Appearance → Themes**, activate **City University Bangladesh — CSE Portal**.
3. Activation automatically:
   * creates the tables `{prefix}cse_attendance`, `{prefix}cse_marks`, `{prefix}cse_fees`,
     `{prefix}cse_timetable` via `dbDelta`;
   * grants the `cse_manage_department` capability to administrators and editors;
   * creates the pages **Students**, **Attendance**, **Marks & Results**, **Timetable**,
     **Notice Board**, **Fees** and assigns their page templates.
4. Go to **CityU Portal** in wp-admin and click **Import demo dataset** to load 10 clearly marked sample students,
   14 subjects, attendance for 12 working days, marks, fee demands, a timetable and 5 notices.

Requires WordPress 6.3+ and PHP 7.4+.

## Where the data lives

* **Students, subjects, notices** are custom post types (`cse_student`, `cse_subject`, `cse_notice`)
  so they get native list screens, search, trash and permalinks. Academic fields are post meta
  prefixed `_cse_` (roll number, year, semester, section, guardian, status …).
* **Attendance, marks, fees, timetable** live in dedicated tables so registers stay fast and can be
  aggregated with SQL. Attendance is unique per `(student_id, att_date)`; marks per
  `(student_id, subject_id)`; timetable per `(year, section, day, period)`. Writes use
  `INSERT … ON DUPLICATE KEY UPDATE`, so re-saving a register overwrites the earlier entry.

## Student details (Bangladesh)

The **Students → Add Student** form is grouped into sections. Besides the academic fields it stores:

| Section | Fields |
| --- | --- |
| Personal | Name in Bangla, gender, date of birth, blood group, nationality, mobile, email |
| Family and guardian | Father, mother, guardian, relation, guardian mobile |
| Address | Present address, permanent address, home district (the division is worked out from it) |
| SSC / HSC or equivalent | Education board, passing year, GPA out of 5.00 |

* Lists of the 8 divisions, 64 districts and education boards, and the definition of every field, are in
  `inc/student-fields.php`.
* Mobile numbers typed as `01711000000`, `+8801711-000000` or in Bangla digits are saved as
  `+880 1711-000000`. Other numbers (landlines, abroad) are kept as typed.
* Roll numbers are unique. A duplicate is refused with a message that names the existing student.
* The directory search also matches the Bangla name, district and division.
* Sample students are fictional: their phone numbers are masked and their profile shows a
  **Sample record** badge. Sample students imported by an older version get the new details
  automatically on upgrade; fields that were already saved, and real students, are not changed.

## Payments

**Record** adds the amount to what is already paid. Enter a minus amount to correct a mistake. An
amount above the balance is refused.

## Security model

* Every write is a `POST` to `admin-post.php` handled in `inc/handlers.php`.
* Each handler calls `cse_require_manager()` (checks `cse_manage_department` or `manage_options`)
  and `check_admin_referer()` against a form-specific nonce printed by `cse_form_fields()`.
* All input is sanitized (`sanitize_text_field`, `absint`, `sanitize_email`, `wp_kses_post`), all
  output escaped (`esc_html`, `esc_attr`, `esc_url`), and redirects validated with
  `wp_validate_redirect()` + `wp_safe_redirect()`.
* Custom SQL goes through `$wpdb->prepare()`; aggregate queries use the prepared table names from
  `cse_table()`.
* Meta box saves check the nonce, `DOING_AUTOSAVE` and `current_user_can( 'edit_post', $id )`.
* The student directory/profile, attendance, marks and fee-ledger routes require a
  coordinator capability. Anonymous visitors are redirected to sign in; authenticated users without
  that capability receive HTTP 403. These screens are marked non-cacheable before access checks.
* The front page is public: opening the site URL shows a landing page (portal modules,
  recent notices and a coordinator sign-in prompt) instead of bouncing to `wp-login.php`.
  The full dashboard behind it — aggregates, attendance watchlist and fee follow-ups — is
  only rendered for coordinators; the landing page does not load that data at all.
* Student custom posts are excluded from WordPress search, feeds, the XML sitemap, oEmbed and the
  REST API; their single-profile template also enforces the coordinator check as defense in depth.

## File map

```
cse-student-management/
├── style.css                 Theme header (design system is enqueued separately)
├── functions.php             Bootstrap, constants, includes
├── inc/
│   ├── setup.php             Supports, assets, post types, meta boxes, activation
│   ├── student-fields.php    Bangladeshi student fields, districts, boards, phone format
│   ├── data.php              Tables, upserts, aggregate queries, content helpers
│   ├── template-tags.php     Formatting + UI helpers (badges, progress, avatars, nav)
│   ├── handlers.php          admin-post form handlers (nonce + capability gated)
│   ├── admin.php             CityU Portal screens (dashboard, attendance, marks, fees)
│   └── demo-data.php         Demo dataset importer
├── header.php / footer.php   Theme chrome (brand, department nav, account chip)
├── front-page.php            Department dashboard
├── single-cse_student.php    Student profile (marks, fees, attendance)
├── page-templates/           students, attendance, marks, timetable, notices, fees
├── page.php / index.php / 404.php
└── assets/
    ├── images/city-university-bangladesh.png  Official university logo
    ├── css/app.css           Layout and component design system
    ├── css/branding.css      CityU red palette, responsive logo and typography
    └── js/app.js             Attendance counter + bulk marking (progressive enhancement)
```

## Customising

* **Focus class on the dashboard** — the "Today" widget uses `get_option('cse_focus_class')`,
  default `3|A`. Change it with `update_option( 'cse_focus_class', '4|A' )`.
* **Branding** — the official City University Bangladesh logo is bundled at `assets/images/city-university-bangladesh.png`; the masthead and favicon use it. CityU red/charcoal accents and Sora/Manrope/IBM Plex Mono typography are in `assets/css/branding.css`.
* **Fees** — values display in Bangladeshi taka (BDT, `৳`) using `cse_bdt()` in `inc/template-tags.php`.
* **Colours** — base component tokens are in `assets/css/app.css`; CityU brand overrides are in `assets/css/branding.css`.
* **Grading scale** — the UGC uniform scale (A+ 4.00 at 80% down to F below 40%) in `cse_grade_scale()`
  in `inc/template-tags.php`. The profile GPA is weighted by subject credits.
* **Working week** — Sunday to Thursday, in `cse_days()`. To add Saturday, use the
  `cse_working_days` filter. Periods already saved on another day stay visible in the timetable.
* **Period timings** — `cse_period_time()` in `inc/template-tags.php`.
* **Default fee demand** — the 62,500 BDT row created for a manually added student is explicitly marked as sample data and must be verified against the official Accounts schedule. Its label is set in `cse_save_student_meta()` (`inc/setup.php`).

## Optional C attendance companion

The website still runs as a WordPress theme. The C program is bundled with the
source under `tools/attendance/` and runs offline; the web host does not need a
C compiler and PHP never executes the program.

1. Sign in as a coordinator, open **Attendance**, and load a date and class.
2. Save any changes, then click **Download saved statuses for C summary**.
   The file contains only status lines, grouped by status, with no names or IDs.
3. Compile and run the tool from the repository root:

   ```sh
   cc -std=c11 -O2 -Wall -Wextra tools/attendance/attendance.c -o tools/attendance/attendance-summary
   ./tools/attendance/attendance-summary /path/to/attendance-status.txt
   ```

   On Windows with GCC (for example via MSYS2), compile with `gcc` and name the
   output `tools/attendance/attendance-summary.exe`, then run that executable
   with the downloaded file as its argument.

The tool counts present, late, absent, and unmarked entries for the selected day.
It counts late as attended and excludes unmarked entries from the percentage.
This is a daily class summary, not a student's term attendance percentage.

### Rename already imported demo students

After updating the theme, open **CityU Portal → Department Dashboard** and look
for **Update existing demo student names**. Review the roll-to-name mapping,
select the records you want to rename, and click **Update selected names**.
Only exact matches from the first ten records of the legacy demo import are
shown. This updates the English display name without changing rolls, Bengali
names, email addresses, attendance, marks, or fees. Use **Students → Edit** for
records that do not match the legacy demo data.
