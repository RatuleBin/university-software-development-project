import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { activityLogs, courses, courseSettings } from "@/db/schema";
import { getServerSession, type SessionTeacher } from "@/lib/auth";

export function jsonError(message: string, status = 400, extra?: Record<string, unknown>) {
  return NextResponse.json({ ok: false, error: message, ...extra }, { status });
}

export function jsonOk<T>(data: T, status = 200) {
  return NextResponse.json({ ok: true, data }, { status });
}

export async function requireTeacher(): Promise<
  | { ok: true; teacher: SessionTeacher; courseId: number }
  | { ok: false; response: NextResponse }
> {
  const teacher = await getServerSession();
  if (!teacher) return { ok: false, response: jsonError("Not authenticated", 401) };

  const course = await db.query.courses.findFirst({
    where: eq(courses.teacherId, teacher.id),
  });
  if (!course) return { ok: false, response: jsonError("No course assigned", 404) };

  return { ok: true, teacher, courseId: course.id };
}

export async function getSettings(courseId: number) {
  const settings = await db.query.courseSettings.findFirst({ where: eq(courseSettings.courseId, courseId) });
  return (
    settings ?? {
      id: 0,
      courseId,
      attendanceWeight: 10,
      courseworkWeight: 20,
      midtermWeight: 30,
      finalWeight: 40,
      minAttendancePercent: 70,
      latePenaltyPercent: 10,
      resultsPublished: false,
      allowLateSubmission: true,
    }
  );
}

export async function logActivity(input: {
  courseId: number;
  teacherId: number;
  action: string;
  entityType?: string;
  entityId?: number;
  summary?: string;
}) {
  try {
    await db.insert(activityLogs).values(input);
  } catch {
    /* audit logging must never break a request */
  }
}

export async function parseBody<T>(request: Request): Promise<T> {
  try {
    return (await request.json()) as T;
  } catch {
    return {} as T;
  }
}

export function asNumber(value: unknown, fallback = 0): number {
  const n = typeof value === "string" ? Number(value) : (value as number);
  return Number.isFinite(n) ? n : fallback;
}

export function asString(value: unknown, fallback = ""): string {
  return typeof value === "string" && value.trim().length > 0 ? value.trim() : fallback;
}
