import { jsonOk, requireTeacher } from "@/lib/api";
import { reseed } from "@/db/seed";

export const dynamic = "force-dynamic";
export const maxDuration = 60;

export async function POST() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;

  const result = await reseed();
  return jsonOk(result);
}
