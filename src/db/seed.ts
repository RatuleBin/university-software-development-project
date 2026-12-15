import { sql } from "drizzle-orm";
import { db } from "@/db";
import { hashPassword } from "@/lib/auth";
import {
  activityLogs,
  announcements,
  assignments,
  attendanceRecords,
  attendanceSessions,
  courses,
  courseSettings,
  enrollments,
  examMarks,
  exams,
  students,
  submissions,
  teachers,
} from "@/db/schema";

/* ------------------------------------------------------------------ */
/* Deterministic helpers                                               */
/* ------------------------------------------------------------------ */

function rng(seed: number) {
  let state = seed % 2147483647;
  if (state <= 0) state += 2147483646;
  return () => {
    state = (state * 16807) % 2147483647;
    return (state - 1) / 2147483646;
  };
}

function isoDate(d: Date): string {
  const y = d.getFullYear();
  const m = `${d.getMonth() + 1}`.padStart(2, "0");
  const day = `${d.getDate()}`.padStart(2, "0");
  return `${y}-${m}-${day}`;
}

function daysFromNow(days: number, hour = 12, minute = 0): Date {
  const d = new Date();
  d.setDate(d.getDate() + days);
  d.setHours(hour, minute, 0, 0);
  return d;
}

function isoDaysFromNow(days: number): string {
  return isoDate(daysFromNow(days));
}

const ROSTER: Array<[string, string]> = [
  ["Anika Tasnim", "female"],
  ["Rakibul Hasan", "male"],
  ["Sadia Afrin", "female"],
  ["Tanvir Ahmed", "male"],
  ["Nusrat Jahan", "female"],
  ["Mahmudul Karim", "male"],
  ["Farhana Akter", "female"],
  ["Shahriar Kabir", "male"],
  ["Ishrat Amin", "female"],
  ["Abdullah Al Mamun", "male"],
  ["Tahmina Rahman", "female"],
  ["Sabbir Hossain", "male"],
  ["Rifat Chowdhury", "male"],
  ["Lamia Sultana", "female"],
  ["Imran Kabir", "male"],
  ["Sharmin Akhter", "female"],
  ["Jubayer Islam", "male"],
  ["Mithila Das", "female"],
  ["Arif Mahmud", "male"],
  ["Sumaiya Noor", "female"],
  ["Nazmul Haque", "male"],
  ["Pronay Biswas", "male"],
  ["Ayesha Siddiqua", "female"],
  ["Touhidul Islam", "male"],
  ["Raiyan Kabir", "male"],
  ["Farhana Yeasmin", "female"],
  ["Shuvo Roy", "male"],
  ["Tasnim Binte Karim", "female"],
];

const TOPICS = [
  "Introduction to Software Development Life Cycle",
  "Requirement Gathering & Stakeholder Analysis",
  "Writing Software Requirement Specification (SRS)",
  "UML Diagrams — Use Case & Class Diagrams",
  "Agile vs Waterfall: Choosing a Process Model",
  "Scrum Ceremonies, Sprints and Velocity",
  "Git Branching Strategies & Pull Requests",
  "Software Design Patterns — Creational",
  "Design Patterns — Structural & Behavioural",
  "Software Testing Fundamentals & Test Cases",
  "Unit Testing with JUnit and Jest",
  "Code Review Workshop & Refactoring",
  "Database Design, ER Diagram & Normalisation",
  "REST API Design Principles",
  "Software Project Estimation (COCOMO)",
  "Deployment, CI/CD Pipelines & DevOps Basics",
  "Software Maintenance & Versioning",
  "Project Sprint Review & Viva Preparation",
];

const ASSIGNMENT_SEED = [
  {
    title: "SRS Document for a Campus Management System",
    type: "assignment" as const,
    marks: 100,
    due: -34,
    description:
      "Prepare a complete Software Requirement Specification following the IEEE 830 template. Include functional and non-functional requirements, use-case diagrams for at least six actors and a data-flow diagram up to level 2.",
    resources: "IEEE 830 template · Sample SRS (Library Portal)",
  },
  {
    title: "UML Modelling — Use Case, Class & Sequence Diagrams",
    type: "lab_task" as const,
    marks: 50,
    due: -25,
    description:
      "Model the online exam scheduling module of City University using StarUML or draw.io. Submit an exported PDF plus the source project file.",
    resources: "StarUML 6 · draw.io",
  },
  {
    title: "Agile Sprint Plan & Product Backlog",
    type: "project" as const,
    marks: 100,
    due: -16,
    description:
      "In groups of four, build a prioritised product backlog of 25 stories, plan two sprints with story points, define acceptance criteria and present the sprint board.",
    resources: "Jira sandbox access · Scrum Guide 2020",
  },
  {
    title: "Unit Test Suite for the Student Service Layer",
    type: "lab_task" as const,
    marks: 60,
    due: -6,
    description:
      "Write a Jest test suite achieving at least 80% branch coverage for the provided student-service module. Include mocks for the database layer and a coverage report screenshot.",
    resources: "jest-starter.zip",
  },
  {
    title: "Term Project Milestone 1 — Prototype & Demo",
    type: "project" as const,
    marks: 150,
    due: 9,
    description:
      "Deliver a working prototype of your term project with authentication, one CRUD module and a deployed staging link. Submit the repository URL, architecture diagram and a 3-minute demo video.",
    resources: "Submission via GitHub Classroom",
  },
];

const EXAM_SEED = [
  { title: "Class Test 1 — SDLC & Requirements", component: "coursework" as const, marks: 30, date: -27, published: true },
  { title: "Midterm Examination", component: "midterm" as const, marks: 100, date: -12, published: true },
  { title: "Class Test 2 — Design & Testing", component: "coursework" as const, marks: 30, date: -2, published: true },
  { title: "Final Examination", component: "final" as const, marks: 100, date: 21, published: false },
];

const ANNOUNCEMENT_SEED = [
  {
    title: "Term Project Milestone 1 deadline extended to next Thursday",
    body: "Following the request from Section A representatives, the Milestone 1 deadline is extended. Prototypes must be pushed to the GitHub Classroom repository by 11:59 PM and the demo will be held during lab hours. Groups failing to submit a working staging link will lose 15 marks.",
    category: "assignment" as const,
    pinned: true,
    days: -1,
  },
  {
    title: "Final Examination routine published",
    body: "The final examination for CSE 3205 Software Development will be held in Room 402. Syllabus: everything except Chapter 9 (Software Maintenance). Bring your student ID card, calculators are allowed, mobile phones are strictly prohibited.",
    category: "exam" as const,
    pinned: true,
    days: -3,
  },
  {
    title: "Midterm marks published — check the result sheet",
    body: "Midterm scripts have been graded and published on the result sheet. If you believe there is a marking error, submit a re-count request at the department office within three working days.",
    category: "general" as const,
    pinned: false,
    days: -8,
  },
  {
    title: "Attendance below 70% will bar you from the final exam",
    body: "As per City University academic regulations, students must maintain at least 70% attendance to be eligible for the final examination. Ten students are currently below the threshold — meet me during consultation hours this week.",
    category: "urgent" as const,
    pinned: false,
    days: -5,
  },
  {
    title: "Guest lecture: Career in Software Engineering",
    body: "An alumni panel from Brain Station 23 and Enosis will speak about the local software industry, interview preparation and freelance opportunities. All students of this section are encouraged to attend the seminar hall session.",
    category: "event" as const,
    pinned: false,
    days: -11,
  },
];

const FEEDBACK_POOL = [
  "Excellent structure and clear acceptance criteria. Diagrams could use better labelling.",
  "Good effort overall. Requirement traceability matrix is missing — add it in the revision.",
  "Well written. A few functional requirements are ambiguous; use measurable language.",
  "Satisfactory submission. Coverage report shows weak testing of edge cases.",
  "Strong work. The architecture diagram clearly explains component boundaries.",
  "Needs improvement. Several sections were copied from the sample without adaptation.",
];

/* ------------------------------------------------------------------ */
/* Seed                                                                */
/* ------------------------------------------------------------------ */

export async function isSeeded(): Promise<boolean> {
  const rows = await db.select({ count: sql<number>`count(*)::int` }).from(students);
  return (rows[0]?.count ?? 0) > 0;
}

export async function wipe() {
  await db.delete(activityLogs);
  await db.delete(announcements);
  await db.delete(examMarks);
  await db.delete(exams);
  await db.delete(submissions);
  await db.delete(assignments);
  await db.delete(attendanceRecords);
  await db.delete(attendanceSessions);
  await db.delete(enrollments);
  await db.delete(courseSettings);
  await db.delete(courses);
  await db.delete(students);
  await db.delete(teachers);
}

export async function seedDatabase(): Promise<{ teacherId: number; courseId: number; studentCount: number }> {
  const random = rng(20260214);
  const nowYear = new Date().getFullYear();
  const nowMonth = new Date().getMonth();
  const academicYear =
    nowMonth >= 9 ? `Spring ${nowYear + 1}` : nowMonth >= 3 ? `Fall ${nowYear}` : `Spring ${nowYear}`;

  const [teacher] = await db
    .insert(teachers)
    .values({
      name: "Md. Mahmudul Hasan",
      email: "mahmud.hasan@cityuniversity.ac.bd",
      passwordHash: hashPassword("city1234"),
      designation: "Lecturer",
      department: "Department of Computer Science & Engineering",
      phone: "+880 1711-204568",
      officeRoom: "Room 305, Academic Building 2",
      initials: "MH",
      bio: "Lecturer in the Department of Computer Science & Engineering at City University, Bangladesh. Teaching Software Development, Object Oriented Programming and Software Project Management since 2019. Industry experience of six years building ERP and fintech products.",
    })
    .returning();

  const [course] = await db
    .insert(courses)
    .values({
      code: "CSE 3205",
      title: "Software Development",
      titleBn: "সফটওয়্যার ডেভেলপমেন্ট",
      section: "A",
      semester: "6th Semester",
      academicYear,
      credits: 3,
      teacherId: teacher.id,
      room: "Room 402 · Computer Lab 2",
      scheduleDays: "Sunday & Tuesday",
      scheduleTime: "10:00 AM – 11:30 AM",
      accent: "#ED1C24",
    })
    .returning();

  await db.insert(courseSettings).values({
    courseId: course.id,
    attendanceWeight: 10,
    courseworkWeight: 20,
    midtermWeight: 30,
    finalWeight: 40,
    minAttendancePercent: 70,
    latePenaltyPercent: 10,
    resultsPublished: true,
    allowLateSubmission: true,
  });

  /* ---------------------------- students --------------------------- */

  const bloodGroups = ["A+", "B+", "O+", "AB+", "B-", "O-"];
  const areas = ["Mirpur, Dhaka", "Uttara, Dhaka", "Dhanmondi, Dhaka", "Savar, Dhaka", "Mohammadpur, Dhaka", "Gazipur"];

  const studentRows = ROSTER.map(([name, gender], index) => {
    const ability = 0.18 + random() * 0.79; // 0.18 – 0.97
    const diligence = 0.32 + random() * 0.68;
    const studentNo = `221030${`${14 + index * 3}`.padStart(2, "0")}`;
    return {
      studentNo,
      fullName: name,
      email: `${name.toLowerCase().replace(/[^a-z]+/g, ".")}@cityuniversity.ac.bd`,
      phone: `+880 1${Math.floor(3 + random() * 6)}${Math.floor(10000000 + random() * 89999999)}`,
      program: index % 5 === 4 ? "B.Sc. in Software Engineering" : "B.Sc. in CSE",
      batch: index % 3 === 0 ? "45th Batch" : index % 3 === 1 ? "46th Batch" : "45th Batch",
      section: "A",
      semester: "6th Semester",
      status: index === 21 ? ("probation" as const) : index === 26 ? ("withdrawn" as const) : ("active" as const),
      cgpa: Math.round((1.9 + ability * 2.05) * 100) / 100,
      gender,
      bloodGroup: bloodGroups[index % bloodGroups.length],
      dateOfBirth: isoDate(daysFromNow(-(6800 + Math.floor(random() * 900)))),
      address: areas[index % areas.length],
      guardianName: `Guardian of ${name.split(" ")[0]}`,
      guardianPhone: `+880 1${Math.floor(3 + random() * 6)}${Math.floor(10000000 + random() * 89999999)}`,
      notes:
        index === 21
          ? "Placed on academic probation — CGPA below 2.00. Requires weekly counselling and monitored attendance."
          : index === 26
            ? "Applied for withdrawal from this section due to internship relocation to Chattogram."
            : diligence > 0.9
              ? "Very consistent. Actively contributes during lab sessions and helps peers with version control."
              : "",
      joinedAt: daysFromNow(-(400 + index * 2)),
      _ability: ability,
      _diligence: diligence,
    };
  });

  const insertedStudents = await db
    .insert(students)
    .values(studentRows.map(({ _ability, _diligence, ...rest }) => rest))
    .returning();

  const abilityById = new Map<number, { ability: number; diligence: number }>();
  insertedStudents.forEach((row, index) => {
    abilityById.set(row.id, { ability: studentRows[index]._ability, diligence: studentRows[index]._diligence });
  });

  await db.insert(enrollments).values(
    insertedStudents.map((row) => ({
      courseId: course.id,
      studentId: row.id,
      section: "A",
      status: row.status === "withdrawn" ? "dropped" : "enrolled",
      enrolledAt: daysFromNow(-95),
    })),
  );

  /* --------------------------- attendance -------------------------- */

  const classDays: number[] = [];
  for (let i = 78; i >= 1; i--) {
    const d = daysFromNow(-i);
    const day = d.getDay();
    if (day === 0 || day === 2) classDays.push(-i);
  }
  classDays.push(2, 4, 7); // upcoming scheduled classes

  const pastDays = classDays.filter((day) => day < 0).slice(-20);
  const futureDays = classDays.filter((day) => day >= 0);
  const sessionOffsets = [...pastDays, ...futureDays];

  const sessionRows = await db
    .insert(attendanceSessions)
    .values(
      sessionOffsets.map((offset, index) => ({
        courseId: course.id,
        date: isoDaysFromNow(offset),
        startTime: offset % 7 === 0 ? "10:00" : "11:40",
        endTime: offset % 7 === 0 ? "11:30" : "13:10",
        topic: TOPICS[index % TOPICS.length],
        type: index % 4 === 3 ? ("lab" as const) : index % 7 === 5 ? ("tutorial" as const) : ("lecture" as const),
        status: offset >= 0 ? ("scheduled" as const) : ("completed" as const),
        room: index % 4 === 3 ? "Computer Lab 2" : "Room 402",
        notes:
          index % 5 === 0
            ? "Group discussion followed by a short in-class quiz on the previous chapter."
            : undefined,
        takenBy: teacher.id,
        createdAt: daysFromNow(offset, 9, 30),
      })),
    )
    .returning();

  const completedSessions = sessionRows.filter((s) => s.status === "completed");
  const recordValues: Array<{
    sessionId: number;
    studentId: number;
    status: "present" | "late" | "absent" | "excused";
    remark?: string;
    markedAt: Date;
  }> = [];

  for (const session of completedSessions) {
    for (const student of insertedStudents) {
      const profile = abilityById.get(student.id) ?? { ability: 0.6, diligence: 0.7 };
      if (student.status === "withdrawn" && random() > 0.15) continue;
      const roll = random();
      const presentBias = 0.42 + profile.diligence * 0.5;
      let status: "present" | "late" | "absent" | "excused" = "present";
      if (roll > presentBias + 0.08) status = "absent";
      else if (roll > presentBias) status = "late";
      else if (roll > presentBias - 0.03) status = "excused";

      recordValues.push({
        sessionId: session.id,
        studentId: student.id,
        status,
        remark: status === "absent" && random() > 0.6 ? "No prior notice" : undefined,
        markedAt: new Date(`${session.date}T10:20:00`),
      });
    }
  }
  await db.insert(attendanceRecords).values(recordValues);

  /* --------------------------- assignments -------------------------- */

  const assignmentRows = await db
    .insert(assignments)
    .values(
      ASSIGNMENT_SEED.map((item) => ({
        courseId: course.id,
        title: item.title,
        description: item.description,
        type: item.type,
        totalMarks: item.marks,
        dueDate: daysFromNow(item.due, 23, 59),
        published: true,
        resources: item.resources,
        createdAt: daysFromNow(item.due - 9, 10, 0),
      })),
    )
    .returning();

  const submissionValues: Array<{
    assignmentId: number;
    studentId: number;
    status: "submitted" | "late" | "graded" | "not_submitted";
    submittedAt: Date | null;
    fileName: string | null;
    studentNote: string | null;
    obtainedMarks: number | null;
    feedback: string | null;
    gradedAt: Date | null;
    gradedBy: number | null;
  }> = [];

  for (const [index, assignment] of assignmentRows.entries()) {
    const meta = ASSIGNMENT_SEED[index];
    const graded = meta.due < -4;
    for (const student of insertedStudents) {
      const profile = abilityById.get(student.id) ?? { ability: 0.6, diligence: 0.7 };
      if (student.status === "withdrawn") continue;

      const roll = random();
      const submitted = meta.due > 0 ? roll > 0.55 : roll < 0.55 + profile.diligence * 0.45;
      if (!submitted) {
        submissionValues.push({
          assignmentId: assignment.id,
          studentId: student.id,
          status: "not_submitted",
          submittedAt: null,
          fileName: null,
          studentNote: null,
          obtainedMarks: null,
          feedback: null,
          gradedAt: null,
          gradedBy: null,
        });
        continue;
      }

      const late = meta.due < -4 && roll > 0.78;
      const scoreBase = 0.3 + profile.ability * 0.66 + (late ? -0.06 : 0);
      const marks = Math.max(
        Math.round(assignment.totalMarks * 0.3),
        Math.min(assignment.totalMarks, Math.round(assignment.totalMarks * scoreBase)),
      );
      const isGraded = graded || (meta.due < 0 && random() > 0.35);

      submissionValues.push({
        assignmentId: assignment.id,
        studentId: student.id,
        status: isGraded ? "graded" : late ? "late" : "submitted",
        submittedAt: daysFromNow(meta.due, late ? 26 : 21, Math.floor(random() * 59)),
        fileName: `${student.studentNo}_${meta.type === "project" ? "project" : "submission"}.zip`,
        studentNote: late ? "Submitted after the deadline — requesting consideration." : null,
        obtainedMarks: isGraded ? marks : null,
        feedback: isGraded ? FEEDBACK_POOL[Math.floor(random() * FEEDBACK_POOL.length)] : null,
        gradedAt: isGraded ? daysFromNow(meta.due + 3, 18, 0) : null,
        gradedBy: isGraded ? teacher.id : null,
      });
    }
  }
  await db.insert(submissions).values(submissionValues);

  /* ------------------------------ exams ----------------------------- */

  const examRows = await db
    .insert(exams)
    .values(
      EXAM_SEED.map((item) => ({
        courseId: course.id,
        title: item.title,
        component: item.component,
        totalMarks: item.marks,
        examDate: isoDaysFromNow(item.date),
        room: item.component === "final" ? "Room 402" : "Room 402",
        published: item.published,
        createdAt: daysFromNow(item.date - 10, 11, 0),
      })),
    )
    .returning();

  const markValues: Array<{ examId: number; studentId: number; marks: number; remark: string | null }> = [];
  for (const [index, exam] of examRows.entries()) {
    const meta = EXAM_SEED[index];
    if (meta.date > 0) continue; // upcoming exam has no marks yet
    for (const student of insertedStudents) {
      const profile = abilityById.get(student.id) ?? { ability: 0.6, diligence: 0.7 };
      if (student.status === "withdrawn") continue;
      const attendanceRatio =
        recordValues.filter((r) => r.studentId === student.id).length / Math.max(1, completedSessions.length);
      const score = (0.22 + profile.ability * 0.74) * (0.82 + attendanceRatio * 0.24) + (random() - 0.5) * 0.1;
      const marks = Math.max(0, Math.min(exam.totalMarks, Math.round(exam.totalMarks * score)));
      markValues.push({
        examId: exam.id,
        studentId: student.id,
        marks,
        remark: marks / exam.totalMarks < 0.4 ? "Weak preparation — advised to attend consultation hour" : null,
      });
    }
  }
  await db.insert(examMarks).values(markValues);

  /* -------------------------- announcements ------------------------- */

  await db.insert(announcements).values(
    ANNOUNCEMENT_SEED.map((item) => ({
      courseId: course.id,
      title: item.title,
      body: item.body,
      category: item.category,
      pinned: item.pinned,
      audience: "all",
      authorId: teacher.id,
      publishedAt: daysFromNow(item.days, 9, 15),
    })),
  );

  /* -------------------------- activity logs ------------------------- */

  await db.insert(activityLogs).values([
    { courseId: course.id, teacherId: teacher.id, action: "grades.published", entityType: "exam", summary: "Published Midterm Examination marks for 27 students" },
    { courseId: course.id, teacherId: teacher.id, action: "attendance.saved", entityType: "session", summary: "Attendance recorded for Class Test 2 — Design & Testing" },
    { courseId: course.id, teacherId: teacher.id, action: "assignment.created", entityType: "assignment", summary: "Created Term Project Milestone 1 — Prototype & Demo" },
    { courseId: course.id, teacherId: teacher.id, action: "announcement.posted", entityType: "announcement", summary: "Posted: Term Project Milestone 1 deadline extended" },
    { courseId: course.id, teacherId: teacher.id, action: "submission.graded", entityType: "submission", summary: "Graded 22 submissions for Unit Test Suite lab task" },
    { courseId: course.id, teacherId: teacher.id, action: "student.flagged", entityType: "student", summary: "Flagged 10 students below the 70% attendance requirement" },
    { courseId: course.id, teacherId: teacher.id, action: "course.updated", entityType: "course", summary: "Updated assessment weight for coursework to 20%" },
    { courseId: course.id, teacherId: teacher.id, action: "student.added", entityType: "student", summary: "Enrolled Tasnim Binte Karim (22103097) in Section A" },
  ]);

  return { teacherId: teacher.id, courseId: course.id, studentCount: insertedStudents.length };
}

export async function ensureSeeded(): Promise<{ seeded: boolean }> {
  if (await isSeeded()) return { seeded: false };
  await seedDatabase();
  return { seeded: true };
}

export async function reseed(): Promise<{ teacherId: number; courseId: number; studentCount: number }> {
  await wipe();
  return seedDatabase();
}
