# CampusFlow Student Management — WordPress theme

A responsive university administration dashboard theme with a student directory, enrollment overview, program breakdown, activity feed, academic dates, search/filter, and CSV export.

## Install

The repository root is the theme folder. Zip `style.css`, `index.php`, `functions.php`, `app.js`, and this README directly at the ZIP root. Upload in **WordPress → Appearance → Themes → Add New → Upload Theme**, then activate **CampusFlow Student Management**.

## Student records

The theme registers a private **Students** post type in the WordPress dashboard and a capability-protected REST API for listing, creating, and editing student records. Users need the WordPress `edit_posts` capability to manage saved records. On the dashboard, use **Add student**; authorized users' records are saved in WordPress. Visitors and users without permission see clearly marked sample data, and new preview entries remain in the browser only.

Student information is sensitive. Use HTTPS, restrict WordPress accounts to trusted staff, keep WordPress and backups secure, and follow your institution's privacy and retention requirements. This theme is a starter dashboard, not a complete student information system or a substitute for a security/privacy review.
