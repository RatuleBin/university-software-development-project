# City University · Software Development Classroom

A teacher-focused WordPress classroom workspace for **Mr Rohim’s single Software Development class**, designed around one cohort of 40 students.

## Design system & Figma handoff

The WordPress theme now renders the supplied student-management portal’s visual language in its native classroom interface: a neutral light-gray canvas, white navigation rail and cards, City University signature red (`#ED1C24`), charcoal typography, and Manrope/Sora typography. Its original WordPress-backed classroom workflows remain in `app.js` and `functions.php`; the Next.js source in `src/` is not required to run or install the theme. `assets/portal-ui.css` applies the portal styling over the existing accessible, responsive WordPress interface.

Import [`figma-tokens.json`](figma-tokens.json) into the Figma Tokens plugin and use [`figma-frame-hierarchy.json`](figma-frame-hierarchy.json) as the page/frame outline. Controls have visible focus rings, the main workspace includes a keyboard skip link, and the student resource library supports search and filtering.

## Teacher workspace features

- Use the supplied City University Bangladesh logo with an airy, light blue-and-white interface; preserve the university's own identity.
- Maintain the 40-student roster (CSV import/export supported).
- Manage the recurring weekly course routine by day, start/end time, topic, class format, and location.
- Use a combined weekly/upcoming calendar for live classes, recurring routines, assignment deadlines, assessments, and notices; filter by item type and move between weeks.
- Post class notices with normal, important, and urgent priority. Publishing a notice emails the enrolled students who have valid addresses on their roster records.
- Schedule private internal Jitsi video classes. This feature requires a reachable self-hosted, JWT-authenticated Jitsi server, valid HTTPS, and matching server/app credentials configured under Settings → Classroom Video. The teacher starts each session from the class list and students join from their signed-in portal; roster attendance is recorded from conference join/leave events and periodic heartbeats, and the teacher can export attendance as CSV. The portal provides actionable errors when the External API cannot load or the room rejects a connection; it cannot substitute for an unavailable or misconfigured Jitsi host.
- Publish notes, slides, and learning resources using links from the WordPress Media Library; students have a searchable course-resource library and quick links on their home dashboard.
- Give students a private study planner for personal revision and coding-practice tasks, target dates, completion tracking, and open/completed filters. Planner tasks are stored locally in that browser and are not shared with the teacher or synced across devices.
- Create assignments with instructions, due dates, marks, and supporting resources; students can submit written work or an HTTPS link, then check submission status and teacher feedback.
- Take scheduled online quizzes/exams from the student portal. Attempts are timed, single-submission, and auto-marked; answer keys remain private.
- Build online quizzes/exams with a guided multiple-choice question editor, per-question marks, scheduled/open states, and a private answer key.
- Review assignment submissions, return feedback, and grade student work.
- Record marks in the gradebook; completed or timed-out online quizzes are auto-graded into the same gradebook.
- Review course progress: submission counts, awaiting-review work, class averages, and per-assignment completion.
- Host a class-wide student discussion with threaded replies, plus a separate private student-to-teacher question inbox.

Students access the community by signing into WordPress with an account whose email matches their enrolled roster record. Teacher replies to personal questions are private to that student and Mr Rohim.

## Install & configure

The repository root is the WordPress theme directory. To make an installable theme archive, zip `style.css`, `index.php`, `functions.php`, `app.js`, and `README.md` directly at the archive root, and include the complete `assets/` directory (including `cityu-logo.png` and `portal-ui.css`). Do not include the Next.js `src/`, `node_modules/`, or build output in the WordPress theme archive. In WordPress, use **Appearance → Themes → Add New → Upload Theme**, then activate **City University Software Development Classroom**. The supplied City University mark is used by default; an official WordPress Site Identity logo can override it.

The portal uses the configured teacher label **Mr Rohim** and course **Software Development**. Update those defaults in `functions.php` if required. Import the actual class roster from the Students page using CSV headers `studentId,name,email,program,year,status`; demo student names and `.invalid` email addresses are fictional placeholders. To enable internal video, install and secure the university's self-hosted Jitsi Meet service with JWT authentication, then configure its HTTPS domain, matching JWT App ID/issuer, and server secret under **Settings → Classroom Video** in WordPress. The secret stays server-side; the portal mints short-lived, class-room-scoped student/teacher tokens. Configure the Jitsi server's accepted issuer/audience/subject to match its JWT-auth setup before using the room. Publishing a notice, scheduled class, note, open assignment, or scheduled assessment attempts to email enrolled roster addresses through WordPress `wp_mail`; configure reliable WordPress mail delivery first. The teacher receives the count of successfully sent messages. Drafts do not send.

## Access, limitations & safe use

Saved classroom records are private WordPress records. CRUD APIs require a valid REST nonce and `edit_others_posts` capability (typically editor/administrator); public visitors cannot read the roster, grades, answer keys, or class content. Demo changes remain in the current browser only until an authorized account is connected.

Internal video depends on the configured, university-managed Jitsi deployment, browser camera/microphone permission, and HTTPS on the WordPress site. Attendance is automatically marked when an enrolled student's authenticated portal joins the conference; periodic heartbeats update duration and leaving ends the session. Browser-reported attendance is not exam proctoring and cannot prove attentiveness; a closed browser may miss its final leave event, so the last heartbeat is used. Assignment submission accepts written responses or HTTPS links, not binary file uploads. The internal quiz engine currently supports timed multiple-choice questions and auto-grading; it is not proctored and does not replace a high-stakes exam platform. Email delivery still depends on WordPress `wp_mail` configuration. Verify data protection and retention requirements before using real student information.
