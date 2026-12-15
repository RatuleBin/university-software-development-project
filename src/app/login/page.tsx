import { redirect } from "next/navigation";
import { getServerSession } from "@/lib/auth";
import { LoginForm } from "@/components/LoginForm";
import { Icon, UniversityLogo } from "@/components/icons";
import type { Metadata } from "next";

export const metadata: Metadata = { title: "Sign in" };
export const dynamic = "force-dynamic";

const HIGHLIGHTS = [
  { icon: "students" as const, label: "Live section roster", value: "28 enrolled students" },
  { icon: "calendar" as const, label: "Attendance register", value: "24 classes tracked" },
  { icon: "clipboard" as const, label: "Assessment pipeline", value: "5 assignments · 4 exams" },
  { icon: "award" as const, label: "Result sheet", value: "UGC 4.00 grading scale" },
];

export default async function LoginPage() {
  const session = await getServerSession();
  if (session) redirect("/dashboard");

  return (
    <main className="grid min-h-screen lg:grid-cols-[1.05fr_minmax(480px,0.95fr)]">
      {/* Brand panel */}
      <section className="relative hidden overflow-hidden bg-brand-950 lg:block">
        <div className="grid-texture absolute inset-0 opacity-70" />
        <div
          className="absolute inset-0"
          style={{
            background:
              "radial-gradient(700px 420px at 18% 8%, rgba(237,28,36,0.27), transparent 62%), radial-gradient(560px 380px at 92% 88%, rgba(167,169,172,0.18), transparent 60%), linear-gradient(160deg,#171719 0%,#242426 48%,#3a282a 100%)",
          }}
        />
        <div className="relative flex h-full flex-col justify-between p-12 xl:p-16">
          <header className="flex flex-wrap items-center gap-4">
            <span className="shrink-0 rounded-xl bg-white p-1.5 shadow-[0_12px_30px_-16px_rgba(0,0,0,0.7)]">
              <UniversityLogo className="h-auto w-[190px]" />
            </span>
            <div>
              <p className="font-display text-[13px] font-semibold uppercase tracking-[0.13em] text-white">Faculty portal</p>
              <p className="mt-1 text-[12px] font-medium tracking-wide text-brand-200">cityuniversity.ac.bd</p>
            </div>
          </header>

          <div className="max-w-xl">
            <span className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11.5px] font-semibold uppercase tracking-[0.14em] text-gold-100 backdrop-blur">
              <Icon name="graduation" className="h-3.5 w-3.5" strokeWidth={2} />
              Faculty Course Console
            </span>
            <h1 className="mt-6 font-display text-[clamp(2.2rem,3.6vw,3.4rem)] font-semibold leading-[1.05] text-white">
              Software Development
              <span className="mt-2 block text-brand-200">teacher workspace</span>
            </h1>
            <p className="mt-5 text-[15px] leading-relaxed text-brand-100/80">
              One console for your section — roster, attendance register, assignment grading, exam marks and the
              semester result sheet, all mapped to the City University 4.00 grading scale.
            </p>

            <dl className="mt-10 grid gap-3 sm:grid-cols-2">
              {HIGHLIGHTS.map((item) => (
                <div
                  key={item.label}
                  className="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.06] px-4 py-3 backdrop-blur-sm transition-colors hover:border-gold-400/40 hover:bg-white/[0.1]"
                >
                  <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-gold-400/15 text-gold-300">
                    <Icon name={item.icon} className="h-4 w-4" strokeWidth={1.9} />
                  </span>
                  <span className="min-w-0">
                    <dt className="truncate text-[12.5px] font-semibold text-white">{item.label}</dt>
                    <dd className="truncate text-[11.5px] text-brand-200">{item.value}</dd>
                  </span>
                </div>
              ))}
            </dl>
          </div>

          <footer className="flex items-center justify-between gap-6 text-[11.5px] text-brand-200/70">
            <span>Department of Computer Science &amp; Engineering · cityuniversity.ac.bd</span>
            <span className="hidden xl:inline">© {new Date().getFullYear()} City University, Dhaka</span>
          </footer>
        </div>
      </section>

      {/* Form panel */}
      <section className="relative flex items-center justify-center px-5 py-12 sm:px-10">
        <div className="dotted-texture pointer-events-none absolute inset-0 opacity-[0.35]" />
        <div className="relative w-full max-w-[440px]">
          <div className="mb-8 flex flex-col items-start gap-2 lg:hidden">
            <span className="rounded-xl border border-line bg-white p-1.5 shadow-card">
              <UniversityLogo className="h-auto w-[158px]" />
            </span>
            <div>
              <p className="font-display text-[15px] font-semibold text-ink">Software Development · Teacher Portal</p>
              <p className="text-[12px] text-muted">cityuniversity.ac.bd</p>
            </div>
          </div>
          <LoginForm />
        </div>
      </section>
    </main>
  );
}
