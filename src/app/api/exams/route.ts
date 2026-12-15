import { and, asc, eq, inArray } from "drizzle-orm";
import { db } from "@/db";
import { enrollments, examMarks, exams, students } from "@/db/schema";
import { asNumber, asString, jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";
import { todayISO } from "@/lib/format";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const rows = await db
    .select()
    .from(exams)
    .where(eq(exams.courseId, auth.courseId))
    .orderBy(asc(exams.examDate));

  const ids = rows.map((r) => r.id);
  const marks = ids.length ? await db.select().from(examMarks).where(inArray(examMarks.examId, ids)) : [];

  const roster = await db
    .select({ id: students.id })
    .from(enrollments)
    .innerJoin(students, eq(students.id, enrollments.studentId))
    .where(and(eq(enrollments.courseId, auth.courseId), eq(enrollments.status, "enrolled")));

  const enriched = rows.map((exam) => {
    const own = marks.filter((m) => m.examId === exam.id && m.marks !== null);
    const percents = own.map((m) => ((m.marks ?? 0) / exam.totalMarks) * 100);
    return {
      ...exam,
      stats: {
        enrolled: roster.length,
        marked: own.length,
        pending: Math.max(0, roster.length - own.length),
        average: percents.length ? Math.round((percents.reduce((a, b) => a + b, 0) / percents.length) * 10) / 10 : null,
        highest: percents.length ? Math.round(Math.max(...percents) * 10) / 10 : null,
        lowest: percents.length ? Math.round(Math.min(...percents) * 10) / 10 : null,
      },
    };
  });

  return jsonOk({ exams: enriched, today: todayISO() });
}

export async function POST(request: Request) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const body = await parseBody<Record<string, unknown>>(request);

  const title = asString(body.title);
  const examDate = asString(body.examDate, todayISO());
  if (!title) return jsonError("Exam title is required", 400);

  const component = asString(body.component, "midterm");
  if (!["coursework", "midterm", "final"].includes(component)) {
    return jsonError("Component must be coursework, midterm or final", 400);
  }

  const [created] = await db
    .insert(exams)
    .values({
      courseId: auth.courseId,
      title,
      component: component as "midterm",
      totalMarks: Math.max(1, Math.round(asNumber(body.totalMarks, 100))),
      examDate,
      room: asString(body.room) || null,
      published: Boolean(body.published),
    })
    .returning();

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "exam.created",
    entityType: "exam",
    entityId: created.id,
    summary: `Scheduled "${title}" (${component}, ${created.totalMarks} marks) on ${examDate}`,
  });

  return jsonOk(created, 201);
}
