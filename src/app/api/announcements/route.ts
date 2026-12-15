import { desc, eq } from "drizzle-orm";
import { db } from "@/db";
import { announcements } from "@/db/schema";
import { asString, jsonError, jsonOk, logActivity, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const rows = await db
    .select()
    .from(announcements)
    .where(eq(announcements.courseId, auth.courseId))
    .orderBy(desc(announcements.pinned), desc(announcements.publishedAt));

  return jsonOk({ announcements: rows });
}

export async function POST(request: Request) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const body = await parseBody<Record<string, unknown>>(request);

  const title = asString(body.title);
  const text = asString(body.body);
  if (!title || !text) return jsonError("Title and message body are required", 400);

  const category = asString(body.category, "general");
  if (!["general", "assignment", "exam", "urgent", "event"].includes(category)) {
    return jsonError("Unknown announcement category", 400);
  }

  const [created] = await db
    .insert(announcements)
    .values({
      courseId: auth.courseId,
      title,
      body: text,
      category: category as "general",
      pinned: Boolean(body.pinned),
      audience: asString(body.audience, "all"),
      authorId: auth.teacher.id,
      publishedAt: new Date(),
    })
    .returning();

  await logActivity({
    courseId: auth.courseId,
    teacherId: auth.teacher.id,
    action: "announcement.posted",
    entityType: "announcement",
    entityId: created.id,
    summary: `Posted announcement: ${title}`,
  });

  return jsonOk(created, 201);
}
