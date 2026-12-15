"use client";

import { useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { Icon } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import {
  Avatar,
  Badge,
  Button,
  Card,
  EmptyState,
  GradeChip,
  ProgressBar,
  SearchInput,
  Segmented,
  Skeleton,
  useToast,
  type Tone,
} from "@/components/ui";
import { api, useFetch } from "@/lib/client";
import { cx, downloadCSV, formatDateTime } from "@/lib/format";
import { letterGrade } from "@/lib/grades";
import type { Assignment, Student, Submission } from "@/db/schema";

type SheetRow = { student: Student; submission: Submission | null };
type SheetData = {
  assignment: Assignment;
  sheet: SheetRow[];
  stats: { enrolled: number; submitted: number; graded: number; average: number | null; highest: number | null; lowest: number | null };
};

type Draft = { status: string; obtainedMarks: string; feedback: string };

const STATUS_TONE: Record<string, Tone> = {
  graded: "success",
  submitted: "brand",
  late: "warning",
  returned: "violet",
  not_submitted: "danger",
};

export default function AssignmentSheetPage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const toast = useToast();
  const id = params?.id ?? "";
  const { data, loading, error, reload } = useFetch<SheetData>(id ? `/api/assignments/${id}` : null);

  const [draft, setDraft] = useState<Record<number, Draft>>({});
  const [filter, setFilter] = useState<"all" | "graded" | "pending" | "missing">("all");
  const [query, setQuery] = useState("");
  const [saving, setSaving] = useState(false);
  const [dirty, setDirty] = useState(false);

  useEffect(() => {
    if (!data) return;
    const next: Record<number, Draft> = {};
    for (const row of data.sheet) {
      next[row.student.id] = {
        status: row.submission?.status ?? "not_submitted",
        obtainedMarks: row.submission?.obtainedMarks !== null && row.submission?.obtainedMarks !== undefined ? String(row.submission.obtainedMarks) : "",
        feedback: row.submission?.feedback ?? "",
      };
    }
    setDraft(next);
    setDirty(false);
  }, [data]);

  const rows = useMemo(() => {
    if (!data) return [];
    const q = query.trim().toLowerCase();
    return data.sheet.filter((row) => {
      const entry = draft[row.student.id];
      const graded = Boolean(entry?.obtainedMarks);
      const missing = entry?.status === "not_submitted" && !graded;
      const pending = !graded && !missing;
      if (filter === "graded" && !graded) return false;
      if (filter === "pending" && !pending) return false;
      if (filter === "missing" && !missing) return false;
      if (!q) return true;
      return row.student.fullName.toLowerCase().includes(q) || row.student.studentNo.includes(q);
    });
  }, [data, draft, filter, query]);

  const liveStats = useMemo(() => {
    if (!data) return { graded: 0, submitted: 0, missing: 0, average: null as number | null };
    const entries = Object.values(draft);
    const marks = entries
      .filter((e) => e.obtainedMarks !== "" && Number.isFinite(Number(e.obtainedMarks)))
      .map((e) => (Number(e.obtainedMarks) / data.assignment.totalMarks) * 100);
    return {
      graded: marks.length,
      submitted: entries.filter((e) => e.status !== "not_submitted" || e.obtainedMarks !== "").length,
      missing: entries.filter((e) => e.status === "not_submitted" && e.obtainedMarks === "").length,
      average: marks.length ? Math.round((marks.reduce((a, b) => a + b, 0) / marks.length) * 10) / 10 : null,
    };
  }, [data, draft]);

  function update(studentId: number, patch: Partial<Draft>) {
    setDirty(true);
    setDraft((prev) => ({ ...prev, [studentId]: { ...prev[studentId], ...patch } }));
  }

  async function saveAll() {
    if (!data) return;
    setSaving(true);
    try {
      const entries = Object.entries(draft).map(([studentId, value]) => ({
        studentId: Number(studentId),
        status: value.status,
        obtainedMarks: value.obtainedMarks === "" ? null : Number(value.obtainedMarks),
        feedback: value.feedback || null,
      }));
      await api(`/api/assignments/${id}/grade`, { method: "POST", body: JSON.stringify({ entries }) });
      toast.push(`Saved ${entries.length} submission records`, "success");
      setDirty(false);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save grades", "danger");
    } finally {
      setSaving(false);
    }
  }

  function markAllSubmitted() {
    if (!data) return;
    setDirty(true);
    setDraft((prev) => {
      const next = { ...prev };
      for (const key of Object.keys(next)) {
        if (next[Number(key)].status === "not_submitted") next[Number(key)] = { ...next[Number(key)], status: "submitted" };
      }
      return next;
    });
    toast.push("All pending students marked as submitted", "brand");
  }

  if (loading) {
    return (
      <div className="space-y-4">
        <Skeleton className="h-20 w-full" />
        <Skeleton className="h-[520px] w-full" />
      </div>
    );
  }

  if (error || !data) {
    return (
      <EmptyState
        icon="alert"
        title="Assignment unavailable"
        description={error ?? "This assignment may have been deleted."}
        action={<Button onClick={() => router.push("/assignments")}>Back to assignments</Button>}
      />
    );
  }

  const { assignment } = data;

  return (
    <div className="space-y-5">
      <div className="flex items-center gap-2 text-[12.5px] text-muted">
        <Link href="/assignments" className="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-800">
          <Icon name="chevronLeft" className="h-3.5 w-3.5" strokeWidth={2.2} />
          Assignments
        </Link>
        <span>/</span>
        <span className="truncate">{assignment.title}</span>
      </div>

      <PageHeader
        eyebrow={`${assignment.type.replace("_", " ")} · ${assignment.totalMarks} marks`}
        title={assignment.title}
        description={`${assignment.description ?? ""}`}
        icon="clipboard"
        actions={
          <>
            <Button
              variant="secondary"
              icon="download"
              onClick={() =>
                downloadCSV(
                  `${assignment.title.replace(/\W+/g, "_")}_marks.csv`,
                  data.sheet.map((row) => ({
                    "Student ID": row.student.studentNo,
                    Name: row.student.fullName,
                    Status: draft[row.student.id]?.status ?? row.submission?.status ?? "not_submitted",
                    "Submitted at": row.submission?.submittedAt ? formatDateTime(row.submission.submittedAt) : "",
                    "Obtained marks": draft[row.student.id]?.obtainedMarks ?? "",
                    "Out of": assignment.totalMarks,
                    Grade: draft[row.student.id]?.obtainedMarks
                      ? letterGrade((Number(draft[row.student.id].obtainedMarks) / assignment.totalMarks) * 100)
                      : "",
                    Feedback: draft[row.student.id]?.feedback ?? "",
                  })),
                )
              }
            >
              Export marks
            </Button>
            <Button icon="save" loading={saving} disabled={!dirty} onClick={saveAll}>
              {dirty ? "Save grades" : "All changes saved"}
            </Button>
          </>
        }
      />

      <Card>
        <div className="grid gap-4 border-b border-line-soft px-5 py-4 md:grid-cols-4">
          <div>
            <p className="text-[11px] font-bold uppercase tracking-[0.09em] text-faint">Due</p>
            <p className="mt-0.5 text-[13.5px] font-semibold text-ink">{formatDateTime(assignment.dueDate)}</p>
            <Badge tone={new Date(assignment.dueDate).getTime() < Date.now() ? "danger" : "success"} className="mt-1.5">
              {new Date(assignment.dueDate).getTime() < Date.now() ? "closed" : "accepting submissions"}
            </Badge>
          </div>
          <div>
            <p className="text-[11px] font-bold uppercase tracking-[0.09em] text-faint">Submissions</p>
            <p className="mt-0.5 font-display text-[22px] font-semibold tabular-nums text-ink">
              {liveStats.submitted}
              <span className="text-[13px] font-medium text-muted">/{liveStats.submitted + liveStats.missing}</span>
            </p>
            <ProgressBar value={((liveStats.submitted / Math.max(1, liveStats.submitted + liveStats.missing)) * 100)} tone="brand" height="h-1.5" className="mt-1.5" />
          </div>
          <div>
            <p className="text-[11px] font-bold uppercase tracking-[0.09em] text-faint">Graded</p>
            <p className="mt-0.5 font-display text-[22px] font-semibold tabular-nums text-ink">
              {liveStats.graded}
              <span className="text-[13px] font-medium text-muted">/{liveStats.submitted + liveStats.missing}</span>
            </p>
            <ProgressBar value={(liveStats.graded / Math.max(1, liveStats.submitted + liveStats.missing)) * 100} tone="success" height="h-1.5" className="mt-1.5" />
          </div>
          <div>
            <p className="text-[11px] font-bold uppercase tracking-[0.09em] text-faint">Class average</p>
            <p className="mt-0.5 font-display text-[22px] font-semibold tabular-nums text-ink">
              {liveStats.average === null ? "—" : `${liveStats.average}%`}
            </p>
            <p className="mt-1 text-[11.5px] text-faint">Grade {letterGrade(liveStats.average)}</p>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-3 border-b border-line-soft bg-surface-alt px-4 py-3">
          <SearchInput value={query} onChange={setQuery} placeholder="Search student…" className="min-w-[200px] flex-1" />
          <Segmented
            value={filter}
            onChange={setFilter}
            options={[
              { value: "all", label: "All" },
              { value: "pending", label: "To grade" },
              { value: "graded", label: "Graded" },
              { value: "missing", label: "Missing" },
            ]}
          />
          <Button size="sm" variant="secondary" icon="check" onClick={markAllSubmitted}>
            Mark all submitted
          </Button>
        </div>

        {rows.length === 0 ? (
          <EmptyState icon="clipboard" title="No submissions in this view" description="Switch the filter to see the rest of the section." />
        ) : (
          <div className="scrollbar-slim overflow-x-auto">
            <table className="w-full min-w-[900px] text-left text-[13px]">
              <thead className="bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                <tr>
                  <th className="px-4 py-2.5">Student</th>
                  <th className="px-3 py-2.5">Submission</th>
                  <th className="px-3 py-2.5">Received</th>
                  <th className="px-3 py-2.5 w-[150px]">Marks</th>
                  <th className="px-3 py-2.5">Feedback</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => {
                  const entry = draft[row.student.id] ?? { status: "not_submitted", obtainedMarks: "", feedback: "" };
                  const numeric = entry.obtainedMarks === "" ? null : Number(entry.obtainedMarks);
                  const pct = numeric === null ? null : Math.round((numeric / assignment.totalMarks) * 100);
                  return (
                    <tr key={row.student.id} className="border-t border-line-soft align-middle hover:bg-brand-50/25">
                      <td className="px-4 py-2.5">
                        <Link href={`/students/${row.student.id}`} className="flex items-center gap-2.5">
                          <Avatar name={row.student.fullName} sub={row.student.studentNo} size="sm" />
                          <span className="min-w-0">
                            <span className="block truncate font-semibold text-ink hover:text-brand-600">{row.student.fullName}</span>
                            <span className="block font-mono text-[11px] text-muted">{row.student.studentNo}</span>
                          </span>
                        </Link>
                      </td>
                      <td className="px-3 py-2.5">
                        <select
                          value={entry.status}
                          onChange={(e) => update(row.student.id, { status: e.target.value })}
                          className={cx(
                            "h-8 cursor-pointer rounded-lg border px-2 text-[12px] font-semibold capitalize transition-colors focus:outline-none",
                            entry.status === "graded" && "border-jade-100 bg-jade-50 text-jade-600",
                            entry.status === "submitted" && "border-brand-100 bg-brand-50 text-brand-700",
                            entry.status === "late" && "border-gold-100 bg-gold-50 text-gold-600",
                            entry.status === "not_submitted" && "border-[#F6D5DA] bg-rose-soft text-rose",
                            entry.status === "returned" && "border-[#E3D6F5] bg-[#F2ECFB] text-[#6B3E9E]",
                          )}
                        >
                          <option value="not_submitted">not submitted</option>
                          <option value="submitted">submitted</option>
                          <option value="late">late</option>
                          <option value="graded">graded</option>
                          <option value="returned">returned</option>
                        </select>
                        {row.submission?.fileName ? (
                          <span className="mt-1 flex items-center gap-1 text-[11px] text-muted">
                            <Icon name="file" className="h-3 w-3" strokeWidth={2} />
                            <span className="max-w-[150px] truncate">{row.submission.fileName}</span>
                          </span>
                        ) : null}
                      </td>
                      <td className="whitespace-nowrap px-3 py-2.5 text-[11.5px] text-muted">
                        {row.submission?.submittedAt ? formatDateTime(row.submission.submittedAt) : "—"}
                      </td>
                      <td className="px-3 py-2.5">
                        <div className="flex items-center gap-2">
                          <input
                            type="number"
                            min={0}
                            max={assignment.totalMarks}
                            value={entry.obtainedMarks}
                            onChange={(e) => update(row.student.id, { obtainedMarks: e.target.value })}
                            placeholder="—"
                            className="h-8 w-16 rounded-lg border border-line bg-white px-2 text-right text-[13px] font-semibold tabular-nums text-ink focus:border-brand-400 focus:outline-none"
                          />
                          <span className="text-[11.5px] text-faint">/{assignment.totalMarks}</span>
                          <span className={cx("ml-auto text-[12px] font-semibold tabular-nums", pct === null ? "text-faint" : pct >= 40 ? "text-jade-600" : "text-rose")}>
                            {pct === null ? "—" : `${pct}%`}
                          </span>
                          <GradeChip grade={pct === null ? "—" : letterGrade(pct)} size="sm" />
                        </div>
                      </td>
                      <td className="px-3 py-2.5">
                        <input
                          value={entry.feedback}
                          onChange={(e) => update(row.student.id, { feedback: e.target.value })}
                          placeholder="Add feedback for the student…"
                          className="h-8 w-full min-w-[180px] rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink placeholder:text-faint focus:border-brand-400 focus:outline-none"
                        />
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        <div className="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-alt/95 px-4 py-3 backdrop-blur">
          <p className="flex items-center gap-1.5 text-[12px] text-muted">
            <Icon name={dirty ? "alert" : "check"} className={cx("h-3.5 w-3.5", dirty ? "text-gold-500" : "text-jade-500")} strokeWidth={2.2} />
            {dirty ? "You have unsaved changes in this grading sheet" : "Grading sheet is in sync with the database"}
          </p>
          <div className="flex items-center gap-2">
            <Button variant="ghost" size="sm" onClick={() => reload()} disabled={saving}>
              Discard changes
            </Button>
            <Button size="sm" icon="save" loading={saving} disabled={!dirty} onClick={saveAll}>
              Save all grades
            </Button>
          </div>
        </div>
      </Card>

      {assignment.resources ? (
        <Card className="px-5 py-4">
          <p className="flex items-center gap-2 text-[12.5px] text-muted">
            <Icon name="layers" className="h-4 w-4 text-brand-500" strokeWidth={1.9} />
            <span>
              <strong className="text-ink">Resources:</strong> {assignment.resources}
            </span>
          </p>
        </Card>
      ) : null}
    </div>
  );
}
