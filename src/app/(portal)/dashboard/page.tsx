import type { Metadata } from "next";
import Link from "next/link";
import { redirect } from "next/navigation";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { courses } from "@/db/schema";
import { getServerSession } from "@/lib/auth";
import { getDashboardData } from "@/lib/dashboard-data";
import { PageHeader } from "@/components/PageHeader";
import { StatCard } from "@/components/StatCard";
import { Icon } from "@/components/icons";
import { AreaChart, DonutChart } from "@/components/charts";
import { Avatar, Badge, ButtonLink, Card, CardHead, GradeChip, ProgressBar } from "@/components/ui";
import { cx, formatDate, formatDateTime, formatTime, timeAgo } from "@/lib/format";
import { gradeBand, letterGrade } from "@/lib/grades";

export const metadata: Metadata = { title: "Dashboard" };
export const dynamic = "force-dynamic";

const GRADE_COLORS: Record<string, string> = {
  "A+": "#12805C",
  A: "#22A077",
  "A-": "#ED1C24",
  "B+": "#4F83EE",
  B: "#14627D",
  "B-": "#5B8FA8",
  "C+": "#E9A23B",
  C: "#F0CD8A",
  D: "#B26A00",
  F: "#C0334B",
};

const ACTIVITY_ICON: Record<string, { icon: "clipboard" | "calendar" | "megaphone" | "award" | "students" | "settings" | "chart"; tone: string }> = {
  "student.added": { icon: "students", tone: "bg-brand-50 text-brand-600" },
  "student.updated": { icon: "students", tone: "bg-brand-50 text-brand-600" },
  "student.removed": { icon: "students", tone: "bg-rose-soft text-rose" },
  "attendance.saved": { icon: "calendar", tone: "bg-jade-50 text-jade-600" },
  "session.created": { icon: "calendar", tone: "bg-jade-50 text-jade-600" },
  "session.removed": { icon: "calendar", tone: "bg-rose-soft text-rose" },
  "assignment.created": { icon: "clipboard", tone: "bg-gold-50 text-gold-600" },
  "assignment.updated": { icon: "clipboard", tone: "bg-gold-50 text-gold-600" },
  "assignment.removed": { icon: "clipboard", tone: "bg-rose-soft text-rose" },
  "submission.graded": { icon: "award", tone: "bg-[#F2ECFB] text-[#6B3E9E]" },
  "exam.created": { icon: "award", tone: "bg-[#E7F3F8] text-[#14627D]" },
  "exam.marks.saved": { icon: "award", tone: "bg-[#E7F3F8] text-[#14627D]" },
  "exam.published": { icon: "chart", tone: "bg-[#E7F3F8] text-[#14627D]" },
  "announcement.posted": { icon: "megaphone", tone: "bg-gold-50 text-gold-600" },
  "course.updated": { icon: "settings", tone: "bg-[#EEF1F6] text-ink-soft" },
};

const CATEGORY_TONE = {
  general: "brand",
  assignment: "gold",
  exam: "info",
  urgent: "danger",
  event: "violet",
} as const;

export default async function DashboardPage() {
  const teacher = await getServerSession();
  if (!teacher) redirect("/login");
  const course = await db.query.courses.findFirst({ where: eq(courses.teacherId, teacher.id) });
  if (!course) redirect("/login");

  const data = await getDashboardData(course.id);
  const { kpis } = data;
  const firstName = teacher.name.split(" ").slice(-1)[0];
  const hour = new Date().getHours();
  const greeting = hour < 12 ? "Good morning" : hour < 17 ? "Good afternoon" : "Good evening";

  const trend = data.attendanceTrend;
  const totalPipeline =
    data.submissionStatus.graded + data.submissionStatus.submitted + data.submissionStatus.missing || 1;

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow={`${greeting}, ${firstName}`}
        title={<span className="capitalize">{course.title.toLowerCase()} · course console</span>}
        description={`${course.code} Section ${course.section} — ${course.semester}, ${course.academicYear}. ${kpis.completedSessions} classes completed, ${kpis.assignmentsPublished} assessments published and ${kpis.scheduledSessions} upcoming sessions.`}
        icon="dashboard"
        actions={
          <>
            <ButtonLink href="/reports" variant="secondary" icon="download" size="md">
              Export report
            </ButtonLink>
            <ButtonLink href="/attendance?new=1" icon="calendar">
              Take attendance
            </ButtonLink>
          </>
        }
      />

      {/* KPI row */}
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <StatCard
          label="Enrolled students"
          value={kpis.activeStudents}
          unit={`/ ${kpis.totalStudents}`}
          icon="students"
          accent="brand"
          hint={`Section ${course.section}`}
          footer={
            <span className="flex items-center gap-1.5">
              <Icon name="graduation" className="h-3.5 w-3.5 text-brand-500" strokeWidth={2} />
              {course.credits} credits · {course.scheduleDays}
            </span>
          }
        />
        <StatCard
          label="Class average"
          value={kpis.classAverage ?? "—"}
          unit={kpis.classAverage !== null ? "%" : undefined}
          icon="award"
          accent="jade"
          hint={`Grade ${letterGrade(kpis.classAverage)}`}
          progress={kpis.classAverage}
          footer={
            <span className="flex items-center justify-between">
              <span>Highest {kpis.highestScore ?? "—"}%</span>
              <span>Lowest {kpis.lowestScore ?? "—"}%</span>
            </span>
          }
        />
        <StatCard
          label="Attendance rate"
          value={kpis.avgAttendance ?? "—"}
          unit={kpis.avgAttendance !== null ? "%" : undefined}
          icon="calendar"
          accent="violet"
          hint={`${kpis.completedSessions} classes`}
          progress={kpis.avgAttendance}
          footer={
            <span className={cx(kpis.avgAttendance !== null && kpis.avgAttendance < 70 ? "text-rose" : "")}>
              Minimum requirement {data.settings.minAttendancePercent}%
            </span>
          }
        />
        <StatCard
          label="Pending grading"
          value={kpis.pendingGrading}
          icon="clipboard"
          accent="gold"
          hint="submissions"
          progress={Math.min(100, (kpis.pendingGrading / Math.max(1, totalPipeline)) * 100)}
          footer={
            <Link href="/assignments" className="font-semibold text-brand-600 hover:text-brand-800">
              Open grading queue →
            </Link>
          }
        />
        <StatCard
          label="Needs attention"
          value={kpis.atRisk + kpis.needsAttention}
          icon="alert"
          accent="rose"
          hint={`${kpis.atRisk} at risk`}
          footer={
            <span className="flex items-center justify-between">
              <span>Pass rate {kpis.passRate ?? "—"}%</span>
              <Link href="/results" className="font-semibold text-brand-600 hover:text-brand-800">
                Details
              </Link>
            </span>
          }
        />
      </div>

      {/* Charts row */}
      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHead
            icon="trending"
            title="Attendance trend"
            subtitle="Share of the section present in each completed class"
            action={<Badge tone="success" dot>{kpis.avgAttendance ?? 0}% average</Badge>}
          />
          <div className="px-5 py-4">
            {trend.length > 1 ? (
              <AreaChart
                points={trend.map((t) => t.percent)}
                labels={trend.map((t) => formatDate(t.date, { day: "2-digit", month: "short" }))}
              />
            ) : (
              <p className="py-10 text-center text-[13px] text-muted">Not enough completed classes to plot a trend yet.</p>
            )}
            <div className="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
              {[
                { label: "Present", value: data.attendanceBreakdown.present, tone: "bg-jade-400" },
                { label: "Late", value: data.attendanceBreakdown.late, tone: "bg-gold-400" },
                { label: "Excused", value: data.attendanceBreakdown.excused, tone: "bg-brand-400" },
                { label: "Absent", value: data.attendanceBreakdown.absent, tone: "bg-rose" },
              ].map((item) => (
                <div key={item.label} className="rounded-xl border border-line-soft bg-surface-alt px-3 py-2.5">
                  <span className="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted">
                    <span className={cx("h-2 w-2 rounded-full", item.tone)} />
                    {item.label}
                  </span>
                  <span className="mt-1 block font-display text-[19px] font-semibold tabular-nums text-ink">{item.value}</span>
                </div>
              ))}
            </div>
          </div>
        </Card>

        <Card>
          <CardHead icon="chart" title="Grade distribution" subtitle="Current standing across the UGC 4.00 scale" />
          <div className="px-5 py-5">
            <DonutChart
              size={150}
              thickness={18}
              centerValue={`${kpis.classAverage ?? 0}%`}
              centerLabel="class average"
              data={data.gradeDistribution
                .filter((d) => d.count > 0)
                .map((d) => ({ label: `${d.grade}`, value: d.count, color: GRADE_COLORS[d.grade] }))}
            />
          </div>
          <div className="border-t border-line-soft px-5 py-3.5">
            <div className="mb-1.5 flex items-center justify-between text-[12px]">
              <span className="font-semibold text-ink">Pass rate</span>
              <span className="tabular-nums text-muted">{kpis.passRate ?? 0}% of section</span>
            </div>
            <ProgressBar value={kpis.passRate ?? 0} tone="success" />
          </div>
        </Card>
      </div>

      {/* Pipeline + upcoming */}
      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHead
            icon="clipboard"
            title="Assessment pipeline"
            subtitle="Submission state across every published assignment and class test"
            action={<ButtonLink href="/assignments" variant="ghost" size="sm" iconRight="arrowRight">Manage</ButtonLink>}
          />
          <div className="px-5 py-5">
            <div className="flex h-3.5 w-full overflow-hidden rounded-full bg-[#EDF0F6]">
              <div className="bg-jade-400 transition-all duration-700" style={{ width: `${(data.submissionStatus.graded / totalPipeline) * 100}%` }} />
              <div className="bg-gold-400 transition-all duration-700" style={{ width: `${(data.submissionStatus.submitted / totalPipeline) * 100}%` }} />
              <div className="bg-[#C9D2E0] transition-all duration-700" style={{ width: `${(data.submissionStatus.missing / totalPipeline) * 100}%` }} />
            </div>
            <div className="mt-4 grid gap-3 sm:grid-cols-3">
              {[
                { label: "Graded", value: data.submissionStatus.graded, color: "#22A077", hint: "marks awarded" },
                { label: "Awaiting marks", value: data.submissionStatus.submitted, color: "#E9A23B", hint: "submitted, not marked" },
                { label: "Not submitted", value: data.submissionStatus.missing, color: "#C9D2E0", hint: "no upload recorded" },
              ].map((item) => (
                <div key={item.label} className="rounded-xl border border-line-soft bg-surface-alt p-3.5">
                  <span className="flex items-center gap-2 text-[11.5px] font-semibold uppercase tracking-wide text-muted">
                    <span className="h-2.5 w-2.5 rounded-sm" style={{ background: item.color }} />
                    {item.label}
                  </span>
                  <p className="mt-1.5 font-display text-[22px] font-semibold tabular-nums text-ink">{item.value}</p>
                  <p className="text-[11.5px] text-faint">{item.hint}</p>
                </div>
              ))}
            </div>
          </div>
        </Card>

        <Card>
          <CardHead icon="clock" title="Upcoming schedule" subtitle="Next classes, deadlines and examinations" />
          <ul className="divide-y divide-line-soft">
            {data.upcomingSessions.map((session) => (
              <li key={`s-${session.id}`} className="flex gap-3 px-5 py-3">
                <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600">
                  <Icon name="calendar" className="h-4 w-4" strokeWidth={1.9} />
                </span>
                <div className="min-w-0">
                  <p className="truncate text-[13px] font-semibold text-ink">{session.topic}</p>
                  <p className="text-[11.5px] text-muted">
                    {formatDate(session.date)} · {formatTime(session.startTime)} · {session.room ?? course.room}
                  </p>
                </div>
                <Badge tone="brand" className="ml-auto self-center capitalize">{session.type}</Badge>
              </li>
            ))}
            {data.upcomingAssignments.map((assignment) => (
              <li key={`a-${assignment.id}`} className="flex gap-3 px-5 py-3">
                <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-gold-50 text-gold-600">
                  <Icon name="clipboard" className="h-4 w-4" strokeWidth={1.9} />
                </span>
                <div className="min-w-0">
                  <p className="truncate text-[13px] font-semibold text-ink">{assignment.title}</p>
                  <p className="text-[11.5px] text-muted">
                    Due {formatDateTime(assignment.dueDate)} · {assignment.totalMarks} marks
                  </p>
                </div>
                <Badge tone="gold" className="ml-auto self-center">Assignment</Badge>
              </li>
            ))}
            {data.upcomingExams.map((exam) => (
              <li key={`e-${exam.id}`} className="flex gap-3 px-5 py-3">
                <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#E7F3F8] text-[#14627D]">
                  <Icon name="award" className="h-4 w-4" strokeWidth={1.9} />
                </span>
                <div className="min-w-0">
                  <p className="truncate text-[13px] font-semibold text-ink">{exam.title}</p>
                  <p className="text-[11.5px] text-muted">
                    {formatDate(exam.examDate)} · {exam.totalMarks} marks · {exam.room ?? course.room}
                  </p>
                </div>
                <Badge tone="info" className="ml-auto self-center capitalize">{exam.component}</Badge>
              </li>
            ))}
            {data.upcomingSessions.length + data.upcomingAssignments.length + data.upcomingExams.length === 0 ? (
              <li className="px-5 py-8 text-center text-[13px] text-muted">Nothing scheduled ahead.</li>
            ) : null}
          </ul>
        </Card>
      </div>

      {/* Performance lists */}
      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHead
            icon="trending"
            title="Top performers"
            subtitle="Highest weighted score in the section"
            action={<ButtonLink href="/results" variant="ghost" size="sm" iconRight="arrowRight">Result sheet</ButtonLink>}
          />
          <ul className="divide-y divide-line-soft">
            {data.topPerformers.map((row, index) => (
              <li key={row.studentId}>
                <Link href={`/students/${row.studentId}`} className="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-brand-50/50">
                  <span className="w-5 text-center font-display text-[13px] font-bold text-faint tabular-nums">{index + 1}</span>
                  <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-[13.5px] font-semibold text-ink">{row.fullName}</span>
                    <span className="block truncate font-mono text-[11px] text-muted">{row.studentNo}</span>
                  </span>
                  <span className="hidden w-28 sm:block">
                    <ProgressBar value={row.totalPercent} tone={row.totalPercent !== null && row.totalPercent >= 74 ? "success" : "brand"} height="h-1.5" />
                  </span>
                  <span className="w-11 text-right text-[12.5px] font-semibold tabular-nums text-ink">{row.totalPercent ?? "—"}%</span>
                  <GradeChip grade={row.grade} size="sm" />
                </Link>
              </li>
            ))}
          </ul>
        </Card>

        <Card>
          <CardHead
            icon="alert"
            title="Needs attention"
            subtitle="Low scores or attendance under the 70% requirement"
            action={<Badge tone="danger">{kpis.atRisk + kpis.needsAttention} flagged</Badge>}
          />
          <ul className="divide-y divide-line-soft">
            {data.needsAttention.map((row) => {
              const tone = gradeBand(row.totalPercent).tone;
              return (
                <li key={row.studentId}>
                  <Link href={`/students/${row.studentId}`} className="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-rose-soft/40">
                    <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                    <span className="min-w-0 flex-1">
                      <span className="block truncate text-[13.5px] font-semibold text-ink">{row.fullName}</span>
                      <span className="block truncate text-[11.5px] text-muted">{row.standing.hint}</span>
                    </span>
                    <span className="text-right">
                      <span className="block text-[12.5px] font-semibold tabular-nums text-ink">{row.totalPercent ?? "—"}%</span>
                      <span className={cx("block text-[11px] font-medium tabular-nums", tone === "fail" ? "text-rose" : tone === "weak" ? "text-[#B26A00]" : "text-muted")}>
                        {row.attendancePercent ?? 0}% att.
                      </span>
                    </span>
                    <Badge tone={row.standing.key === "critical" || row.standing.key === "at-risk" ? "danger" : "warning"}>{row.standing.label}</Badge>
                  </Link>
                </li>
              );
            })}
          </ul>
        </Card>
      </div>

      {/* Notices + activity */}
      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHead
            icon="megaphone"
            title="Notice board"
            subtitle="Latest announcements pushed to the section"
            action={<ButtonLink href="/announcements" variant="ghost" size="sm" iconRight="arrowRight">All notices</ButtonLink>}
          />
          <ul className="divide-y divide-line-soft">
            {data.announcements.map((item) => (
              <li key={item.id} className="px-5 py-4">
                <div className="flex flex-wrap items-center gap-2">
                  <Badge tone={CATEGORY_TONE[item.category]}>{item.category}</Badge>
                  {item.pinned ? <Badge tone="gold" icon="pin">Pinned</Badge> : null}
                  <span className="text-[11.5px] text-faint">{formatDateTime(item.publishedAt)}</span>
                </div>
                <p className="mt-1.5 text-[14px] font-semibold leading-snug text-ink">{item.title}</p>
                <p className="mt-1 line-clamp-2 text-[12.5px] leading-relaxed text-muted">{item.body}</p>
              </li>
            ))}
          </ul>
        </Card>

        <Card>
          <CardHead icon="refresh" title="Recent activity" subtitle="Audit trail of your actions on this course" />
          <ol className="relative px-5 py-4">
            <span className="absolute bottom-6 left-[30px] top-6 w-px bg-line" aria-hidden="true" />
            {data.activity.map((entry) => {
              const meta = ACTIVITY_ICON[entry.action] ?? { icon: "info" as const, tone: "bg-[#EEF1F6] text-ink-soft" };
              return (
                <li key={entry.id} className="relative flex gap-3 pb-4 last:pb-0">
                  <span className={cx("z-10 grid h-7 w-7 shrink-0 place-items-center rounded-full ring-4 ring-white", meta.tone)}>
                    <Icon name={meta.icon} className="h-3.5 w-3.5" strokeWidth={2} />
                  </span>
                  <span className="min-w-0 pt-0.5">
                    <span className="block text-[12.5px] font-semibold leading-snug text-ink">{entry.summary ?? entry.action}</span>
                    <span className="block text-[11px] text-faint">{timeAgo(entry.createdAt)}</span>
                  </span>
                </li>
              );
            })}
          </ol>
        </Card>
      </div>
    </div>
  );
}
