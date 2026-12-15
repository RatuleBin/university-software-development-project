"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { Icon } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import {
  Badge,
  Button,
  Card,
  EmptyState,
  Field,
  Modal,
  SearchInput,
  Segmented,
  SelectInput,
  Skeleton,
  TextArea,
  TextInput,
  useToast,
  type Tone,
} from "@/components/ui";
import { api, mutate, useFetch } from "@/lib/client";
import { cx, formatDateTime } from "@/lib/format";
import type { Assignment } from "@/db/schema";

type AssignmentRow = Assignment & {
  stats: {
    enrolled: number;
    submitted: number;
    graded: number;
    pending: number;
    missing: number;
    average: number | null;
    highest: number | null;
    lowest: number | null;
  };
};

const TYPE_TONE: Record<string, Tone> = {
  assignment: "brand",
  project: "violet",
  lab_task: "info",
  presentation: "gold",
};

type FormState = {
  id?: number;
  title: string;
  description: string;
  type: string;
  totalMarks: string;
  dueDate: string;
  resources: string;
  published: boolean;
};

const EMPTY: FormState = {
  title: "",
  description: "",
  type: "assignment",
  totalMarks: "100",
  dueDate: "",
  resources: "",
  published: true,
};

function daysUntil(date: Date | string) {
  const target = new Date(date).getTime();
  return Math.round((target - Date.now()) / 86400000);
}

export default function AssignmentsPage() {
  const toast = useToast();
  const [refresh, setRefresh] = useState(0);
  const [query, setQuery] = useState("");
  const [tab, setTab] = useState<"all" | "open" | "closed">("all");
  const [form, setForm] = useState<FormState | null>(null);
  const [confirmDelete, setConfirmDelete] = useState<AssignmentRow | null>(null);
  const [saving, setSaving] = useState(false);

  const { data, loading, error, reload } = useFetch<{ assignments: AssignmentRow[] }>("/api/assignments", refresh);
  const assignments = data?.assignments ?? [];

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return assignments.filter((item) => {
      const open = daysUntil(item.dueDate) >= 0;
      if (tab === "open" && !open) return false;
      if (tab === "closed" && open) return false;
      if (!q) return true;
      return item.title.toLowerCase().includes(q) || (item.description ?? "").toLowerCase().includes(q);
    });
  }, [assignments, query, tab]);

  const totals = useMemo(() => {
    const submitted = assignments.reduce((sum, a) => sum + a.stats.submitted, 0);
    const slots = assignments.reduce((sum, a) => sum + a.stats.enrolled, 0);
    return {
      count: assignments.length,
      pending: assignments.reduce((sum, a) => sum + a.stats.pending, 0),
      graded: assignments.reduce((sum, a) => sum + a.stats.graded, 0),
      submissionRate: slots ? Math.round((submitted / slots) * 100) : 0,
      open: assignments.filter((a) => daysUntil(a.dueDate) >= 0).length,
    };
  }, [assignments]);

  async function saveAssignment() {
    if (!form) return;
    if (!form.title.trim()) return toast.push("Assignment title is required", "danger");
    setSaving(true);
    try {
      const payload = {
        title: form.title,
        description: form.description,
        type: form.type,
        totalMarks: Number(form.totalMarks) || 100,
        dueDate: form.dueDate ? new Date(form.dueDate).toISOString() : new Date().toISOString(),
        resources: form.resources,
        published: form.published,
      };
      if (form.id) {
        await mutate(`/api/assignments/${form.id}`, "PATCH", payload);
        toast.push("Assignment updated", "success");
      } else {
        if (!form.dueDate) {
          setSaving(false);
          return toast.push("A due date is required", "danger");
        }
        await api("/api/assignments", { method: "POST", body: JSON.stringify(payload) });
        toast.push("Assignment published to the section", "success");
      }
      setForm(null);
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save assignment", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function togglePublish(item: AssignmentRow) {
    try {
      await mutate(`/api/assignments/${item.id}`, "PATCH", { published: !item.published });
      toast.push(item.published ? "Assignment hidden from students" : "Assignment published", "success");
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to update assignment", "danger");
    }
  }

  async function removeAssignment() {
    if (!confirmDelete) return;
    setSaving(true);
    try {
      await mutate(`/api/assignments/${confirmDelete.id}`, "DELETE");
      toast.push("Assignment and its submissions deleted", "success");
      setConfirmDelete(null);
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to delete assignment", "danger");
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Coursework"
        title="Assignments & projects"
        description="Publish coursework, track submissions and grade every student from a single sheet. Weighted at 20% of the final grade."
        icon="clipboard"
        actions={
          <Button
            icon="plus"
            onClick={() =>
              setForm({
                ...EMPTY,
                dueDate: new Date(Date.now() + 10 * 86400000).toISOString().slice(0, 16),
              })
            }
          >
            New assignment
          </Button>
        }
      />

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {[
          { label: "Published tasks", value: totals.count, hint: `${totals.open} still accepting work`, icon: "clipboard" as const, tone: "bg-brand-50 text-brand-600" },
          { label: "Submission rate", value: `${totals.submissionRate}%`, hint: "across all assignments", icon: "upload" as const, tone: "bg-jade-50 text-jade-600" },
          { label: "Awaiting marks", value: totals.pending, hint: "submissions to grade", icon: "clock" as const, tone: "bg-gold-50 text-gold-600" },
          { label: "Graded", value: totals.graded, hint: "marks awarded so far", icon: "check" as const, tone: "bg-[#F2ECFB] text-[#6B3E9E]" },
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

      <Card>
        <div className="flex flex-wrap items-center gap-3 border-b border-line-soft px-4 py-3">
          <SearchInput value={query} onChange={setQuery} placeholder="Search assignments…" className="min-w-[220px] flex-1" />
          <Segmented
            value={tab}
            onChange={setTab}
            options={[
              { value: "all", label: `All (${totals.count})` },
              { value: "open", label: `Open (${totals.open})` },
              { value: "closed", label: `Closed (${totals.count - totals.open})` },
            ]}
          />
        </div>

        {loading ? (
          <div className="grid gap-4 p-4 lg:grid-cols-2">
            {Array.from({ length: 4 }).map((_, i) => (
              <Skeleton key={i} className="h-48 w-full" />
            ))}
          </div>
        ) : error ? (
          <EmptyState icon="alert" title="Could not load assignments" description={error} action={<Button onClick={() => { setRefresh(n => n + 1); reload(); }}>Retry</Button>} />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon="clipboard"
            title="No assignments here yet"
            description="Publish coursework, lab tasks or project milestones and they will appear with live submission tracking."
            action={<Button icon="plus" onClick={() => setForm({ ...EMPTY, dueDate: new Date(Date.now() + 86400000 * 10).toISOString().slice(0, 16) })}>Create assignment</Button>}
          />
        ) : (
          <div className="grid gap-4 p-4 lg:grid-cols-2">
            {filtered.map((item, index) => {
              const days = daysUntil(item.dueDate);
              const submissionPct = item.stats.enrolled ? Math.round((item.stats.submitted / item.stats.enrolled) * 100) : 0;
              return (
                <article
                  key={item.id}
                  className="animate-rise group flex flex-col rounded-2xl border border-line bg-white p-4 transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-[0_18px_40px_-24px_rgba(11,37,76,0.45)]"
                  style={{ animationDelay: `${Math.min(index * 40, 240)}ms` }}
                >
                  <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-2">
                        <Badge tone={TYPE_TONE[item.type]}>{item.type.replace("_", " ")}</Badge>
                        <Badge tone={item.published ? "neutral" : "warning"} dot>
                          {item.published ? "published" : "draft"}
                        </Badge>
                        <Badge tone={days < 0 ? "danger" : days <= 2 ? "warning" : "success"}>
                          {days < 0 ? `closed ${Math.abs(days)}d ago` : days === 0 ? "due today" : `${days}d left`}
                        </Badge>
                      </div>
                      <h3 className="mt-2 text-[15px] font-semibold leading-snug text-ink">{item.title}</h3>
                      <p className="mt-1 line-clamp-2 text-[12.5px] leading-relaxed text-muted">{item.description}</p>
                    </div>
                    <span className="shrink-0 rounded-xl border border-line bg-surface-alt px-2.5 py-1.5 text-center">
                      <span className="block font-display text-[16px] font-semibold leading-none tabular-nums text-ink">{item.totalMarks}</span>
                      <span className="block text-[10px] font-semibold uppercase tracking-wide text-faint">marks</span>
                    </span>
                  </div>

                  <div className="mt-3.5">
                    <div className="mb-1.5 flex items-center justify-between text-[11.5px]">
                      <span className="font-semibold text-muted">
                        {item.stats.submitted}/{item.stats.enrolled} submitted · {item.stats.graded} graded
                      </span>
                      <span className="font-semibold tabular-nums text-ink">{submissionPct}%</span>
                    </div>
                    <div className="flex h-2 w-full overflow-hidden rounded-full bg-[#EDF0F6]">
                      <div className="bg-jade-400 transition-all duration-700" style={{ width: `${item.stats.enrolled ? (item.stats.graded / item.stats.enrolled) * 100 : 0}%` }} />
                      <div className="bg-gold-400 transition-all duration-700" style={{ width: `${item.stats.enrolled ? (item.stats.pending / item.stats.enrolled) * 100 : 0}%` }} />
                      <div className="bg-[#C9D2E0] transition-all duration-700" style={{ width: `${item.stats.enrolled ? (item.stats.missing / item.stats.enrolled) * 100 : 0}%` }} />
                    </div>
                  </div>

                  <dl className="mt-3.5 grid grid-cols-3 gap-2 rounded-xl bg-surface-alt p-2.5 text-center">
                    <div>
                      <dt className="text-[10px] font-bold uppercase tracking-wide text-faint">Average</dt>
                      <dd className="font-display text-[15px] font-semibold tabular-nums text-ink">
                        {item.stats.average === null ? "—" : `${item.stats.average}%`}
                      </dd>
                    </div>
                    <div className="border-x border-line">
                      <dt className="text-[10px] font-bold uppercase tracking-wide text-faint">Highest</dt>
                      <dd className="font-display text-[15px] font-semibold tabular-nums text-jade-600">{item.stats.highest ?? "—"}</dd>
                    </div>
                    <div>
                      <dt className="text-[10px] font-bold uppercase tracking-wide text-faint">Due</dt>
                      <dd className="text-[11.5px] font-semibold text-ink-soft">{formatDateTime(item.dueDate).split(",").slice(0, 2).join(",")}</dd>
                    </div>
                  </dl>

                  <div className="mt-3.5 flex flex-wrap items-center gap-2 border-t border-line-soft pt-3">
                    <Link
                      href={`/assignments/${item.id}`}
                      className="inline-flex h-8 items-center gap-1.5 rounded-lg bg-brand-600 px-3 text-[12.5px] font-semibold text-white transition-colors hover:bg-brand-700"
                    >
                      <Icon name="award" className="h-3.5 w-3.5" strokeWidth={2} />
                      Grading sheet
                      {item.stats.pending > 0 ? (
                        <span className="ml-1 rounded-full bg-white/25 px-1.5 text-[10px] font-bold tabular-nums">{item.stats.pending}</span>
                      ) : null}
                    </Link>
                    <Button size="sm" variant="secondary" icon={item.published ? "eye" : "upload"} onClick={() => togglePublish(item)}>
                      {item.published ? "Unpublish" : "Publish"}
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      icon="pencil"
                      onClick={() =>
                        setForm({
                          id: item.id,
                          title: item.title,
                          description: item.description ?? "",
                          type: item.type,
                          totalMarks: String(item.totalMarks),
                          dueDate: new Date(item.dueDate).toISOString().slice(0, 16),
                          resources: item.resources ?? "",
                          published: item.published,
                        })
                      }
                    >
                      Edit
                    </Button>
                    <Button size="sm" variant="ghost" icon="trash" className="ml-auto text-rose hover:bg-rose-soft" onClick={() => setConfirmDelete(item)}>
                      Delete
                    </Button>
                  </div>
                </article>
              );
            })}
          </div>
        )}
      </Card>

      <Modal
        open={form !== null}
        onClose={() => setForm(null)}
        size="lg"
        title={form?.id ? "Edit assignment" : "New assignment"}
        subtitle="Students see published tasks on their course noticeboard"
        footer={
          <>
            <Button variant="ghost" onClick={() => setForm(null)}>
              Cancel
            </Button>
            <Button icon="save" loading={saving} onClick={saveAssignment}>
              {form?.id ? "Save changes" : "Publish assignment"}
            </Button>
          </>
        }
      >
        {form ? (
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Title" required className="sm:col-span-2">
              <TextInput value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="SRS Document for a Campus Management System" />
            </Field>
            <Field label="Type">
              <SelectInput value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
                <option value="assignment">Assignment</option>
                <option value="project">Project</option>
                <option value="lab_task">Lab task</option>
                <option value="presentation">Presentation</option>
              </SelectInput>
            </Field>
            <Field label="Total marks">
              <TextInput type="number" min="1" value={form.totalMarks} onChange={(e) => setForm({ ...form, totalMarks: e.target.value })} />
            </Field>
            <Field label="Due date & time" required>
              <TextInput type="datetime-local" value={form.dueDate} onChange={(e) => setForm({ ...form, dueDate: e.target.value })} />
            </Field>
            <Field label="Visibility">
              <SelectInput value={form.published ? "yes" : "no"} onChange={(e) => setForm({ ...form, published: e.target.value === "yes" })}>
                <option value="yes">Published to students</option>
                <option value="no">Draft (hidden)</option>
              </SelectInput>
            </Field>
            <Field label="Instructions" className="sm:col-span-2">
              <TextArea
                className="min-h-[120px]"
                value={form.description}
                onChange={(e) => setForm({ ...form, description: e.target.value })}
                placeholder="Deliverables, format, marking rubric and submission channel…"
              />
            </Field>
            <Field label="Resources" className="sm:col-span-2" hint="Comma separated list of starter files, templates or links">
              <TextInput value={form.resources} onChange={(e) => setForm({ ...form, resources: e.target.value })} placeholder="IEEE 830 template · jest-starter.zip" />
            </Field>
          </div>
        ) : null}
      </Modal>

      <Modal
        open={confirmDelete !== null}
        onClose={() => setConfirmDelete(null)}
        size="sm"
        title="Delete assignment"
        footer={
          <>
            <Button variant="ghost" onClick={() => setConfirmDelete(null)}>
              Cancel
            </Button>
            <Button variant="danger" icon="trash" loading={saving} onClick={removeAssignment}>
              Delete assignment
            </Button>
          </>
        }
      >
        {confirmDelete ? (
          <p className="rounded-xl border border-[#F6D5DA] bg-rose-soft p-4 text-[13px] leading-relaxed text-ink">
            <strong>{confirmDelete.title}</strong> and all {confirmDelete.stats.submitted} recorded submission(s) — including awarded
            marks — will be permanently deleted.
          </p>
        ) : null}
      </Modal>
    </div>
  );
}
