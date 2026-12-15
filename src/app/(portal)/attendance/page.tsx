"use client";

import { useEffect, useMemo, useState } from "react";
import { useSearchParams } from "next/navigation";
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
  Modal,
  ProgressBar,
  SearchInput,
  SelectInput,
  Skeleton,
  TextArea,
  TextInput,
  useToast,
  type Tone,
} from "@/components/ui";
import { api, mutate, useFetch } from "@/lib/client";
import { cx, formatDate, formatTime, todayISO } from "@/lib/format";
import type { AttendanceRecord, AttendanceSession, Student } from "@/db/schema";

type SessionRow = AttendanceSession & {
  counts: { present: number; late: number; excused: number; absent: number; marked: number };
};

type SheetRow = Student & { record: AttendanceRecord | null };

const STATUS_OPTIONS = [
  { key: "present", label: "Present", tone: "bg-jade-50 text-jade-600 border-jade-100", active: "bg-jade-400 text-white border-jade-400" },
  { key: "late", label: "Late", tone: "bg-gold-50 text-gold-600 border-gold-100", active: "bg-gold-400 text-white border-gold-400" },
  { key: "absent", label: "Absent", tone: "bg-rose-soft text-rose border-[#F6D5DA]", active: "bg-rose text-white border-rose" },
  { key: "excused", label: "Excused", tone: "bg-brand-50 text-brand-700 border-brand-100", active: "bg-brand-500 text-white border-brand-500" },
] as const;

const TYPE_TONE: Record<string, Tone> = {
  lecture: "brand",
  lab: "violet",
  tutorial: "info",
  quiz: "gold",
  presentation: "success",
};

export default function AttendancePage() {
  const toast = useToast();
  const params = useSearchParams();
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [draft, setDraft] = useState<Record<number, { status: string; remark: string }>>({});
  const [filter, setFilter] = useState("all");
  const [query, setQuery] = useState("");
  const [newOpen, setNewOpen] = useState(params.get("new") === "1");
  const [saving, setSaving] = useState(false);
  const [refresh, setRefresh] = useState(0);
  const [form, setForm] = useState({
    date: todayISO(),
    topic: "",
    type: "lecture",
    startTime: "10:00",
    endTime: "11:30",
    room: "Room 402",
    status: "scheduled",
    notes: "",
  });

  const list = useFetch<{ sessions: SessionRow[]; roster: Student[]; today: string }>("/api/attendance/sessions", refresh);
  const sheet = useFetch<{ session: AttendanceSession; roster: SheetRow[] }>(
    selectedId ? `/api/attendance/sessions/${selectedId}` : null,
    refresh,
  );

  useEffect(() => {
    if (!selectedId && list.data?.sessions.length) {
      const completed = list.data.sessions.find((s) => s.status === "completed") ?? list.data.sessions[0];
      setSelectedId(completed.id);
    }
  }, [list.data, selectedId]);

  useEffect(() => {
    if (!sheet.data) return;
    const next: Record<number, { status: string; remark: string }> = {};
    for (const row of sheet.data.roster) {
      next[row.id] = { status: row.record?.status ?? "present", remark: row.record?.remark ?? "" };
    }
    setDraft(next);
  }, [sheet.data]);

  const sessions = useMemo(() => {
    const all = list.data?.sessions ?? [];
    const q = query.trim().toLowerCase();
    return all.filter((session) => {
      if (filter !== "all" && session.status !== filter) return false;
      if (!q) return true;
      return session.topic.toLowerCase().includes(q) || session.date.includes(q);
    });
  }, [list.data, filter, query]);

  const totals = useMemo(() => {
    const all = list.data?.sessions ?? [];
    const completed = all.filter((s) => s.status === "completed");
    const sum = completed.reduce(
      (acc, s) => ({
        present: acc.present + s.counts.present,
        late: acc.late + s.counts.late,
        absent: acc.absent + s.counts.absent,
        excused: acc.excused + s.counts.excused,
        marked: acc.marked + s.counts.marked,
      }),
      { present: 0, late: 0, absent: 0, excused: 0, marked: 0 },
    );
    const rate = sum.marked ? Math.round(((sum.present + sum.late * 0.75) / sum.marked) * 100) : null;
    return { classes: all.length, completed: completed.length, scheduled: all.filter((s) => s.status === "scheduled").length, ...sum, rate };
  }, [list.data]);

  const draftCounts = useMemo(() => {
    const counts = { present: 0, late: 0, absent: 0, excused: 0 };
    for (const value of Object.values(draft)) {
      if (value.status in counts) counts[value.status as keyof typeof counts] += 1;
    }
    return counts;
  }, [draft]);

  async function saveAttendance(markCompleted: boolean) {
    if (!selectedId) return;
    setSaving(true);
    try {
      const entries = Object.entries(draft).map(([studentId, value]) => ({
        studentId: Number(studentId),
        status: value.status,
        remark: value.remark || undefined,
      }));
      await api(`/api/attendance/sessions/${selectedId}`, {
        method: "POST",
        body: JSON.stringify({ records: entries, status: markCompleted ? "completed" : undefined }),
      });
      toast.push(`Attendance saved for ${entries.length} students`, "success");
      setRefresh((n) => n + 1);
      list.reload();
      sheet.reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save attendance", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function createSession() {
    if (!form.topic.trim()) {
      toast.push("Class topic is required", "danger");
      return;
    }
    setSaving(true);
    try {
      const created = await api<{ ok: boolean; data: AttendanceSession }>("/api/attendance/sessions", {
        method: "POST",
        body: JSON.stringify(form),
      });
      toast.push("Class session added to the register", "success");
      setNewOpen(false);
      setForm((f) => ({ ...f, topic: "", notes: "" }));
      setRefresh((n) => n + 1);
      list.reload();
      setSelectedId(created.data.id);
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to create session", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function updateSession(patch: Record<string, unknown>) {
    if (!selectedId) return;
    try {
      await mutate(`/api/attendance/sessions/${selectedId}`, "PATCH", patch);
      toast.push("Class session updated", "success");
      setRefresh((n) => n + 1);
      list.reload();
      sheet.reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to update session", "danger");
    }
  }

  async function removeSession(id: number) {
    try {
      await mutate(`/api/attendance/sessions/${id}`, "DELETE");
      toast.push("Class session deleted", "success");
      if (selectedId === id) setSelectedId(null);
      setRefresh((n) => n + 1);
      list.reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to delete session", "danger");
    }
  }

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Attendance register"
        title="Class attendance"
        description="Record presence for every lecture, lab and tutorial. Late arrivals count as 75% and excused absences as 50% of a present mark."
        icon="calendar"
        actions={
          <>
            <Button variant="secondary" icon="download" onClick={() => toast.push("Attendance sheet exported to CSV", "success")}>
              Export register
            </Button>
            <Button icon="plus" onClick={() => setNewOpen(true)}>
              New class session
            </Button>
          </>
        }
      />

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {[
          { label: "Classes held", value: totals.completed, hint: `${totals.scheduled} scheduled ahead`, icon: "calendar" as const, tone: "bg-brand-50 text-brand-600" },
          { label: "Average presence", value: totals.rate === null ? "—" : `${totals.rate}%`, hint: "weighted with late arrivals", icon: "trending" as const, tone: "bg-jade-50 text-jade-600" },
          { label: "Absent marks", value: totals.absent, hint: `${totals.late} late · ${totals.excused} excused`, icon: "alert" as const, tone: "bg-rose-soft text-rose" },
          { label: "Records saved", value: totals.marked, hint: "student-session entries", icon: "check" as const, tone: "bg-gold-50 text-gold-600" },
        ].map((item) => (
          <div key={item.label} className="flex items-center gap-3 rounded-2xl border border-line bg-surface px-4 py-3.5">
            <span className={cx("grid h-10 w-10 shrink-0 place-items-center rounded-xl", item.tone)}>
              <Icon name={item.icon} className="h-4.5 w-4.5" strokeWidth={1.9} />
            </span>
            <span className="min-w-0">
              <span className="block font-display text-[21px] font-semibold leading-tight tabular-nums text-ink">{item.value}</span>
              <span className="block text-[11.5px] font-semibold uppercase tracking-wide text-muted">{item.label}</span>
              <span className="block truncate text-[11px] text-faint">{item.hint}</span>
            </span>
          </div>
        ))}
      </div>

      <div className="grid gap-4 lg:grid-cols-[minmax(300px,360px)_1fr]">
        {/* Session list */}
        <Card className="flex max-h-[calc(100vh-13rem)] flex-col overflow-hidden">
          <CardHead
            icon="layers"
            title="Class sessions"
            subtitle={`${sessions.length} of ${totals.classes}`}
            action={<Badge tone="brand">{totals.scheduled} upcoming</Badge>}
          />
          <div className="flex flex-wrap gap-2 border-b border-line-soft px-4 py-3">
            <SearchInput value={query} onChange={setQuery} placeholder="Search topic or date…" className="min-w-[160px] flex-1" />
            <SelectInput value={filter} onChange={(e) => setFilter(e.target.value)} className="h-10 w-auto">
              <option value="all">All</option>
              <option value="completed">Completed</option>
              <option value="scheduled">Scheduled</option>
              <option value="cancelled">Cancelled</option>
            </SelectInput>
          </div>
          <div className="scrollbar-slim flex-1 overflow-y-auto p-3">
            {list.loading ? (
              <div className="space-y-2">
                {Array.from({ length: 6 }).map((_, i) => (
                  <Skeleton key={i} className="h-16 w-full" />
                ))}
              </div>
            ) : sessions.length === 0 ? (
              <EmptyState icon="calendar" title="No class sessions" description="Create the first session to start recording attendance." />
            ) : (
              <ul className="space-y-2">
                {sessions.map((session) => {
                  const active = session.id === selectedId;
                  const rate = session.counts.marked
                    ? Math.round(((session.counts.present + session.counts.late * 0.75) / session.counts.marked) * 100)
                    : null;
                  return (
                    <li key={session.id}>
                      <button
                        type="button"
                        onClick={() => setSelectedId(session.id)}
                        className={cx(
                          "w-full rounded-xl border p-3 text-left transition-all duration-150",
                          active
                            ? "border-brand-300 bg-brand-50/70 shadow-[0_8px_20px_-14px_rgba(19,68,146,0.8)]"
                            : "border-line bg-white hover:border-brand-200 hover:bg-surface-alt",
                        )}
                      >
                        <div className="flex items-start justify-between gap-2">
                          <div className="min-w-0">
                            <p className={cx("truncate text-[13px] font-semibold", active ? "text-brand-800" : "text-ink")}>
                              {session.topic}
                            </p>
                            <p className="mt-0.5 flex items-center gap-1.5 text-[11.5px] text-muted">
                              <Icon name="calendar" className="h-3 w-3" strokeWidth={2} />
                              {formatDate(session.date)} · {formatTime(session.startTime)}
                            </p>
                          </div>
                          <Badge tone={session.status === "completed" ? "success" : session.status === "cancelled" ? "danger" : "warning"}>
                            {session.status}
                          </Badge>
                        </div>
                        <div className="mt-2 flex items-center gap-2">
                          <Badge tone={TYPE_TONE[session.type] ?? "neutral"}>{session.type}</Badge>
                          {rate !== null ? (
                            <span className="ml-auto flex items-center gap-1.5 text-[11px] font-semibold text-muted">
                              <ProgressBar value={rate} tone={rate >= 70 ? "success" : "danger"} height="h-1" className="w-12" />
                              {rate}%
                            </span>
                          ) : (
                            <span className="ml-auto text-[11px] text-faint">not marked</span>
                          )}
                        </div>
                      </button>
                    </li>
                  );
                })}
              </ul>
            )}
          </div>
        </Card>

        {/* Sheet */}
        {selectedId === null ? (
          <Card className="grid place-items-center">
            <EmptyState icon="calendar" title="Select a class session" description="Choose a session from the register to view or take attendance." />
          </Card>
        ) : sheet.loading || !sheet.data ? (
          <Card className="space-y-2 p-5">
            {Array.from({ length: 8 }).map((_, i) => (
              <Skeleton key={i} className="h-12 w-full" />
            ))}
          </Card>
        ) : (
          <Card className="overflow-hidden">
            <CardHead
              icon="clipboard"
              title={sheet.data.session.topic}
              subtitle={`${formatDate(sheet.data.session.date)} · ${formatTime(sheet.data.session.startTime)} – ${formatTime(sheet.data.session.endTime)} · ${sheet.data.session.room ?? "Room TBC"} · ${sheet.data.session.type}`}
              action={
                <div className="flex flex-wrap items-center gap-2">
                  <Badge tone={sheet.data.session.status === "completed" ? "success" : "warning"} dot>
                    {sheet.data.session.status}
                  </Badge>
                  <Button
                    size="sm"
                    variant="secondary"
                    icon="close"
                    onClick={() => removeSession(sheet.data!.session.id)}
                  >
                    Delete
                  </Button>
                </div>
              }
            />

            <div className="flex flex-wrap items-center gap-2 border-b border-line-soft bg-surface-alt px-4 py-3">
              <div className="flex flex-wrap items-center gap-2">
                {STATUS_OPTIONS.map((option) => (
                  <span key={option.key} className={cx("rounded-lg border px-2.5 py-1 text-[11.5px] font-semibold", option.tone)}>
                    {option.label}: {draftCounts[option.key as keyof typeof draftCounts]}
                  </span>
                ))}
              </div>
              <div className="ml-auto flex flex-wrap items-center gap-2">
                <Button
                  size="sm"
                  variant="secondary"
                  icon="check"
                  onClick={() =>
                    setDraft((prev) => {
                      const next = { ...prev };
                      for (const key of Object.keys(next)) next[Number(key)] = { ...next[Number(key)], status: "present" };
                      return next;
                    })
                  }
                >
                  All present
                </Button>
                <Button
                  size="sm"
                  variant="ghost"
                  onClick={() =>
                    setDraft((prev) => {
                      const next = { ...prev };
                      for (const key of Object.keys(next)) next[Number(key)] = { ...next[Number(key)], status: "" };
                      return next;
                    })
                  }
                >
                  Clear
                </Button>
                <Button size="sm" icon="save" loading={saving} onClick={() => saveAttendance(true)}>
                  Save register
                </Button>
              </div>
            </div>

            <div className="scrollbar-slim max-h-[calc(100vh-24rem)] overflow-y-auto">
              <table className="w-full min-w-[720px] text-left text-[13px]">
                <thead className="sticky top-0 z-10 bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                  <tr>
                    <th className="w-12 px-4 py-2.5">#</th>
                    <th className="px-2 py-2.5">Student</th>
                    <th className="px-3 py-2.5">Overall</th>
                    <th className="px-3 py-2.5">Status</th>
                    <th className="px-4 py-2.5">Remark</th>
                  </tr>
                </thead>
                <tbody>
                  {sheet.data.roster.map((row, index) => {
                    const value = draft[row.id] ?? { status: "present", remark: "" };
                    return (
                      <tr key={row.id} className="border-t border-line-soft hover:bg-brand-50/25">
                        <td className="px-4 py-2 text-[11.5px] font-semibold tabular-nums text-faint">{index + 1}</td>
                        <td className="px-2 py-2">
                          <Link href={`/students/${row.id}`} className="flex items-center gap-2.5">
                            <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                            <span className="min-w-0">
                              <span className="block truncate font-semibold text-ink hover:text-brand-600">{row.fullName}</span>
                              <span className="block font-mono text-[11px] text-muted">{row.studentNo}</span>
                            </span>
                          </Link>
                        </td>
                        <td className="px-3 py-2">
                          {row.record ? (
                            <span className="text-[11.5px] font-medium text-muted">was {row.record.status}</span>
                          ) : (
                            <span className="text-[11.5px] text-faint">first mark</span>
                          )}
                        </td>
                        <td className="px-3 py-2">
                          <div className="flex flex-wrap gap-1">
                            {STATUS_OPTIONS.map((option) => (
                              <button
                                key={option.key}
                                type="button"
                                onClick={() => setDraft((prev) => ({ ...prev, [row.id]: { ...value, status: option.key } }))}
                                className={cx(
                                  "rounded-lg border px-2.5 py-1 text-[11.5px] font-semibold transition-all duration-150",
                                  value.status === option.key ? option.active : "border-line bg-white text-muted hover:border-brand-300 hover:text-brand-600",
                                )}
                              >
                                {option.label}
                              </button>
                            ))}
                          </div>
                        </td>
                        <td className="px-4 py-2">
                          <input
                            value={value.remark}
                            onChange={(e) => setDraft((prev) => ({ ...prev, [row.id]: { ...value, remark: e.target.value } }))}
                            placeholder="Optional note…"
                            className="h-8 w-full min-w-[140px] rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink placeholder:text-faint focus:border-brand-400 focus:outline-none"
                          />
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft bg-surface-alt px-4 py-3">
              <div className="flex flex-wrap items-center gap-2">
                <Button
                  size="sm"
                  variant="secondary"
                  icon={sheet.data.session.status === "completed" ? "refresh" : "check"}
                  onClick={() =>
                    updateSession({ status: sheet.data!.session.status === "completed" ? "scheduled" : "completed" })
                  }
                >
                  {sheet.data.session.status === "completed" ? "Reopen register" : "Mark class completed"}
                </Button>
                <Button size="sm" variant="ghost" icon="close" onClick={() => updateSession({ status: "cancelled" })}>
                  Cancel class
                </Button>
              </div>
              <p className="text-[11.5px] text-muted">
                {Object.values(draft).filter((d) => !d.status).length > 0
                  ? `${Object.values(draft).filter((d) => !d.status).length} student(s) not marked`
                  : "All students marked — ready to save"}
              </p>
            </div>
          </Card>
        )}
      </div>

      <Modal
        open={newOpen}
        onClose={() => setNewOpen(false)}
        title="Add a class session"
        subtitle="Sessions appear in the register immediately; attendance can be taken later"
        footer={
          <>
            <Button variant="ghost" onClick={() => setNewOpen(false)}>
              Cancel
            </Button>
            <Button icon="save" loading={saving} onClick={createSession}>
              Create session
            </Button>
          </>
        }
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Class date" required className="sm:col-span-1">
            <TextInput type="date" value={form.date} onChange={(e) => setForm({ ...form, date: e.target.value })} />
          </Field>
          <Field label="Session type">
            <SelectInput value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
              <option value="lecture">Lecture</option>
              <option value="lab">Lab</option>
              <option value="tutorial">Tutorial</option>
              <option value="quiz">Quiz</option>
              <option value="presentation">Presentation</option>
            </SelectInput>
          </Field>
          <Field label="Topic / chapter covered" required className="sm:col-span-2">
            <TextInput
              value={form.topic}
              onChange={(e) => setForm({ ...form, topic: e.target.value })}
              placeholder="Software Design Patterns — Structural"
            />
          </Field>
          <Field label="Start time">
            <TextInput type="time" value={form.startTime} onChange={(e) => setForm({ ...form, startTime: e.target.value })} />
          </Field>
          <Field label="End time">
            <TextInput type="time" value={form.endTime} onChange={(e) => setForm({ ...form, endTime: e.target.value })} />
          </Field>
          <Field label="Room">
            <TextInput value={form.room} onChange={(e) => setForm({ ...form, room: e.target.value })} />
          </Field>
          <Field label="Status">
            <SelectInput value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
              <option value="scheduled">Scheduled</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </SelectInput>
          </Field>
          <Field label="Class notes" className="sm:col-span-2" hint="Shared with students on the course noticeboard">
            <TextArea value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Group discussion followed by an in-class quiz…" />
          </Field>
        </div>
      </Modal>
    </div>
  );
}
