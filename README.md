# Northstar University — Department Management WordPress Theme

A clean, responsive operations dashboard for managing university departments, schools, department leads, staffing, academic programs, budgets, and planning status.

## Install

The repository root is the theme directory. ZIP `style.css`, `index.php`, `functions.php`, `app.js`, and `README.md` directly at the archive root. In WordPress, go to **Appearance → Themes → Add New → Upload Theme**, upload the ZIP, and activate **Northstar University Department Management**.

## Department records

The theme registers a private **Departments** custom post type in the WordPress dashboard and a capability-protected REST API for listing, creating, editing, and deleting department records. Users need the WordPress `edit_posts` capability. Use **Add department** in the dashboard to create a record; authorized changes are stored in WordPress. Visitors and users without permission see sample data, and their preview edits remain in their browser only.

The dashboard includes department search, school filters, staffing/program totals, budget summaries, status indicators, data-derived follow-ups, and CSV export. The Northstar branding and sample department records are placeholders; replace them with your institution's name and records before operational use. Live HR, student, finance, and calendar integrations are not included.

Department contact and budget information may be sensitive. Use HTTPS, limit access to trusted staff, secure backups, and follow your institution's data-protection requirements. This theme is a starter operations interface, not a complete ERP or financial system.
