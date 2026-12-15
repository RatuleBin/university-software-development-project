import { and, asc, eq, gt, isNull } from "drizzle-orm";
import { db } from "@/db";
import {
  assignments,
  attendanceSessions,
  courses,
  courseSettings,
  enrollments,
  exams,
  students,
  submissions,
} from "@/db/schema";
import { jsonError, jsonOk, requireTeacher } from "@/lib/api";
import { todayISO } from "@/lib/format";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const courseId = auth.courseId;

  const course = await db.query.courses.findFirst({ where: eq(courses.id, courseId) });
  if (!course) return jsonError("Course not found", 404);

  const [settings, roster, pending, nextAssignment, nextSession, nextExam, studentCount] = await Promise.all([
    db.query.courseSettings.findFirst({ where: eq(courseSettings.courseId, courseId) }),
    db
      .select({ student: students, enrollment: enrollments })
      .from(enrollments)
      .innerJoin(students, eq(students.id, enrollments.studentId))
      .where(eq(enrollments.courseId, courseId)),
    db.select({ id: submissions.id }).from(submissions).where(isNull(submissions.obtainedMarks)),
    db
      .select()
      .from(assignments)
      .where(and(eq(assignments.courseId, courseId), gt(assignments.dueDate, new Date())))
      .orderBy(asc(assignments.dueDate))
      .limit(1),
    db
      .select()
      .from(attendanceSessions)
      .where(and(eq(attendanceSessions.courseId, courseId), gt(attendanceSessions.date, todayISO())))
      .orderBy(asc(attendanceSessions.date))
      .limit(1),
    db
      .select()
      .from(exams)
      .where(and(eq(exams.courseId, courseId), gt(exams.examDate, todayISO())))
      .orderBy(asc(exams.examDate))
      .limit(1),
    db.select({ id: students.id }).from(students),
  ]);

  const sorted = roster
    .map((row) => ({
      id: row.student.id,
      studentNo: row.student.studentNo,
      fullName: row.student.fullName,
      email: row.student.email,
      section: row.student.section,
      status: row.student.status,
      program: row.student.program,
    }))
    .sort((a, b) => a.studentNo.localeCompare(b.studentNo));

  return jsonOk({
    teacher: auth.teacher,
    course,
    settings,
    roster: sorted,
    alerts: {
      pendingGrading: pending.length,
      nextAssignment: nextAssignment[0] ?? null,
      nextSession: nextSession[0] ?? null,
      nextExam: nextExam[0] ?? null,
      totalStudents: studentCount.length,
    },
  });
}
