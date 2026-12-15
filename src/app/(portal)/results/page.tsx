"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { Icon } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import {
  Avatar,
  Badge,
  Button,
  Card,
  CardHead,
  EmptyState,
  GradeChip,
  ProgressBar,
  SearchInput,
  Segmented,
  Skeleton,
  Toggle,
  useToast,
  type Tone,
} from "@/components/ui";
import { mutate, useFetch } from "@/lib/client";
import { cx, downloadCSV } from "@/lib/format";
import { GRADE_SCALE } from "@/lib/grades";
import type { ResultRow } from "@/lib/gradebook";
import type { Assignment, Course, CourseSetting, Exam } from "@/db/schema";

type ResultsData = {
  course: Course | null;
  settings: CourseSetting;
  rows: ResultRow[];
  distribution: Array<{ grade: string; count: number }>;
  assignments: Assignment[];
  exams: Exam[];
  summary: { average: number | null; highest: number | null; lowest: number | null; passRate: number | null; gpAverage: number | null };
};

const STANDING_TONE: Record<string, Tone> = {
  outstanding: "success",
  "on-track": "brand",
  watch: "warning",
  "at-risk": "danger",
  critical: "danger",
};

type SortKey = "roll" | "name" | "attendance" | "coursework" | "midterm" | "final" | "total" | "grade";

export default function ResultsPage() {
  const toast = useToast();
  const [refresh, setRefresh] = useState(0);
  const [query, setQuery] = useState("");
  const [sort, setSort] = useState<SortKey>("roll");
  const [view, setView] = useState<"sheet" | "scale">("sheet");
  const [publishing, setPublishing] = useState(false);
  const { data, loading, error, reload } = useFetch<ResultsData>("/api/results", refresh);

  const rows = useMemo(() => {
    if (!data) return [];
    const q = query.trim().toLowerCase();
    const list = data.rows.filter(
      (row) => !q || row.fullName.toLowerCase().includes(q) || row.studentNo.includes(q),
    );
    const rank = (row: ResultRow) => {
      switch (sort) {
        case "name":
          return row.fullName;
        case "attendance":
          return row.attendancePercent ?? -1;
        case "coursework":
          return row.courseworkPercent ?? -1;
        case "midterm":
          return row.midtermPercent ?? -1;
        case "final":
          return row.finalPercent ?? -1;
        case "total":
          return row.totalPercent ?? -1;
        case "grade":
          return -row.point;
        default:
          return row.studentNo;
      }
    };
    return [...list].sort((a, b) => {
      const ra = rank(a);
      const rb = rank(b);
      if (typeof ra === "string" && typeof rb === "string") return sort === "name" ? ra.localeCompare(rb) : ra.localeCompare(rb);
      return (rb as number) - (ra as number);
    });
  }, [data, query, sort]);

  async function togglePublish() {
    if (!data) return;
    setPublishing(true);
    try {
      await mutate("/api/settings", "PATCH", { resultsPublished: !data.settings.resultsPublished });
      toast.push(data.settings.resultsPublished ? "Results hidden from students" : "Results published to students", "success");
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to update publication state", "danger");
    } finally {
      setPublishing(false);
    }
  }

  function exportSheet() {
    if (!data) return;
    downloadCSV(
      `${data.course?.code.replace(/\s+/g, "")}_result_sheet.csv`,
      rows.map((row, index) => ({
        SL: index + 1,
        "Student ID": row.studentNo,
        Name: row.fullName,
        Programme: row.program ?? "",
        "Attendance %": row.attendancePercent ?? "",
        "Coursework %": row.courseworkPercent ?? "",
        "Midterm %": row.midtermPercent ?? "",
        "Final %": row.finalPercent ?? "",
        "Total %": row.totalPercent ?? "",
        Grade: row.grade,
        "Grade Point": row.point,
        Standing: row.standing.label,
      })),
    );
    toast.push("Result sheet exported", "success");
  }

  const maxDistribution = Math.max(1, ...(data?.distribution.map((d) => d.count) ?? [1]));

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Semester result"
        title="Result sheet"
        description="Weighted assessment outcome for every student, computed with the City University 4.00 grading scale."
        icon="chart"
        actions={
          <>
            <Segmented
              value={view}
              onChange={setView}
              options={[
                { value: "sheet", label: "Result sheet", icon: "chart" },
                { value: "scale", label: "Grading scale", icon: "layers" },
              ]}
            />
            <Button variant="secondary" icon="download" onClick={exportSheet}>
              Export CSV
            </Button>
            <Button variant="secondary" icon="print" onClick={() => window.print()}>
              Print
            </Button>
          </>
        }
      />

      {loading ? (
        <div className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            {Array.from({ length: 5 }).map((_, i) => (
              <Skeleton key={i} className="h-24 w-full" />
            ))}
          </div>
          <Skeleton className="h-[420px] w-full" />
        </div>
      ) : error || !data ? (
        <EmptyState icon="alert" title="Result sheet unavailable" description={error ?? ""} action={<Button onClick={() => { setRefresh(n => n + 1); reload(); }}>Retry</Button>} />
      ) : (
        <>
          <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            {[
              { label: "Class average", value: data.summary.average === null ? "—" : `${data.summary.average}%`, hint: `${data.rows.length} students assessed`, icon: "award" as const, tone: "bg-brand-50 text-brand-600" },
              { label: "Grade point avg", value: data.summary.gpAverage?.toFixed(2) ?? "—", hint: "out of 4.00", icon: "target" as const, tone: "bg-jade-50 text-jade-600" },
              { label: "Pass rate", value: data.summary.passRate === null ? "—" : `${data.summary.passRate}%`, hint: "40% and above", icon: "check" as const, tone: "bg-gold-50 text-gold-600" },
              { label: "Highest score", value: data.summary.highest === null ? "—" : `${data.summary.highest}%`, hint: "top of the section", icon: "trending" as const, tone: "bg-[#F2ECFB] text-[#6B3E9E]" },
              { label: "Lowest score", value: data.summary.lowest === null ? "—" : `${data.summary.lowest}%`, hint: "requires support", icon: "alert" as const, tone: "bg-rose-soft text-rose" },
            ].map((item) => (
              <div key={item.label} className="flex items-center gap-3 rounded-2xl border border-line bg-surface px-4 py-3.5">
                <span className={cx("grid h-10 w-10 shrink-0 place-items-center rounded-xl", item.tone)}>
                  <Icon name={item.icon} className="h-[18px] w-[18px]" strokeWidth={1.9} />
                </span>
                <span className="min-w-0">
                  <span className="block font-display text-[21px] font-semibold leading-tight tabular-nums text-ink">{item.value}</span>
                  <span className="block text-[11.5px] font-semibold uppercase tracking-wide text-muted">{item.label}</span>
                  <span className="block truncate text-[11px] text-faint">{item.hint}</span>
                </span>
              </div>
            ))}
          </div>

          <div className="grid gap-4 lg:grid-cols-[1fr_320px]">
            <Card className="overflow-hidden">
              <CardHead
                icon="file"
                title={`${data.course?.code ?? ""} · ${data.course?.title ?? ""} — Section ${data.course?.section ?? "A"}`}
                subtitle={`${data.course?.semester} · ${data.course?.academicYear} · Credits ${data.course?.credits ?? 3}`}
                action={
                  <Badge tone={data.settings.resultsPublished ? "success" : "warning"} dot>
                    {data.settings.resultsPublished ? "published" : "draft"}
                  </Badge>
                }
              />
              <div className="flex flex-wrap items-center gap-3 border-b border-line-soft bg-surface-alt px-4 py-3">
                <SearchInput value={query} onChange={setQuery} placeholder="Search student…" className="min-w-[200px] flex-1" />
                <div className="flex flex-wrap items-center gap-2 text-[11.5px] font-semibold text-muted">
                  <span>Sort by</span>
                  {(
                    [
                      ["roll", "ID"],
                      ["name", "Name"],
                      ["attendance", "Attendance"],
                      ["coursework", "Coursework"],
                      ["midterm", "Midterm"],
                      ["final", "Final"],
                      ["total", "Total"],
                    ] as Array<[SortKey, string]>
                  ).map(([key, label]) => (
                    <button
                      key={key}
                      type="button"
                      onClick={() => setSort(key)}
                      className={cx(
                        "rounded-lg border px-2.5 py-1 transition-colors",
                        sort === key ? "border-brand-300 bg-brand-50 text-brand-700" : "border-line bg-white text-muted hover:text-ink",
                      )}
                    >
                      {label}
                    </button>
                  ))}
                </div>
              </div>

              <div className="scrollbar-slim overflow-x-auto">
                <table className="w-full min-w-[1000px] text-left text-[13px]">
                  <thead className="bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                    <tr>
                      <th className="w-12 px-4 py-2.5">SL</th>
                      <th className="px-2 py-2.5">Student</th>
                      <th className="px-3 py-2.5">Attendance ({data.settings.attendanceWeight}%)</th>
                      <th className="px-3 py-2.5">Coursework ({data.settings.courseworkWeight}%)</th>
                      <th className="px-3 py-2.5">Midterm ({data.settings.midtermWeight}%)</th>
                      <th className="px-3 py-2.5">Final ({data.settings.finalWeight}%)</th>
                      <th className="px-3 py-2.5">Total</th>
                      <th className="px-3 py-2.5">Grade</th>
                      <th className="px-3 py-2.5">Point</th>
                      <th className="px-4 py-2.5">Standing</th>
                    </tr>
                  </thead>
                  <tbody>
                    {rows.map((row, index) => (
                      <tr key={row.studentId} className={cx("border-t border-line-soft hover:bg-brand-50/30", row.status === "withdrawn" && "opacity-55")}>
                        <td className="px-4 py-2.5 text-[11.5px] font-semibold tabular-nums text-faint">{index + 1}</td>
                        <td className="px-2 py-2.5">
                          <Link href={`/students/${row.studentId}`} className="flex items-center gap-2.5">
                            <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                            <span className="min-w-0">
                              <span className="block truncate font-semibold text-ink hover:text-brand-600">{row.fullName}</span>
                              <span className="block font-mono text-[11px] text-muted">{row.studentNo}</span>
                            </span>
                          </Link>
                        </td>
                        <td className="px-3 py-2.5">
                          <span className="flex items-center gap-2">
                            <ProgressBar
                              value={row.attendancePercent}
                              tone={(row.attendancePercent ?? 0) >= data.settings.minAttendancePercent ? "success" : "danger"}
                              height="h-1.5"
                              className="w-12"
                            />
                            <span className="tabular-nums text-ink-soft">{row.attendancePercent ?? "—"}</span>
                          </span>
                        </td>
                        <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.courseworkPercent ?? "—"}</td>
                        <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.midtermPercent ?? "—"}</td>
                        <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.finalPercent ?? "—"}</td>
                        <td className="px-3 py-2.5 font-semibold tabular-nums text-ink">{row.totalPercent ?? "—"}</td>
                        <td className="px-3 py-2.5">
                          <GradeChip grade={row.grade} size="sm" />
                        </td>
                        <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.point.toFixed(2)}</td>
                        <td className="px-4 py-2.5">
                          <Badge tone={STANDING_TONE[row.standing.key]}>{row.standing.label}</Badge>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <div className="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft px-4 py-3 text-[12px] text-muted">
                <span>
                  Weighted total = Σ(component % × weight) ÷ Σ(active weights). Components without data are excluded until marks exist.
                </span>
                <span className="font-semibold text-ink">{rows.length} row(s)</span>
              </div>
            </Card>

            <div className="space-y-4">
              <Card>
                <CardHead icon="chart" title="Grade distribution" subtitle="Students per letter grade" />
                <div className="space-y-2 px-5 py-4">
                  {data.distribution.map((item) => (
                    <div key={item.grade} className="flex items-center gap-2.5">
                      <span className="w-7 text-[12px] font-bold text-ink">{item.grade}</span>
                      <div className="h-3 flex-1 overflow-hidden rounded-full bg-[#EDF0F6]">
                        <div
                          className="h-full rounded-full bg-brand-500 transition-[width] duration-700"
                          style={{ width: `${(item.count / maxDistribution) * 100}%` }}
                        />
                      </div>
                      <span className="w-6 text-right text-[12px] font-semibold tabular-nums text-muted">{item.count}</span>
                    </div>
                  ))}
                </div>
              </Card>

              <Card>
                <CardHead icon="shield" title="Publication control" subtitle="Student visibility of the result sheet" />
                <div className="space-y-3 p-4">
                  <Toggle
                    checked={data.settings.resultsPublished}
                    onChange={togglePublish}
                    label="Publish results to students"
                    description="Students can view their grade and component breakdown on the student portal."
                  />
                  {publishing ? <p className="text-[12px] text-muted">Updating…</p> : null}
                  <div className="rounded-xl border border-line-soft bg-surface-alt p-3 text-[12px] leading-relaxed text-muted">
                    <p className="font-semibold text-ink">Assessment weights</p>
                    <ul className="mt-1.5 space-y-1">
                      <li className="flex justify-between"><span>Attendance</span><span className="tabular-nums font-semibold text-ink">{data.settings.attendanceWeight}%</span></li>
                      <li className="flex justify-between"><span>Coursework</span><span className="tabular-nums font-semibold text-ink">{data.settings.courseworkWeight}%</span></li>
                      <li className="flex justify-between"><span>Midterm</span><span className="tabular-nums font-semibold text-ink">{data.settings.midtermWeight}%</span></li>
                      <li className="flex justify-between"><span>Final</span><span className="tabular-nums font-semibold text-ink">{data.settings.finalWeight}%</span></li>
                    </ul>
                  </div>
                </div>
              </Card>
            </div>
          </div>

          {view === "scale" ? (
            <Card>
              <CardHead icon="layers" title="City University grading scale" subtitle="Percentage bands, letter grades and grade points (UGC standard)" />
              <div className="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-5">
                {GRADE_SCALE.map((band) => (
                  <div key={band.grade} className="rounded-xl border border-line bg-surface-alt p-3.5">
                    <div className="flex items-center justify-between">
                      <GradeChip grade={band.grade} />
                      <span className="font-display text-[15px] font-semibold tabular-nums text-ink">{band.point.toFixed(2)}</span>
                    </div>
                    <p className="mt-2 text-[12px] font-semibold text-ink-soft">
                      {Math.ceil(band.min)}% – {Math.floor(band.max)}%
                    </p>
                    <p className="text-[11.5px] text-muted">{band.label}</p>
                    <p className="mt-1.5 text-[11px] text-faint">
                      {data.distribution.find((d) => d.grade === band.grade)?.count ?? 0} student(s)
                    </p>
                  </div>
                ))}
              </div>
            </Card>
          ) : null}
        </>
      )}
    </div>
  );
}
