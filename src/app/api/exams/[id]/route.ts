import { and, asc, eq, sql } from "drizzle-orm";
import { db } from "@/db";
import { enrollments, examMarks, exams, students } from "@/db/schema";
import { jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

type Params = { params: Promise<{ id: string }> };

async function load(courseId: number, id: number) {
  return db.query.exams.findFirst({ where: and(eq(exams.id, id), eq(exams.courseId, courseId)) });
}

export async function GET(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const exam = await load(auth.courseId, id);
  if (!exam) return jsonError("Exam not found", 404);

  const roster = await db
    .select({ student: students })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(eq(enrollments.courseId, auth.courseId))
    .orderBy(asc(students.studentNo));

  const marks = await db.select().from(examMarks).where(eq(examMarks.examId, id));

  return jsonOk({
    exam,
    sheet: roster.map((row) => ({
      student: row.student,
      mark: marks.find((m) => m.studentId === row.student.id) ?? null,
    })),
  });
}

export async function POST(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const exam = await load(auth.courseId, id);
  if (!exam) return jsonError("Exam not found", 404);

  const body = await parseBody<{
    entries?: Array<{ studentId: number; marks: number | null; remark?: string | null }>;
    publish?: boolean;
  }>(request);

  const entries = (body.entries ?? []).filter((entry) => Number.isFinite(entry.studentId));

  if (entries.length > 0) {
    const values = entries.map((entry) => ({
      examId: id,
      studentId: entry.studentId,
      marks: entry.marks === null || entry.marks === undefined ? null : Math.max(0, Math.min(exam.totalMarks, Number(entry.marks))),
      remark: entry.remark?.trim() || null,
      updatedAt: new Date(),
    }));

    await db
      .insert(examMarks)
      .values(values)
      .onConflictDoUpdate({
        target: [examMarks.examId, examMarks.studentId],
        set: {
          marks: sql`excluded.marks`,
          remark: sql`excluded.remark`,
          updatedAt: sql`excluded.updated_at`,
        },
      });

    await logActivity({
      courseId: auth.courseId,
      teacherId: auth.teacher.id,
      action: "exam.marks.saved",
      entityType: "exam",
      entityId: id,
      summary: `Saved ${values.filter((v) => v.marks !== null).length} mark(s) for "${exam.title}"`,
    });
  }

  if (typeof body.publish === "boolean") {
    await db.update(exams).set({ published: body.publish }).where(eq(exams.id, id));
    await logActivity({
      courseId: auth.courseId,
      teacherId: auth.teacher.id,
      action: body.publish ? "exam.published" : "exam.unpublished",
      entityType: "exam",
      entityId: id,
      summary: `${body.publish ? "Published" : "Unpublished"} marks for "${exam.title}"`,
    });
  }

  return jsonOk({ saved: entries.length });
}

export async function PATCH(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  if (!(await load(auth.courseId, id))) return jsonError("Exam not found", 404);

  const body = await parseBody<Record<string, unknown>>(request);
  const patch: Record<string, unknown> = {};
  for (const key of ["title", "component", "totalMarks", "examDate", "room", "published"] as const) {
    if (key in body) patch[key] = key === "totalMarks" ? Math.max(1, Math.round(Number(body[key]))) : body[key];
  }
  if (Object.keys(patch).length === 0) return jsonError("No fields to update", 400);

  const [updated] = await db.update(exams).set(patch).where(eq(exams.id, id)).returning();
  return jsonOk(updated);
}

export async function DELETE(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  const exam = await load(auth.courseId, id);
  if (!exam) return jsonError("Exam not found", 404);

  await db.delete(examMarks).where(eq(examMarks.examId, id));
  await db.delete(exams).where(eq(exams.id, id));

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "exam.removed",
    entityType: "exam",
    entityId: id,
    summary: `Deleted "${exam.title}"`,
  });

  return jsonOk({ deleted: true });
}
