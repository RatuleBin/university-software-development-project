# CSE Department SMS — WordPress theme

A self-contained WordPress theme that turns the CSE Department Student Management System into a
native theme: no plugins, no build step, no external services.

It keeps the same data model, features and visual language as the original Next.js app:

| Module | Front-end | wp-admin |
| --- | --- | --- |
| Dashboard | `front-page.php` | CSE Office → Dashboard |
| Students | Student directory page template + `single-cse_student.php` profile | Students menu (add/edit, meta boxes) |
| Attendance | Register with Present/Late/Absent segmented controls | CSE Office → Attendance |
| Marks & results | Subject overview + entry sheet | CSE Office → Marks |
| Timetable | Weekly grid per class | CSE Office → Timetable page template |
| Notice board | Notices + composer | Notices menu |
| Fee ledger | Ledger + payment recording | CSE Office → Fees |

## Install

1. Copy (or unzip) the `cse-student-management` folder into `wp-content/themes/`.
2. In **Appearance → Themes**, activate **CSE Department SMS**.
3. Activation automatically:
   * creates the tables `{prefix}cse_attendance`, `{prefix}cse_marks`, `{prefix}cse_fees`,
     `{prefix}cse_timetable` via `dbDelta`;
   * grants the `cse_manage_department` capability to administrators and editors;
   * creates the pages **Students**, **Attendance**, **Marks & Results**, **Timetable**,
     **Notice Board**, **Fees** and assigns their page templates.
4. Go to **CSE Office** in wp-admin and click **Import demo dataset** to load 26 students,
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
* The dashboard, student directory/profile, attendance, marks and fee-ledger routes require a
  coordinator capability. Anonymous visitors are redirected to sign in; authenticated users without
  that capability receive HTTP 403. These screens are marked non-cacheable before access checks.
* Student custom posts are excluded from WordPress search and the REST API; their single-profile
  template also enforces the coordinator check as defense in depth.

## File map

```
cse-student-management/
├── style.css                 Theme header (design system is enqueued separately)
├── functions.php             Bootstrap, constants, includes
├── inc/
│   ├── setup.php             Supports, assets, post types, meta boxes, activation
│   ├── data.php              Tables, upserts, aggregate queries, content helpers
│   ├── template-tags.php     Formatting + UI helpers (badges, progress, avatars, nav)
│   ├── handlers.php          admin-post form handlers (nonce + capability gated)
│   ├── admin.php             CSE Office screens (dashboard, attendance, marks, fees)
│   └── demo-data.php         Demo dataset importer
├── header.php / footer.php   Theme chrome (brand, department nav, account chip)
├── front-page.php            Department dashboard
├── single-cse_student.php    Student profile (marks, fees, attendance)
├── page-templates/           students, attendance, marks, timetable, notices, fees
├── page.php / index.php / 404.php
└── assets/
    ├── css/app.css           Design system (tokens, cards, tables, badges, timetable)
    └── js/app.js             Attendance counter + bulk marking (progressive enhancement)
```

## Customising

* **Focus class on the dashboard** — the "Today" widget uses `get_option('cse_focus_class')`,
  default `3|A`. Change it with `update_option( 'cse_focus_class', '4|A' )`.
* **Colours** — all tones are CSS custom properties at the top of `assets/css/app.css`.
* **Grading scale** — `cse_grade()` in `inc/template-tags.php`.
* **Period timings** — `cse_period_time()` in `inc/template-tags.php`.
* **Default fee demand** — the 62,500 tuition row raised on student save lives in
  `cse_save_student_meta()` (`inc/setup.php`).
