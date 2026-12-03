# City University Academic Management — WordPress theme

A responsive academic-administration dashboard for managing three core university record sets: **students, teachers, and courses**. The interface opens on a live overview dashboard with summary cards, department coverage, record-health counts, and quick actions into each directory. Students, teachers, and courses have searchable directories, status and department filters, create/edit/delete forms, and CSV import/export with a round-trip template for each record type. Course forms suggest teachers and departments from existing records.

## Install

The repository root is the theme directory. ZIP `style.css`, `index.php`, `functions.php`, `app.js`, and `README.md` directly at the archive root. In WordPress, open **Appearance → Themes → Add New → Upload Theme**, upload the ZIP, then activate **City University Academic Management**.

Upload the institution's official logo under **Appearance → Customize → Site Identity → Logo**. If no logo is set, the theme uses a simple CU text mark.

## Academic records & access

The theme stores records in a private WordPress custom post type and exposes CRUD routes under `/wp-json/cityu/v1/records/`. The routes require a valid WordPress REST nonce and the `edit_others_posts` capability (normally administrators and editors); public visitors cannot read or change saved records. Editors and administrators can review records in **Academic records** in the WordPress dashboard. Student email addresses are personal data; restrict staff access, use HTTPS, secure backups, and follow institutional retention and privacy rules.

Without authorized access, the interface displays fictional sample data only. Preview edits remain in that browser and are not sent to WordPress. The sample names and email addresses are not official university information. The theme does not include enrollment-to-course transactions, grades, fee/payment handling, attendance workflows, LMS integration, or SIS integration; validate requirements and plan integrations separately before production use.
