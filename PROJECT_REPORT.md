# CampusOS — University Department Management System

## 1. Project synopsis

**Project title:** CampusOS: University Department Management System  
**Prototype department:** Computer Science & Engineering (CSE)

CampusOS is a department-level workspace for coordinating academic programs, people, courses, facilities, finances and student services. Department leadership can manage the faculty and staff directory, degree programs, course offerings, timetable, department budget, equipment and notices. Faculty can review department information and class rosters, record attendance and enter results. Students can view their department, program, courses, timetable, attendance, results, fee statement and academic record.

The submission is implemented as a responsive browser prototype with seeded data and local persistence. It demonstrates workflows for a software development subject; it is not a production information system.

## 2. Problem statement

Department administration often relies on separate spreadsheets, email threads and paper records. This can make it difficult to keep staff and program information current, coordinate courses and rooms, follow budget requests, maintain equipment registers and communicate academic notices. A shared department system can provide a consistent view of operational and academic information while giving each role the relevant tools.

## 3. Objectives

- Maintain the department identity, leadership and contact information.
- Organize faculty and staff profiles and academic programs.
- Coordinate course offerings, instructors, class rosters and weekly timetable slots.
- Support class attendance and student result management.
- Track department budget allocations, spending and approval status.
- Maintain an inventory of teaching, research and laboratory resources.
- Publish department notices, academic reminders and events.
- Provide role-specific pages for a department head, faculty member and student.

## 4. Scope

### Included in the prototype

- Seeded Department Head, Faculty and Student demo sign-in.
- Editable department profile.
- Faculty/staff, program, course, timetable, budget, resource and notice create/read/update/delete flows where applicable.
- Student profiles, attendance, results, student fee tracking and consolidated academic records.
- Dashboard metrics, search, responsive layouts and browser-local persistence.

### Out of scope

- Production authentication, account provisioning, password recovery or institutional single sign-on.
- A central database, multi-user synchronization, backups, audit logs or official record retention.
- Payroll, procurement integration, classroom booking conflict detection or research-grant accounting.
- Real online payment processing, SMS, email or push notifications.
- Integration with a university SIS, LMS, finance system or national education platform.

## 5. Users and use cases

| User role | Main use cases |
|---|---|
| Department Head | Update department profile; manage team directory and programs; create courses and timetable slots; review attendance/results; approve budget requests; maintain asset inventory; publish notices; manage student fee entries. |
| Faculty | View department and colleague directory; view assigned courses and rosters; record attendance; enter and edit results; review department notices. |
| Student | View department profile, programs, enrolled courses and timetable; review attendance and results; view fee statement and academic record; read published notices. |

## 6. Functional requirements

1. The system shall allow users to enter with a seeded demo account and display role-specific navigation.
2. The Department Head shall be able to edit the department name, short code, campus, office, head and contact information.
3. The Department Head shall be able to add, edit, search and remove faculty/staff directory entries.
4. The Department Head shall be able to maintain academic programs, including level, duration, credit requirement, coordinator and status.
5. The Department Head shall be able to maintain course records, class rosters and instructor assignments.
6. The Department Head shall be able to create, edit and remove weekly timetable slots with day, time, room and instructor.
7. Faculty and the Department Head shall be able to record attendance and enter student assessment scores for courses.
8. The system shall calculate a letter grade from a recorded score using the grade bands in this report.
9. The Department Head shall be able to track budget lines, spending, approval status and department resources.
10. The Department Head shall be able to publish, edit and remove department notices; faculty and students shall see published notices.
11. Students shall see their own attendance, grades, fees and academic record in the student role.
12. Demo data changes shall persist in the current browser and be resettable.

## 7. Non-functional requirements

- The interface should adapt to phone, tablet and desktop screen widths.
- Forms should use required-field and numeric-range validation.
- User-provided text should be escaped before being rendered in the interface.
- The prototype should run without package installation or third-party network services.
- Production deployment must include server-side authorization, secure storage, privacy controls and backups.

## 8. Data model

The prototype stores the following collections in browser `localStorage`:

| Entity | Example fields |
|---|---|
| Department | name, short name, campus, building, office, head, email, phone, vision |
| Faculty / Staff | ID, name, title, type, email, phone, office, status |
| Program | ID, name, level, duration, credit requirement, coordinator, status |
| Student | ID, name, email, program, department, semester, phone, GPA, status |
| Course | code, title, instructor, schedule, credits, department, enrolled student IDs |
| Timetable slot | ID, course code, day, start/end time, room, instructor |
| Attendance | ID, student ID, course code, date, status |
| Result | ID, student ID, course code, term, score, grade |
| Budget line | ID, category, description, allocation, spending, period, approval status |
| Resource | ID, name, category, location, quantity, condition |
| Notice | ID, title, category, date, content, author, visibility status |
| Student fee | ID, student ID, description, amount, due date, payment status |

### Relationship summary

- A department has faculty/staff, programs, courses, timetable slots, resources, budget lines and notices.
- A program has many student enrollments; in this demo a student record stores the program name.
- A course can have many students and many timetable, attendance and result entries.
- A student can have many attendance, result and fee records.
- A production version should use stable primary keys, foreign keys and normalized enrollment tables.

## 9. Grade bands

| Score | Grade |
|---:|:---|
| 80–100 | A |
| 75–79.99 | A− |
| 70–74.99 | B+ |
| 65–69.99 | B |
| 60–64.99 | B− |
| 55–59.99 | C+ |
| 50–54.99 | C |
| 45–49.99 | D |
| Below 45 | F |

## 10. Test plan

| ID | Test | Expected result |
|---|---|---|
| T01 | Sign in with the Department Head demo | Department operations dashboard and admin modules appear. |
| T02 | Sign in with Faculty and Student demos | Role-specific pages and navigation appear. |
| T03 | Edit the department profile | Updated name and contact details appear across the workspace. |
| T04 | Add or update a directory member | Faculty/staff entry appears in the department directory. |
| T05 | Create a degree program | Program card appears with the selected metadata. |
| T06 | Create a timetable slot with end time before start | Save is rejected with a clear validation message. |
| T07 | Save a complete attendance register | Course/date attendance entries are created or updated. |
| T08 | Enter a score of 86 | The result is saved with grade A. |
| T09 | Add a budget line with spending over allocation | Save is rejected. |
| T10 | Approve a pending budget line | Status changes to Active and dashboard totals update. |
| T11 | Publish a notice | Notice appears to faculty and student users. |
| T12 | Use a student account | The student view shows their own academic data and published notices. |
| T13 | Reset sample data | Browser-local data returns to the seeded CSE department example. |
| T14 | Resize to a narrow viewport | Navigation and content remain usable on a mobile layout. |

## 11. Future enhancements

- Add a REST API and a normalized relational database with migration scripts.
- Implement secure authentication, department-scoped authorization and audit logging.
- Add enrollment workflow, term setup, prerequisite rules and timetable conflict detection.
- Extend budget approvals with supporting documents and multi-step authorization.
- Add inventory check-out, maintenance logs, purchase requests and room capacity.
- Add exports, automated tests, notifications and reporting dashboards.
- Integrate with university identity, finance and learning platforms only after requirements are approved.

## 12. Running the demo

```bash
python3 -m http.server 4173 --bind 0.0.0.0
```

Open `http://localhost:4173`. Demo credentials and limitations are listed in `README.md`.
