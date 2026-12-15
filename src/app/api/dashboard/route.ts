import { jsonOk, requireTeacher } from "@/lib/api";
import { getDashboardData } from "@/lib/dashboard-data";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  return jsonOk(await getDashboardData(auth.courseId));
}
