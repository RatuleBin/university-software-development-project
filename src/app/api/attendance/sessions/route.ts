import { and, asc, desc, eq, inArray } from "drizzle-orm";
import { db } from "@/db";
import { attendanceRecords, attendanceSessions, enrollments, students } from "@/db/schema";
import { asString, jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";
import { todayISO } from "@/lib/format";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const sessions = await db
    .select()
    .from(attendanceSessions)
    .where(eq(attendanceSessions.courseId, auth.courseId))
    .orderBy(desc(attendanceSessions.date), desc(attendanceSessions.id));

  const roster = await db
    .select({ student: students })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(and(eq(enrollments.courseId, auth.courseId), eq(enrollments.status, "enrolled")));

  const sessionIds = sessions.map((s) => s.id);
  const records = sessionIds.length
    ? await db.select().from(attendanceRecords).where(inArray(attendanceRecords.sessionId, sessionIds))
    : [];

  const summary = sessions.map((session) => {
    const own = records.filter((r) => r.sessionId === session.id);
    return {
      ...session,
      counts: {
        present: own.filter((r) => r.status === "present").length,
        late: own.filter((r) => r.status === "late").length,
        excused: own.filter((r) => r.status === "excused").length,
        absent: own.filter((r) => r.status === "absent").length,
        marked: own.length,
      },
    };
  });

  return jsonOk({
    sessions: summary,
    roster: roster.map((r) => r.student).sort((a, b) => a.studentNo.localeCompare(b.studentNo)),
    today: todayISO(),
  });
}

export async function POST(request: Request) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const body = await parseBody<Record<string, unknown>>(request);

  const topic = asString(body.topic);
  const date = asString(body.date, todayISO());
  if (!topic) return jsonError("Class topic is required", 400);

  const [session] = await db
    .insert(attendanceSessions)
    .values({
      courseId: auth.courseId,
      date,
      topic,
      type: (asString(body.type, "lecture") as "lecture") || "lecture",
      status: (asString(body.status, "scheduled") as "scheduled") || "scheduled",
      startTime: asString(body.startTime, "10:00"),
      endTime: asString(body.endTime, "11:30"),
      room: asString(body.room) || null,
      notes: asString(body.notes) || null,
      takenBy: auth.teacher.id,
    })
    .returning();

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "session.created",
    entityType: "session",
    entityId: session.id,
    summary: `Scheduled class on "${topic}" for ${date}`,
  });

  return jsonOk(session, 201);
}
