"use client";

import { useId } from "react";
import { cx } from "@/lib/format";

export const CHART_COLORS = [
  "#ED1C24",
  "#22A077",
  "#A7A9AC",
  "#7B3FA0",
  "#C0334B",
  "#14627D",
  "#F26469",
  "#12805C",
  "#B26A00",
  "#68717A",
];

/* ------------------------------ Donut ------------------------------ */

export function DonutChart({
  data,
  size = 172,
  thickness = 20,
  centerValue,
  centerLabel,
}: {
  data: Array<{ label: string; value: number; color?: string }>;
  size?: number;
  thickness?: number;
  centerValue?: string;
  centerLabel?: string;
}) {
  const total = data.reduce((sum, d) => sum + d.value, 0);
  const radius = (size - thickness) / 2;
  const circumference = 2 * Math.PI * radius;
  let offset = 0;

  return (
    <div className="flex items-center gap-5">
      <svg width={size} height={size} viewBox={`0 0 ${size} ${size}`} className="shrink-0 -rotate-90">
        <circle cx={size / 2} cy={size / 2} r={radius} fill="none" stroke="#EDF0F6" strokeWidth={thickness} />
        {total > 0 &&
          data.map((item, index) => {
            const fraction = item.value / total;
            const dash = fraction * circumference;
            const el = (
              <circle
                key={`${item.label}-${index}`}
                cx={size / 2}
                cy={size / 2}
                r={radius}
                fill="none"
                stroke={item.color ?? CHART_COLORS[index % CHART_COLORS.length]}
                strokeWidth={thickness}
                strokeDasharray={`${Math.max(0, dash - 2)} ${circumference}`}
                strokeDashoffset={-offset}
                strokeLinecap="round"
                className="animate-draw transition-opacity hover:opacity-80"
                style={{ ["--dash" as string]: `${circumference}` }}
              >
                <title>{`${item.label}: ${item.value}`}</title>
              </circle>
            );
            offset += dash;
            return el;
          })}
      </svg>
      {(centerValue || data.length) && (
        <ul className="min-w-0 flex-1 space-y-1.5">
          {centerValue ? (
            <li className="mb-2">
              <span className="block font-display text-2xl font-semibold text-ink">{centerValue}</span>
              <span className="text-[11.5px] uppercase tracking-[0.08em] text-faint">{centerLabel}</span>
            </li>
          ) : null}
          {data.map((item, index) => (
            <li key={item.label} className="flex items-center gap-2 text-[12.5px]">
              <span
                className="h-2.5 w-2.5 shrink-0 rounded-full"
                style={{ background: item.color ?? CHART_COLORS[index % CHART_COLORS.length] }}
              />
              <span className="truncate text-muted">{item.label}</span>
              <span className="ml-auto font-semibold tabular-nums text-ink">{item.value}</span>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

/* ------------------------------ Gauge ------------------------------ */

export function RadialGauge({
  value,
  label,
  sublabel,
  size = 148,
  color = "#ED1C24",
  track = "#E7EBF2",
}: {
  value: number | null;
  label: string;
  sublabel?: string;
  size?: number;
  color?: string;
  track?: string;
}) {
  const stroke = 12;
  const radius = (size - stroke) / 2;
  const circumference = Math.PI * radius * 1.5;
  const pct = value === null ? 0 : Math.max(0, Math.min(100, value));
  const dash = (pct / 100) * circumference;
  const gid = useId();

  return (
    <div className="relative" style={{ width: size, height: size * 0.78 }}>
      <svg width={size} height={size * 0.78} viewBox={`0 0 ${size} ${size * 0.78}`}>
        <defs>
          <linearGradient id={gid} x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stopColor={color} />
            <stop offset="100%" stopColor={color} stopOpacity="0.65" />
          </linearGradient>
        </defs>
        <path
          d={describeArc(size / 2, size / 2, radius, -180, 45)}
          fill="none"
          stroke={track}
          strokeWidth={stroke}
          strokeLinecap="round"
        />
        <path
          d={describeArc(size / 2, size / 2, radius, -180, 45)}
          fill="none"
          stroke={`url(#${gid})`}
          strokeWidth={stroke}
          strokeLinecap="round"
          strokeDasharray={`${dash} ${circumference * 2}`}
          className="animate-draw"
          style={{ ["--dash" as string]: `${circumference}` }}
        />
      </svg>
      <div className="pointer-events-none absolute inset-x-0 bottom-0 text-center">
        <div className="font-display text-[26px] font-semibold leading-none tabular-nums text-ink">{label}</div>
        {sublabel ? <div className="mt-1 text-[11.5px] text-muted">{sublabel}</div> : null}
      </div>
    </div>
  );
}

function polar(cx: number, cy: number, r: number, deg: number) {
  const rad = (deg * Math.PI) / 180;
  return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
}

function describeArc(cx: number, cy: number, r: number, startAngle: number, endAngle: number) {
  const start = polar(cx, cy, r, endAngle);
  const end = polar(cx, cy, r, startAngle);
  const largeArc = endAngle - startAngle <= 180 ? "0" : "1";
  return `M ${start.x} ${start.y} A ${r} ${r} 0 ${largeArc} 0 ${end.x} ${end.y}`;
}

/* ------------------------------ Bars ------------------------------- */

export function BarChart({
  data,
  height = 190,
  valueSuffix = "",
  color = "#ED1C24",
  showValues = true,
}: {
  data: Array<{ label: string; value: number; color?: string; hint?: string }>;
  height?: number;
  valueSuffix?: string;
  color?: string;
  showValues?: boolean;
}) {
  const max = Math.max(1, ...data.map((d) => d.value));
  return (
    <div className="w-full">
      <div className="flex items-end gap-2" style={{ height }}>
        {data.map((item, index) => {
          const pct = (item.value / max) * 100;
          return (
            <div key={`${item.label}-${index}`} className="group flex h-full min-w-0 flex-1 flex-col justify-end gap-1.5">
              {showValues ? (
                <span className="text-center text-[11px] font-semibold tabular-nums text-muted">
                  {item.value}
                  {valueSuffix}
                </span>
              ) : null}
              <div
                className="w-full rounded-t-md transition-all duration-500 group-hover:brightness-110"
                style={{
                  height: `${Math.max(2, pct)}%`,
                  background: item.color ?? color,
                  animationDelay: `${index * 40}ms`,
                }}
                title={item.hint ?? `${item.label}: ${item.value}${valueSuffix}`}
              />
            </div>
          );
        })}
      </div>
      <div className="mt-2 flex gap-2 border-t border-line-soft pt-2">
        {data.map((item, index) => (
          <span key={`${item.label}-l-${index}`} className="min-w-0 flex-1 truncate text-center text-[10.5px] font-medium text-faint">
            {item.label}
          </span>
        ))}
      </div>
    </div>
  );
}

/* ------------------------------ Area ------------------------------- */

export function AreaChart({
  points,
  labels,
  height = 200,
  color = "#ED1C24",
  max = 100,
  unit = "%",
}: {
  points: number[];
  labels: string[];
  height?: number;
  color?: string;
  max?: number;
  unit?: string;
}) {
  const gid = useId();
  const width = 640;
  const padX = 8;
  const padY = 14;
  const count = Math.max(points.length, 2);
  const step = (width - padX * 2) / (count - 1);

  const coords = points.map((value, index) => ({
    x: padX + index * step,
    y: padY + (1 - Math.max(0, Math.min(max, value)) / max) * (height - padY * 2),
    value,
    label: labels[index] ?? "",
  }));

  const line = coords
    .map((c, i) => {
      if (i === 0) return `M ${c.x} ${c.y}`;
      const prev = coords[i - 1];
      const cx1 = prev.x + step / 2;
      const cx2 = c.x - step / 2;
      return `C ${cx1} ${prev.y}, ${cx2} ${c.y}, ${c.x} ${c.y}`;
    })
    .join(" ");

  const area = coords.length ? `${line} L ${coords[coords.length - 1].x} ${height} L ${coords[0].x} ${height} Z` : "";

  return (
    <div className="w-full">
      <svg viewBox={`0 0 ${width} ${height}`} className="h-[200px] w-full" preserveAspectRatio="none">
        <defs>
          <linearGradient id={gid} x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor={color} stopOpacity="0.28" />
            <stop offset="100%" stopColor={color} stopOpacity="0" />
          </linearGradient>
        </defs>
        {[0.25, 0.5, 0.75].map((ratio) => (
          <line
            key={ratio}
            x1={padX}
            x2={width - padX}
            y1={padY + ratio * (height - padY * 2)}
            y2={padY + ratio * (height - padY * 2)}
            stroke="#E4E9F2"
            strokeDasharray="3 5"
            strokeWidth="1"
          />
        ))}
        <path d={area} fill={`url(#${gid})`} />
        <path d={line} fill="none" stroke={color} strokeWidth="2.4" strokeLinecap="round" className="animate-draw" style={{ ["--dash" as string]: "1600" }} strokeDasharray="1600" />
        {coords.map((c, i) => (
          <g key={i}>
            <circle cx={c.x} cy={c.y} r="3.6" fill="#fff" stroke={color} strokeWidth="2">
              <title>{`${c.label}: ${c.value}${unit}`}</title>
            </circle>
          </g>
        ))}
      </svg>
      <div className="mt-1 flex justify-between text-[10.5px] font-medium text-faint">
        {labels.map((label, index) => (
          <span key={`${label}-${index}`} className={cx(index % 2 === 1 && labels.length > 8 && "hidden sm:inline")}>
            {label}
          </span>
        ))}
      </div>
    </div>
  );
}

/* ---------------------------- Heat strip ---------------------------- */

export function HeatStrip({
  cells,
}: {
  cells: Array<{ label: string; value: number | null; sub?: string }>;
}) {
  const colorFor = (value: number | null) => {
    if (value === null) return "#EEF1F6";
    if (value >= 90) return "#12805C";
    if (value >= 80) return "#22A077";
    if (value >= 70) return "#8FC9B2";
    if (value >= 60) return "#F0CD8A";
    if (value >= 50) return "#E9A23B";
    return "#C0334B";
  };
  return (
    <div className="flex flex-wrap gap-1.5">
      {cells.map((cell, index) => (
        <div
          key={`${cell.label}-${index}`}
          title={`${cell.label}${cell.sub ? ` · ${cell.sub}` : ""}: ${cell.value === null ? "no data" : `${cell.value}%`}`}
          className="group relative h-9 min-w-9 flex-1 rounded-md ring-1 ring-black/[0.04] transition-transform hover:scale-[1.06]"
          style={{ background: colorFor(cell.value) }}
        >
          <span className="absolute inset-x-0 bottom-0.5 text-center text-[8.5px] font-bold uppercase text-white/85 mix-blend-luminosity">
            {cell.label}
          </span>
        </div>
      ))}
    </div>
  );
}
