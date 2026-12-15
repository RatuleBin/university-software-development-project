import { eq } from "drizzle-orm";
import { db } from "@/db";
import { courses, teachers } from "@/db/schema";
import { jsonError, jsonOk, parseBody } from "@/lib/api";
import { setSessionCookie, verifyPassword } from "@/lib/auth";

export const dynamic = "force-dynamic";

export async function POST(request: Request) {
  const body = await parseBody<{ email?: string; password?: string }>(request);
  const email = (body.email ?? "").trim().toLowerCase();
  const password = body.password ?? "";

  if (!email || !password) return jsonError("Email and password are required", 400);

  const teacher = await db.query.teachers.findFirst({ where: eq(teachers.email, email) });
  if (!teacher || !verifyPassword(password, teacher.passwordHash)) {
    return jsonError("Invalid email or password", 401);
  }

  await setSessionCookie(teacher.id);

  const course = await db.query.courses.findFirst({ where: eq(courses.teacherId, teacher.id) });

  return jsonOk({
    teacher: {
      id: teacher.id,
      name: teacher.name,
      email: teacher.email,
      designation: teacher.designation,
      department: teacher.department,
      initials: teacher.initials,
    },
    course: course
      ? { id: course.id, code: course.code, title: course.title, section: course.section, semester: course.semester }
      : null,
  });
}
