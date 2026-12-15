import { asc, eq } from "drizzle-orm";
import { db } from "@/db";
import {
  assignments,
  attendanceRecords,
  attendanceSessions,
  examMarks,
  exams,
  students,
  submissions,
} from "@/db/schema";
import { jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";
import { buildGradebook } from "@/lib/gradebook";

export const dynamic = "force-dynamic";

type Params = { params: Promise<{ id: string }> };

export async function GET(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  if (!Number.isFinite(id)) return jsonError("Invalid student id", 400);

  const student = await db.query.students.findFirst({ where: eq(students.id, id) });
  if (!student) return jsonError("Student not found", 404);

  const gradebook = await buildGradebook(auth.courseId);
  const result = gradebook.rows.find((row) => row.studentId === id) ?? null;

  const [sessions, records, assignmentRows, submissionRows, examRows, markRows] = await Promise.all([
    db
      .select()
      .from(attendanceSessions)
      .where(eq(attendanceSessions.courseId, auth.courseId))
      .orderBy(asc(attendanceSessions.date)),
    db.select().from(attendanceRecords).where(eq(attendanceRecords.studentId, id)),
    db.select().from(assignments).where(eq(assignments.courseId, auth.courseId)).orderBy(asc(assignments.dueDate)),
    db.select().from(submissions).where(eq(submissions.studentId, id)),
    db.select().from(exams).where(eq(exams.courseId, auth.courseId)).orderBy(asc(exams.examDate)),
    db.select().from(examMarks).where(eq(examMarks.studentId, id)),
  ]);

  return jsonOk({
    student,
    result,
    sessions: sessions.map((session) => ({
      ...session,
      record: records.find((r) => r.sessionId === session.id) ?? null,
    })),
    assignments: assignmentRows.map((assignment) => ({
      ...assignment,
      submission: submissionRows.find((s) => s.assignmentId === assignment.id) ?? null,
    })),
    exams: examRows.map((exam) => ({
      ...exam,
      mark: markRows.find((m) => m.examId === exam.id) ?? null,
    })),
  });
}

export async function PATCH(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  const body = await parseBody<Record<string, unknown>>(request);

  const allowed = [
    "studentNo",
    "fullName",
    "email",
    "phone",
    "program",
    "batch",
    "section",
    "semester",
    "status",
    "cgpa",
    "gender",
    "bloodGroup",
    "address",
    "guardianName",
    "guardianPhone",
    "notes",
  ] as const;

  const patch: Record<string, unknown> = {};
  for (const key of allowed) {
    if (!(key in body)) continue;
    const value = body[key];
    patch[key] = key === "cgpa" ? Number(value) || 0 : typeof value === "string" ? value.trim() || null : value;
  }
  patch.updatedAt = new Date();

  if (Object.keys(patch).length === 1) return jsonError("No fields to update", 400);

  const [updated] = await db.update(students).set(patch).where(eq(students.id, id)).returning();
  if (!updated) return jsonError("Student not found", 404);

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "student.updated",
    entityType: "student",
    entityId: id,
    summary: `Updated profile of ${updated.fullName} (${updated.studentNo})`,
  });

  return jsonOk(updated);
}

export async function DELETE(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const student = await db.query.students.findFirst({ where: eq(students.id, id) });
  if (!student) return jsonError("Student not found", 404);

  await db.delete(students).where(eq(students.id, id));

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "student.removed",
    entityType: "student",
    entityId: id,
    summary: `Removed ${student.fullName} (${student.studentNo}) from the section`,
  });

  return jsonOk({ deleted: true });
}
