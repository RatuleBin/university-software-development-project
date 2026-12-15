"use client";

import { useEffect, useMemo, useState } from "react";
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
  Field,
  GradeChip,
  Modal,
  ProgressBar,
  SearchInput,
  SelectInput,
  Skeleton,
  TextInput,
  useToast,
  type Tone,
} from "@/components/ui";
import { api, mutate, useFetch } from "@/lib/client";
import { cx, downloadCSV, formatDate } from "@/lib/format";
import { letterGrade } from "@/lib/grades";
import type { Exam, ExamMark, Student } from "@/db/schema";

type ExamRow = Exam & {
  stats: { enrolled: number; marked: number; pending: number; average: number | null; highest: number | null; lowest: number | null };
};

type SheetRow = { student: Student; mark: ExamMark | null };

const COMPONENT_TONE: Record<string, Tone> = {
  coursework: "gold",
  midterm: "brand",
  final: "violet",
};

type FormState = {
  id?: number;
  title: string;
  component: string;
  totalMarks: string;
  examDate: string;
  room: string;
  published: boolean;
};

export default function MarksPage() {
  const toast = useToast();
  const [refresh, setRefresh] = useState(0);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [draft, setDraft] = useState<Record<number, { marks: string; remark: string }>>({});
  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const [query, setQuery] = useState("");
  const [form, setForm] = useState<FormState | null>(null);
  const [confirmDelete, setConfirmDelete] = useState<ExamRow | null>(null);

  const list = useFetch<{ exams: ExamRow[] }>("/api/exams", refresh);
  const sheet = useFetch<{ exam: Exam; sheet: SheetRow[] }>(selectedId ? `/api/exams/${selectedId}` : null, refresh);

  useEffect(() => {
    if (!selectedId && list.data?.exams.length) {
      const marked = list.data.exams.find((e) => e.stats.marked > 0) ?? list.data.exams[0];
      setSelectedId(marked.id);
    }
  }, [list.data, selectedId]);

  useEffect(() => {
    if (!sheet.data) return;
    const next: Record<number, { marks: string; remark: string }> = {};
    for (const row of sheet.data.sheet) {
      next[row.student.id] = {
        marks: row.mark?.marks !== null && row.mark?.marks !== undefined ? String(row.mark.marks) : "",
        remark: row.mark?.remark ?? "",
      };
    }
    setDraft(next);
    setDirty(false);
  }, [sheet.data]);

  const exams = list.data?.exams ?? [];

  const rows = useMemo(() => {
    if (!sheet.data) return [];
    const q = query.trim().toLowerCase();
    return sheet.data.sheet.filter(
      (row) => !q || row.student.fullName.toLowerCase().includes(q) || row.student.studentNo.includes(q),
    );
  }, [sheet.data, query]);

  const liveStats = useMemo(() => {
    const exam = sheet.data?.exam;
    if (!exam) return { marked: 0, average: null as number | null };
    const marks = Object.values(draft)
      .filter((d) => d.marks !== "" && Number.isFinite(Number(d.marks)))
      .map((d) => (Number(d.marks) / exam.totalMarks) * 100);
    return {
      marked: marks.length,
      average: marks.length ? Math.round((marks.reduce((a, b) => a + b, 0) / marks.length) * 10) / 10 : null,
    };
  }, [draft, sheet.data]);

  function update(studentId: number, patch: Partial<{ marks: string; remark: string }>) {
    setDirty(true);
    setDraft((prev) => ({ ...prev, [studentId]: { ...prev[studentId], ...patch } }));
  }

  async function saveMarks(publish?: boolean) {
    if (!sheet.data) return;
    setSaving(true);
    try {
      const entries = Object.entries(draft).map(([studentId, value]) => ({
        studentId: Number(studentId),
        marks: value.marks === "" ? null : Number(value.marks),
        remark: value.remark || null,
      }));
      await api(`/api/exams/${sheet.data.exam.id}`, {
        method: "POST",
        body: JSON.stringify({ entries, publish }),
      });
      toast.push(publish === undefined ? `Saved ${entries.length} mark record(s)` : publish ? "Marks published to students" : "Marks withdrawn from students", "success");
      setDirty(false);
      setRefresh((n) => n + 1);
      list.reload();
      sheet.reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save marks", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function saveExam() {
    if (!form) return;
    if (!form.title.trim()) return toast.push("Exam title is required", "danger");
    setSaving(true);
    try {
      if (form.id) {
        await mutate(`/api/exams/${form.id}`, "PATCH", {
          title: form.title,
          component: form.component,
          totalMarks: Number(form.totalMarks) || 100,
          examDate: form.examDate,
          room: form.room,
          published: form.published,
        });
        toast.push("Examination updated", "success");
      } else {
        await api("/api/exams", {
          method: "POST",
          body: JSON.stringify({
            title: form.title,
            component: form.component,
            totalMarks: Number(form.totalMarks) || 100,
            examDate: form.examDate,
            room: form.room,
            published: form.published,
          }),
        });
        toast.push("Examination added to the assessment plan", "success");
      }
      setForm(null);
      setRefresh((n) => n + 1);
      list.reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save examination", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function removeExam() {
    if (!confirmDelete) return;
    setSaving(true);
    try {
      await mutate(`/api/exams/${confirmDelete.id}`, "DELETE");
      toast.push("Examination and its marks deleted", "success");
      if (selectedId === confirmDelete.id) setSelectedId(null);
      setConfirmDelete(null);
      setRefresh((n) => n + 1);
      list.reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to delete examination", "danger");
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Assessment"
        title="Marks entry"
        description="Record class tests, the midterm and final examination marks. Components feed the weighted result sheet automatically."
        icon="award"
        actions={
          <Button
            icon="plus"
            onClick={() =>
              setForm({
                title: "",
                component: "midterm",
                totalMarks: "100",
                examDate: new Date().toISOString().slice(0, 10),
                room: "Room 402",
                published: false,
              })
            }
          >
            New examination
          </Button>
        }
      />

      <div className="grid gap-4 xl:grid-cols-[minmax(300px,380px)_1fr]">
        {/* Exam list */}
        <div className="space-y-3">
          <Card>
            <CardHead icon="layers" title="Examinations" subtitle={`${exams.length} in the assessment plan`} />
            <div className="space-y-2 p-3">
              {list.loading ? (
                Array.from({ length: 3 }).map((_, i) => <Skeleton key={i} className="h-24 w-full" />)
              ) : exams.length === 0 ? (
                <EmptyState icon="award" title="No examinations" description="Add a class test or examination to begin entering marks." />
              ) : (
                exams.map((exam) => {
                  const active = exam.id === selectedId;
                  return (
                    <button
                      key={exam.id}
                      type="button"
                      onClick={() => setSelectedId(exam.id)}
                      className={cx(
                        "w-full rounded-xl border p-3.5 text-left transition-all duration-150",
                        active ? "border-brand-300 bg-brand-50/70" : "border-line bg-white hover:border-brand-200 hover:bg-surface-alt",
                      )}
                    >
                      <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                          <p className={cx("truncate text-[13.5px] font-semibold", active ? "text-brand-800" : "text-ink")}>{exam.title}</p>
                          <p className="mt-0.5 text-[11.5px] text-muted">
                            {formatDate(exam.examDate)} · {exam.totalMarks} marks · {exam.room ?? "Room TBC"}
                          </p>
                        </div>
                        <Badge tone={COMPONENT_TONE[exam.component]}>{exam.component}</Badge>
                      </div>
                      <div className="mt-2.5 flex items-center gap-2">
                        <ProgressBar value={exam.stats.enrolled ? (exam.stats.marked / exam.stats.enrolled) * 100 : 0} tone="brand" height="h-1.5" className="flex-1" />
                        <span className="text-[11px] font-semibold tabular-nums text-muted">
                          {exam.stats.marked}/{exam.stats.enrolled}
                        </span>
                        <Badge tone={exam.published ? "success" : "warning"} dot>
                          {exam.published ? "published" : "draft"}
                        </Badge>
                      </div>
                    </button>
                  );
                })
              )}
            </div>
          </Card>

          {sheet.data ? (
            <Card className="p-4">
              <p className="text-[11px] font-bold uppercase tracking-[0.09em] text-faint">Selected examination</p>
              <p className="mt-1 text-[14px] font-semibold text-ink">{sheet.data.exam.title}</p>
              <dl className="mt-3 space-y-2 text-[12.5px]">
                <div className="flex justify-between">
                  <dt className="text-muted">Weight component</dt>
                  <dd className="font-semibold capitalize text-ink">{sheet.data.exam.component}</dd>
                </div>
                <div className="flex justify-between">
                  <dt className="text-muted">Total marks</dt>
                  <dd className="font-semibold tabular-nums text-ink">{sheet.data.exam.totalMarks}</dd>
                </div>
                <div className="flex justify-between">
                  <dt className="text-muted">Class average</dt>
                  <dd className="font-semibold tabular-nums text-ink">{liveStats.average === null ? "—" : `${liveStats.average}%`}</dd>
                </div>
              </dl>
              <div className="mt-3 flex flex-wrap gap-2 border-t border-line-soft pt-3">
                <Button
                  size="sm"
                  variant="secondary"
                  icon="pencil"
                  onClick={() =>
                    setForm({
                      id: sheet.data!.exam.id,
                      title: sheet.data!.exam.title,
                      component: sheet.data!.exam.component,
                      totalMarks: String(sheet.data!.exam.totalMarks),
                      examDate: sheet.data!.exam.examDate,
                      room: sheet.data!.exam.room ?? "",
                      published: sheet.data!.exam.published,
                    })
                  }
                >
                  Edit
                </Button>
                <Button
                  size="sm"
                  variant="secondary"
                  icon={sheet.data.exam.published ? "eye" : "upload"}
                  onClick={() => saveMarks(!sheet.data!.exam.published)}
                >
                  {sheet.data.exam.published ? "Unpublish" : "Publish marks"}
                </Button>
                <Button size="sm" variant="ghost" icon="trash" className="text-rose hover:bg-rose-soft" onClick={() => setConfirmDelete(exams.find((e) => e.id === sheet.data!.exam.id) ?? null)}>
                  Delete
                </Button>
              </div>
            </Card>
          ) : null}
        </div>

        {/* Mark entry */}
        {selectedId === null ? (
          <Card className="grid place-items-center">
            <EmptyState icon="award" title="Select an examination" description="Choose an examination to enter or review marks." />
          </Card>
        ) : sheet.loading || !sheet.data ? (
          <Card className="space-y-2 p-5">
            {Array.from({ length: 8 }).map((_, i) => (
              <Skeleton key={i} className="h-11 w-full" />
            ))}
          </Card>
        ) : (
          <Card className="overflow-hidden">
            <CardHead
              icon="clipboard"
              title={`${sheet.data.exam.title} — mark sheet`}
              subtitle={`${liveStats.marked} of ${sheet.data.sheet.length} students marked · average ${liveStats.average ?? "—"}%`}
              action={
                <div className="flex flex-wrap items-center gap-2">
                  <Button
                    size="sm"
                    variant="secondary"
                    icon="download"
                    onClick={() =>
                      downloadCSV(
                        `${sheet.data!.exam.title.replace(/\W+/g, "_")}_marks.csv`,
                        sheet.data!.sheet.map((row) => ({
                          "Student ID": row.student.studentNo,
                          Name: row.student.fullName,
                          Marks: draft[row.student.id]?.marks ?? "",
                          "Out of": sheet.data!.exam.totalMarks,
                          Percent: draft[row.student.id]?.marks
                            ? Math.round((Number(draft[row.student.id].marks) / sheet.data!.exam.totalMarks) * 100)
                            : "",
                          Grade: draft[row.student.id]?.marks
                            ? letterGrade((Number(draft[row.student.id].marks) / sheet.data!.exam.totalMarks) * 100)
                            : "",
                          Remark: draft[row.student.id]?.remark ?? "",
                        })),
                      )
                    }
                  >
                    Export
                  </Button>
                  <Button size="sm" icon="save" loading={saving} disabled={!dirty} onClick={() => saveMarks()}>
                    {dirty ? "Save marks" : "Saved"}
                  </Button>
                </div>
              }
            />
            <div className="border-b border-line-soft bg-surface-alt px-4 py-3">
              <SearchInput value={query} onChange={setQuery} placeholder="Search student by name or ID…" className="max-w-sm" />
            </div>
            <div className="scrollbar-slim max-h-[calc(100vh-22rem)] overflow-y-auto">
              <table className="w-full min-w-[640px] text-left text-[13px]">
                <thead className="sticky top-0 z-10 bg-white text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted shadow-[0_1px_0_#DDE3EE]">
                  <tr>
                    <th className="w-12 px-4 py-2.5">#</th>
                    <th className="px-2 py-2.5">Student</th>
                    <th className="w-[190px] px-3 py-2.5">Marks obtained</th>
                    <th className="px-3 py-2.5">Grade</th>
                    <th className="px-4 py-2.5">Remark</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.map((row, index) => {
                    const entry = draft[row.student.id] ?? { marks: "", remark: "" };
                    const numeric = entry.marks === "" ? null : Number(entry.marks);
                    const pct = numeric === null ? null : Math.round((numeric / sheet.data!.exam.totalMarks) * 100);
                    return (
                      <tr key={row.student.id} className="border-t border-line-soft hover:bg-brand-50/25">
                        <td className="px-4 py-2 text-[11.5px] font-semibold tabular-nums text-faint">{index + 1}</td>
                        <td className="px-2 py-2">
                          <Link href={`/students/${row.student.id}`} className="flex items-center gap-2.5">
                            <Avatar name={row.student.fullName} sub={row.student.studentNo} size="sm" />
                            <span className="min-w-0">
                              <span className="block truncate font-semibold text-ink hover:text-brand-600">{row.student.fullName}</span>
                              <span className="block font-mono text-[11px] text-muted">{row.student.studentNo}</span>
                            </span>
                          </Link>
                        </td>
                        <td className="px-3 py-2">
                          <div className="flex items-center gap-2">
                            <input
                              type="number"
                              min={0}
                              max={sheet.data!.exam.totalMarks}
                              value={entry.marks}
                              onChange={(e) => update(row.student.id, { marks: e.target.value })}
                              placeholder="—"
                              className="h-8 w-20 rounded-lg border border-line bg-white px-2 text-right text-[13px] font-semibold tabular-nums text-ink focus:border-brand-400 focus:outline-none"
                            />
                            <span className="text-[11.5px] text-faint">/{sheet.data!.exam.totalMarks}</span>
                            <ProgressBar value={pct} tone={pct !== null && pct >= 40 ? "brand" : "danger"} height="h-1.5" className="flex-1" />
                            <span className={cx("w-10 text-right text-[12px] font-semibold tabular-nums", pct === null ? "text-faint" : pct >= 40 ? "text-jade-600" : "text-rose")}>
                              {pct === null ? "—" : `${pct}%`}
                            </span>
                          </div>
                        </td>
                        <td className="px-3 py-2">
                          <GradeChip grade={pct === null ? "—" : letterGrade(pct)} size="sm" />
                        </td>
                        <td className="px-4 py-2">
                          <input
                            value={entry.remark}
                            onChange={(e) => update(row.student.id, { remark: e.target.value })}
                            placeholder="Optional remark…"
                            className="h-8 w-full min-w-[150px] rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink placeholder:text-faint focus:border-brand-400 focus:outline-none"
                          />
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
            <div className="flex items-center justify-between gap-3 border-t border-line-soft bg-surface-alt px-4 py-3 text-[12px] text-muted">
              <span className="flex items-center gap-1.5">
                <Icon name={dirty ? "alert" : "check"} className={cx("h-3.5 w-3.5", dirty ? "text-gold-500" : "text-jade-500")} strokeWidth={2.2} />
                {dirty ? "Unsaved mark changes" : "Mark sheet is in sync"}
              </span>
              <span>
                Component weight:{" "}
                <strong className="text-ink capitalize">
                  {sheet.data.exam.component === "midterm" ? "30%" : sheet.data.exam.component === "final" ? "40%" : "20% shared"}
                </strong>
              </span>
            </div>
          </Card>
        )}
      </div>

      <Modal
        open={form !== null}
        onClose={() => setForm(null)}
        title={form?.id ? "Edit examination" : "New examination"}
        subtitle="Examinations map to a weighted component of the final grade"
        footer={
          <>
            <Button variant="ghost" onClick={() => setForm(null)}>
              Cancel
            </Button>
            <Button icon="save" loading={saving} onClick={saveExam}>
              {form?.id ? "Save changes" : "Add examination"}
            </Button>
          </>
        }
      >
        {form ? (
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Title" required className="sm:col-span-2">
              <TextInput value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="Midterm Examination" />
            </Field>
            <Field label="Weight component">
              <SelectInput value={form.component} onChange={(e) => setForm({ ...form, component: e.target.value })}>
                <option value="coursework">Coursework (20%)</option>
                <option value="midterm">Midterm (30%)</option>
                <option value="final">Final (40%)</option>
              </SelectInput>
            </Field>
            <Field label="Total marks">
              <TextInput type="number" min="1" value={form.totalMarks} onChange={(e) => setForm({ ...form, totalMarks: e.target.value })} />
            </Field>
            <Field label="Examination date">
              <TextInput type="date" value={form.examDate} onChange={(e) => setForm({ ...form, examDate: e.target.value })} />
            </Field>
            <Field label="Room">
              <TextInput value={form.room} onChange={(e) => setForm({ ...form, room: e.target.value })} />
            </Field>
            <Field label="Publish marks to students" className="sm:col-span-2">
              <SelectInput value={form.published ? "yes" : "no"} onChange={(e) => setForm({ ...form, published: e.target.value === "yes" })}>
                <option value="no">Keep hidden (draft)</option>
                <option value="yes">Publish immediately</option>
              </SelectInput>
            </Field>
          </div>
        ) : null}
      </Modal>

      <Modal
        open={confirmDelete !== null}
        onClose={() => setConfirmDelete(null)}
        size="sm"
        title="Delete examination"
        footer={
          <>
            <Button variant="ghost" onClick={() => setConfirmDelete(null)}>
              Cancel
            </Button>
            <Button variant="danger" icon="trash" loading={saving} onClick={removeExam}>
              Delete examination
            </Button>
          </>
        }
      >
        {confirmDelete ? (
          <p className="rounded-xl border border-[#F6D5DA] bg-rose-soft p-4 text-[13px] leading-relaxed text-ink">
            <strong>{confirmDelete.title}</strong> and all {confirmDelete.stats.marked} recorded mark(s) will be permanently deleted,
            and the final grade will be recalculated without this component.
          </p>
        ) : null}
      </Modal>
    </div>
  );
}
