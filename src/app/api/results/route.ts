import { eq } from "drizzle-orm";
import { db } from "@/db";
import { courses } from "@/db/schema";
import { jsonOk, requireTeacher } from "@/lib/api";
import { buildGradebook, gradeDistribution } from "@/lib/gradebook";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const [gradebook, course] = await Promise.all([
    buildGradebook(auth.courseId),
    db.query.courses.findFirst({ where: eq(courses.id, auth.courseId) }),
  ]);

  const distribution = gradeDistribution(gradebook.rows);
  const scored = gradebook.rows.filter((r) => r.totalPercent !== null);
  const average = scored.length
    ? Math.round((scored.reduce((sum, r) => sum + (r.totalPercent ?? 0), 0) / scored.length) * 10) / 10
    : null;

  return jsonOk({
    course,
    settings: gradebook.settings,
    rows: gradebook.rows,
    distribution,
    assignments: gradebook.assignments,
    exams: gradebook.exams,
    summary: {
      average,
      highest: scored.length ? Math.max(...scored.map((r) => r.totalPercent ?? 0)) : null,
      lowest: scored.length ? Math.min(...scored.map((r) => r.totalPercent ?? 0)) : null,
      passRate: scored.length
        ? Math.round((scored.filter((r) => (r.totalPercent ?? 0) >= 40).length / scored.length) * 100)
        : null,
      gpAverage: scored.length
        ? Math.round((scored.reduce((sum, r) => sum + r.point, 0) / scored.length) * 100) / 100
        : null,
    },
  });
}
