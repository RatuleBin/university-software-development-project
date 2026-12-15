/**
 * City University Bangladesh — undergraduate grading scale (UGC standard).
 * Percentage bands map to letter grades and grade points out of 4.00.
 */

export type GradeBand = {
  grade: string;
  min: number;
  max: number;
  point: number;
  label: string;
  tone: "excellent" | "good" | "average" | "weak" | "fail";
};

export const GRADE_SCALE: GradeBand[] = [
  { grade: "A+", min: 80, max: 100, point: 4.0, label: "Outstanding", tone: "excellent" },
  { grade: "A", min: 74, max: 79.999, point: 3.75, label: "Excellent", tone: "excellent" },
  { grade: "A-", min: 70, max: 73.999, point: 3.5, label: "Very Good", tone: "good" },
  { grade: "B+", min: 65, max: 69.999, point: 3.25, label: "Good", tone: "good" },
  { grade: "B", min: 60, max: 64.999, point: 3.0, label: "Satisfactory", tone: "good" },
  { grade: "B-", min: 55, max: 59.999, point: 2.75, label: "Above Average", tone: "average" },
  { grade: "C+", min: 50, max: 54.999, point: 2.5, label: "Average", tone: "average" },
  { grade: "C", min: 45, max: 49.999, point: 2.25, label: "Below Average", tone: "average" },
  { grade: "D", min: 40, max: 44.999, point: 2.0, label: "Poor", tone: "weak" },
  { grade: "F", min: 0, max: 39.999, point: 0.0, label: "Fail", tone: "fail" },
];

export function gradeBand(percent: number | null | undefined): GradeBand {
  const value = Number.isFinite(percent ?? NaN) ? Math.max(0, Math.min(100, percent ?? 0)) : 0;
  return GRADE_SCALE.find((band) => value >= band.min && value <= band.max) ?? GRADE_SCALE[GRADE_SCALE.length - 1];
}

export function letterGrade(percent: number | null | undefined): string {
  return gradeBand(percent).grade;
}

export function gradePoint(percent: number | null | undefined): number {
  return gradeBand(percent).point;
}

export const ATTENDANCE_VALUE: Record<string, number> = {
  present: 1,
  late: 0.75,
  excused: 0.5,
  absent: 0,
};

export type WeightSet = {
  attendanceWeight: number;
  courseworkWeight: number;
  midtermWeight: number;
  finalWeight: number;
};

export type ComponentScore = {
  key: keyof WeightSet;
  label: string;
  raw: number | null;
  weight: number;
  earned: number | null;
};

/**
 * Normalises the configured weights against only the components that already
 * have data, so the gradebook stays meaningful mid-semester.
 */
export function computeFinal(components: ComponentScore[]): {
  total: number | null;
  components: ComponentScore[];
} {
  const active = components.filter((c) => c.raw !== null && c.weight > 0);
  if (active.length === 0) return { total: null, components };

  const weightSum = active.reduce((sum, c) => sum + c.weight, 0);
  const total = active.reduce((sum, c) => sum + ((c.raw as number) * c.weight) / weightSum, 0);

  return {
    total: Math.round(total * 100) / 100,
    components: components.map((c) => ({
      ...c,
      earned: c.raw === null || c.weight === 0 ? null : Math.round(((c.raw * c.weight) / weightSum) * 100) / 100,
    })),
  };
}

export type Standing = {
  key: "outstanding" | "on-track" | "watch" | "at-risk" | "critical";
  label: string;
  hint: string;
};

export function standingFor(percent: number | null, attendancePercent: number | null): Standing {
  const p = percent ?? 0;
  const a = attendancePercent ?? 100;
  if (p >= 80 && a >= 85) return { key: "outstanding", label: "Outstanding", hint: "Consistent top performer" };
  if (p >= 65) return { key: "on-track", label: "On Track", hint: "Meets course expectations" };
  if (p >= 50 || a < 70) return { key: "watch", label: "Needs Attention", hint: a < 70 ? "Attendance below 70% requirement" : "Borderline performance" };
  if (p >= 40) return { key: "at-risk", label: "At Risk", hint: "Advisory meeting recommended" };
  return { key: "critical", label: "Critical", hint: "Immediate intervention required" };
}

export function average(values: number[]): number | null {
  if (values.length === 0) return null;
  return Math.round((values.reduce((a, b) => a + b, 0) / values.length) * 100) / 100;
}

export function clamp(value: number, min = 0, max = 100): number {
  return Math.min(max, Math.max(min, value));
}
