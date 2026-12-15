import { and, eq, sql } from "drizzle-orm";
import { db } from "@/db";
import { assignments, submissions } from "@/db/schema";
import { jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

type Params = { params: Promise<{ id: string }> };

type Entry = {
  studentId: number;
  status?: string;
  obtainedMarks?: number | null;
  feedback?: string | null;
  fileName?: string | null;
  submittedAt?: string | null;
  studentNote?: string | null;
};

export async function POST(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const assignment = await db.query.assignments.findFirst({
    where: and(eq(assignments.id, id), eq(assignments.courseId, auth.courseId)),
  });
  if (!assignment) return jsonError("Assignment not found", 404);

  const body = await parseBody<{ entries?: Entry[] }>(request);
  const entries = (body.entries ?? []).filter((entry) => Number.isFinite(entry.studentId));
  if (entries.length === 0) return jsonError("No submissions supplied", 400);

  const values = entries.map((entry) => {
    const marks =
      entry.obtainedMarks === null || entry.obtainedMarks === undefined
        ? null
        : Math.max(0, Math.min(assignment.totalMarks, Number(entry.obtainedMarks)));
    const isGraded = marks !== null;
    const status = isGraded
      ? "graded"
      : entry.status && entry.status !== "not_submitted"
        ? entry.status
        : "not_submitted";

    return {
      assignmentId: id,
      studentId: entry.studentId,
      status: status as "graded",
      obtainedMarks: marks,
      feedback: isGraded ? (entry.feedback ?? null) : (entry.feedback ?? null),
      fileName: entry.fileName ?? null,
      submittedAt:
        entry.submittedAt
          ? new Date(entry.submittedAt)
          : status === "not_submitted"
            ? null
            : new Date(),
      studentNote: entry.studentNote ?? null,
      gradedAt: isGraded ? new Date() : null,
      gradedBy: isGraded ? auth.teacher.id : null,
    };
  });

  await db
    .insert(submissions)
    .values(values)
    .onConflictDoUpdate({
      target: [submissions.assignmentId, submissions.studentId],
      set: {
        status: sql`excluded.status`,
        obtainedMarks: sql`excluded.obtained_marks`,
        feedback: sql`excluded.feedback`,
        fileName: sql`excluded.file_name`,
        studentNote: sql`excluded.student_note`,
        submittedAt: sql`excluded.submitted_at`,
        gradedAt: sql`excluded.graded_at`,
        gradedBy: sql`excluded.graded_by`,
      },
    });

  const gradedCount = values.filter((v) => v.obtainedMarks !== null).length;
  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "submission.graded",
    entityType: "assignment",
    entityId: id,
    summary: `Saved ${values.length} submission record(s) for "${assignment.title}" — ${gradedCount} graded`,
  });

  return jsonOk({ saved: values.length, graded: gradedCount });
}
