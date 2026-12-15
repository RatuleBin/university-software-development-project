import { eq } from "drizzle-orm";
import { db } from "@/db";
import { enrollments, students } from "@/db/schema";
import { asString, jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";
import { buildGradebook } from "@/lib/gradebook";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const gradebook = await buildGradebook(auth.courseId);

  return jsonOk({
    students: gradebook.roster,
    results: gradebook.rows,
    assignments: gradebook.assignments,
    exams: gradebook.exams,
    settings: gradebook.settings,
  });
}

export async function POST(request: Request) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const body = await parseBody<Record<string, unknown>>(request);
  const studentNo = asString(body.studentNo);
  const fullName = asString(body.fullName);

  if (!studentNo || !fullName) return jsonError("Student ID and full name are required", 400);

  const existing = await db.query.students.findFirst({ where: eq(students.studentNo, studentNo) });
  if (existing) return jsonError(`Student ID ${studentNo} already exists`, 409);

  const [created] = await db
    .insert(students)
    .values({
      studentNo,
      fullName,
      email: asString(body.email) || null,
      phone: asString(body.phone) || null,
      program: asString(body.program, "B.Sc. in CSE"),
      batch: asString(body.batch, "45th Batch"),
      section: asString(body.section, "A"),
      semester: asString(body.semester, "6th Semester"),
      status: (asString(body.status, "active") as "active") || "active",
      cgpa: Number(body.cgpa) || 0,
      gender: asString(body.gender) || null,
      bloodGroup: asString(body.bloodGroup) || null,
      address: asString(body.address) || null,
      guardianName: asString(body.guardianName) || null,
      guardianPhone: asString(body.guardianPhone) || null,
      notes: asString(body.notes) || null,
    })
    .returning();

  await db.insert(enrollments).values({
    courseId: auth.courseId,
    studentId: created.id,
    section: created.section ?? "A",
    status: "enrolled",
  });

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "student.added",
    entityType: "student",
    entityId: created.id,
    summary: `Enrolled ${created.fullName} (${created.studentNo}) in Section ${created.section}`,
  });

  return jsonOk(created, 201);
}
