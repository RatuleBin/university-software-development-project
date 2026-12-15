import {
  boolean,
  date,
  integer,
  pgEnum,
  pgTable,
  real,
  serial,
  text,
  time,
  timestamp,
  uniqueIndex,
  varchar,
} from "drizzle-orm/pg-core";

/* ------------------------------------------------------------------ */
/* Enums                                                               */
/* ------------------------------------------------------------------ */

export const studentStatusEnum = pgEnum("student_status", [
  "active",
  "probation",
  "withdrawn",
  "completed",
]);

export const attendanceStatusEnum = pgEnum("attendance_status", [
  "present",
  "late",
  "absent",
  "excused",
]);

export const sessionTypeEnum = pgEnum("session_type", [
  "lecture",
  "lab",
  "tutorial",
  "quiz",
  "presentation",
]);

export const sessionStatusEnum = pgEnum("session_status", [
  "scheduled",
  "completed",
  "cancelled",
]);

export const assignmentTypeEnum = pgEnum("assignment_type", [
  "assignment",
  "project",
  "lab_task",
  "presentation",
]);

export const submissionStatusEnum = pgEnum("submission_status", [
  "not_submitted",
  "submitted",
  "late",
  "graded",
  "returned",
]);

export const examComponentEnum = pgEnum("exam_component", [
  "coursework",
  "midterm",
  "final",
]);

export const announcementCategoryEnum = pgEnum("announcement_category", [
  "general",
  "assignment",
  "exam",
  "urgent",
  "event",
]);

/* ------------------------------------------------------------------ */
/* People                                                              */
/* ------------------------------------------------------------------ */

export const teachers = pgTable("teachers", {
  id: serial("id").primaryKey(),
  name: varchar("name", { length: 160 }).notNull(),
  email: varchar("email", { length: 200 }).notNull().unique(),
  passwordHash: varchar("password_hash", { length: 240 }).notNull(),
  designation: varchar("designation", { length: 120 }).notNull(),
  department: varchar("department", { length: 160 }).notNull(),
  phone: varchar("phone", { length: 40 }),
  officeRoom: varchar("office_room", { length: 60 }),
  initials: varchar("initials", { length: 6 }),
  bio: text("bio"),
  createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
});

export const students = pgTable(
  "students",
  {
    id: serial("id").primaryKey(),
    studentNo: varchar("student_no", { length: 30 }).notNull().unique(),
    fullName: varchar("full_name", { length: 160 }).notNull(),
    email: varchar("email", { length: 200 }),
    phone: varchar("phone", { length: 40 }),
    program: varchar("program", { length: 120 }).default("B.Sc. in CSE"),
    batch: varchar("batch", { length: 40 }),
    section: varchar("section", { length: 20 }).default("A"),
    semester: varchar("semester", { length: 40 }),
    status: studentStatusEnum("status").default("active").notNull(),
    cgpa: real("cgpa").default(0),
    gender: varchar("gender", { length: 20 }),
    bloodGroup: varchar("blood_group", { length: 6 }),
    dateOfBirth: date("date_of_birth", { mode: "string" }),
    address: text("address"),
    guardianName: varchar("guardian_name", { length: 160 }),
    guardianPhone: varchar("guardian_phone", { length: 40 }),
    notes: text("notes"),
    joinedAt: timestamp("joined_at", { mode: "date" }).defaultNow().notNull(),
    createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
    updatedAt: timestamp("updated_at", { mode: "date" }).defaultNow().notNull(),
  },
  (t) => [uniqueIndex("students_no_idx").on(t.studentNo)],
);

export const courses = pgTable("courses", {
  id: serial("id").primaryKey(),
  code: varchar("code", { length: 40 }).notNull(),
  title: varchar("title", { length: 200 }).notNull(),
  titleBn: varchar("title_bn", { length: 200 }),
  section: varchar("section", { length: 20 }).default("A"),
  semester: varchar("semester", { length: 60 }).notNull(),
  academicYear: varchar("academic_year", { length: 40 }),
  credits: real("credits").default(3),
  teacherId: integer("teacher_id").references(() => teachers.id),
  room: varchar("room", { length: 60 }),
  scheduleDays: varchar("schedule_days", { length: 80 }),
  scheduleTime: varchar("schedule_time", { length: 80 }),
  accent: varchar("accent", { length: 40 }).default("#ED1C24"),
  createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
});

export const courseSettings = pgTable("course_settings", {
  id: serial("id").primaryKey(),
  courseId: integer("course_id")
    .references(() => courses.id)
    .notNull()
    .unique(),
  attendanceWeight: real("attendance_weight").default(10).notNull(),
  courseworkWeight: real("coursework_weight").default(20).notNull(),
  midtermWeight: real("midterm_weight").default(30).notNull(),
  finalWeight: real("final_weight").default(40).notNull(),
  minAttendancePercent: real("min_attendance_percent").default(70).notNull(),
  latePenaltyPercent: real("late_penalty_percent").default(10).notNull(),
  resultsPublished: boolean("results_published").default(false).notNull(),
  allowLateSubmission: boolean("allow_late_submission").default(true).notNull(),
});

export const enrollments = pgTable(
  "enrollments",
  {
    id: serial("id").primaryKey(),
    courseId: integer("course_id")
      .references(() => courses.id)
      .notNull(),
    studentId: integer("student_id")
      .references(() => students.id, { onDelete: "cascade" })
      .notNull(),
    section: varchar("section", { length: 20 }).default("A"),
    status: varchar("status", { length: 30 }).default("enrolled").notNull(),
    enrolledAt: timestamp("enrolled_at", { mode: "date" }).defaultNow().notNull(),
  },
  (t) => [uniqueIndex("enrollments_course_student").on(t.courseId, t.studentId)],
);

/* ------------------------------------------------------------------ */
/* Attendance                                                          */
/* ------------------------------------------------------------------ */

export const attendanceSessions = pgTable("attendance_sessions", {
  id: serial("id").primaryKey(),
  courseId: integer("course_id")
    .references(() => courses.id)
    .notNull(),
  date: date("date", { mode: "string" }).notNull(),
  startTime: time("start_time").default("10:00"),
  endTime: time("end_time").default("11:30"),
  topic: varchar("topic", { length: 240 }).notNull(),
  type: sessionTypeEnum("type").default("lecture").notNull(),
  status: sessionStatusEnum("status").default("scheduled").notNull(),
  room: varchar("room", { length: 60 }),
  notes: text("notes"),
  takenBy: integer("taken_by").references(() => teachers.id),
  createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
});

export const attendanceRecords = pgTable(
  "attendance_records",
  {
    id: serial("id").primaryKey(),
    sessionId: integer("session_id")
      .references(() => attendanceSessions.id, { onDelete: "cascade" })
      .notNull(),
    studentId: integer("student_id")
      .references(() => students.id, { onDelete: "cascade" })
      .notNull(),
    status: attendanceStatusEnum("status").default("present").notNull(),
    remark: varchar("remark", { length: 240 }),
    markedAt: timestamp("marked_at", { mode: "date" }).defaultNow().notNull(),
  },
  (t) => [uniqueIndex("attendance_session_student").on(t.sessionId, t.studentId)],
);

/* ------------------------------------------------------------------ */
/* Assessment                                                          */
/* ------------------------------------------------------------------ */

export const assignments = pgTable("assignments", {
  id: serial("id").primaryKey(),
  courseId: integer("course_id")
    .references(() => courses.id)
    .notNull(),
  title: varchar("title", { length: 240 }).notNull(),
  description: text("description"),
  type: assignmentTypeEnum("type").default("assignment").notNull(),
  totalMarks: integer("total_marks").default(100).notNull(),
  dueDate: timestamp("due_date", { mode: "date" }).notNull(),
  published: boolean("published").default(true).notNull(),
  resources: text("resources"),
  createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
});

export const submissions = pgTable(
  "submissions",
  {
    id: serial("id").primaryKey(),
    assignmentId: integer("assignment_id")
      .references(() => assignments.id, { onDelete: "cascade" })
      .notNull(),
    studentId: integer("student_id")
      .references(() => students.id, { onDelete: "cascade" })
      .notNull(),
    status: submissionStatusEnum("status").default("not_submitted").notNull(),
    submittedAt: timestamp("submitted_at", { mode: "date" }),
    fileName: varchar("file_name", { length: 240 }),
    studentNote: text("student_note"),
    obtainedMarks: real("obtained_marks"),
    feedback: text("feedback"),
    gradedAt: timestamp("graded_at", { mode: "date" }),
    gradedBy: integer("graded_by").references(() => teachers.id),
  },
  (t) => [uniqueIndex("submissions_assignment_student").on(t.assignmentId, t.studentId)],
);

export const exams = pgTable("exams", {
  id: serial("id").primaryKey(),
  courseId: integer("course_id")
    .references(() => courses.id)
    .notNull(),
  title: varchar("title", { length: 200 }).notNull(),
  component: examComponentEnum("component").default("midterm").notNull(),
  totalMarks: integer("total_marks").default(100).notNull(),
  examDate: date("exam_date", { mode: "string" }).notNull(),
  room: varchar("room", { length: 60 }),
  published: boolean("published").default(false).notNull(),
  createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
});

export const examMarks = pgTable(
  "exam_marks",
  {
    id: serial("id").primaryKey(),
    examId: integer("exam_id")
      .references(() => exams.id, { onDelete: "cascade" })
      .notNull(),
    studentId: integer("student_id")
      .references(() => students.id, { onDelete: "cascade" })
      .notNull(),
    marks: real("marks"),
    remark: varchar("remark", { length: 240 }),
    updatedAt: timestamp("updated_at", { mode: "date" }).defaultNow().notNull(),
  },
  (t) => [uniqueIndex("exam_marks_exam_student").on(t.examId, t.studentId)],
);

/* ------------------------------------------------------------------ */
/* Communication & audit                                               */
/* ------------------------------------------------------------------ */

export const announcements = pgTable("announcements", {
  id: serial("id").primaryKey(),
  courseId: integer("course_id")
    .references(() => courses.id)
    .notNull(),
  title: varchar("title", { length: 240 }).notNull(),
  body: text("body").notNull(),
  category: announcementCategoryEnum("category").default("general").notNull(),
  pinned: boolean("pinned").default(false).notNull(),
  audience: varchar("audience", { length: 40 }).default("all"),
  authorId: integer("author_id").references(() => teachers.id),
  publishedAt: timestamp("published_at", { mode: "date" }).defaultNow().notNull(),
});

export const activityLogs = pgTable("activity_logs", {
  id: serial("id").primaryKey(),
  courseId: integer("course_id").references(() => courses.id),
  teacherId: integer("teacher_id").references(() => teachers.id),
  action: varchar("action", { length: 60 }).notNull(),
  entityType: varchar("entity_type", { length: 60 }),
  entityId: integer("entity_id"),
  summary: varchar("summary", { length: 400 }),
  createdAt: timestamp("created_at", { mode: "date" }).defaultNow().notNull(),
});

/* ------------------------------------------------------------------ */
/* Types                                                               */
/* ------------------------------------------------------------------ */

export type Teacher = typeof teachers.$inferSelect;
export type Student = typeof students.$inferSelect;
export type Course = typeof courses.$inferSelect;
export type CourseSetting = typeof courseSettings.$inferSelect;
export type Enrollment = typeof enrollments.$inferSelect;
export type AttendanceSession = typeof attendanceSessions.$inferSelect;
export type AttendanceRecord = typeof attendanceRecords.$inferSelect;
export type Assignment = typeof assignments.$inferSelect;
export type Submission = typeof submissions.$inferSelect;
export type Exam = typeof exams.$inferSelect;
export type ExamMark = typeof examMarks.$inferSelect;
export type Announcement = typeof announcements.$inferSelect;
export type ActivityLog = typeof activityLogs.$inferSelect;
