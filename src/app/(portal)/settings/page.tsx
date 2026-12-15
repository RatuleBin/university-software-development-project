"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { Icon, UniversityLogo } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import {
  Badge,
  Button,
  Card,
  CardHead,
  EmptyState,
  Field,
  Modal,
  ProgressBar,
  SelectInput,
  Skeleton,
  TextInput,
  Toggle,
  useToast,
} from "@/components/ui";
import { api, mutate, useFetch } from "@/lib/client";
import { cx } from "@/lib/format";
import { GRADE_SCALE } from "@/lib/grades";
import type { Course, CourseSetting } from "@/db/schema";

type SettingsData = { course: Course | null; settings: CourseSetting | null };

export default function SettingsPage() {
  const toast = useToast();
  const router = useRouter();
  const { data, loading, error, reload } = useFetch<SettingsData>("/api/settings");
  const [refresh, setRefresh] = useState(0);

  const [courseForm, setCourseForm] = useState({
    code: "",
    title: "",
    titleBn: "",
    section: "A",
    semester: "",
    academicYear: "",
    credits: "3",
    room: "",
    scheduleDays: "",
    scheduleTime: "",
  });
  const [weights, setWeights] = useState({ attendanceWeight: 10, courseworkWeight: 20, midtermWeight: 30, finalWeight: 40 });
  const [policy, setPolicy] = useState({
    minAttendancePercent: 70,
    latePenaltyPercent: 10,
    resultsPublished: false,
    allowLateSubmission: true,
  });
  const [saving, setSaving] = useState<"course" | "weights" | "policy" | null>(null);
  const [resetOpen, setResetOpen] = useState(false);
  const [resetting, setResetting] = useState(false);

  useEffect(() => {
    if (!data?.course) return;
    const c = data.course;
    setCourseForm({
      code: c.code,
      title: c.title,
      titleBn: c.titleBn ?? "",
      section: c.section ?? "A",
      semester: c.semester,
      academicYear: c.academicYear ?? "",
      credits: String(c.credits ?? 3),
      room: c.room ?? "",
      scheduleDays: c.scheduleDays ?? "",
      scheduleTime: c.scheduleTime ?? "",
    });
    const s = data.settings;
    if (s) {
      setWeights({
        attendanceWeight: s.attendanceWeight,
        courseworkWeight: s.courseworkWeight,
        midtermWeight: s.midtermWeight,
        finalWeight: s.finalWeight,
      });
      setPolicy({
        minAttendancePercent: s.minAttendancePercent,
        latePenaltyPercent: s.latePenaltyPercent,
        resultsPublished: s.resultsPublished,
        allowLateSubmission: s.allowLateSubmission,
      });
    }
  }, [data]);

  const weightTotal = weights.attendanceWeight + weights.courseworkWeight + weights.midtermWeight + weights.finalWeight;

  async function saveCourse() {
    setSaving("course");
    try {
      await mutate("/api/settings", "PATCH", { ...courseForm, credits: Number(courseForm.credits) || 3 });
      toast.push("Course details saved", "success");
      setRefresh((n) => n + 1);
      reload();
      router.refresh();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save course details", "danger");
    } finally {
      setSaving(null);
    }
  }

  async function saveWeights() {
    if (weightTotal !== 100) {
      toast.push(`Assessment weights must total 100% (currently ${weightTotal}%)`, "danger");
      return;
    }
    setSaving("weights");
    try {
      await mutate("/api/settings", "PATCH", weights);
      toast.push("Assessment weights updated — grades recalculated", "success");
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save weights", "danger");
    } finally {
      setSaving(null);
    }
  }

  async function savePolicy() {
    setSaving("policy");
    try {
      await mutate("/api/settings", "PATCH", policy);
      toast.push("Academic policy saved", "success");
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save policy", "danger");
    } finally {
      setSaving(null);
    }
  }

  async function resetData() {
    setResetting(true);
    try {
      await api("/api/admin/reseed", { method: "POST" });
      toast.push("Demo dataset restored", "success");
      setResetOpen(false);
      setTimeout(() => router.push("/dashboard"), 600);
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to reset data", "danger");
    } finally {
      setResetting(false);
    }
  }

  if (loading) {
    return (
      <div className="space-y-4">
        <Skeleton className="h-20 w-full" />
        <div className="grid gap-4 lg:grid-cols-2">
          <Skeleton className="h-80" />
          <Skeleton className="h-80" />
        </div>
      </div>
    );
  }

  if (error) {
    return <EmptyState icon="alert" title="Settings unavailable" description={error} action={<Button onClick={reload}>Retry</Button>} />;
  }

  void refresh;

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Configuration"
        title="Course & grading settings"
        description="Manage how this subject is described to students and how the final grade is weighted across components."
        icon="settings"
      />

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHead
            icon="book"
            title="Course details"
            subtitle="Shown on the notice board, reports and the result sheet header"
            action={<Button size="sm" icon="save" loading={saving === "course"} onClick={saveCourse}>Save</Button>}
          />
          <div className="grid gap-4 p-5 sm:grid-cols-2">
            <Field label="Course code">
              <TextInput value={courseForm.code} onChange={(e) => setCourseForm({ ...courseForm, code: e.target.value })} />
            </Field>
            <Field label="Section">
              <SelectInput value={courseForm.section} onChange={(e) => setCourseForm({ ...courseForm, section: e.target.value })}>
                {["A", "B", "C"].map((s) => (
                  <option key={s}>{s}</option>
                ))}
              </SelectInput>
            </Field>
            <Field label="Course title" className="sm:col-span-2">
              <TextInput value={courseForm.title} onChange={(e) => setCourseForm({ ...courseForm, title: e.target.value })} />
            </Field>
            <Field label="Title (Bengali)" className="sm:col-span-2">
              <TextInput
                className="font-bangla"
                value={courseForm.titleBn}
                onChange={(e) => setCourseForm({ ...courseForm, titleBn: e.target.value })}
                placeholder="সফটওয়্যার ডেভেলপমেন্ট"
              />
            </Field>
            <Field label="Semester">
              <TextInput value={courseForm.semester} onChange={(e) => setCourseForm({ ...courseForm, semester: e.target.value })} />
            </Field>
            <Field label="Academic year">
              <TextInput value={courseForm.academicYear} onChange={(e) => setCourseForm({ ...courseForm, academicYear: e.target.value })} />
            </Field>
            <Field label="Credits">
              <TextInput type="number" step="0.5" min="0.5" max="6" value={courseForm.credits} onChange={(e) => setCourseForm({ ...courseForm, credits: e.target.value })} />
            </Field>
            <Field label="Room">
              <TextInput value={courseForm.room} onChange={(e) => setCourseForm({ ...courseForm, room: e.target.value })} />
            </Field>
            <Field label="Class days">
              <TextInput value={courseForm.scheduleDays} onChange={(e) => setCourseForm({ ...courseForm, scheduleDays: e.target.value })} placeholder="Sunday & Tuesday" />
            </Field>
            <Field label="Class time">
              <TextInput value={courseForm.scheduleTime} onChange={(e) => setCourseForm({ ...courseForm, scheduleTime: e.target.value })} placeholder="10:00 AM – 11:30 AM" />
            </Field>
          </div>
        </Card>

        <div className="space-y-4">
          <Card>
            <CardHead
              icon="target"
              title="Assessment weights"
              subtitle="Must total exactly 100%"
              action={
                <Badge tone={weightTotal === 100 ? "success" : "danger"} dot>
                  {weightTotal}% total
                </Badge>
              }
            />
            <div className="space-y-4 p-5">
              {(
                [
                  ["attendanceWeight", "Attendance", "Presence in lectures, labs and tutorials"],
                  ["courseworkWeight", "Coursework", "Assignments, projects, lab tasks and class tests"],
                  ["midtermWeight", "Midterm", "Midterm examination"],
                  ["finalWeight", "Final", "Final examination"],
                ] as Array<[keyof typeof weights, string, string]>
              ).map(([key, label, hint]) => (
                <div key={key}>
                  <div className="mb-1.5 flex items-center justify-between">
                    <span className="text-[13px] font-semibold text-ink">{label}</span>
                    <span className="flex items-center gap-2">
                      <span className="text-[11.5px] text-faint">{hint}</span>
                      <span className="w-16">
                        <TextInput
                          type="number"
                          min={0}
                          max={100}
                          value={String(weights[key])}
                          onChange={(e) => setWeights({ ...weights, [key]: Number(e.target.value) || 0 })}
                          className="h-8 text-right"
                        />
                      </span>
                    </span>
                  </div>
                  <ProgressBar value={weights[key]} tone={weightTotal === 100 ? "brand" : "danger"} height="h-1.5" />
                </div>
              ))}
              <div className="flex items-center justify-between gap-3 border-t border-line-soft pt-3">
                <p className={cx("text-[12px] font-semibold", weightTotal === 100 ? "text-jade-600" : "text-rose")}>
                  {weightTotal === 100 ? "Weights are balanced" : `Weights must total 100% — currently ${weightTotal}%`}
                </p>
                <Button size="sm" icon="save" loading={saving === "weights"} onClick={saveWeights}>
                  Save weights
                </Button>
              </div>
            </div>
          </Card>

          <Card>
            <CardHead
              icon="shield"
              title="Academic policy"
              subtitle="Rules applied while computing eligibility and grades"
              action={<Button size="sm" icon="save" loading={saving === "policy"} onClick={savePolicy}>Save</Button>}
            />
            <div className="space-y-3 p-5">
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Minimum attendance %" hint="Below this, students cannot sit the final exam">
                  <TextInput
                    type="number"
                    min={0}
                    max={100}
                    value={String(policy.minAttendancePercent)}
                    onChange={(e) => setPolicy({ ...policy, minAttendancePercent: Number(e.target.value) || 0 })}
                  />
                </Field>
                <Field label="Late submission penalty %">
                  <TextInput
                    type="number"
                    min={0}
                    max={100}
                    value={String(policy.latePenaltyPercent)}
                    onChange={(e) => setPolicy({ ...policy, latePenaltyPercent: Number(e.target.value) || 0 })}
                  />
                </Field>
              </div>
              <Toggle
                checked={policy.resultsPublished}
                onChange={(v) => setPolicy({ ...policy, resultsPublished: v })}
                label="Publish result sheet to students"
                description="Students can view their weighted total, letter grade and component breakdown."
              />
              <Toggle
                checked={policy.allowLateSubmission}
                onChange={(v) => setPolicy({ ...policy, allowLateSubmission: v })}
                label="Allow late submissions"
                description={`Late work is accepted with a ${policy.latePenaltyPercent}% penalty on awarded marks.`}
              />
            </div>
          </Card>
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-[1fr_360px]">
        <Card>
          <CardHead icon="layers" title="Grading scale reference" subtitle="City University Bangladesh · UGC 4.00 scale" />
          <div className="scrollbar-slim overflow-x-auto">
            <table className="w-full min-w-[560px] text-left text-[13px]">
              <thead className="bg-surface-alt text-[10.5px] font-bold uppercase tracking-[0.09em] text-muted">
                <tr>
                  <th className="px-5 py-2.5">Letter grade</th>
                  <th className="px-3 py-2.5">Percentage band</th>
                  <th className="px-3 py-2.5">Grade point</th>
                  <th className="px-5 py-2.5">Interpretation</th>
                </tr>
              </thead>
              <tbody>
                {GRADE_SCALE.map((band) => (
                  <tr key={band.grade} className="border-t border-line-soft">
                    <td className="px-5 py-2">
                      <span className="inline-grid h-7 min-w-7 place-items-center rounded-lg border border-line bg-surface-alt px-2 font-bold text-ink">
                        {band.grade}
                      </span>
                    </td>
                    <td className="px-3 py-2 tabular-nums text-ink-soft">
                      {Math.ceil(band.min)}% – {Math.floor(band.max)}%
                    </td>
                    <td className="px-3 py-2 font-semibold tabular-nums text-ink">{band.point.toFixed(2)}</td>
                    <td className="px-5 py-2 text-muted">{band.label}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>

        <div className="space-y-4">
          <Card>
            <CardHead icon="user" title="Course teacher" subtitle="Signed in faculty account" />
            <div className="p-5">
              <div className="flex items-center gap-3">
                <span className="shrink-0 rounded-lg border border-line bg-white p-1">
                  <UniversityLogo className="h-auto w-[120px]" />
                </span>
                <div className="min-w-0">
                  <p className="truncate text-[14px] font-semibold text-ink">{data?.course?.title}</p>
                  <p className="truncate text-[12px] text-muted">
                    {data?.course?.code} · Section {data?.course?.section} · {data?.course?.academicYear}
                  </p>
                </div>
              </div>
              <dl className="mt-4 space-y-2 border-t border-line-soft pt-3 text-[12.5px]">
                <div className="flex justify-between gap-3">
                  <dt className="text-muted">Class days</dt>
                  <dd className="text-right font-semibold text-ink">{data?.course?.scheduleDays}</dd>
                </div>
                <div className="flex justify-between gap-3">
                  <dt className="text-muted">Class time</dt>
                  <dd className="text-right font-semibold text-ink">{data?.course?.scheduleTime}</dd>
                </div>
                <div className="flex justify-between gap-3">
                  <dt className="text-muted">Room</dt>
                  <dd className="text-right font-semibold text-ink">{data?.course?.room}</dd>
                </div>
                <div className="flex justify-between gap-3">
                  <dt className="text-muted">Credits</dt>
                  <dd className="text-right font-semibold text-ink">{data?.course?.credits}</dd>
                </div>
              </dl>
            </div>
          </Card>

          <Card className="border-[#F6D5DA]">
            <CardHead icon="alert" title="Danger zone" subtitle="Irreversible maintenance actions" className="border-[#F6D5DA]" />
            <div className="space-y-3 p-5">
              <div className="rounded-xl border border-[#F6D5DA] bg-rose-soft/70 p-3.5">
                <p className="text-[13px] font-semibold text-ink">Restore demo dataset</p>
                <p className="mt-1 text-[12px] leading-relaxed text-muted">
                  Deletes all students, attendance, submissions and marks for this course, then regenerates the sample
                  semester data.
                </p>
                <Button variant="danger" size="sm" icon="refresh" className="mt-3" onClick={() => setResetOpen(true)}>
                  Reset course data
                </Button>
              </div>
              <p className="flex items-center gap-1.5 text-[11.5px] text-faint">
                <Icon name="lock" className="h-3.5 w-3.5" strokeWidth={2} />
                Sessions are signed with an HMAC cookie and expire after 12 hours.
              </p>
            </div>
          </Card>
        </div>
      </div>

      <Modal
        open={resetOpen}
        onClose={() => setResetOpen(false)}
        size="sm"
        title="Reset all course data?"
        footer={
          <>
            <Button variant="ghost" onClick={() => setResetOpen(false)}>
              Cancel
            </Button>
            <Button variant="danger" icon="refresh" loading={resetting} onClick={resetData}>
              Yes, reset everything
            </Button>
          </>
        }
      >
        <p className="rounded-xl border border-[#F6D5DA] bg-rose-soft p-4 text-[13px] leading-relaxed text-ink">
          Every record for <strong>{data?.course?.code} {data?.course?.title}</strong> will be deleted and replaced with a
          fresh demo semester. This cannot be undone.
        </p>
      </Modal>
    </div>
  );
}
