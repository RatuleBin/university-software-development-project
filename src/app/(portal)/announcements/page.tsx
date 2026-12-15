"use client";

import { useMemo, useState } from "react";
import { Icon } from "@/components/icons";
import { PageHeader } from "@/components/PageHeader";
import {
  Avatar,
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
  Toggle,
  useToast,
  type Tone,
} from "@/components/ui";
import { api, mutate, useFetch } from "@/lib/client";
import { cx, formatDateTime, timeAgo } from "@/lib/format";
import type { Announcement } from "@/db/schema";

const CATEGORY_TONE: Record<string, Tone> = {
  general: "brand",
  assignment: "gold",
  exam: "info",
  urgent: "danger",
  event: "violet",
};

const CATEGORY_ICON: Record<string, "info" | "clipboard" | "award" | "alert" | "calendar"> = {
  general: "info",
  assignment: "clipboard",
  exam: "award",
  urgent: "alert",
  event: "calendar",
};

type FormState = {
  id?: number;
  title: string;
  body: string;
  category: string;
  pinned: boolean;
  audience: string;
};

export default function AnnouncementsPage() {
  const toast = useToast();
  const [refresh, setRefresh] = useState(0);
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("all");
  const [form, setForm] = useState<FormState | null>(null);
  const [confirmDelete, setConfirmDelete] = useState<Announcement | null>(null);
  const [saving, setSaving] = useState(false);

  const { data, loading, error, reload } = useFetch<{ announcements: Announcement[] }>("/api/announcements", refresh);
  const items = data?.announcements ?? [];

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return items.filter((item) => {
      if (category !== "all" && item.category !== category) return false;
      if (!q) return true;
      return item.title.toLowerCase().includes(q) || item.body.toLowerCase().includes(q);
    });
  }, [items, query, category]);

  async function publish() {
    if (!form) return;
    if (!form.title.trim() || !form.body.trim()) return toast.push("Title and message are required", "danger");
    setSaving(true);
    try {
      if (form.id) {
        await mutate(`/api/announcements/${form.id}`, "PATCH", form);
        toast.push("Announcement updated", "success");
      } else {
        await api("/api/announcements", { method: "POST", body: JSON.stringify(form) });
        toast.push("Announcement posted to the section", "success");
      }
      setForm(null);
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to save announcement", "danger");
    } finally {
      setSaving(false);
    }
  }

  async function togglePin(item: Announcement) {
    try {
      await mutate(`/api/announcements/${item.id}`, "PATCH", { pinned: !item.pinned });
      toast.push(item.pinned ? "Removed from pinned notices" : "Pinned to the top of the board", "success");
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to update announcement", "danger");
    }
  }

  async function remove() {
    if (!confirmDelete) return;
    setSaving(true);
    try {
      await mutate(`/api/announcements/${confirmDelete.id}`, "DELETE");
      toast.push("Announcement deleted", "success");
      setConfirmDelete(null);
      setRefresh((n) => n + 1);
      reload();
    } catch (err) {
      toast.push(err instanceof Error ? err.message : "Unable to delete announcement", "danger");
    } finally {
      setSaving(false);
    }
  }

  const counts = useMemo(() => {
    const map: Record<string, number> = { all: items.length };
    for (const item of items) map[item.category] = (map[item.category] ?? 0) + 1;
    return map;
  }, [items]);

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Communication"
        title="Announcements"
        description="Post notices, deadline changes and exam instructions to every student in Section A."
        icon="megaphone"
        actions={
          <Button
            icon="plus"
            onClick={() => setForm({ title: "", body: "", category: "general", pinned: false, audience: "all" })}
          >
            New announcement
          </Button>
        }
      />

      <Card>
        <div className="flex flex-wrap items-center gap-3 border-b border-line-soft px-4 py-3">
          <SearchInput value={query} onChange={setQuery} placeholder="Search notices…" className="min-w-[220px] flex-1" />
          <Segmented
            value={category}
            onChange={setCategory}
            options={[
              { value: "all", label: `All (${counts.all ?? 0})` },
              { value: "general", label: `General (${counts.general ?? 0})` },
              { value: "assignment", label: `Assignment (${counts.assignment ?? 0})` },
              { value: "exam", label: `Exam (${counts.exam ?? 0})` },
              { value: "urgent", label: `Urgent (${counts.urgent ?? 0})` },
              { value: "event", label: `Event (${counts.event ?? 0})` },
            ]}
          />
        </div>

        {loading ? (
          <div className="space-y-3 p-4">
            {Array.from({ length: 4 }).map((_, i) => (
              <Skeleton key={i} className="h-24 w-full" />
            ))}
          </div>
        ) : error ? (
          <EmptyState icon="alert" title="Could not load announcements" description={error} action={<Button onClick={() => { setRefresh(n => n + 1); reload(); }}>Retry</Button>} />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon="megaphone"
            title="No announcements yet"
            description="Publish your first notice — deadline extensions, exam routines or guest lecture invitations."
            action={<Button icon="plus" onClick={() => setForm({ title: "", body: "", category: "general", pinned: false, audience: "all" })}>New announcement</Button>}
          />
        ) : (
          <ul className="divide-y divide-line-soft">
            {filtered.map((item, index) => (
              <li
                key={item.id}
                className={cx(
                  "animate-rise relative px-5 py-4 transition-colors hover:bg-brand-50/25",
                  item.pinned && "bg-gold-50/40",
                )}
                style={{ animationDelay: `${Math.min(index * 40, 240)}ms` }}
              >
                {item.pinned ? <span className="absolute inset-y-0 left-0 w-[3px] bg-gold-400" /> : null}
                <div className="flex flex-wrap items-center gap-2">
                  <Badge tone={CATEGORY_TONE[item.category]} icon={CATEGORY_ICON[item.category]}>
                    {item.category}
                  </Badge>
                  {item.pinned ? <Badge tone="gold" icon="pin">Pinned</Badge> : null}
                  <span className="text-[11.5px] text-faint" title={formatDateTime(item.publishedAt)}>
                    {timeAgo(item.publishedAt)} · {formatDateTime(item.publishedAt)}
                  </span>
                  <span className="ml-auto flex items-center gap-1">
                    <Button size="sm" variant="ghost" icon="pin" onClick={() => togglePin(item)}>
                      {item.pinned ? "Unpin" : "Pin"}
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      icon="pencil"
                      onClick={() =>
                        setForm({
                          id: item.id,
                          title: item.title,
                          body: item.body,
                          category: item.category,
                          pinned: item.pinned,
                          audience: item.audience ?? "all",
                        })
                      }
                    >
                      Edit
                    </Button>
                    <Button size="sm" variant="ghost" icon="trash" className="text-rose hover:bg-rose-soft" onClick={() => setConfirmDelete(item)}>
                      Delete
                    </Button>
                  </span>
                </div>
                <h3 className="mt-2 text-[15.5px] font-semibold leading-snug text-ink">{item.title}</h3>
                <p className="mt-1.5 whitespace-pre-line text-[13px] leading-relaxed text-ink-soft">{item.body}</p>
                <div className="mt-3 flex items-center gap-2 border-t border-line-soft pt-2.5">
                  <Avatar name="Md. Mahmudul Hasan" size="xs" />
                  <span className="text-[11.5px] text-muted">
                    Posted to <strong className="text-ink">{item.audience === "all" ? "the whole section" : item.audience}</strong>
                  </span>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>

      <Modal
        open={form !== null}
        onClose={() => setForm(null)}
        title={form?.id ? "Edit announcement" : "New announcement"}
        subtitle="Students receive this notice on their course board immediately"
        footer={
          <>
            <Button variant="ghost" onClick={() => setForm(null)}>
              Cancel
            </Button>
            <Button icon="send" loading={saving} onClick={publish}>
              {form?.id ? "Save changes" : "Post announcement"}
            </Button>
          </>
        }
      >
        {form ? (
          <div className="space-y-4">
            <Field label="Title" required>
              <TextInput value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="Final Examination routine published" />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Category">
                <SelectInput value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>
                  <option value="general">General</option>
                  <option value="assignment">Assignment</option>
                  <option value="exam">Examination</option>
                  <option value="urgent">Urgent</option>
                  <option value="event">Event</option>
                </SelectInput>
              </Field>
              <Field label="Audience">
                <SelectInput value={form.audience} onChange={(e) => setForm({ ...form, audience: e.target.value })}>
                  <option value="all">Whole section</option>
                  <option value="at-risk">Students below 70% attendance</option>
                  <option value="top">Top performers</option>
                </SelectInput>
              </Field>
            </div>
            <Field label="Message" required hint="Line breaks are preserved">
              <TextArea className="min-h-[150px]" value={form.body} onChange={(e) => setForm({ ...form, body: e.target.value })} placeholder="Write the notice for your students…" />
            </Field>
            <Toggle checked={form.pinned} onChange={(v) => setForm({ ...form, pinned: v })} label="Pin to the top of the board" description="Pinned notices stay above the rest of the feed." />
          </div>
        ) : null}
      </Modal>

      <Modal
        open={confirmDelete !== null}
        onClose={() => setConfirmDelete(null)}
        size="sm"
        title="Delete announcement"
        footer={
          <>
            <Button variant="ghost" onClick={() => setConfirmDelete(null)}>
              Cancel
            </Button>
            <Button variant="danger" icon="trash" loading={saving} onClick={remove}>
              Delete notice
            </Button>
          </>
        }
      >
        {confirmDelete ? (
          <p className="rounded-xl border border-[#F6D5DA] bg-rose-soft p-4 text-[13px] leading-relaxed text-ink">
            <strong>{confirmDelete.title}</strong> will be removed from the notice board for all students.
          </p>
        ) : null}
      </Modal>
    </div>
  );
}
