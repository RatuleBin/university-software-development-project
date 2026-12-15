import { and, desc, eq, inArray } from "drizzle-orm";
import { db } from "@/db";
import { assignments, enrollments, students, submissions } from "@/db/schema";
import { asNumber, asString, jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const rows = await db
    .select()
    .from(assignments)
    .where(eq(assignments.courseId, auth.courseId))
    .orderBy(desc(assignments.dueDate));

  const ids = rows.map((r) => r.id);
  const subs = ids.length ? await db.select().from(submissions).where(inArray(submissions.assignmentId, ids)) : [];
  const rosterSize = await db
    .select({ id: enrollments.id })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(and(eq(enrollments.courseId, auth.courseId), eq(enrollments.status, "enrolled")));

  const enriched = rows.map((assignment) => {
    const own = subs.filter((s) => s.assignmentId === assignment.id);
    const graded = own.filter((s) => s.obtainedMarks !== null);
    return {
      ...assignment,
      stats: {
        enrolled: rosterSize.length,
        submitted: own.filter((s) => s.status !== "not_submitted").length,
        graded: graded.length,
        pending: own.filter((s) => s.status !== "not_submitted" && s.obtainedMarks === null).length,
        missing: own.filter((s) => s.status === "not_submitted").length,
        average:
          graded.length === 0
            ? null
            : Math.round((graded.reduce((sum, s) => sum + (s.obtainedMarks ?? 0), 0) / (graded.length * assignment.totalMarks)) * 1000) / 10,
        highest: graded.length ? Math.max(...graded.map((s) => s.obtainedMarks ?? 0)) : null,
        lowest: graded.length ? Math.min(...graded.map((s) => s.obtainedMarks ?? 0)) : null,
      },
    };
  });

  return jsonOk({ assignments: enriched });
}

export async function POST(request: Request) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const body = await parseBody<Record<string, unknown>>(request);

  const title = asString(body.title);
  const dueDate = asString(body.dueDate);
  if (!title) return jsonError("Assignment title is required", 400);
  if (!dueDate) return jsonError("Due date is required", 400);

  const totalMarks = Math.max(1, Math.round(asNumber(body.totalMarks, 100)));

  const [created] = await db
    .insert(assignments)
    .values({
      courseId: auth.courseId,
      title,
      description: asString(body.description) || null,
      type: (asString(body.type, "assignment") as "assignment") || "assignment",
      totalMarks,
      dueDate: new Date(dueDate),
      published: body.published !== false,
      resources: asString(body.resources) || null,
    })
    .returning();

  const roster = await db
    .select({ studentId: students.id })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(and(eq(enrollments.courseId, auth.courseId), eq(enrollments.status, "enrolled")));

  if (roster.length) {
    await db.insert(submissions).values(
      roster.map((row) => ({
        assignmentId: created.id,
        studentId: row.studentId,
        status: "not_submitted" as const,
      })),
    );
  }

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "assignment.created",
    entityType: "assignment",
    entityId: created.id,
    summary: `Created "${title}" worth ${totalMarks} marks`,
  });

  return jsonOk(created, 201);
}
