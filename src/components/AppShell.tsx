"use client";

import { usePathname, useRouter } from "next/navigation";
import { useEffect, useMemo, useRef, useState, type ReactNode } from "react";
import { Icon, UniversityLogo, type IconName } from "@/components/icons";
import { Avatar, Badge, Button } from "@/components/ui";
import { api } from "@/lib/client";
import { cx, formatDate, formatTime, timeAgo } from "@/lib/format";
import type { SessionTeacher } from "@/lib/auth";
import type { Assignment, AttendanceSession, Course, CourseSetting, Exam } from "@/db/schema";

type RosterItem = {
  id: number;
  studentNo: string;
  fullName: string;
  email: string | null;
  section: string | null;
  status: string;
  program: string | null;
};

type Alerts = {
  pendingGrading: number;
  nextAssignment: Assignment | null;
  nextSession: AttendanceSession | null;
  nextExam: Exam | null;
  totalStudents: number;
};

type NavItem = { href: string; label: string; icon: IconName; group: string; badge?: number };

const GROUPS = ["Teaching", "Assessment", "Course"] as const;

export function AppShell({
  teacher,
  course,
  settings,
  roster,
  alerts,
  children,
}: {
  teacher: SessionTeacher;
  course: Course;
  settings: CourseSetting | null;
  roster: RosterItem[];
  alerts: Alerts;
  children: ReactNode;
}) {
  const router = useRouter();
  const pathname = usePathname();
  const [drawer, setDrawer] = useState(false);
  const [query, setQuery] = useState("");
  const [searchOpen, setSearchOpen] = useState(false);
  const [profileOpen, setProfileOpen] = useState(false);
  const [bellOpen, setBellOpen] = useState(false);
  const searchRef = useRef<HTMLDivElement>(null);
  const profileRef = useRef<HTMLDivElement>(null);
  const bellRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    setDrawer(false);
    setProfileOpen(false);
    setBellOpen(false);
    setSearchOpen(false);
  }, [pathname]);

  useEffect(() => {
    function onClick(event: MouseEvent) {
      const target = event.target as Node;
      if (searchRef.current && !searchRef.current.contains(target)) setSearchOpen(false);
      if (profileRef.current && !profileRef.current.contains(target)) setProfileOpen(false);
      if (bellRef.current && !bellRef.current.contains(target)) setBellOpen(false);
    }
    function onKey(event: KeyboardEvent) {
      if (event.key === "Escape") {
        setSearchOpen(false);
        setProfileOpen(false);
        setBellOpen(false);
      }
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        searchRef.current?.querySelector<HTMLInputElement>("input")?.focus();
        setSearchOpen(true);
      }
    }
    document.addEventListener("mousedown", onClick);
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("mousedown", onClick);
      document.removeEventListener("keydown", onKey);
    };
  }, []);

  const nav: NavItem[] = useMemo(
    () => [
      { href: "/dashboard", label: "Dashboard", icon: "dashboard", group: "Teaching" },
      { href: "/students", label: "Students", icon: "students", group: "Teaching", badge: alerts.totalStudents },
      { href: "/attendance", label: "Attendance", icon: "calendar", group: "Teaching" },
      { href: "/assignments", label: "Assignments", icon: "clipboard", group: "Assessment", badge: alerts.pendingGrading || undefined },
      { href: "/marks", label: "Marks Entry", icon: "award", group: "Assessment" },
      { href: "/results", label: "Result Sheet", icon: "chart", group: "Assessment" },
      { href: "/announcements", label: "Announcements", icon: "megaphone", group: "Course" },
      { href: "/reports", label: "Reports", icon: "file", group: "Course" },
      { href: "/settings", label: "Settings", icon: "settings", group: "Course" },
    ],
    [alerts.pendingGrading, alerts.totalStudents],
  );

  const matches = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return roster.slice(0, 6);
    return roster
      .filter(
        (s) =>
          s.fullName.toLowerCase().includes(q) ||
          s.studentNo.toLowerCase().includes(q) ||
          (s.email ?? "").toLowerCase().includes(q),
      )
      .slice(0, 8);
  }, [query, roster]);

  async function signOut() {
    try {
      await api("/api/auth/logout", { method: "POST" });
    } finally {
      router.push("/login");
      router.refresh();
    }
  }

  const sidebar = (
    <div className="flex h-full flex-col overflow-hidden bg-brand-950">
      <div className="grid-texture pointer-events-none absolute inset-0 opacity-40" />
      <div className="relative flex items-center gap-3 px-4 py-4">
        <span className="shrink-0 rounded-lg bg-white p-1 shadow-[0_6px_18px_-10px_rgba(0,0,0,0.7)]">
          <UniversityLogo className="h-auto w-[128px]" />
        </span>
        <div className="min-w-0">
          <p className="truncate text-[11px] font-bold uppercase tracking-[0.12em] text-white">Faculty Portal</p>
          <p className="mt-1 truncate text-[10.5px] font-medium text-brand-300">cityuniversity.ac.bd</p>
        </div>
        <button
          type="button"
          onClick={() => setDrawer(false)}
          className="ml-auto grid h-8 w-8 place-items-center rounded-lg text-brand-200 hover:bg-white/10 lg:hidden"
          aria-label="Close navigation"
        >
          <Icon name="close" className="h-4 w-4" strokeWidth={2} />
        </button>
      </div>

      <div className="relative mx-4 rounded-xl border border-white/10 bg-white/[0.06] p-3.5">
        <div className="flex items-center justify-between gap-2">
          <span className="font-mono text-[11px] font-semibold uppercase tracking-[0.1em] text-gold-300">
            {course.code}
          </span>
          <span className="rounded-md bg-white/10 px-1.5 py-0.5 text-[10px] font-bold text-brand-100">
            SEC {course.section}
          </span>
        </div>
        <p className="mt-1.5 font-display text-[14.5px] font-semibold leading-snug text-white">{course.title}</p>
        {course.titleBn ? (
          <p className="font-bangla text-[11.5px] text-brand-300">{course.titleBn}</p>
        ) : null}
        <dl className="mt-2.5 space-y-1 border-t border-white/10 pt-2.5 text-[11px] text-brand-200">
          <div className="flex items-center gap-1.5">
            <Icon name="graduation" className="h-3 w-3 shrink-0" strokeWidth={2} />
            <span className="truncate">
              {course.semester} · {course.academicYear}
            </span>
          </div>
          <div className="flex items-center gap-1.5">
            <Icon name="clock" className="h-3 w-3 shrink-0" strokeWidth={2} />
            <span className="truncate">
              {course.scheduleDays} · {course.scheduleTime}
            </span>
          </div>
          <div className="flex items-center gap-1.5">
            <Icon name="pin" className="h-3 w-3 shrink-0" strokeWidth={2} />
            <span className="truncate">{course.room}</span>
          </div>
        </dl>
      </div>

      <nav className="scrollbar-slim relative mt-4 flex-1 overflow-y-auto px-3 pb-4">
        {GROUPS.map((group) => (
          <div key={group} className="mb-4">
            <p className="px-2.5 pb-1.5 text-[10px] font-bold uppercase tracking-[0.16em] text-brand-300/70">{group}</p>
            <ul className="space-y-0.5">
              {nav
                .filter((item) => item.group === group)
                .map((item) => {
                  const active = pathname === item.href || pathname.startsWith(`${item.href}/`);
                  return (
                    <li key={item.href}>
                      <button
                        type="button"
                        onClick={() => router.push(item.href)}
                        className={cx(
                          "group relative flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left text-[13.5px] font-semibold transition-all duration-150",
                          active ? "bg-brand-500 text-white shadow-[0_8px_20px_-12px_rgba(29,111,224,0.9)]" : "text-brand-100/80 hover:bg-white/[0.07] hover:text-white",
                        )}
                      >
                        {active ? (
                          <span className="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-r-full bg-gold-400" />
                        ) : null}
                        <Icon name={item.icon} className="h-[18px] w-[18px] shrink-0" strokeWidth={active ? 2 : 1.7} />
                        <span className="truncate">{item.label}</span>
                        {item.badge ? (
                          <span
                            className={cx(
                              "ml-auto rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums",
                              active ? "bg-white/20 text-white" : "bg-gold-400/20 text-gold-300",
                            )}
                          >
                            {item.badge}
                          </span>
                        ) : null}
                      </button>
                    </li>
                  );
                })}
            </ul>
          </div>
        ))}
      </nav>

      <div className="relative border-t border-white/10 p-3">
        <div className="flex items-center gap-3 rounded-xl bg-white/[0.05] p-2.5">
          <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-gold-400/20 font-display text-[13px] font-bold text-gold-300">
            {teacher.initials ?? "CU"}
          </span>
          <div className="min-w-0 flex-1">
            <p className="truncate text-[12.5px] font-semibold text-white">{teacher.name}</p>
            <p className="truncate text-[11px] text-brand-300">{teacher.designation}</p>
          </div>
          <button
            type="button"
            onClick={signOut}
            className="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-brand-200 transition-colors hover:bg-rose/20 hover:text-[#F5A3B0]"
            aria-label="Sign out"
            title="Sign out"
          >
            <Icon name="logout" className="h-4 w-4" strokeWidth={1.9} />
          </button>
        </div>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen lg:pl-[272px]">
      {/* Sidebar */}
      <aside className="fixed inset-y-0 left-0 z-50 hidden w-[272px] lg:block">{sidebar}</aside>
      {drawer ? (
        <div className="fixed inset-0 z-[60] lg:hidden">
          <div className="animate-fade absolute inset-0 bg-[#171719]/55 backdrop-blur-[2px]" onClick={() => setDrawer(false)} />
          <div className="animate-pop absolute inset-y-0 left-0 w-[280px]">{sidebar}</div>
        </div>
      ) : null}

      {/* Topbar */}
      <header className="sticky top-0 z-40 border-b border-line bg-white/85 backdrop-blur-md">
        <div className="flex h-16 items-center gap-3 px-4 sm:px-6">
          <button
            type="button"
            onClick={() => setDrawer(true)}
            className="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-line text-ink-soft lg:hidden"
            aria-label="Open navigation"
          >
            <Icon name="menu" className="h-4 w-4" strokeWidth={2} />
          </button>

          <div className="hidden min-w-0 items-center gap-2 md:flex">
            <span className="font-mono text-[11.5px] font-semibold text-brand-600">{course.code}</span>
            <span className="text-line">/</span>
            <span className="truncate text-[13px] font-semibold text-ink">{course.title}</span>
            <Badge tone="gold" className="ml-1">
              Section {course.section}
            </Badge>
          </div>

          {/* Search */}
          <div ref={searchRef} className="relative ml-auto w-full max-w-[330px]">
            <Icon name="search" className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-faint" />
            <input
              value={query}
              onChange={(e) => {
                setQuery(e.target.value);
                setSearchOpen(true);
              }}
              onFocus={() => setSearchOpen(true)}
              placeholder="Search students by name or ID…"
              className="h-9 w-full rounded-lg border border-line bg-surface-alt pl-9 pr-14 text-[13px] text-ink placeholder:text-faint focus:border-brand-400 focus:bg-white focus:outline-none"
            />
            <kbd className="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded border border-line bg-white px-1.5 py-0.5 font-mono text-[10px] text-faint sm:block">
              ⌘K
            </kbd>
            {searchOpen ? (
              <div className="animate-pop absolute left-0 right-0 top-11 z-50 overflow-hidden rounded-xl border border-line bg-white shadow-[0_24px_60px_-20px_rgba(11,37,76,0.35)]">
                <p className="border-b border-line-soft px-3 py-2 text-[10.5px] font-bold uppercase tracking-[0.12em] text-faint">
                  {query ? `${matches.length} match${matches.length === 1 ? "" : "es"}` : "Recently enrolled"}
                </p>
                <ul className="scrollbar-slim max-h-[280px] overflow-y-auto">
                  {matches.map((student) => (
                    <li key={student.id}>
                      <button
                        type="button"
                        onClick={() => {
                          setQuery("");
                          setSearchOpen(false);
                          router.push(`/students/${student.id}`);
                        }}
                        className="flex w-full items-center gap-3 px-3 py-2 text-left transition-colors hover:bg-brand-50"
                      >
                        <Avatar name={student.fullName} sub={student.studentNo} size="sm" />
                        <span className="min-w-0 flex-1">
                          <span className="block truncate text-[13px] font-semibold text-ink">{student.fullName}</span>
                          <span className="block truncate font-mono text-[11px] text-muted">{student.studentNo}</span>
                        </span>
                        {student.status !== "active" ? <Badge tone="warning">{student.status}</Badge> : null}
                        <Icon name="chevronRight" className="h-4 w-4 text-faint" strokeWidth={2} />
                      </button>
                    </li>
                  ))}
                  {matches.length === 0 ? (
                    <li className="px-3 py-6 text-center text-[12.5px] text-muted">No student matches “{query}”.</li>
                  ) : null}
                </ul>
                <div className="border-t border-line-soft bg-surface-alt px-3 py-2">
                  <button
                    type="button"
                    onClick={() => {
                      setSearchOpen(false);
                      router.push(`/students?q=${encodeURIComponent(query)}`);
                    }}
                    className="text-[12px] font-semibold text-brand-600 hover:text-brand-800"
                  >
                    Open full student directory →
                  </button>
                </div>
              </div>
            ) : null}
          </div>

          {/* Quick action */}
          <Button size="sm" className="hidden sm:inline-flex" icon="calendar" onClick={() => router.push("/attendance?new=1")}>
            Take attendance
          </Button>

          {/* Bell */}
          <div ref={bellRef} className="relative">
            <button
              type="button"
              onClick={() => {
                setBellOpen((v) => !v);
                setProfileOpen(false);
              }}
              className="relative grid h-9 w-9 place-items-center rounded-lg border border-line bg-white text-ink-soft transition-colors hover:border-brand-300 hover:text-brand-600"
              aria-label="Deadlines and reminders"
            >
              <Icon name="bell" className="h-4 w-4" strokeWidth={1.9} />
              {alerts.pendingGrading > 0 ? (
                <span className="absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-rose px-1 text-[9.5px] font-bold text-white">
                  {alerts.pendingGrading > 9 ? "9+" : alerts.pendingGrading}
                </span>
              ) : null}
            </button>
            {bellOpen ? (
              <div className="animate-pop absolute right-0 top-11 z-50 w-[320px] overflow-hidden rounded-xl border border-line bg-white shadow-[0_24px_60px_-20px_rgba(11,37,76,0.35)]">
                <p className="border-b border-line-soft px-4 py-2.5 text-[11px] font-bold uppercase tracking-[0.12em] text-faint">
                  Reminders
                </p>
                <ul className="divide-y divide-line-soft">
                  {alerts.nextSession ? (
                    <li className="flex gap-3 px-4 py-3">
                      <span className="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600">
                        <Icon name="calendar" className="h-3.5 w-3.5" strokeWidth={2} />
                      </span>
                      <div className="min-w-0">
                        <p className="truncate text-[12.5px] font-semibold text-ink">Next class · {formatDate(alerts.nextSession.date)}</p>
                        <p className="truncate text-[11.5px] text-muted">
                          {alerts.nextSession.topic} · {formatTime(alerts.nextSession.startTime)}
                        </p>
                      </div>
                    </li>
                  ) : null}
                  {alerts.nextAssignment ? (
                    <li className="flex gap-3 px-4 py-3">
                      <span className="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-gold-50 text-gold-600">
                        <Icon name="clipboard" className="h-3.5 w-3.5" strokeWidth={2} />
                      </span>
                      <div className="min-w-0">
                        <p className="truncate text-[12.5px] font-semibold text-ink">Due {formatDate(alerts.nextAssignment.dueDate)}</p>
                        <p className="truncate text-[11.5px] text-muted">{alerts.nextAssignment.title}</p>
                      </div>
                    </li>
                  ) : null}
                  {alerts.nextExam ? (
                    <li className="flex gap-3 px-4 py-3">
                      <span className="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-jade-50 text-jade-600">
                        <Icon name="award" className="h-3.5 w-3.5" strokeWidth={2} />
                      </span>
                      <div className="min-w-0">
                        <p className="truncate text-[12.5px] font-semibold text-ink">Exam on {formatDate(alerts.nextExam.examDate)}</p>
                        <p className="truncate text-[11.5px] text-muted">{alerts.nextExam.title}</p>
                      </div>
                    </li>
                  ) : null}
                  {alerts.pendingGrading > 0 ? (
                    <li className="flex gap-3 bg-rose-soft/60 px-4 py-3">
                      <span className="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-white text-rose">
                        <Icon name="alert" className="h-3.5 w-3.5" strokeWidth={2} />
                      </span>
                      <div className="min-w-0">
                        <p className="text-[12.5px] font-semibold text-rose">{alerts.pendingGrading} submissions awaiting marks</p>
                        <p className="text-[11.5px] text-muted">Open the assignment grading sheet to finish.</p>
                      </div>
                    </li>
                  ) : null}
                </ul>
              </div>
            ) : null}
          </div>

          {/* Profile */}
          <div ref={profileRef} className="relative">
            <button
              type="button"
              onClick={() => {
                setProfileOpen((v) => !v);
                setBellOpen(false);
              }}
              className="flex items-center gap-2 rounded-lg border border-line bg-white py-1 pl-1 pr-2 transition-colors hover:border-brand-300"
            >
              <Avatar name={teacher.name} sub={teacher.email} size="sm" className="rounded-lg" />
              <span className="hidden text-left sm:block">
                <span className="block max-w-[130px] truncate text-[12.5px] font-semibold leading-tight text-ink">
                  {teacher.name}
                </span>
                <span className="block text-[10.5px] text-muted">{formatDate(new Date(), { weekday: "short", day: "2-digit", month: "short" })}</span>
              </span>
              <Icon name="chevronDown" className="h-3.5 w-3.5 text-muted" strokeWidth={2.2} />
            </button>
            {profileOpen ? (
              <div className="animate-pop absolute right-0 top-12 z-50 w-[290px] overflow-hidden rounded-xl border border-line bg-white shadow-[0_24px_60px_-20px_rgba(11,37,76,0.35)]">
                <div className="border-b border-line-soft bg-surface-alt px-4 py-3">
                  <p className="text-[13.5px] font-semibold text-ink">{teacher.name}</p>
                  <p className="text-[11.5px] text-brand-600">{teacher.designation}</p>
                  <p className="mt-1 truncate text-[11.5px] text-muted">{teacher.email}</p>
                  <p className="truncate text-[11.5px] text-muted">{teacher.department}</p>
                  {teacher.officeRoom ? (
                    <p className="mt-1.5 flex items-center gap-1.5 text-[11.5px] text-muted">
                      <Icon name="pin" className="h-3 w-3" strokeWidth={2} />
                      {teacher.officeRoom}
                    </p>
                  ) : null}
                </div>
                <div className="p-1.5">
                  <button
                    type="button"
                    onClick={() => router.push("/settings")}
                    className="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[13px] font-medium text-ink-soft hover:bg-brand-50 hover:text-brand-700"
                  >
                    <Icon name="settings" className="h-4 w-4" strokeWidth={1.9} />
                    Course &amp; grading settings
                  </button>
                  <button
                    type="button"
                    onClick={() => router.push("/reports")}
                    className="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[13px] font-medium text-ink-soft hover:bg-brand-50 hover:text-brand-700"
                  >
                    <Icon name="file" className="h-4 w-4" strokeWidth={1.9} />
                    Semester reports
                  </button>
                  <div className="my-1 border-t border-line-soft" />
                  <button
                    type="button"
                    onClick={signOut}
                    className="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[13px] font-semibold text-rose hover:bg-rose-soft"
                  >
                    <Icon name="logout" className="h-4 w-4" strokeWidth={1.9} />
                    Sign out of portal
                  </button>
                </div>
                <p className="border-t border-line-soft px-4 py-2 text-[10.5px] text-faint">
                  Last activity {timeAgo(new Date())} · Session expires in 12h
                </p>
              </div>
            ) : null}
          </div>
        </div>
      </header>

      <main className="mx-auto w-full max-w-[1500px] px-4 py-6 sm:px-6 lg:px-8">{children}</main>

      <footer className="mx-auto w-full max-w-[1500px] px-4 pb-8 pt-2 sm:px-6 lg:px-8">
        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-4 text-[11.5px] text-faint">
          <span>
            City University Bangladesh · Department of Computer Science &amp; Engineering · {course.code} {course.title} ·{" "}
            <a href="https://cityuniversity.ac.bd" target="_blank" rel="noreferrer" className="font-semibold text-brand-600 hover:text-brand-800">
              cityuniversity.ac.bd
            </a>
          </span>
          <span>
            {course.credits} credits · {settings ? `${settings.minAttendancePercent}% attendance required` : ""}
          </span>
        </div>
      </footer>
    </div>
  );
}
