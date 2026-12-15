import { eq } from "drizzle-orm";
import { db } from "@/db";
import { courses, courseSettings } from "@/db/schema";
import { jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const course = await db.query.courses.findFirst({ where: eq(courses.id, auth.courseId) });
  const settings = await db.query.courseSettings.findFirst({ where: eq(courseSettings.courseId, auth.courseId) });
  return jsonOk({ course, settings });
}

export async function PATCH(request: Request) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const body = await parseBody<Record<string, unknown>>(request);

  const coursePatch: Record<string, unknown> = {};
  for (const key of ["code", "title", "titleBn", "section", "semester", "academicYear", "credits", "room", "scheduleDays", "scheduleTime"] as const) {
    if (key in body) {
      coursePatch[key] = key === "credits" ? Number(body[key]) || 0 : body[key];
    }
  }

  const settingsPatch: Record<string, unknown> = {};
  for (const key of [
    "attendanceWeight",
    "courseworkWeight",
    "midtermWeight",
    "finalWeight",
    "minAttendancePercent",
    "latePenaltyPercent",
  ] as const) {
    if (key in body) settingsPatch[key] = Number(body[key]) || 0;
  }
  for (const key of ["resultsPublished", "allowLateSubmission"] as const) {
    if (key in body) settingsPatch[key] = Boolean(body[key]);
  }

  if (Object.keys(coursePatch).length === 0 && Object.keys(settingsPatch).length === 0) {
    return jsonError("Nothing to update", 400);
  }

  if (Object.keys(coursePatch).length > 0) {
    await db.update(courses).set(coursePatch).where(eq(courses.id, auth.courseId));
  }

  if (Object.keys(settingsPatch).length > 0) {
    const existing = await db.query.courseSettings.findFirst({ where: eq(courseSettings.courseId, auth.courseId) });
    if (existing) {
      await db.update(courseSettings).set(settingsPatch).where(eq(courseSettings.id, existing.id));
    } else {
      await db.insert(courseSettings).values({ courseId: auth.courseId, ...settingsPatch });
    }
  }

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "course.updated",
    entityType: "course",
    entityId: auth.courseId,
    summary: "Updated course details and assessment configuration",
  });

  const course = await db.query.courses.findFirst({ where: eq(courses.id, auth.courseId) });
  const settings = await db.query.courseSettings.findFirst({ where: eq(courseSettings.courseId, auth.courseId) });
  return jsonOk({ course, settings });
}
