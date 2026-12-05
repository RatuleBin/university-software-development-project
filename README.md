# City University · Software Development Classroom

A teacher-focused WordPress classroom workspace for **Mr Rohim’s single Software Development class**, designed around one cohort of 40 students.

## Design system & Figma handoff

The interface follows the supplied Figma quickstart: City University red `#C8102E` for teacher actions, student cyan `#17A2B8` as the student accent, charcoal `#2D2D2D`, neutral surfaces, and Inter body text paired with Plus Jakarta Sans headings. Student primary buttons use the darker accessible teal `#117A8B` with white text because the brighter cyan does not meet normal-size text contrast; the specified cyan remains the student accent, focus context, and tint. Role-scoped colors are applied through `data-mode="teacher|student"`.

Import [`figma-tokens.json`](figma-tokens.json) into the Figma Tokens plugin and use [`figma-frame-hierarchy.json`](figma-frame-hierarchy.json) as the page/frame outline. Touch controls have a 44px minimum target, interactive focus rings are visible, and the main workspace includes a keyboard skip link. Keep role variants for teacher red and student teal/cyan in any future components.

## Teacher workspace features

- Use the supplied City University Bangladesh logo and its charcoal, red, and silver visual identity.
- Maintain the 40-student roster (CSV import/export supported).
- Manage the recurring weekly course routine by day, start/end time, topic, class format, and location.
- Use a combined weekly/upcoming calendar for live classes, recurring routines, assignment deadlines, assessments, and notices; filter by item type and move between weeks.
- Post class notices with normal, important, and urgent priority. Publishing a notice emails the enrolled students who have valid addresses on their roster records.
- Schedule private internal Jitsi video classes. With a self-hosted, JWT-authenticated Jitsi server configured, the teacher starts each session from the class list and students join from their signed-in portal; roster attendance is recorded from conference join/leave events and periodic heartbeats, and the teacher can export attendance as CSV.
- Publish notes, slides, and learning resources using links from the WordPress Media Library.
- Create assignments with instructions, due dates, marks, and supporting resources.
- Schedule quizzes/exams, keep a private JSON question bank/answer key, and share an optional student-facing HTTPS assessment link from your chosen platform.
- Record student marks and feedback in the gradebook.
- Host a class-wide student discussion with threaded replies, plus a separate private student-to-teacher question inbox.

Students access the community by signing into WordPress with an account whose email matches their enrolled roster record. Teacher replies to personal questions are private to that student and Mr Rohim.

## Install & configure

The repository root is the theme directory. Zip `style.css`, `index.php`, `functions.php`, `app.js`, and `README.md` directly at the archive root, and include `assets/cityu-logo.png` at that same relative path. In WordPress, use **Appearance → Themes → Add New → Upload Theme**, then activate **City University Software Development Classroom**. The supplied City University mark is used by default; an official WordPress Site Identity logo can override it.

The portal uses the configured teacher label **Mr Rohim** and course **Software Development**. Update those defaults in `functions.php` if required. Import the actual class roster from the Students page using CSV headers `studentId,name,email,program,year,status`; demo student names and `.invalid` email addresses are fictional placeholders. To enable internal video, install and secure the university's self-hosted Jitsi Meet service with JWT authentication, then configure its HTTPS domain, matching JWT App ID/issuer, and server secret under **Settings → Classroom Video** in WordPress. The secret stays server-side; the portal mints short-lived, class-room-scoped student/teacher tokens. Configure the Jitsi server's accepted issuer/audience/subject to match its JWT-auth setup before using the room. Publishing a notice, scheduled class, note, open assignment, or scheduled assessment attempts to email enrolled roster addresses through WordPress `wp_mail`; configure reliable WordPress mail delivery first. The teacher receives the count of successfully sent messages. Drafts do not send.

## Access, limitations & safe use

Saved classroom records are private WordPress records. CRUD APIs require a valid REST nonce and `edit_others_posts` capability (typically editor/administrator); public visitors cannot read the roster, grades, answer keys, or class content. Demo changes remain in the current browser only until an authorized account is connected.

Internal video depends on the configured, university-managed Jitsi deployment, browser camera/microphone permission, and HTTPS on the WordPress site. Attendance is automatically marked when an enrolled student's authenticated portal joins the conference; periodic heartbeats update duration and leaving ends the session. Browser-reported attendance is not exam proctoring and cannot prove attentiveness; a closed browser may miss its final leave event, so the last heartbeat is used. The portal also does not provide student assignment uploads, automatic online exam attempts/submissions, or email/SMS delivery. Connect approved services for those workflows. Verify data protection and retention requirements before using real student information.
