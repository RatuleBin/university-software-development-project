import { and, asc, desc, eq, gt, isNull } from "drizzle-orm";
import { db } from "@/db";
import {
  activityLogs,
  announcements,
  assignments,
  attendanceRecords,
  attendanceSessions,
  courses,
  exams,
  submissions,
} from "@/db/schema";
import { buildGradebook, gradeDistribution } from "@/lib/gradebook";
import { todayISO } from "@/lib/format";

export async function getDashboardData(courseId: number) {
  const [course, gradebook, logs, notices, upcomingSessions, upcomingAssignments, upcomingExams, pendingSubmissions] =
    await Promise.all([
      db.query.courses.findFirst({ where: eq(courses.id, courseId) }),
      buildGradebook(courseId),
      db.select().from(activityLogs).where(eq(activityLogs.courseId, courseId)).orderBy(desc(activityLogs.id)).limit(8),
      db
        .select()
        .from(announcements)
        .where(eq(announcements.courseId, courseId))
        .orderBy(desc(announcements.pinned), desc(announcements.publishedAt))
        .limit(4),
      db
        .select()
        .from(attendanceSessions)
        .where(and(eq(attendanceSessions.courseId, courseId), gt(attendanceSessions.date, todayISO())))
        .orderBy(asc(attendanceSessions.date))
        .limit(3),
      db
        .select()
        .from(assignments)
        .where(and(eq(assignments.courseId, courseId), gt(assignments.dueDate, new Date())))
        .orderBy(asc(assignments.dueDate))
        .limit(3),
      db
        .select()
        .from(exams)
        .where(and(eq(exams.courseId, courseId), gt(exams.examDate, todayISO())))
        .orderBy(asc(exams.examDate))
        .limit(2),
      db.select().from(submissions).where(isNull(submissions.obtainedMarks)),
    ]);

  const rows = gradebook.rows.filter((row) => row.status !== "withdrawn");

  const completedSessions = await db
    .select()
    .from(attendanceSessions)
    .where(and(eq(attendanceSessions.courseId, courseId), eq(attendanceSessions.status, "completed")))
    .orderBy(asc(attendanceSessions.date));

  const recordsBySession = await Promise.all(
    completedSessions.map((session) =>
      db.select().from(attendanceRecords).where(eq(attendanceRecords.sessionId, session.id)),
    ),
  );

  const sessionStats = completedSessions.map((session, index) => {
    const records = recordsBySession[index];
    const total = records.length || 1;
    const present = records.filter((r) => r.status === "present").length;
    const late = records.filter((r) => r.status === "late").length;
    return {
      id: session.id,
      date: session.date,
      topic: session.topic,
      percent: Math.round(((present + late * 0.75) / total) * 100),
      present,
      late,
      absent: records.filter((r) => r.status === "absent").length,
    };
  });

  const withValue = <T,>(values: Array<T | null>): T[] => values.filter((v): v is T => v !== null && v !== undefined);
  const avg = (values: number[]) =>
    values.length === 0 ? null : Math.round((values.reduce((a, b) => a + b, 0) / values.length) * 10) / 10;

  const scored = withValue(rows.map((r) => r.totalPercent));

  const kpis = {
    totalStudents: gradebook.rows.length,
    activeStudents: rows.length,
    avgAttendance: avg(withValue(rows.map((r) => r.attendancePercent))),
    classAverage: avg(scored),
    highestScore: scored.length ? Math.max(...scored) : null,
    lowestScore: scored.length ? Math.min(...scored) : null,
    pendingGrading:
      pendingSubmissions.filter((s) => s.status === "submitted" || s.status === "late").length +
      rows.reduce((sum, r) => sum + r.pendingGrading, 0),
    atRisk: rows.filter((r) => r.standing.key === "at-risk" || r.standing.key === "critical").length,
    needsAttention: rows.filter((r) => r.standing.key === "watch").length,
    completedSessions: completedSessions.length,
    scheduledSessions: upcomingSessions.length,
    assignmentsPublished: gradebook.assignments.length,
    examsScheduled: gradebook.exams.length,
    passRate: scored.length ? Math.round((scored.filter((p) => p >= 40).length / scored.length) * 100) : null,
  };

  return {
    course,
    settings: gradebook.settings,
    kpis,
    gradeDistribution: gradeDistribution(rows),
    attendanceTrend: sessionStats.slice(-12),
    attendanceBreakdown: {
      present: rows.reduce((s, r) => s + r.present, 0),
      late: rows.reduce((s, r) => s + r.late, 0),
      excused: rows.reduce((s, r) => s + r.excused, 0),
      absent: rows.reduce((s, r) => s + r.absent, 0),
    },
    submissionStatus: {
      graded: gradebook.submissions.filter((s) => s.obtainedMarks !== null).length,
      submitted: gradebook.submissions.filter((s) => s.obtainedMarks === null && s.status !== "not_submitted").length,
      missing: gradebook.submissions.filter((s) => s.status === "not_submitted").length,
    },
    topPerformers: [...rows]
      .filter((r) => r.totalPercent !== null)
      .sort((a, b) => (b.totalPercent ?? 0) - (a.totalPercent ?? 0))
      .slice(0, 5),
    needsAttention: [...rows].sort((a, b) => (a.totalPercent ?? 100) - (b.totalPercent ?? 100)).slice(0, 5),
    upcomingSessions,
    upcomingAssignments,
    upcomingExams,
    announcements: notices,
    activity: logs,
  };
}

export type DashboardData = Awaited<ReturnType<typeof getDashboardData>>;
