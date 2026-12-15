# City University Teacher Portal — WordPress Theme

**Option B: an installable WordPress theme package.** This theme converts the City University Bangladesh CSE 3205 Software Development teacher portal into a WordPress-native portal. It uses WordPress users for sign-in and WordPress custom post types/post metadata for the course data; no Next.js server, external database, or third-party plugin is required.

## Install

1. In WordPress Admin, open **Appearance → Themes → Add New → Upload Theme**.
2. Upload `city-university-teacher-portal.zip`, then click **Install Now → Activate**.
3. Activation creates portal pages for Dashboard, Students, Attendance, Assignments, Marks Entry, Result Sheet, Announcements, Reports and Settings. If WordPress is using its default posts homepage or has no static front page, the Dashboard page becomes the front page. An existing configured static front page is preserved; review the homepage setting if you are replacing a blog homepage.
4. A one-time sample semester is created so the pages are populated on first view: 28 sample students, class sessions, assignments, examinations and notices. All sample names and marks are demonstration data.
5. Sign in using a WordPress account with the **Editor** role or higher. Existing WordPress administrators can use the portal immediately.

## Where course data is managed

The theme adds these content types to the WordPress Admin sidebar:

- **Students** — registration ID, university email, batch, section, CGPA, guardian details and faculty-only notes.
- **Class sessions** — date, time, room, lecture/lab type and completion status.
- **Assignments** — type, marks, due date, resources and publication status.
- **Examinations** — coursework/midterm/final component, marks, date, room and publication status.
- **Announcements** — category, audience and pin-to-top option.

The front-end portal also saves bulk attendance, assignment grades, feedback and examination marks with WordPress nonces and `admin-post.php` handlers. Course identity, assessment weights and academic policies are available on the portal’s **Settings** page. Assessment weights must total 100%.

The final grade uses the City University 4.00 scale, and weights are normalised against components with marks. Attendance uses present = 100%, late = 75%, excused = 50%, absent = 0%.

## Sample data and production use

The demo content is inserted once at theme activation and is stored as normal WordPress records. Remove or edit the sample records from the WordPress Admin content-type menus before entering real course data. Back up the WordPress database before bulk changes. The theme does not add or modify WordPress user accounts.

The Dashboard front-page setting is only changed automatically when WordPress does not already have a configured static front page. On an existing university website, the new portal pages remain available at their own slugs, including `/dashboard/`.

## Branding, typography and files

The City University logo is bundled locally at `assets/images/city-university-logo.png`. The visual system pairs Sora display headings with Manrope interface/body text and IBM Plex Mono for numeric data, using a fluid heading scale, tabular figures, clearer table/form sizing, and visible keyboard focus states. Typography refinements live in `assets/css/typography.css`; `assets/css/portal.css` contains the portal components and layout. Google Fonts are loaded with `display=swap` and local system fallbacks remain available. The user-facing theme uses the red, charcoal and silver identity, including a print-friendly report letterhead and responsive mobile navigation. The theme links to [cityuniversity.ac.bd](https://cityuniversity.ac.bd).

## Compatibility

- WordPress 6.3 or newer
- PHP 7.4 or newer
- No plugin dependencies
- Translation text domain: `cityu-teacher-portal`
