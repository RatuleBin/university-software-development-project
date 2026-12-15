import { and, asc, eq, sql } from "drizzle-orm";
import { db } from "@/db";
import { attendanceRecords, attendanceSessions, enrollments, students } from "@/db/schema";
import { jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

type Params = { params: Promise<{ id: string }> };

async function loadSession(courseId: number, id: number) {
  return db.query.attendanceSessions.findFirst({
    where: and(eq(attendanceSessions.id, id), eq(attendanceSessions.courseId, courseId)),
  });
}

export async function GET(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const session = await loadSession(auth.courseId, id);
  if (!session) return jsonError("Class session not found", 404);

  const roster = await db
    .select({ student: students })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(eq(enrollments.courseId, auth.courseId))
    .orderBy(asc(students.studentNo));

  const records = await db.select().from(attendanceRecords).where(eq(attendanceRecords.sessionId, id));

  return jsonOk({
    session,
    roster: roster
      .map((row) => row.student)
      .map((student) => ({
        ...student,
        record: records.find((r) => r.studentId === student.id) ?? null,
      })),
  });
}

export async function POST(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const session = await loadSession(auth.courseId, id);
  if (!session) return jsonError("Class session not found", 404);

  const body = await parseBody<{
    records?: Array<{ studentId: number; status: string; remark?: string }>;
    status?: string;
  }>(request);

  const records = body.records ?? [];
  if (records.length === 0) return jsonError("No attendance records supplied", 400);

  const values = records.map((record) => ({
    sessionId: id,
    studentId: record.studentId,
    status: (record.status as "present") ?? "present",
    remark: record.remark?.trim() || null,
    markedAt: new Date(),
  }));

  await db
    .insert(attendanceRecords)
    .values(values)
    .onConflictDoUpdate({
      target: [attendanceRecords.sessionId, attendanceRecords.studentId],
      set: {
        status: sql`excluded.status`,
        remark: sql`excluded.remark`,
        markedAt: sql`excluded.marked_at`,
      },
    });

  const nextStatus = body.status ?? "completed";
  await db.update(attendanceSessions).set({ status: nextStatus as "completed" }).where(eq(attendanceSessions.id, id));

  const present = values.filter((v) => v.status === "present").length;
  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "attendance.saved",
    entityType: "session",
    entityId: id,
    summary: `Recorded attendance for ${session.topic} — ${present}/${values.length} present`,
  });

  return jsonOk({ saved: values.length, status: nextStatus });
}

export async function PATCH(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  const session = await loadSession(auth.courseId, id);
  if (!session) return jsonError("Class session not found", 404);

  const body = await parseBody<Record<string, unknown>>(request);
  const patch: Record<string, unknown> = {};
  for (const key of ["topic", "date", "type", "status", "startTime", "endTime", "room", "notes"] as const) {
    if (key in body) patch[key] = body[key];
  }
  if (Object.keys(patch).length === 0) return jsonError("No fields to update", 400);

  const [updated] = await db.update(attendanceSessions).set(patch).where(eq(attendanceSessions.id, id)).returning();
  return jsonOk(updated);
}

export async function DELETE(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);
  const session = await loadSession(auth.courseId, id);
  if (!session) return jsonError("Class session not found", 404);

  await db.delete(attendanceRecords).where(eq(attendanceRecords.sessionId, id));
  await db.delete(attendanceSessions).where(eq(attendanceSessions.id, id));

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "session.removed",
    entityType: "session",
    entityId: id,
    summary: `Deleted class session "${session.topic}" (${session.date})`,
  });

  return jsonOk({ deleted: true });
}
