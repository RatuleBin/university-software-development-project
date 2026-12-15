import type { ReactNode } from "react";
import { redirect } from "next/navigation";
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
import { getServerSession } from "@/lib/auth";
import { AppShell } from "@/components/AppShell";
import { todayISO } from "@/lib/format";

export const dynamic = "force-dynamic";

export default async function PortalLayout({ children }: { children: ReactNode }) {
  const teacher = await getServerSession();
  if (!teacher) redirect("/login");

  const course = await db.query.courses.findFirst({ where: eq(courses.teacherId, teacher.id) });
  if (!course) redirect("/login");

  const [settings, rosterRows, pending, nextAssignment, nextSession, nextExam] = await Promise.all([
    db.query.courseSettings.findFirst({ where: eq(courseSettings.courseId, course.id) }),
    db
      .select({ student: students })
      .from(enrollments)
      .innerJoin(students, eq(students.id, enrollments.studentId))
      .where(eq(enrollments.courseId, course.id)),
    db.select({ id: submissions.id }).from(submissions).where(isNull(submissions.obtainedMarks)),
    db
      .select()
      .from(assignments)
      .where(and(eq(assignments.courseId, course.id), gt(assignments.dueDate, new Date())))
      .orderBy(asc(assignments.dueDate))
      .limit(1),
    db
      .select()
      .from(attendanceSessions)
      .where(and(eq(attendanceSessions.courseId, course.id), gt(attendanceSessions.date, todayISO())))
      .orderBy(asc(attendanceSessions.date))
      .limit(1),
    db
      .select()
      .from(exams)
      .where(and(eq(exams.courseId, course.id), gt(exams.examDate, todayISO())))
      .orderBy(asc(exams.examDate))
      .limit(1),
  ]);

  const roster = rosterRows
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

  return (
    <AppShell
      teacher={teacher}
      course={course}
      settings={settings ?? null}
      roster={roster}
      alerts={{
        pendingGrading: pending.length,
        nextAssignment: nextAssignment[0] ?? null,
        nextSession: nextSession[0] ?? null,
        nextExam: nextExam[0] ?? null,
        totalStudents: roster.length,
      }}
    >
      {children}
    </AppShell>
  );
}
