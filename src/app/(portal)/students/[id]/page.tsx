"use client";

import { useParams, useRouter } from "next/navigation";
import Link from "next/link";
import { useState } from "react";
import { Icon } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import { RadialGauge } from "@/components/charts";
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
  type Tone,
} from "@/components/ui";
import { useFetch } from "@/lib/client";
import { cx, formatDate, formatDateTime, formatTime } from "@/lib/format";
import { letterGrade } from "@/lib/grades";
import type { ResultRow } from "@/lib/gradebook";
import type { Assignment, AttendanceSession, AttendanceRecord, Exam, ExamMark, Student, Submission } from "@/db/schema";

const ATT_TONE: Record<string, Tone> = {
  present: "success",
  late: "warning",
  absent: "danger",
  excused: "info",
};

const SUB_TONE: Record<string, Tone> = {
  graded: "success",
  submitted: "brand",
  late: "warning",
  returned: "violet",
  not_submitted: "danger",
};

type Sheet = {
  student: Student;
  result: ResultRow | null;
  sessions: Array<AttendanceSession & { record: AttendanceRecord | null }>;
  assignments: Array<Assignment & { submission: Submission | null }>;
  exams: Array<Exam & { mark: ExamMark | null }>;
};

export default function StudentProfilePage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const toast = useToast();
  const [tab, setTab] = useState<"attendance" | "coursework" | "exams">("attendance");
  const { data, loading, error } = useFetch<Sheet>(params?.id ? `/api/students/${params.id}` : null);

  if (loading) {
    return (
      <div className="space-y-4">
        <Skeleton className="h-24 w-full" />
        <div className="grid gap-4 lg:grid-cols-3">
          <Skeleton className="h-72 lg:col-span-2" />
          <Skeleton className="h-72" />
        </div>
      </div>
    );
  }

  if (error || !data) {
    return (
      <EmptyState
        icon="alert"
        title="Student record unavailable"
        description={error ?? "The student may have been removed from this section."}
        action={<Button onClick={() => router.push("/students")}>Back to roster</Button>}
      />
    );
  }

  const { student, result } = data;
  const completed = data.sessions.filter((s) => s.status === "completed");
  const info: Array<[string, string]> = [
    ["Student ID", student.studentNo],
    ["Programme", student.program ?? "—"],
    ["Batch", student.batch ?? "—"],
    ["Semester", student.semester ?? "—"],
    ["Section", student.section ?? "—"],
    ["Status", student.status],
    ["Email", student.email ?? "—"],
    ["Mobile", student.phone ?? "—"],
    ["Guardian", student.guardianName ?? "—"],
    ["Guardian mobile", student.guardianPhone ?? "—"],
    ["Blood group", student.bloodGroup ?? "—"],
    ["Address", student.address ?? "—"],
  ];

  return (
    <div className="space-y-5">
      <div className="flex items-center gap-2 text-[12.5px] text-muted">
        <Link href="/students" className="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-800">
          <Icon name="chevronLeft" className="h-3.5 w-3.5" strokeWidth={2.2} />
          Students
        </Link>
        <span>/</span>
        <span className="truncate font-mono">{student.studentNo}</span>
      </div>

      <Card className="overflow-hidden">
        <div className="relative">
          <div
            className="h-24 w-full"
            style={{ background: "linear-gradient(110deg,#191a1c 0%,#4c0d12 55%,#ed1c24 100%)" }}
          />
          <div className="grid-texture absolute inset-0 opacity-40" />
        </div>
        <div className="flex flex-wrap items-end justify-between gap-4 px-5 pb-5">
          <div className="-mt-9 flex items-end gap-4">
            <Avatar name={student.fullName} sub={student.studentNo} size="xl" className="rounded-2xl ring-4 ring-white" />
            <div className="pb-1">
              <div className="flex flex-wrap items-center gap-2">
                <h1 className="font-display text-[22px] font-semibold leading-tight text-ink">{student.fullName}</h1>
                <Badge tone={student.status === "active" ? "success" : "warning"} dot>
                  {student.status}
                </Badge>
                {result ? <GradeChip grade={result.grade} /> : null}
              </div>
              <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[12.5px] text-muted">
                <span className="font-mono">{student.studentNo}</span>
                <span className="inline-flex items-center gap-1">
                  <Icon name="mail" className="h-3.5 w-3.5" strokeWidth={1.9} />
                  {student.email ?? "no email"}
                </span>
                <span className="inline-flex items-center gap-1">
                  <Icon name="phone" className="h-3.5 w-3.5" strokeWidth={1.9} />
                  {student.phone ?? "no phone"}
                </span>
              </p>
            </div>
          </div>
          <div className="flex flex-wrap items-center gap-2 pb-1">
            <Button variant="secondary" size="sm" icon="mail" onClick={() => toast.push(`Draft email opened for ${student.fullName}`, "brand")}>
              Message
            </Button>
            <Button variant="secondary" size="sm" icon="calendar" onClick={() => router.push(`/attendance?student=${student.id}`)}>
              Attendance
            </Button>
            <Button variant="secondary" size="sm" icon="print" onClick={() => window.print()}>
              Print profile
            </Button>
          </div>
        </div>
      </Card>

      <div className="grid gap-4 lg:grid-cols-3">
        {/* Left column */}
        <div className="space-y-4 lg:col-span-2">
          <Card>
            <CardHead
              icon="user"
              title="Personal & academic record"
              subtitle="Information held by the department for this student"
              action={
                <div className="flex items-center gap-2">
                  <span className="text-right">
                    <span className="block text-[10.5px] font-semibold uppercase tracking-wide text-faint">CGPA</span>
                    <span className="block font-display text-[18px] font-semibold tabular-nums text-ink">{student.cgpa?.toFixed(2) ?? "0.00"}</span>
                  </span>
                  <span className="grid h-9 w-9 place-items-center rounded-lg bg-gold-50 text-gold-600">
                    <Icon name="graduation" className="h-4 w-4" strokeWidth={1.9} />
                  </span>
                </div>
              }
            />
            <dl className="grid gap-x-6 gap-y-3 px-5 py-4 sm:grid-cols-2 lg:grid-cols-3">
              {info.map(([label, value]) => (
                <div key={label}>
                  <dt className="text-[10.5px] font-bold uppercase tracking-[0.09em] text-faint">{label}</dt>
                  <dd className={cx("mt-0.5 text-[13px] capitalize", value === "—" ? "text-faint" : "text-ink-soft")}>{value}</dd>
                </div>
              ))}
            </dl>
            {student.notes ? (
              <div className="mx-5 mb-5 rounded-xl border border-gold-100 bg-gold-50 p-4">
                <p className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.1em] text-gold-600">
                  <Icon name="flag" className="h-3.5 w-3.5" strokeWidth={2} />
                  Faculty note
                </p>
                <p className="mt-1.5 text-[13px] leading-relaxed text-ink-soft">{student.notes}</p>
              </div>
            ) : null}
          </Card>

          <Card>
            <CardHead
              icon="layers"
              title="Assessment detail"
              subtitle="Class-by-class attendance, coursework submissions and examination marks"
              action={
                <div className="flex rounded-xl border border-line bg-surface-alt p-1">
                  {([
                    ["attendance", "Attendance"],
                    ["coursework", "Coursework"],
                    ["exams", "Exams"],
                  ] as const).map(([key, label]) => (
                    <button
                      key={key}
                      type="button"
                      onClick={() => setTab(key)}
                      className={cx(
                        "rounded-lg px-3 py-1.5 text-[12.5px] font-semibold transition-all",
                        tab === key ? "bg-white text-brand-700 shadow-[0_1px_3px_rgba(13,27,42,0.12)]" : "text-muted hover:text-ink",
                      )}
                    >
                      {label}
                    </button>
                  ))}
                </div>
              }
            />

            {tab === "attendance" ? (
              <div className="scrollbar-slim max-h-[420px] overflow-y-auto">
                <table className="w-full min-w-[560px] text-left text-[13px]">
                  <thead className="sticky top-0 z-10 bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                    <tr>
                      <th className="px-5 py-2.5">Date</th>
                      <th className="px-3 py-2.5">Topic</th>
                      <th className="px-3 py-2.5">Type</th>
                      <th className="px-3 py-2.5">Status</th>
                      <th className="px-5 py-2.5">Remark</th>
                    </tr>
                  </thead>
                  <tbody>
                    {data.sessions.map((session) => (
                      <tr key={session.id} className="border-t border-line-soft hover:bg-brand-50/30">
                        <td className="whitespace-nowrap px-5 py-2.5 font-medium text-ink">{formatDate(session.date)}</td>
                        <td className="max-w-[260px] truncate px-3 py-2.5 text-ink-soft">{session.topic}</td>
                        <td className="px-3 py-2.5 capitalize text-muted">{session.type}</td>
                        <td className="px-3 py-2.5">
                          {session.record ? (
                            <Badge tone={ATT_TONE[session.record.status]}>{session.record.status}</Badge>
                          ) : (
                            <Badge tone="neutral">{session.status === "completed" ? "unmarked" : "scheduled"}</Badge>
                          )}
                        </td>
                        <td className="px-5 py-2.5 text-[12px] text-muted">{session.record?.remark ?? "—"}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : null}

            {tab === "coursework" ? (
              <div className="scrollbar-slim max-h-[420px] overflow-y-auto">
                <table className="w-full min-w-[620px] text-left text-[13px]">
                  <thead className="sticky top-0 z-10 bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                    <tr>
                      <th className="px-5 py-2.5">Assessment</th>
                      <th className="px-3 py-2.5">Due</th>
                      <th className="px-3 py-2.5">Status</th>
                      <th className="px-3 py-2.5 text-right">Marks</th>
                      <th className="px-5 py-2.5">Feedback</th>
                    </tr>
                  </thead>
                  <tbody>
                    {data.assignments.map((assignment) => {
                      const sub = assignment.submission;
                      return (
                        <tr key={assignment.id} className="border-t border-line-soft hover:bg-brand-50/30">
                          <td className="max-w-[260px] px-5 py-2.5">
                            <span className="block truncate font-semibold text-ink">{assignment.title}</span>
                            <span className="block text-[11.5px] capitalize text-faint">{assignment.type.replace("_", " ")} · {assignment.totalMarks} marks</span>
                          </td>
                          <td className="whitespace-nowrap px-3 py-2.5 text-muted">{formatDate(assignment.dueDate)}</td>
                          <td className="px-3 py-2.5">
                            <Badge tone={SUB_TONE[sub?.status ?? "not_submitted"]}>{(sub?.status ?? "not_submitted").replace("_", " ")}</Badge>
                          </td>
                          <td className="px-3 py-2.5 text-right font-semibold tabular-nums text-ink">
                            {sub?.obtainedMarks !== null && sub?.obtainedMarks !== undefined
                              ? `${sub.obtainedMarks}/${assignment.totalMarks}`
                              : "—"}
                          </td>
                          <td className="max-w-[220px] truncate px-5 py-2.5 text-[12px] text-muted">{sub?.feedback ?? "—"}</td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            ) : null}

            {tab === "exams" ? (
              <div className="p-5">
                <div className="grid gap-3 sm:grid-cols-2">
                  {data.exams.map((exam) => {
                    const pct = exam.mark?.marks !== null && exam.mark?.marks !== undefined ? Math.round((exam.mark.marks / exam.totalMarks) * 1000) / 10 : null;
                    return (
                      <div key={exam.id} className="rounded-xl border border-line-soft bg-surface-alt p-4">
                        <div className="flex items-start justify-between gap-2">
                          <div className="min-w-0">
                            <p className="truncate text-[13.5px] font-semibold text-ink">{exam.title}</p>
                            <p className="text-[11.5px] capitalize text-muted">
                              {exam.component} · {formatDate(exam.examDate)} · {exam.room ?? "—"}
                            </p>
                          </div>
                          <GradeChip grade={pct === null ? "—" : letterGrade(pct)} size="sm" />
                        </div>
                        <div className="mt-3 flex items-end justify-between">
                          <span className="font-display text-[24px] font-semibold tabular-nums text-ink">
                            {exam.mark?.marks ?? "—"}
                            <span className="text-[13px] font-medium text-muted">/{exam.totalMarks}</span>
                          </span>
                          <span className="text-[12.5px] font-semibold tabular-nums text-brand-600">{pct === null ? "not marked" : `${pct}%`}</span>
                        </div>
                        <ProgressBar value={pct} className="mt-2" tone={pct !== null && pct >= 40 ? "brand" : "danger"} />
                        {exam.mark?.remark ? <p className="mt-2 text-[11.5px] leading-snug text-muted">{exam.mark.remark}</p> : null}
                      </div>
                    );
                  })}
                </div>
              </div>
            ) : null}
          </Card>
        </div>

        {/* Right column */}
        <div className="space-y-4">
          <Card>
            <CardHead icon="target" title="Course standing" subtitle="Weighted score in this subject" />
            <div className="flex flex-col items-center px-5 py-5">
              <RadialGauge
                value={result?.totalPercent ?? 0}
                label={`${result?.totalPercent ?? "—"}%`}
                sublabel={`Grade ${result?.grade ?? "—"} · ${result?.point.toFixed(2)} points`}
                color={(result?.totalPercent ?? 0) >= 40 ? "#ED1C24" : "#C0334B"}
              />
              <div className="mt-2 flex items-center gap-2">
                {result ? <Badge tone={result.standing.key === "on-track" ? "brand" : result.standing.key === "outstanding" ? "success" : "danger"} dot>{result.standing.label}</Badge> : null}
              </div>
              <p className="mt-2 text-center text-[12px] leading-snug text-muted">{result?.standing.hint}</p>
            </div>
            <ul className="space-y-3 border-t border-line-soft px-5 py-4">
              {(result?.components ?? []).map((component) => (
                <li key={component.key}>
                  <div className="flex items-center justify-between text-[12px]">
                    <span className="font-semibold text-ink-soft">{component.label}</span>
                    <span className="tabular-nums text-muted">
                      {component.raw === null ? "no data" : `${Math.round(component.raw * 10) / 10}%`}
                      <span className="ml-1.5 text-faint">×{component.weight}</span>
                    </span>
                  </div>
                  <ProgressBar
                    value={component.raw}
                    className="mt-1.5"
                    height="h-1.5"
                    tone={component.raw === null ? "warning" : component.raw >= 70 ? "success" : component.raw >= 40 ? "brand" : "danger"}
                  />
                </li>
              ))}
            </ul>
          </Card>

          <Card>
            <CardHead icon="calendar" title="Attendance summary" subtitle={`${completed.length} completed classes`} />
            <div className="px-5 py-4">
              <div className="grid grid-cols-2 gap-3">
                {[
                  { label: "Present", value: result?.present ?? 0, tone: "text-jade-600 bg-jade-50" },
                  { label: "Late", value: result?.late ?? 0, tone: "text-gold-600 bg-gold-50" },
                  { label: "Excused", value: result?.excused ?? 0, tone: "text-brand-600 bg-brand-50" },
                  { label: "Absent", value: result?.absent ?? 0, tone: "text-rose bg-rose-soft" },
                ].map((item) => (
                  <div key={item.label} className={cx("rounded-xl px-3 py-2.5", item.tone)}>
                    <p className="font-display text-[20px] font-semibold tabular-nums leading-none">{item.value}</p>
                    <p className="mt-1 text-[11px] font-semibold uppercase tracking-wide opacity-75">{item.label}</p>
                  </div>
                ))}
              </div>
              <div className="mt-4">
                <div className="mb-1.5 flex items-center justify-between text-[12px]">
                  <span className="font-semibold text-ink">Attendance rate</span>
                  <span className="tabular-nums text-muted">{result?.attendancePercent ?? 0}%</span>
                </div>
                <ProgressBar value={result?.attendancePercent ?? 0} tone={(result?.attendancePercent ?? 0) >= 70 ? "success" : "danger"} />
                <p className="mt-2 text-[11.5px] text-muted">
                  Minimum 70% is required to sit the final examination.
                  {(result?.attendancePercent ?? 100) < 70 ? " This student is currently ineligible." : ""}
                </p>
              </div>
            </div>
          </Card>

          <Card>
            <CardHead icon="clock" title="Quick facts" />
            <ul className="divide-y divide-line-soft text-[12.5px]">
              <li className="flex items-center justify-between px-5 py-2.5">
                <span className="text-muted">Enrolled on</span>
                <span className="font-semibold text-ink">{formatDate(student.joinedAt)}</span>
              </li>
              <li className="flex items-center justify-between px-5 py-2.5">
                <span className="text-muted">Submissions graded</span>
                <span className="font-semibold tabular-nums text-ink">
                  {result?.gradedCount ?? 0}/{result?.assignmentCount ?? 0}
                </span>
              </li>
              <li className="flex items-center justify-between px-5 py-2.5">
                <span className="text-muted">Last class</span>
                <span className="font-semibold text-ink">
                  {completed.length ? formatDate(completed[completed.length - 1].date) : "—"} {completed.length ? `· ${formatTime(completed[completed.length - 1].startTime)}` : ""}
                </span>
              </li>
              <li className="flex items-center justify-between px-5 py-2.5">
                <span className="text-muted">Record updated</span>
                <span className="font-semibold text-ink">{formatDateTime(student.updatedAt)}</span>
              </li>
            </ul>
          </Card>
        </div>
      </div>
    </div>
  );
}
