import { and, asc, eq } from "drizzle-orm";
import { db } from "@/db";
import { assignments, enrollments, students, submissions } from "@/db/schema";
import { jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

type Params = { params: Promise<{ id: string }> };

async function load(courseId: number, id: number) {
  return db.query.assignments.findFirst({
    where: and(eq(assignments.id, id), eq(assignments.courseId, courseId)),
  });
}

export async function GET(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const assignment = await load(auth.courseId, id);
  if (!assignment) return jsonError("Assignment not found", 404);

  const roster = await db
    .select({ student: students })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(eq(enrollments.courseId, auth.courseId))
    .orderBy(asc(students.studentNo));

  const subs = await db.select().from(submissions).where(eq(submissions.assignmentId, id));

  const sheet = roster.map((row) => ({
    student: row.student,
    submission: subs.find((s) => s.studentId === row.student.id) ?? null,
  }));

  const graded = sheet.filter((s) => s.submission?.obtainedMarks !== null && s.submission?.obtainedMarks !== undefined);
  const marks = graded.map((s) => (s.submission?.obtainedMarks ?? 0) / assignment.totalMarks * 100);

  return jsonOk({
    assignment,
    sheet,
    stats: {
      enrolled: sheet.length,
      submitted: sheet.filter((s) => s.submission && s.submission.status !== "not_submitted").length,
      graded: graded.length,
      average: marks.length ? Math.round((marks.reduce((a, b) => a + b, 0) / marks.length) * 10) / 10 : null,
      highest: marks.length ? Math.round(Math.max(...marks) * 10) / 10 : null,
      lowest: marks.length ? Math.round(Math.min(...marks) * 10) / 10 : null,
    },
  });
}

export async function PATCH(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  if (!(await load(auth.courseId, id))) return jsonError("Assignment not found", 404);

  const body = await parseBody<Record<string, unknown>>(request);
  const patch: Record<string, unknown> = {};
  for (const key of ["title", "description", "type", "totalMarks", "published", "resources"] as const) {
    if (key in body) patch[key] = key === "totalMarks" ? Math.max(1, Math.round(Number(body[key]))) : body[key];
  }
  if ("dueDate" in body && body.dueDate) patch.dueDate = new Date(String(body.dueDate));
  if (Object.keys(patch).length === 0) return jsonError("No fields to update", 400);

  const [updated] = await db.update(assignments).set(patch).where(eq(assignments.id, id)).returning();

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "assignment.updated",
    entityType: "assignment",
    entityId: id,
    summary: `Updated assignment "${updated.title}"`,
  });

  return jsonOk(updated);
}

export async function DELETE(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  const assignment = await load(auth.courseId, id);
  if (!assignment) return jsonError("Assignment not found", 404);

  await db.delete(submissions).where(eq(submissions.assignmentId, id));
  await db.delete(assignments).where(eq(assignments.id, id));

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "assignment.removed",
    entityType: "assignment",
    entityId: id,
    summary: `Deleted assignment "${assignment.title}"`,
  });

  return jsonOk({ deleted: true });
}
