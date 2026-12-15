"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { Icon } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import {
  Avatar,
  Badge,
  Button,
  Card,
  EmptyState,
  Field,
  GradeChip,
  Modal,
  ProgressBar,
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
import { cx, downloadCSV, formatDate } from "@/lib/format";
import type { ResultRow } from "@/lib/gradebook";
import type { Student } from "@/db/schema";

type Row = Student & { result: ResultRow | null };

type FormState = {
  id?: number;
  studentNo: string;
  fullName: string;
  email: string;
  phone: string;
  program: string;
  batch: string;
  section: string;
  semester: string;
  status: string;
  cgpa: string;
  gender: string;
  bloodGroup: string;
  address: string;
  guardianName: string;
  guardianPhone: string;
  notes: string;
};

const EMPTY_FORM: FormState = {
  studentNo: "",
  fullName: "",
  email: "",
  phone: "",
  program: "B.Sc. in CSE",
  batch: "45th Batch",
  section: "A",
  semester: "6th Semester",
  status: "active",
  cgpa: "3.00",
  gender: "male",
  bloodGroup: "B+",
  address: "",
  guardianName: "",
  guardianPhone: "",
  notes: "",
};

const STANDING_TONE: Record<string, Tone> = {
  outstanding: "success",
  "on-track": "brand",
  watch: "warning",
  "at-risk": "danger",
  critical: "danger",
};

function toForm(student: Student): FormState {
  return {
    id: student.id,
    studentNo: student.studentNo,
    fullName: student.fullName,
    email: student.email ?? "",
    phone: student.phone ?? "",
    program: student.program ?? "B.Sc. in CSE",
    batch: student.batch ?? "",
    section: student.section ?? "A",
    semester: student.semester ?? "",
    status: student.status,
    cgpa: String(student.cgpa ?? 0),
    gender: student.gender ?? "male",
    bloodGroup: student.bloodGroup ?? "",
    address: student.address ?? "",
    guardianName: student.guardianName ?? "",
    guardianPhone: student.guardianPhone ?? "",
    notes: student.notes ?? "",
  };
}

export default function StudentsPage() {
  const toast = useToast();
  const searchParams = useSearchParams();
  const [query, setQuery] = useState(searchParams?.get("q") ?? "");
  const [status, setStatus] = useState<"all" | "active" | "probation" | "withdrawn">("all");
  const [standing, setStanding] = useState("all");
  const [sort, setSort] = useState("roll");
  const [refresh, setRefresh] = useState(0);
  const [selected, setSelected] = useState<number[]>([]);
  const [form, setForm] = useState<FormState | null>(null);
  const [confirmDelete, setConfirmDelete] = useState<Row | null>(null);
  const [saving, setSaving] = useState(false);

  const { data, loading, error, reload } = useFetch<{ students: Student[]; results: ResultRow[] }>(
    "/api/students",
    refresh,
  );

  const rows: Row[] = useMemo(() => {
    if (!data) return [];
    return data.students.map((student) => ({
      ...student,
      result: data.results.find((r) => r.studentId === student.id) ?? null,
    }));
  }, [data]);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    let list = rows.filter((row) => {
      if (status !== "all" && row.status !== status) return false;
      if (standing !== "all" && row.result?.standing.key !== standing) return false;
      if (!q) return true;
      return (
        row.fullName.toLowerCase().includes(q) ||
        row.studentNo.toLowerCase().includes(q) ||
        (row.email ?? "").toLowerCase().includes(q) ||
        (row.phone ?? "").includes(q)
      );
    });

    list = [...list].sort((a, b) => {
      switch (sort) {
        case "name":
          return a.fullName.localeCompare(b.fullName);
        case "score":
          return (b.result?.totalPercent ?? -1) - (a.result?.totalPercent ?? -1);
        case "attendance":
          return (b.result?.attendancePercent ?? -1) - (a.result?.attendancePercent ?? -1);
        case "cgpa":
          return (b.cgpa ?? 0) - (a.cgpa ?? 0);
        default:
          return a.studentNo.localeCompare(b.studentNo);
      }
    });
    return list;
  }, [rows, query, status, standing, sort]);

  const summary = useMemo(() => {
    const active = rows.filter((r) => r.status === "active");
    const avg = (values: Array<number | null>) => {
      const clean = values.filter((v): v is number => v !== null && v !== undefined);
      return clean.length ? Math.round((clean.reduce((a, b) => a + b, 0) / clean.length) * 10) / 10 : null;
    };
    return {
      total: rows.length,
      active: active.length,
      attendance: avg(active.map((r) => r.result?.attendancePercent ?? null)),
      score: avg(active.map((r) => r.result?.totalPercent ?? null)),
      risk: active.filter((r) => ["watch", "at-risk", "critical"].includes(r.result?.standing.key ?? "")).length,
    };
  }, [rows]);

  function exportRows(list: Row[]) {
    downloadCSV(
      `CSE3205_students_${new Date().toISOString().slice(0, 10)}.csv`,
      list.map((row) => ({
        "Student ID": row.studentNo,
        Name: row.fullName,
        Email: row.email ?? "",
        Phone: row.phone ?? "",
        Program: row.program ?? "",
        Batch: row.batch ?? "",
        Section: row.section ?? "",
        Status: row.status,
        CGPA: row.cgpa ?? 0,
        "Attendance %": row.result?.attendancePercent ?? "",
        "Coursework %": row.result?.courseworkPercent ?? "",
        "Midterm %": row.result?.midtermPercent ?? "",
        "Total %": row.result?.totalPercent ?? "",
        Grade: row.result?.grade ?? "",
        "Grade Point": row.result?.point ?? "",
        Standing: row.result?.standing.label ?? "",
      })),
    );
    toast.push(`Exported ${list.length} student record(s)`, "success");
  }

  async function saveStudent() {
    if (!form) return;
    if (!form.studentNo.trim() || !form.fullName.trim()) {
      toast.push("Student ID and full name are required", "danger");
      return;
    }
    setSaving(true);
    try {
      if (form.id) {
        await mutate(`/api/students/${form.id}`, "PATCH", form);
        toast.push(`${form.fullName} updated`, "success");
      } else {
        await api("/api/students", { method: "POST", body: JSON.stringify(form) });
        toast.push(`${form.fullName} enrolled in Section ${form.section}`, "success");
      }
      setForm(null);
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save student", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function removeStudent() {
    if (!confirmDelete) return;
    setSaving(true);
    try {
      await mutate(`/api/students/${confirmDelete.id}`, "DELETE");
      toast.push(`${confirmDelete.fullName} removed from the section`, "success");
      setConfirmDelete(null);
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to remove student", "danger");
    } finally {
      setSaving(false);
    }
  }

  const allSelected = filtered.length > 0 && selected.length === filtered.length;

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Section roster"
        title="Students"
        description="Enrol, edit and monitor every student registered in CSE 3205 Software Development Section A."
        icon="students"
        actions={
          <>
            <Button variant="secondary" icon="download" onClick={() => exportRows(filtered)}>
              Export CSV
            </Button>
            <Button icon="plus" onClick={() => setForm({ ...EMPTY_FORM })}>
              Add student
            </Button>
          </>
        }
      />

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        {[
          { label: "Total enrolled", value: summary.total, icon: "students" as const, tone: "text-brand-600 bg-brand-50" },
          { label: "Active", value: summary.active, icon: "check" as const, tone: "text-jade-600 bg-jade-50" },
          { label: "Avg attendance", value: summary.attendance === null ? "—" : `${summary.attendance}%`, icon: "calendar" as const, tone: "text-[#6B3E9E] bg-[#F2ECFB]" },
          { label: "Avg score", value: summary.score === null ? "—" : `${summary.score}%`, icon: "award" as const, tone: "text-gold-600 bg-gold-50" },
          { label: "Flagged", value: summary.risk, icon: "alert" as const, tone: "text-rose bg-rose-soft" },
        ].map((item) => (
          <div key={item.label} className="flex items-center gap-3 rounded-2xl border border-line bg-surface px-4 py-3">
            <span className={cx("grid h-9 w-9 place-items-center rounded-xl", item.tone)}>
              <Icon name={item.icon} className="h-4 w-4" strokeWidth={2} />
            </span>
            <span>
              <span className="block font-display text-[19px] font-semibold leading-tight tabular-nums text-ink">{item.value}</span>
              <span className="block text-[11px] font-semibold uppercase tracking-wide text-faint">{item.label}</span>
            </span>
          </div>
        ))}
      </div>

      <Card>
        <div className="flex flex-wrap items-center gap-3 border-b border-line-soft px-4 py-3">
          <SearchInput value={query} onChange={setQuery} placeholder="Search name, student ID, email or phone…" className="min-w-[220px] flex-1" />
          <Segmented
            value={status}
            onChange={setStatus}
            options={[
              { value: "all", label: "All" },
              { value: "active", label: "Active" },
              { value: "probation", label: "Probation" },
              { value: "withdrawn", label: "Withdrawn" },
            ]}
          />
          <SelectInput value={standing} onChange={(e) => setStanding(e.target.value)} className="w-auto min-w-[150px]">
            <option value="all">All standings</option>
            <option value="outstanding">Outstanding</option>
            <option value="on-track">On Track</option>
            <option value="watch">Needs Attention</option>
            <option value="at-risk">At Risk</option>
            <option value="critical">Critical</option>
          </SelectInput>
          <SelectInput value={sort} onChange={(e) => setSort(e.target.value)} className="w-auto min-w-[150px]">
            <option value="roll">Sort: Student ID</option>
            <option value="name">Sort: Name</option>
            <option value="score">Sort: Total score</option>
            <option value="attendance">Sort: Attendance</option>
            <option value="cgpa">Sort: CGPA</option>
          </SelectInput>
        </div>

        {selected.length > 0 ? (
          <div className="flex flex-wrap items-center gap-3 border-b border-brand-100 bg-brand-50/70 px-4 py-2.5">
            <span className="text-[12.5px] font-semibold text-brand-800">{selected.length} selected</span>
            <Button
              size="sm"
              variant="secondary"
              icon="download"
              onClick={() => exportRows(filtered.filter((row) => selected.includes(row.id)))}
            >
              Export selected
            </Button>
            <Button
              size="sm"
              variant="secondary"
              icon="send"
              onClick={() => toast.push(`Reminder queued for ${selected.length} student(s)`, "success")}
            >
              Send reminder
            </Button>
            <Button size="sm" variant="ghost" onClick={() => setSelected([])}>
              Clear selection
            </Button>
          </div>
        ) : null}

        {loading ? (
          <div className="space-y-2 p-4">
            {Array.from({ length: 8 }).map((_, i) => (
              <Skeleton key={i} className="h-12 w-full" />
            ))}
          </div>
        ) : error ? (
          <EmptyState icon="alert" title="Could not load the roster" description={error} action={<Button onClick={() => { setRefresh(n => n + 1); reload(); }}>Retry</Button>} />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon="students"
            title="No students match these filters"
            description="Adjust the search text or clear the status and standing filters to see the full Section A roster."
            action={
              <Button variant="secondary" icon="refresh" onClick={() => { setQuery(""); setStatus("all"); setStanding("all"); }}>
                Reset filters
              </Button>
            }
          />
        ) : (
          <div className="scrollbar-slim overflow-x-auto">
            <table className="w-full min-w-[1040px] border-collapse text-left">
              <thead>
                <tr className="border-b border-line bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                  <th className="w-10 px-4 py-2.5">
                    <input
                      type="checkbox"
                      checked={allSelected}
                      onChange={(e) => setSelected(e.target.checked ? filtered.map((r) => r.id) : [])}
                      className="h-3.5 w-3.5 accent-[#d2121a]"
                      aria-label="Select all visible students"
                    />
                  </th>
                  <th className="px-2 py-2.5">Student</th>
                  <th className="px-3 py-2.5">Programme</th>
                  <th className="px-3 py-2.5">Attendance</th>
                  <th className="px-3 py-2.5">Coursework</th>
                  <th className="px-3 py-2.5">Midterm</th>
                  <th className="px-3 py-2.5">Total</th>
                  <th className="px-3 py-2.5">Grade</th>
                  <th className="px-3 py-2.5">Standing</th>
                  <th className="px-4 py-2.5 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((row, index) => (
                  <tr
                    key={row.id}
                    className={cx(
                      "animate-rise border-b border-line-soft text-[13px] transition-colors last:border-0 hover:bg-brand-50/40",
                      selected.includes(row.id) && "bg-brand-50/70",
                      row.status === "withdrawn" && "opacity-60",
                    )}
                    style={{ animationDelay: `${Math.min(index * 14, 260)}ms` }}
                  >
                    <td className="px-4 py-2.5">
                      <input
                        type="checkbox"
                        checked={selected.includes(row.id)}
                        onChange={(e) =>
                          setSelected((prev) => (e.target.checked ? [...prev, row.id] : prev.filter((id) => id !== row.id)))
                        }
                        className="h-3.5 w-3.5 accent-[#d2121a]"
                        aria-label={`Select ${row.fullName}`}
                      />
                    </td>
                    <td className="px-2 py-2.5">
                      <Link href={`/students/${row.id}`} className="flex items-center gap-3">
                        <Avatar name={row.fullName} sub={row.studentNo} size="sm" />
                        <span className="min-w-0">
                          <span className="block truncate font-semibold text-ink hover:text-brand-600">{row.fullName}</span>
                          <span className="block font-mono text-[11px] text-muted">{row.studentNo}</span>
                        </span>
                      </Link>
                    </td>
                    <td className="px-3 py-2.5">
                      <span className="block max-w-[170px] truncate text-[12px] text-ink-soft">{row.program}</span>
                      <span className="block text-[11px] text-faint">
                        {row.batch} · Sec {row.section}
                      </span>
                    </td>
                    <td className="px-3 py-2.5">
                      <div className="flex items-center gap-2">
                        <ProgressBar
                          value={row.result?.attendancePercent ?? 0}
                          tone={(row.result?.attendancePercent ?? 0) >= 70 ? "success" : "danger"}
                          height="h-1.5"
                          className="w-16"
                        />
                        <span className="w-11 text-[12px] font-semibold tabular-nums text-ink">
                          {row.result?.attendancePercent ?? "—"}%
                        </span>
                      </div>
                    </td>
                    <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.result?.courseworkPercent ?? "—"}%</td>
                    <td className="px-3 py-2.5 tabular-nums text-ink-soft">{row.result?.midtermPercent ?? "—"}%</td>
                    <td className="px-3 py-2.5 font-semibold tabular-nums text-ink">{row.result?.totalPercent ?? "—"}%</td>
                    <td className="px-3 py-2.5">
                      <GradeChip grade={row.result?.grade ?? "—"} size="sm" />
                    </td>
                    <td className="px-3 py-2.5">
                      <div className="flex flex-wrap items-center gap-1">
                        <Badge tone={STANDING_TONE[row.result?.standing.key ?? "on-track"]}>{row.result?.standing.label ?? "—"}</Badge>
                        {row.status !== "active" ? <Badge tone="warning">{row.status}</Badge> : null}
                      </div>
                    </td>
                    <td className="px-4 py-2.5">
                      <div className="flex items-center justify-end gap-1">
                        <Link
                          href={`/students/${row.id}`}
                          className="grid h-8 w-8 place-items-center rounded-lg text-muted transition-colors hover:bg-brand-50 hover:text-brand-600"
                          title="Open profile"
                        >
                          <Icon name="eye" className="h-4 w-4" strokeWidth={1.9} />
                        </Link>
                        <button
                          type="button"
                          onClick={() => setForm(toForm(row))}
                          className="grid h-8 w-8 place-items-center rounded-lg text-muted transition-colors hover:bg-gold-50 hover:text-gold-600"
                          title="Edit student"
                        >
                          <Icon name="pencil" className="h-4 w-4" strokeWidth={1.9} />
                        </button>
                        <button
                          type="button"
                          onClick={() => setConfirmDelete(row)}
                          className="grid h-8 w-8 place-items-center rounded-lg text-muted transition-colors hover:bg-rose-soft hover:text-rose"
                          title="Remove student"
                        >
                          <Icon name="trash" className="h-4 w-4" strokeWidth={1.9} />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-line-soft px-4 py-3 text-[12px] text-muted">
          <span>
            Showing <strong className="text-ink">{filtered.length}</strong> of {rows.length} students · Section {rows[0]?.section ?? "A"}
          </span>
          <span className="flex items-center gap-1.5">
            <Icon name="info" className="h-3.5 w-3.5" strokeWidth={2} />
            Grades follow the City University 4.00 scale · joined {formatDate(rows[0]?.joinedAt)}
          </span>
        </div>
      </Card>

      {/* Add / edit modal */}
      <Modal
        open={form !== null}
        onClose={() => setForm(null)}
        size="lg"
        title={form?.id ? `Edit ${form.fullName}` : "Enrol a new student"}
        subtitle={form?.id ? `Student ID ${form.studentNo}` : "The student is automatically enrolled in the current section"}
        footer={
          <>
            <Button variant="ghost" onClick={() => setForm(null)}>
              Cancel
            </Button>
            <Button icon="save" loading={saving} onClick={saveStudent}>
              {form?.id ? "Save changes" : "Enrol student"}
            </Button>
          </>
        }
      >
        {form ? (
          <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Student ID" required hint="University registration number">
                <TextInput value={form.studentNo} onChange={(e) => setForm({ ...form, studentNo: e.target.value })} placeholder="22103014" />
              </Field>
              <Field label="Full name" required>
                <TextInput value={form.fullName} onChange={(e) => setForm({ ...form, fullName: e.target.value })} placeholder="Anika Tasnim" />
              </Field>
              <Field label="Email">
                <TextInput type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} placeholder="name@cityuniversity.ac.bd" />
              </Field>
              <Field label="Mobile">
                <TextInput value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} placeholder="+880 1712-345678" />
              </Field>
              <Field label="Programme">
                <SelectInput value={form.program} onChange={(e) => setForm({ ...form, program: e.target.value })}>
                  <option>B.Sc. in CSE</option>
                  <option>B.Sc. in Software Engineering</option>
                  <option>B.Sc. in Data Science</option>
                  <option>B.Sc. in English</option>
                </SelectInput>
              </Field>
              <Field label="Batch">
                <TextInput value={form.batch} onChange={(e) => setForm({ ...form, batch: e.target.value })} placeholder="45th Batch" />
              </Field>
              <Field label="Section">
                <SelectInput value={form.section} onChange={(e) => setForm({ ...form, section: e.target.value })}>
                  {["A", "B", "C"].map((s) => (
                    <option key={s}>{s}</option>
                  ))}
                </SelectInput>
              </Field>
              <Field label="Semester">
                <TextInput value={form.semester} onChange={(e) => setForm({ ...form, semester: e.target.value })} placeholder="6th Semester" />
              </Field>
              <Field label="Status">
                <SelectInput value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
                  <option value="active">Active</option>
                  <option value="probation">Probation</option>
                  <option value="withdrawn">Withdrawn</option>
                  <option value="completed">Completed</option>
                </SelectInput>
              </Field>
              <Field label="Current CGPA" hint="Used for advising context">
                <TextInput type="number" step="0.01" min="0" max="4" value={form.cgpa} onChange={(e) => setForm({ ...form, cgpa: e.target.value })} />
              </Field>
              <Field label="Gender">
                <SelectInput value={form.gender} onChange={(e) => setForm({ ...form, gender: e.target.value })}>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                </SelectInput>
              </Field>
              <Field label="Blood group">
                <SelectInput value={form.bloodGroup} onChange={(e) => setForm({ ...form, bloodGroup: e.target.value })}>
                  {["A+", "A-", "B+", "B-", "O+", "O-", "AB+", "AB-"].map((b) => (
                    <option key={b}>{b}</option>
                  ))}
                </SelectInput>
              </Field>
              <Field label="Present address" className="sm:col-span-2">
                <TextInput value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} placeholder="Mirpur, Dhaka" />
              </Field>
              <Field label="Guardian name">
                <TextInput value={form.guardianName} onChange={(e) => setForm({ ...form, guardianName: e.target.value })} />
              </Field>
              <Field label="Guardian mobile">
                <TextInput value={form.guardianPhone} onChange={(e) => setForm({ ...form, guardianPhone: e.target.value })} />
              </Field>
              <Field label="Teacher notes" className="sm:col-span-2" hint="Visible only to faculty — counselling history, accommodations, warnings">
                <TextArea value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Requires monitored attendance…" />
              </Field>
            </div>
          </div>
        ) : null}
      </Modal>

      {/* Delete confirmation */}
      <Modal
        open={confirmDelete !== null}
        onClose={() => setConfirmDelete(null)}
        size="sm"
        title="Remove student from section"
        footer={
          <>
            <Button variant="ghost" onClick={() => setConfirmDelete(null)}>
              Keep student
            </Button>
            <Button variant="danger" icon="trash" loading={saving} onClick={removeStudent}>
              Remove permanently
            </Button>
          </>
        }
      >
        {confirmDelete ? (
          <div className="flex gap-3 rounded-xl border border-[#F6D5DA] bg-rose-soft p-4">
            <Icon name="alert" className="mt-0.5 h-5 w-5 shrink-0 text-rose" strokeWidth={2} />
            <p className="text-[13px] leading-relaxed text-ink">
              <strong>{confirmDelete.fullName}</strong> ({confirmDelete.studentNo}) will be removed together with their
              attendance records, submissions and exam marks. This action cannot be undone — consider marking the student
              as <em>withdrawn</em> instead if you need to keep the history.
            </p>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
