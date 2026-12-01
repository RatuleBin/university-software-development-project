# CampusOS — University Department Management System

CampusOS is a responsive department operations prototype for a university software development project. The sample workspace is configured for a **Computer Science & Engineering (CSE) department**; the department name, contact details and mission can be edited from the Department Profile screen.

## Run the project

No package installation or build step is needed.

```bash
cd university-department-management-system
python3 -m http.server 4173 --bind 0.0.0.0
```

Open `http://localhost:4173` in a browser. Serving the folder is recommended. The app is a static front-end prototype and stores demo changes in the current browser.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Department Head | `admin@campus.edu` | `admin123` |
| Faculty | `teacher@campus.edu` | `teacher123` |
| Student | `nabila@campus.edu` | `student123` |

Use the demo cards on the sign-in screen for one-click access. Demo credentials are intentionally hard-coded and must not be used for real accounts.

## Modules

- **Department profile:** editable name, short code, campus, office, department head and contact details.
- **Faculty & staff:** department directory with add, edit, search and delete workflows.
- **Students:** student profiles, program, semester, enrollment status and academic record.
- **Academic programs:** degree and diploma pathways, duration, credits, coordinator and student counts.
- **Courses:** course catalog, instructor assignment, schedule and class roster.
- **Timetable:** weekly class slots, instructors, rooms and labs; department head can add, edit and delete slots.
- **Attendance & results:** course attendance registers, score entry and automatic letter grades.
- **Budget & resources:** department budget ledger, spending progress, approval status and equipment register.
- **Notices & events:** publish, edit and delete department announcements and academic reminders.
- **Student fees & academic records:** fee tracking and consolidated student records.
- **Role-based views:** Department Head, Faculty and Student navigation differs by role.
- **Local persistence:** changes stay in `localStorage`; **Reset sample data** restores the original CSE demo data.

## Files

- `index.html` — application entry point.
- `styles.css` — responsive visual design and department modules.
- `app.js` — sample data, role logic, forms, dashboard and interactions.
- `PROJECT_REPORT.md` — project synopsis, requirements, data model and test plan.

## Data model in the prototype

The browser-local store includes `department`, `faculty`, `programs`, `students`, `courses`, `timetable`, `attendance`, `results`, `payments`, `budget`, `resources` and `notices` collections. Records are related by IDs or department/course names for demonstration; a production version should use normalized relational tables and enforced foreign keys.

## Prototype limitations

This is a front-end classroom prototype. It uses browser `localStorage`, hard-coded demo credentials and simulated payment updates. It has no server, central database, production authentication, audit trail, backups, notification service or payment gateway. Do not enter real student or staff data. For production or a capstone deployment, add a server API, role-checked sessions, password hashing, server-side validation, database migrations, audit logging and verified payment-provider integration.

## Suggested extension path

1. Replace local storage with a REST API and PostgreSQL or MySQL.
2. Add department-scoped roles, enrollment tables, staff contracts, room availability and term configuration.
3. Add secure access controls and audit logs for grades, attendance, budgets and student records.
4. Add CSV/PDF exports, approval workflows, notifications and automated tests.
5. Connect a sandbox payment provider only if real fee collection is part of the approved project scope.
