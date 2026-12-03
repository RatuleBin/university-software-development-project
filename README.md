# City University · Software Development Classroom

A teacher-focused WordPress classroom workspace for **Mr Rohim’s single Software Development class**, designed around one cohort of 40 students.

## Teacher workspace features

- Maintain the 40-student roster (CSV import/export supported).
- Post class notices with normal, important, and urgent priority. Publishing a notice emails the enrolled students who have valid addresses on their roster records.
- Schedule online classes and share HTTPS meeting links (Google Meet, Zoom, or another provider).
- Publish notes, slides, and learning resources using links from the WordPress Media Library.
- Create assignments with instructions, due dates, marks, and supporting resources.
- Schedule quizzes/exams, keep a private JSON question bank/answer key, and share an optional student-facing HTTPS assessment link from your chosen platform.
- Record student marks and feedback in the gradebook.

## Install & configure

The repository root is the theme directory. Zip `style.css`, `index.php`, `functions.php`, `app.js`, and `README.md` directly at the archive root. In WordPress, use **Appearance → Themes → Add New → Upload Theme**, then activate **City University Software Development Classroom**. Set the university's official mark under **Appearance → Customize → Site Identity → Logo**.

The portal uses the configured teacher label **Mr Rohim** and course **Software Development**. Update those defaults in `functions.php` if required. Import the actual class roster from the Students page using CSV headers `studentId,name,email,program,year,status`; demo student names and `.invalid` email addresses are fictional placeholders. Publishing a notice, scheduled class, note, open assignment, or scheduled assessment attempts to email enrolled roster addresses through WordPress `wp_mail`; configure reliable WordPress mail delivery first. The teacher receives the count of successfully sent messages. Drafts do not send.

## Access, limitations & safe use

Saved classroom records are private WordPress records. CRUD APIs require a valid REST nonce and `edit_others_posts` capability (typically editor/administrator); public visitors cannot read the roster, grades, answer keys, or class content. Demo changes remain in the current browser only until an authorized account is connected.

This teacher portal creates/shares meeting links and learning materials, authors a teacher-private question bank, and lets the teacher enter marks. It does **not** itself provide video conferencing, student accounts/login, student assignment uploads, automatic online exam attempts/submissions, or email/SMS delivery. Connect a verified third-party assessment, video, and student portal for those workflows; the optional student-facing assessment link can point to your chosen service. Verify data protection and retention requirements before using real student information.
