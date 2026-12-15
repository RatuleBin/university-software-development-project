import { and, asc, eq, inArray } from "drizzle-orm";
import { db } from "@/db";
import { assignments, attendanceRecords, attendanceSessions, courses, examMarks, exams } from "@/db/schema";
import { jsonOk, requireTeacher } from "@/lib/api";
import { buildGradebook, gradeDistribution } from "@/lib/gradebook";

export const dynamic = "force-dynamic";

export async function GET() {
  const auth = await requireTeacher();
  if (!auth.ok) return auth.response;
  const courseId = auth.courseId;

  const [course, gradebook, sessions, assignmentRows, examRows] = await Promise.all([
    db.query.courses.findFirst({ where: eq(courses.id, courseId) }),
    buildGradebook(courseId),
    db
      .select()
      .from(attendanceSessions)
      .where(and(eq(attendanceSessions.courseId, courseId), eq(attendanceSessions.status, "completed")))
      .orderBy(asc(attendanceSessions.date)),
    db.select().from(assignments).where(eq(assignments.courseId, courseId)).orderBy(asc(assignments.dueDate)),
    db.select().from(exams).where(eq(exams.courseId, courseId)).orderBy(asc(exams.examDate)),
  ]);

  const sessionIds = sessions.map((s) => s.id);
  const examIds = examRows.map((e) => e.id);

  const [allRecords, allMarks] = await Promise.all([
    sessionIds.length ? db.select().from(attendanceRecords).where(inArray(attendanceRecords.sessionId, sessionIds)) : Promise.resolve([]),
    examIds.length ? db.select().from(examMarks).where(inArray(examMarks.examId, examIds)) : Promise.resolve([]),
  ]);

  const perSession = sessions.map((session) => {
    const own = allRecords.filter((r) => r.sessionId === session.id);
    const total = own.length || 1;
    const present = own.filter((r) => r.status === "present").length;
    const late = own.filter((r) => r.status === "late").length;
    return {
      id: session.id,
      date: session.date,
      topic: session.topic,
      percent: Math.round(((present + late * 0.75) / total) * 100),
      present,
      late,
      absent: own.filter((r) => r.status === "absent").length,
    };
  });

  const perAssignment = assignmentRows.map((assignment) => {
    const own = gradebook.submissions.filter((s) => s.assignmentId === assignment.id);
    const graded = own.filter((s) => s.obtainedMarks !== null);
    const percents = graded.map((s) => ((s.obtainedMarks ?? 0) / assignment.totalMarks) * 100);
    return {
      id: assignment.id,
      title: assignment.title,
      type: assignment.type,
      totalMarks: assignment.totalMarks,
      submitted: own.filter((s) => s.status !== "not_submitted").length,
      graded: graded.length,
      missing: own.filter((s) => s.status === "not_submitted").length,
      average: percents.length ? Math.round((percents.reduce((a, b) => a + b, 0) / percents.length) * 10) / 10 : null,
    };
  });

  const perExam = examRows.map((exam) => {
    const own = allMarks.filter((m) => m.examId === exam.id && m.marks !== null);
    const percents = own.map((m) => ((m.marks ?? 0) / exam.totalMarks) * 100);
    return {
      id: exam.id,
      title: exam.title,
      component: exam.component,
      totalMarks: exam.totalMarks,
      marked: own.length,
      average: percents.length ? Math.round((percents.reduce((a, b) => a + b, 0) / percents.length) * 10) / 10 : null,
      highest: percents.length ? Math.round(Math.max(...percents) * 10) / 10 : null,
      lowest: percents.length ? Math.round(Math.min(...percents) * 10) / 10 : null,
    };
  });

  const rows = gradebook.rows;
  const active = rows.filter((r) => r.status !== "withdrawn");

  const standingCounts = ["outstanding", "on-track", "watch", "at-risk", "critical"].map((key) => ({
    key,
    count: active.filter((r) => r.standing.key === key).length,
  }));

  const avgOrNull = (values: Array<number | null>) => {
    const clean = values.filter((v): v is number => v !== null && v !== undefined);
    return clean.length ? Math.round((clean.reduce((a, b) => a + b, 0) / clean.length) * 10) / 10 : null;
  };

  return jsonOk({
    course,
    teacher: auth.teacher,
    settings: gradebook.settings,
    rows,
    distribution: gradeDistribution(rows),
    standingCounts,
    perSession,
    perAssignment,
    perExam,
    componentAverages: {
      attendance: avgOrNull(active.map((r) => r.attendancePercent)),
      coursework: avgOrNull(active.map((r) => r.courseworkPercent)),
      midterm: avgOrNull(active.map((r) => r.midtermPercent)),
      final: avgOrNull(active.map((r) => r.finalPercent)),
      total: avgOrNull(active.map((r) => r.totalPercent)),
    },
    atRisk: active
      .filter(
        (r) =>
          (r.attendancePercent ?? 100) < gradebook.settings.minAttendancePercent ||
          (r.totalPercent ?? 100) < 40 ||
          r.standing.key === "critical",
      )
      .sort((a, b) => (a.totalPercent ?? 0) - (b.totalPercent ?? 0)),
    topPerformers: [...active].sort((a, b) => (b.totalPercent ?? 0) - (a.totalPercent ?? 0)).slice(0, 5),
    generatedAt: new Date().toISOString(),
  });
}
