import { and, eq, inArray } from "drizzle-orm";
import { db } from "@/db";
import {
  assignments,
  attendanceRecords,
  attendanceSessions,
  enrollments,
  examMarks,
  exams,
  students,
  submissions,
  type Assignment,
  type Exam,
  type Student,
  type Submission,
} from "@/db/schema";
import {
  ATTENDANCE_VALUE,
  average,
  computeFinal,
  standingFor,
  type ComponentScore,
  type Standing,
} from "@/lib/grades";
import { getSettings } from "@/lib/api";

export type ResultRow = {
  studentId: number;
  studentNo: string;
  fullName: string;
  email: string | null;
  section: string | null;
  program: string | null;
  status: string;
  cgpa: number;
  totalSessions: number;
  present: number;
  late: number;
  absent: number;
  excused: number;
  attendancePercent: number | null;
  courseworkPercent: number | null;
  midtermPercent: number | null;
  finalPercent: number | null;
  totalPercent: number | null;
  grade: string;
  point: number;
  standing: Standing;
  components: ComponentScore[];
  submittedCount: number;
  gradedCount: number;
  assignmentCount: number;
  pendingGrading: number;
};

export type Gradebook = {
  rows: ResultRow[];
  settings: Awaited<ReturnType<typeof getSettings>>;
  assignments: Assignment[];
  exams: Exam[];
  submissions: Submission[];
  roster: Student[];
};

export async function buildGradebook(courseId: number): Promise<Gradebook> {
  const settings = await getSettings(courseId);

  const enrolled = await db
    .select({ student: students, enrollment: enrollments })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(eq(enrollments.courseId, courseId));

  const roster = enrolled
    .map((row) => row.student)
    .sort((a, b) => a.studentNo.localeCompare(b.studentNo));

  const rosterIds = roster.map((s) => s.id);

  const [sessions, records, assignmentRows, submissionRows, examRows, markRows] = await Promise.all([
    db
      .select()
      .from(attendanceSessions)
      .where(and(eq(attendanceSessions.courseId, courseId), eq(attendanceSessions.status, "completed"))),
    rosterIds.length
      ? db.select().from(attendanceRecords).where(inArray(attendanceRecords.studentId, rosterIds))
      : Promise.resolve([] as typeof attendanceRecords.$inferSelect[]),
    db.select().from(assignments).where(eq(assignments.courseId, courseId)),
    rosterIds.length
      ? db.select().from(submissions).where(inArray(submissions.studentId, rosterIds))
      : Promise.resolve([] as typeof submissions.$inferSelect[]),
    db.select().from(exams).where(eq(exams.courseId, courseId)),
    rosterIds.length
      ? db.select().from(examMarks).where(inArray(examMarks.studentId, rosterIds))
      : Promise.resolve([] as typeof examMarks.$inferSelect[]),
  ]);

  const now = Date.now();
  const recordsByStudent = new Map<number, number[]>();
  for (const record of records) {
    if (!sessions.some((s) => s.id === record.sessionId)) continue;
    const list = recordsByStudent.get(record.studentId) ?? [];
    list.push(ATTENDANCE_VALUE[record.status] ?? 0);
    recordsByStudent.set(record.studentId, list);
  }

  const rows: ResultRow[] = roster.map((student) => {
    /* attendance */
    const attended = recordsByStudent.get(student.id) ?? [];
    const attendancePercent =
      sessions.length > 0 ? Math.round((attended.reduce((a, b) => a + b, 0) / sessions.length) * 1000) / 10 : null;

    const countOf = (status: string) =>
      records.filter((r) => r.studentId === student.id && r.status === status).length;

    /* coursework: assignments + coursework exams */
    const courseworkPercents: number[] = [];
    let submittedCount = 0;
    let gradedCount = 0;
    let pendingGrading = 0;

    for (const assignment of assignmentRows) {
      const submission = submissionRows.find(
        (s) => s.studentId === student.id && s.assignmentId === assignment.id,
      );
      const pastDue = assignment.dueDate.getTime() < now;

      if (submission?.obtainedMarks !== null && submission?.obtainedMarks !== undefined) {
        gradedCount += 1;
        submittedCount += 1;
        courseworkPercents.push((submission.obtainedMarks / assignment.totalMarks) * 100);
      } else if (submission && submission.status !== "not_submitted") {
        submittedCount += 1;
        pendingGrading += 1;
        if (!pastDue) continue;
      } else if (!pastDue) {
        continue; // not due yet — excluded from the average
      }
      if (pastDue && (submission?.obtainedMarks === null || submission?.obtainedMarks === undefined)) {
        courseworkPercents.push(0);
      }
    }

    for (const exam of examRows) {
      if (exam.component !== "coursework") continue;
      const mark = markRows.find((m) => m.studentId === student.id && m.examId === exam.id);
      if (mark?.marks !== null && mark?.marks !== undefined) {
        courseworkPercents.push((mark.marks / exam.totalMarks) * 100);
      } else if (new Date(`${exam.examDate}T23:59:00`).getTime() < now) {
        courseworkPercents.push(0);
      }
    }

    const componentAverage = (component: "midterm" | "final") => {
      const values: number[] = [];
      for (const exam of examRows) {
        if (exam.component !== component) continue;
        const mark = markRows.find((m) => m.studentId === student.id && m.examId === exam.id);
        if (mark?.marks !== null && mark?.marks !== undefined) values.push((mark.marks / exam.totalMarks) * 100);
        else if (new Date(`${exam.examDate}T23:59:00`).getTime() < now) values.push(0);
      }
      return average(values);
    };

    const courseworkPercent = average(courseworkPercents);
    const midtermPercent = componentAverage("midterm");
    const finalPercent = componentAverage("final");

    const components: ComponentScore[] = [
      { key: "attendanceWeight", label: "Attendance", raw: attendancePercent, weight: settings.attendanceWeight, earned: null },
      { key: "courseworkWeight", label: "Coursework", raw: courseworkPercent, weight: settings.courseworkWeight, earned: null },
      { key: "midtermWeight", label: "Midterm", raw: midtermPercent, weight: settings.midtermWeight, earned: null },
      { key: "finalWeight", label: "Final", raw: finalPercent, weight: settings.finalWeight, earned: null },
    ];

    const { total, components: weighted } = computeFinal(components);
    const standing = standingFor(total, attendancePercent);

    const pointValue =
      total === null
        ? 0
        : [
            [80, 4], [74, 3.75], [70, 3.5], [65, 3.25], [60, 3], [55, 2.75], [50, 2.5], [45, 2.25], [40, 2], [0, 0],
          ].find(([min]) => total >= min)?.[1] ?? 0;

    const gradeValue =
      total === null
        ? "—"
        : (["A+", "A", "A-", "B+", "B", "B-", "C+", "C", "D", "F"] as const)[
            [80, 74, 70, 65, 60, 55, 50, 45, 40, 0].findIndex((min) => total >= min)
          ];

    return {
      studentId: student.id,
      studentNo: student.studentNo,
      fullName: student.fullName,
      email: student.email,
      section: student.section,
      program: student.program,
      status: student.status,
      cgpa: student.cgpa ?? 0,
      totalSessions: sessions.length,
      present: countOf("present"),
      late: countOf("late"),
      absent: countOf("absent"),
      excused: countOf("excused"),
      attendancePercent,
      courseworkPercent,
      midtermPercent,
      finalPercent,
      totalPercent: total,
      grade: gradeValue,
      point: pointValue,
      standing,
      components: weighted,
      submittedCount,
      gradedCount,
      assignmentCount: assignmentRows.length,
      pendingGrading,
    };
  });

  return { rows, settings, assignments: assignmentRows, exams: examRows, submissions: submissionRows, roster };
}

export function gradeDistribution(rows: ResultRow[]) {
  const order = ["A+", "A", "A-", "B+", "B", "B-", "C+", "C", "D", "F"];
  const counts = new Map(order.map((g) => [g, 0]));
  for (const row of rows) {
    if (row.grade === "—") continue;
    counts.set(row.grade, (counts.get(row.grade) ?? 0) + 1);
  }
  return order.map((grade) => ({ grade, count: counts.get(grade) ?? 0 }));
}


