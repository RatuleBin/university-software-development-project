import type { ReactNode } from "react";
import { Icon, type IconName } from "@/components/icons";
import { ProgressBar } from "@/components/ui";
import { cx } from "@/lib/format";

const ACCENTS = {
  brand: { chip: "bg-brand-50 text-brand-600 ring-brand-100", bar: "bg-brand-500", glow: "from-brand-50/70" },
  gold: { chip: "bg-gold-50 text-gold-600 ring-gold-100", bar: "bg-gold-400", glow: "from-gold-50/80" },
  jade: { chip: "bg-jade-50 text-jade-600 ring-jade-100", bar: "bg-jade-400", glow: "from-jade-50/80" },
  rose: { chip: "bg-rose-soft text-rose ring-[#F6D5DA]", bar: "bg-rose", glow: "from-rose-soft/80" },
  violet: { chip: "bg-[#F2ECFB] text-[#6B3E9E] ring-[#E3D6F5]", bar: "bg-[#7B3FA0]", glow: "from-[#F2ECFB]/80" },
} as const;

export type StatAccent = keyof typeof ACCENTS;

export function StatCard({
  label,
  value,
  unit,
  hint,
  icon,
  accent = "brand",
  progress,
  footer,
  className,
}: {
  label: string;
  value: ReactNode;
  unit?: string;
  hint?: ReactNode;
  icon: IconName;
  accent?: StatAccent;
  progress?: number | null;
  footer?: ReactNode;
  className?: string;
}) {
  const tone = ACCENTS[accent];
  return (
    <div
      className={cx(
        "group relative overflow-hidden rounded-2xl border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(13,27,42,0.04),0_12px_30px_-22px_rgba(13,27,42,0.3)] transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-[0_1px_2px_rgba(13,27,42,0.05),0_18px_40px_-22px_rgba(11,37,76,0.45)]",
        className,
      )}
    >
      <div className={cx("pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-gradient-to-br to-transparent opacity-0 blur-xl transition-opacity duration-300 group-hover:opacity-100", tone.glow)} />
      <div className="relative flex items-start justify-between gap-3">
        <span className={cx("grid h-9 w-9 shrink-0 place-items-center rounded-xl ring-1", tone.chip)}>
          <Icon name={icon} className="h-[18px] w-[18px]" strokeWidth={1.9} />
        </span>
        {hint ? <span className="text-right text-[11px] font-medium leading-tight text-faint">{hint}</span> : null}
      </div>
      <p className="relative mt-3 text-[11.5px] font-semibold uppercase tracking-[0.09em] text-muted">{label}</p>
      <p className="relative mt-1 flex items-baseline gap-1">
        <span className="font-display text-[28px] font-semibold leading-none tabular-nums text-ink">{value}</span>
        {unit ? <span className="text-[13px] font-semibold text-muted">{unit}</span> : null}
      </p>
      {progress !== undefined ? (
        <div className="relative mt-3">
          <div className={cx("h-1.5 w-full overflow-hidden rounded-full bg-[#E7EBF2]")}>
            <div className={cx("h-full rounded-full transition-[width] duration-700", tone.bar)} style={{ width: `${Math.max(0, Math.min(100, progress ?? 0))}%` }} />
          </div>
        </div>
      ) : null}
      {footer ? <div className="relative mt-3 border-t border-line-soft pt-2.5 text-[11.5px] text-muted">{footer}</div> : null}
    </div>
  );
}

export function MiniStat({ label, value, tone = "text-ink" }: { label: string; value: ReactNode; tone?: string }) {
  return (
    <div>
      <p className={cx("font-display text-[15px] font-semibold tabular-nums", tone)}>{value}</p>
      <p className="text-[10.5px] font-semibold uppercase tracking-[0.08em] text-faint">{label}</p>
    </div>
  );
}

export { ProgressBar };
