# City University — Department Management WordPress Theme

A clean, responsive, City University Bangladesh-branded operations dashboard for managing university departments, schools, department leads, staffing, academic programs, budgets, and planning status.

## Install

The repository root is the theme directory. ZIP `style.css`, `index.php`, `functions.php`, `app.js`, and `README.md` directly at the archive root. In WordPress, go to **Appearance → Themes → Add New → Upload Theme**, upload the ZIP, and activate **City University Department Management**. Set the official university mark through **Appearance → Customize → Site Identity → Logo**; the theme supports a custom WordPress logo and falls back to a typographic City University Bangladesh wordmark. The UI uses a restrained campus-green and neutral palette. Set the official university mark through **Appearance → Customize → Site Identity → Logo**; the theme supports a custom WordPress logo and falls back to a typographic City University Bangladesh wordmark. The UI uses a restrained campus-green and neutral palette.

## Department records

The theme registers a private **Departments** custom post type in the WordPress dashboard and a capability-protected REST API for listing, creating, editing, and deleting department records. Users need the WordPress `edit_posts` capability. The website branding is represented by the institution name, a restrained campus-green palette, and an uploadable logo slot; no official logo file has been copied into this repository. Set the correct institutional logo under **Appearance → Customize → Site Identity → Logo**. Preview email addresses use the reserved `.invalid` domain. The cityuniversity.ac.bd branding is represented by the institution name and an uploadable logo slot; no official logo image has been bundled. Use **Add department** in the dashboard to create a record; authorized changes are stored in WordPress. Visitors and users without permission see sample data, and their preview edits remain in their browser only.

The dashboard includes department search, school filters, staffing/program totals, budget summaries, status indicators, data-derived follow-ups, and CSV export. City University name/monogram are text treatment rather than official artwork; sample records, people, budget values, and contact addresses are fictional placeholders, not verified university data. Live HR, student, finance, and calendar integrations are not included.

Department contact and budget information may be sensitive. Use HTTPS, limit access to trusted staff, secure backups, and follow your institution's data-protection requirements. This theme is a starter operations interface, not a complete ERP or financial system.
