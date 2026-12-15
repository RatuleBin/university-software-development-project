"use client";

import Link from "next/link";
import { useState } from "react";
import { Icon, UniversityLogo } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import { BarChart, DonutChart } from "@/components/charts";
import {
  Avatar,
  Badge,
  Button,
  Card,
  CardHead,
  EmptyState,
  GradeChip,
  ProgressBar,
  Skeleton,
  useToast,
} from "@/components/ui";
import { useFetch } from "@/lib/client";
import { cx, downloadCSV, formatDate, formatDateTime } from "@/lib/format";
import type { ResultRow } from "@/lib/gradebook";
import type { Course, CourseSetting } from "@/db/schema";

type ReportData = {
  course: Course | null;
  settings: CourseSetting;
  rows: ResultRow[];
  distribution: Array<{ grade: string; count: number }>;
  standingCounts: Array<{ key: string; count: number }>;
  perSession: Array<{ id: number; date: string; topic: string; percent: number; present: number; late: number; absent: number }>;
  perAssignment: Array<{ id: number; title: string; type: string; totalMarks: number; submitted: number; graded: number; missing: number; average: number | null }>;
  perExam: Array<{ id: number; title: string; component: string; totalMarks: number; marked: number; average: number | null; highest: number | null; lowest: number | null }>;
  componentAverages: { attendance: number | null; coursework: number | null; midterm: number | null; final: number | null; total: number | null };
  atRisk: ResultRow[];
  topPerformers: ResultRow[];
  generatedAt: string;
  teacher: { name: string; designation: string; department: string };
};

const STANDING_META: Record<string, { label: string; color: string }> = {
  outstanding: { label: "Outstanding", color: "#12805C" },
  "on-track": { label: "On Track", color: "#ED1C24" },
  watch: { label: "Needs Attention", color: "#E9A23B" },
  "at-risk": { label: "At Risk", color: "#D1841A" },
  critical: { label: "Critical", color: "#C0334B" },
};

export default function ReportsPage() {
  const toast = useToast();
  const [range, setRange] = useState<8 | 12 | 24>(12);
  const { data, loading, error, reload } = useFetch<ReportData>("/api/reports");

  if (loading) {
    return (
      <div className="space-y-4">
        <Skeleton className="h-20 w-full" />
        <div className="grid gap-4 lg:grid-cols-3">
          <Skeleton className="h-64 lg:col-span-2" />
          <Skeleton className="h-64" />
        </div>
        <Skeleton className="h-72 w-full" />
      </div>
    );
  }

  if (error || !data) {
    return <EmptyState icon="alert" title="Reports unavailable" description={error ?? ""} action={<Button onClick={reload}>Retry</Button>} />;
  }

  const { course, settings } = data;
  const sessions = data.perSession.slice(-range);

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Analytics & compliance"
        title="Course reports"
        description="Consolidated attendance, assessment and risk analytics for the semester — ready to print or export for the department office."
        icon="file"
        actions={
          <>
            <Button
              variant="secondary"
              icon="download"
              onClick={() => {
                downloadCSV(
                  `${course?.code.replace(/\s+/g, "")}_attendance_report.csv`,
                  data.perSession.map((s) => ({
                    Date: s.date,
                    Topic: s.topic,
                    Present: s.present,
                    Late: s.late,
                    Absent: s.absent,
                    "Attendance %": s.percent,
                  })),
                );
                toast.push("Attendance report exported", "success");
              }}
            >
              Attendance CSV
            </Button>
            <Button
              variant="secondary"
              icon="download"
              onClick={() => {
                downloadCSV(
                  `${course?.code.replace(/\s+/g, "")}_performance_report.csv`,
                  data.rows.map((row) => ({
                    "Student ID": row.studentNo,
                    Name: row.fullName,
                    Status: row.status,
                    "Attendance %": row.attendancePercent ?? "",
                    "Coursework %": row.courseworkPercent ?? "",
                    "Midterm %": row.midtermPercent ?? "",
                    "Final %": row.finalPercent ?? "",
                    "Total %": row.totalPercent ?? "",
                    Grade: row.grade,
                    Point: row.point,
                    Standing: row.standing.label,
                  })),
                );
                toast.push("Performance report exported", "success");
              }}
            >
              Performance CSV
            </Button>
            <Button icon="print" onClick={() => window.print()}>
              Print report
            </Button>
          </>
        }
      />

      {/* Printable letterhead */}
      <Card className="overflow-hidden">
        <div className="grid-texture relative bg-brand-950 px-6 py-5">
          <div className="relative flex flex-wrap items-center justify-between gap-4">
            <div className="flex items-center gap-4">
              <span className="shrink-0 rounded-lg bg-white p-1.5 shadow-card">
                <UniversityLogo className="h-auto w-[150px]" />
              </span>
              <div>
                <p className="font-display text-[16px] font-semibold leading-tight text-white">Official Course Report</p>
                <p className="mt-1 text-[12px] text-brand-200">{data.teacher.department}</p>
                <p className="text-[11px] text-brand-300">cityuniversity.ac.bd</p>
              </div>
            </div>
            <div className="text-right text-[12px] text-brand-200">
              <p className="font-display text-[15px] font-semibold text-white">Semester Performance Report</p>
              <p>
                {course?.code} · {course?.title} · Section {course?.section}
              </p>
              <p>
                {course?.semester} · {course?.academicYear} · {course?.credits} credits
              </p>
              <p className="mt-1 text-brand-300">Generated {formatDateTime(data.generatedAt)}</p>
            </div>
          </div>
        </div>
        <div className="grid gap-4 px-6 py-5 sm:grid-cols-2 lg:grid-cols-5">
          {[
            { label: "Attendance avg", value: data.componentAverages.attendance, weight: settings.attendanceWeight },
            { label: "Coursework avg", value: data.componentAverages.coursework, weight: settings.courseworkWeight },
            { label: "Midterm avg", value: data.componentAverages.midterm, weight: settings.midtermWeight },
            { label: "Final avg", value: data.componentAverages.final, weight: settings.finalWeight },
            { label: "Weighted total", value: data.componentAverages.total, weight: 100 },
          ].map((item) => (
            <div key={item.label} className="rounded-xl border border-line bg-surface-alt p-3.5">
              <p className="text-[10.5px] font-bold uppercase tracking-[0.09em] text-faint">{item.label}</p>
              <p className="mt-1 font-display text-[24px] font-semibold leading-none tabular-nums text-ink">
                {item.value === null ? "—" : `${item.value}%`}
              </p>
              <ProgressBar value={item.value} className="mt-2.5" tone={item.label === "Weighted total" ? "brand" : "success"} height="h-1.5" />
              <p className="mt-1.5 text-[11px] text-muted">weight {item.weight}%</p>
            </div>
          ))}
        </div>
      </Card>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHead
            icon="calendar"
            title="Attendance by class"
            subtitle="Percentage present (late arrivals weighted at 75%)"
            action={
              <div className="flex rounded-xl border border-line bg-surface-alt p-1">
                {([8, 12, 24] as const).map((value) => (
                  <button
                    key={value}
                    type="button"
                    onClick={() => setRange(value)}
                    className={cx(
                      "rounded-lg px-2.5 py-1 text-[12px] font-semibold transition-all",
                      range === value ? "bg-white text-brand-700 shadow-[0_1px_3px_rgba(13,27,42,0.12)]" : "text-muted hover:text-ink",
                    )}
                  >
                    Last {value}
                  </button>
                ))}
              </div>
            }
          />
          <div className="px-5 py-5">
            {sessions.length > 0 ? (
              <BarChart
                height={210}
                valueSuffix="%"
                data={sessions.map((s) => ({
                  label: formatDate(s.date, { day: "2-digit", month: "short" }),
                  value: s.percent,
                  color: s.percent >= 80 ? "#22A077" : s.percent >= 70 ? "#ED1C24" : s.percent >= 60 ? "#E9A23B" : "#C0334B",
                  hint: `${s.topic} — ${s.present} present, ${s.late} late, ${s.absent} absent`,
                }))}
              />
            ) : (
              <p className="py-12 text-center text-[13px] text-muted">No completed classes recorded yet.</p>
            )}
          </div>
        </Card>

        <Card>
          <CardHead icon="target" title="Student standing" subtitle="Distribution across performance bands" />
          <div className="px-5 py-5">
            <DonutChart
              size={150}
              thickness={18}
              data={data.standingCounts
                .filter((s) => s.count > 0)
                .map((s) => ({ label: STANDING_META[s.key]?.label ?? s.key, value: s.count, color: STANDING_META[s.key]?.color }))}
            />
          </div>
          <div className="border-t border-line-soft px-5 py-3.5 text-[12px] text-muted">
            <p className="flex items-center justify-between">
              <span>Eligible for final exam</span>
              <strong className="tabular-nums text-ink">
                {data.rows.filter((r) => (r.attendancePercent ?? 0) >= settings.minAttendancePercent).length}/{data.rows.length}
              </strong>
            </p>
            <p className="mt-1 text-[11.5px] text-faint">
              Students must hold at least {settings.minAttendancePercent}% attendance to sit the final examination.
            </p>
          </div>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHead icon="clipboard" title="Coursework performance" subtitle="Average score per published assignment" />
          <div className="space-y-3 px-5 py-4">
            {data.perAssignment.length === 0 ? (
              <p className="py-8 text-center text-[13px] text-muted">No assignments published yet.</p>
            ) : (
              data.perAssignment.map((item) => (
                <div key={item.id}>
                  <div className="flex items-center justify-between gap-3">
                    <Link href={`/assignments/${item.id}`} className="min-w-0 truncate text-[13px] font-semibold text-ink hover:text-brand-600">
                      {item.title}
                    </Link>
                    <span className="shrink-0 text-[12px] font-semibold tabular-nums text-ink">{item.average === null ? "—" : `${item.average}%`}</span>
                  </div>
                  <ProgressBar value={item.average} className="mt-1.5" tone={item.average !== null && item.average >= 60 ? "success" : item.average !== null && item.average >= 40 ? "warning" : "danger"} />
                  <p className="mt-1 text-[11px] text-faint">
                    {item.submitted} submitted · {item.graded} graded · {item.missing} missing · out of {item.totalMarks}
                  </p>
                </div>
              ))
            )}
          </div>
        </Card>

        <Card>
          <CardHead icon="award" title="Examination performance" subtitle="Class statistics per examination" />
          <div className="px-5 py-4">
            {data.perExam.length === 0 ? (
              <p className="py-8 text-center text-[13px] text-muted">No examinations scheduled yet.</p>
            ) : (
              <BarChart
                height={180}
                valueSuffix="%"
                data={data.perExam.map((exam) => ({
                  label: exam.title.length > 14 ? `${exam.title.slice(0, 13)}…` : exam.title,
                  value: exam.average ?? 0,
                  color: exam.component === "final" ? "#7B3FA0" : exam.component === "midterm" ? "#ED1C24" : "#E9A23B",
                  hint: `${exam.title}: average ${exam.average ?? "—"}%, highest ${exam.highest ?? "—"}%, lowest ${exam.lowest ?? "—"}% (${exam.marked}/${exam.totalMarks})`,
                }))}
              />
            )}
            <ul className="mt-4 space-y-2 border-t border-line-soft pt-3">
              {data.perExam.map((exam) => (
                <li key={exam.id} className="flex items-center justify-between gap-3 text-[12.5px]">
                  <span className="min-w-0 truncate font-medium text-ink-soft">{exam.title}</span>
                  <span className="flex shrink-0 items-center gap-2 text-muted">
                    <Badge tone={exam.component === "final" ? "violet" : exam.component === "midterm" ? "brand" : "gold"}>{exam.component}</Badge>
                    <span className="tabular-nums">
                      avg {exam.average ?? "—"}% · high {exam.highest ?? "—"} · low {exam.lowest ?? "—"}
                    </span>
                  </span>
                </li>
              ))}
            </ul>
          </div>
        </Card>
      </div>

      <Card>
        <CardHead
          icon="alert"
          title="At-risk register"
          subtitle="Students failing the attendance requirement or scoring below 40%"
          action={<Badge tone="danger">{data.atRisk.length} flagged</Badge>}
        />
        {data.atRisk.length === 0 ? (
          <EmptyState icon="check" title="Every student is on track" description="No student currently breaches the attendance or performance threshold." />
        ) : (
          <div className="scrollbar-slim overflow-x-auto">
            <table className="w-full min-w-[820px] text-left text-[13px]">
              <thead className="bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                <tr>
                  <th className="px-5 py-2.5">Student</th>
                  <th className="px-3 py-2.5">Attendance</th>
                  <th className="px-3 py-2.5">Coursework</th>
                  <th className="px-3 py-2.5">Midterm</th>
                  <th className="px-3 py-2.5">Total</th>
                  <th className="px-3 py-2.5">Reason</th>
                  <th className="px-5 py-2.5 text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                {data.atRisk.map((row) => {
                  const lowAttendance = (row.attendancePercent ?? 0) < settings.minAttendancePercent;
                  const lowScore = (row.totalPercent ?? 0) < 40;
                  return (
                    <tr key={row.studentId} className="border-t border-line-soft hover:bg-rose-soft/30">
                      <td className="px-5 py-2.5">
                        <Link href={`/students/${row.studentId}`} className="flex items-center gap-2.5">
                          <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                          <span className="min-w-0">
                            <span className="block truncate font-semibold text-ink hover:text-brand-600">{row.fullName}</span>
                            <span className="block font-mono text-[11px] text-muted">{row.studentNo}</span>
                          </span>
                        </Link>
                      </td>
                      <td className="px-3 py-2.5">
                        <span className={cx("font-semibold tabular-nums", lowAttendance ? "text-rose" : "text-ink-soft")}>
                          {row.attendancePercent ?? "—"}%
                        </span>
                        <span className="block text-[11px] text-faint">
                          {row.present}P · {row.late}L · {row.absent}A
                        </span>
                      </td>
                      <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.courseworkPercent ?? "—"}%</td>
                      <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.midtermPercent ?? "—"}%</td>
                      <td className="px-3 py-2.5">
                        <span className="flex items-center gap-2">
                          <span className="font-semibold tabular-nums text-ink">{row.totalPercent ?? "—"}%</span>
                          <GradeChip grade={row.grade} size="sm" />
                        </span>
                      </td>
                      <td className="px-3 py-2.5">
                        <div className="flex flex-wrap gap-1">
                          {lowAttendance ? <Badge tone="danger">attendance</Badge> : null}
                          {lowScore ? <Badge tone="danger">below 40%</Badge> : null}
                          {row.status !== "active" ? <Badge tone="warning">{row.status}</Badge> : null}
                        </div>
                      </td>
                      <td className="px-5 py-2.5 text-right">
                        <Link
                          href={`/students/${row.studentId}`}
                          className="inline-flex items-center gap-1 text-[12px] font-semibold text-brand-600 hover:text-brand-800"
                        >
                          Review profile
                          <Icon name="chevronRight" className="h-3.5 w-3.5" strokeWidth={2.2} />
                        </Link>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      <div className="grid gap-4 lg:grid-cols-[1fr_360px]">
        <Card className="p-6">
          <div className="grid gap-8 sm:grid-cols-2">
            <div className="border-t-2 border-ink/70 pt-2">
              <p className="text-[13px] font-semibold text-ink">{data.teacher.name}</p>
              <p className="text-[11.5px] text-muted">Course Teacher · {data.teacher.designation}</p>
              <p className="text-[11.5px] text-faint">Signature &amp; date</p>
            </div>
            <div className="border-t-2 border-ink/70 pt-2">
              <p className="text-[13px] font-semibold text-ink">Head of Department</p>
              <p className="text-[11.5px] text-muted">{data.teacher.department}</p>
              <p className="text-[11.5px] text-faint">Signature &amp; date</p>
            </div>
          </div>
          <p className="mt-6 text-[11.5px] leading-relaxed text-faint">
            This report was generated electronically from the City University Bangladesh faculty course console and is valid
            without a seal. Component weights: attendance {settings.attendanceWeight}%, coursework {settings.courseworkWeight}%,
            midterm {settings.midtermWeight}%, final {settings.finalWeight}%.
          </p>
        </Card>

        <Card>
          <CardHead icon="trending" title="Top performers" subtitle="Highest weighted totals in the section" />
          <ul className="divide-y divide-line-soft">
            {data.topPerformers.map((row, index) => (
              <li key={row.studentId} className="flex items-center gap-3 px-5 py-3">
                <span className="w-5 text-center font-display text-[13px] font-bold tabular-nums text-faint">{index + 1}</span>
                <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-[13px] font-semibold text-ink">{row.fullName}</span>
                  <span className="block font-mono text-[11px] text-muted">{row.studentNo}</span>
                </span>
                <span className="text-[12.5px] font-semibold tabular-nums text-ink">{row.totalPercent ?? "—"}%</span>
                <GradeChip grade={row.grade} size="sm" />
              </li>
            ))}
          </ul>
        </Card>
      </div>
    </div>
  );
}
