export async function register() {
  if (process.env.NEXT_RUNTIME !== "nodejs") return;
  try {
    const { ensureSeeded } = await import("@/db/seed");
    const result = await ensureSeeded();
    if (result.seeded) {
      console.log("[portal] seeded demo data for City University Bangladesh teacher portal");
    }
  } catch (error) {
    console.error("[portal] seed skipped:", (error as Error).message);
  }
}
