import { and, eq } from "drizzle-orm";
import { db } from "@/db";
import { announcements } from "@/db/schema";
import { jsonError, jsonOk, parseBody, requireTeacher } from "@/lib/api";

export const dynamic = "force-dynamic";

type Params = { params: Promise<{ id: string }> };

export async function PATCH(request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const existing = await db.query.announcements.findFirst({
    where: and(eq(announcements.id, id), eq(announcements.courseId, auth.courseId)),
  });
  if (!existing) return jsonError("Announcement not found", 404);

  const body = await parseBody<Record<string, unknown>>(request);
  const patch: Record<string, unknown> = {};
  for (const key of ["title", "body", "category", "pinned", "audience"] as const) {
    if (key in body) patch[key] = body[key];
  }
  if (Object.keys(patch).length === 0) return jsonError("No fields to update", 400);

  const [updated] = await db.update(announcements).set(patch).where(eq(announcements.id, id)).returning();
  return jsonOk(updated);
}

export async function DELETE(_request: Request, { params }: Params) {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const id = Number((await params).id);

  const existing = await db.query.announcements.findFirst({
    where: and(eq(announcements.id, id), eq(announcements.courseId, auth.courseId)),
  });
  if (!existing) return jsonError("Announcement not found", 404);

  await db.delete(announcements).where(eq(announcements.id, id));
  return jsonOk({ deleted: true });
}
