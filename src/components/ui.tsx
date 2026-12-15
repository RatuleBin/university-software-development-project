"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useId,
  useMemo,
  useRef,
  useState,
  type ButtonHTMLAttributes,
  type InputHTMLAttributes,
  type ReactNode,
  type SelectHTMLAttributes,
  type TextareaHTMLAttributes,
} from "react";
import Link from "next/link";
import { Icon, type IconName } from "@/components/icons";
import { cx, initialsOf, toneFor } from "@/lib/format";

/* ------------------------------------------------------------------ */
/* Button                                                              */
/* ------------------------------------------------------------------ */

type ButtonVariant = "primary" | "secondary" | "ghost" | "danger" | "gold" | "subtle";
type ButtonSize = "sm" | "md" | "lg" | "icon";

const BUTTON_VARIANTS: Record<ButtonVariant, string> = {
  primary:
    "bg-brand-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.18)_inset,0_6px_16px_-8px_rgba(19,68,146,0.9)] hover:bg-brand-700 active:bg-brand-800",
  secondary: "bg-white text-ink border border-line hover:border-brand-300 hover:bg-brand-50/60 active:bg-brand-50",
  ghost: "text-ink-soft hover:bg-brand-50 hover:text-brand-700",
  danger: "bg-rose text-white hover:brightness-110 active:brightness-95",
  gold: "bg-gold-400 text-[#3b2708] hover:bg-gold-300 active:bg-gold-500 active:text-white",
  subtle: "bg-brand-50 text-brand-700 hover:bg-brand-100 border border-brand-100",
};

const BUTTON_SIZES: Record<ButtonSize, string> = {
  sm: "h-8 px-3 text-[12.5px] gap-1.5 rounded-lg",
  md: "h-10 px-4 text-[13.5px] gap-2 rounded-xl",
  lg: "h-12 px-6 text-sm gap-2 rounded-xl",
  icon: "h-9 w-9 justify-center rounded-lg",
};

export function ButtonLink({
  href,
  variant = "primary",
  size = "md",
  icon,
  iconRight,
  className,
  children,
}: {
  href: string;
  variant?: ButtonVariant;
  size?: ButtonSize;
  icon?: IconName;
  iconRight?: IconName;
  className?: string;
  children: ReactNode;
}) {
  return (
    <Link
      href={href}
      className={cx(
        "inline-flex select-none items-center font-semibold tracking-[-0.01em] transition-all duration-150",
        BUTTON_VARIANTS[variant],
        BUTTON_SIZES[size],
        className,
      )}
    >
      {icon ? <Icon name={icon} className={size === "sm" ? "h-3.5 w-3.5" : "h-4 w-4"} strokeWidth={1.9} /> : null}
      {children}
      {iconRight ? <Icon name={iconRight} className={size === "sm" ? "h-3.5 w-3.5" : "h-4 w-4"} strokeWidth={1.9} /> : null}
    </Link>
  );
}

export function Button({
  variant = "primary",
  size = "md",
  icon,
  iconRight,
  loading,
  className,
  children,
  disabled,
  ...rest
}: {
  variant?: ButtonVariant;
  size?: ButtonSize;
  icon?: IconName;
  iconRight?: IconName;
  loading?: boolean;
} & ButtonHTMLAttributes<HTMLButtonElement>) {
  return (
    <button
      className={cx(
        "inline-flex select-none items-center font-semibold tracking-[-0.01em] transition-all duration-150",
        "disabled:pointer-events-none disabled:opacity-50",
        BUTTON_VARIANTS[variant],
        BUTTON_SIZES[size],
        className,
      )}
      disabled={disabled || loading}
      {...rest}
    >
      {loading ? (
        <span className="h-3.5 w-3.5 animate-spin rounded-full border-[2px] border-current border-t-transparent" />
      ) : icon ? (
        <Icon name={icon} className={size === "sm" ? "h-3.5 w-3.5" : "h-4 w-4"} strokeWidth={1.9} />
      ) : null}
      {children}
      {iconRight && !loading ? (
        <Icon name={iconRight} className={size === "sm" ? "h-3.5 w-3.5" : "h-4 w-4"} strokeWidth={1.9} />
      ) : null}
    </button>
  );
}

/* ------------------------------------------------------------------ */
/* Badge & pills                                                       */
/* ------------------------------------------------------------------ */

export type Tone =
  | "neutral"
  | "brand"
  | "success"
  | "warning"
  | "danger"
  | "gold"
  | "violet"
  | "info";

const TONES: Record<Tone, string> = {
  neutral: "bg-[#EEF1F6] text-ink-soft border-[#DFE4EC]",
  brand: "bg-brand-50 text-brand-700 border-brand-100",
  success: "bg-jade-50 text-jade-600 border-jade-100",
  warning: "bg-[#FDF3E3] text-[#96600F] border-[#F6E2BE]",
  danger: "bg-rose-soft text-rose border-[#F6D5DA]",
  gold: "bg-gold-50 text-gold-600 border-gold-100",
  violet: "bg-[#F2ECFB] text-[#6B3E9E] border-[#E3D6F5]",
  info: "bg-[#E7F3F8] text-[#14627D] border-[#CDE6F0]",
};

export function Badge({
  tone = "neutral",
  children,
  className,
  icon,
  dot,
}: {
  tone?: Tone;
  children: ReactNode;
  className?: string;
  icon?: IconName;
  dot?: boolean;
}) {
  return (
    <span
      className={cx(
        "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-[3px] text-[11px] font-semibold leading-tight whitespace-nowrap",
        TONES[tone],
        className,
      )}
    >
      {dot ? <span className="h-1.5 w-1.5 rounded-full bg-current" /> : null}
      {icon ? <Icon name={icon} className="h-3 w-3" strokeWidth={2.2} /> : null}
      {children}
    </span>
  );
}

export function Avatar({
  name,
  size = "md",
  className,
  sub,
}: {
  name: string;
  size?: "xs" | "sm" | "md" | "lg" | "xl";
  className?: string;
  sub?: string;
}) {
  const sizes = {
    xs: "h-6 w-6 text-[9.5px]",
    sm: "h-8 w-8 text-[11px]",
    md: "h-10 w-10 text-[13px]",
    lg: "h-14 w-14 text-base",
    xl: "h-20 w-20 text-xl",
  } as const;
  return (
    <span
      className={cx(
        "relative inline-flex shrink-0 items-center justify-center rounded-xl font-bold tracking-tight ring-1 ring-black/[0.04]",
        sizes[size],
        toneFor(sub ?? name),
        className,
      )}
    >
      {initialsOf(name)}
    </span>
  );
}

/* ------------------------------------------------------------------ */
/* Card                                                                */
/* ------------------------------------------------------------------ */

export function Card({
  className,
  children,
  as: Tag = "section",
}: {
  className?: string;
  children: ReactNode;
  as?: "section" | "div" | "article";
}) {
  return (
    <Tag
      className={cx(
        "rounded-2xl border border-line bg-surface shadow-[0_1px_2px_rgba(13,27,42,0.04),0_10px_28px_-18px_rgba(13,27,42,0.22)]",
        className,
      )}
    >
      {children}
    </Tag>
  );
}

export function CardHead({
  title,
  subtitle,
  icon,
  action,
  className,
}: {
  title: ReactNode;
  subtitle?: ReactNode;
  icon?: IconName;
  action?: ReactNode;
  className?: string;
}) {
  return (
    <header
      className={cx(
        "flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-4",
        className,
      )}
    >
      <div className="flex items-start gap-3">
        {icon ? (
          <span className="mt-0.5 grid h-8 w-8 place-items-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100">
            <Icon name={icon} className="h-4 w-4" strokeWidth={1.9} />
          </span>
        ) : null}
        <div>
          <h3 className="text-[15px] font-semibold text-ink">{title}</h3>
          {subtitle ? <p className="mt-0.5 text-[12.5px] leading-snug text-muted">{subtitle}</p> : null}
        </div>
      </div>
      {action ? <div className="flex items-center gap-2">{action}</div> : null}
    </header>
  );
}

/* ------------------------------------------------------------------ */
/* Form controls                                                       */
/* ------------------------------------------------------------------ */

export function Field({
  label,
  hint,
  error,
  required,
  children,
  className,
}: {
  label?: string;
  hint?: string;
  error?: string;
  required?: boolean;
  children: ReactNode;
  className?: string;
}) {
  return (
    <label className={cx("block", className)}>
      {label ? (
        <span className="mb-1.5 flex items-center gap-1 text-[11.5px] font-semibold uppercase tracking-[0.06em] text-muted">
          {label}
          {required ? <span className="text-rose">*</span> : null}
        </span>
      ) : null}
      {children}
      {error ? (
        <span className="mt-1 flex items-center gap-1 text-[11.5px] font-medium text-rose">
          <Icon name="alert" className="h-3 w-3" strokeWidth={2} />
          {error}
        </span>
      ) : hint ? (
        <span className="mt-1 block text-[11.5px] leading-snug text-faint">{hint}</span>
      ) : null}
    </label>
  );
}

const CONTROL =
  "w-full rounded-xl border bg-white px-3.5 text-[13.5px] text-ink placeholder:text-faint transition-colors duration-150 focus:border-brand-400 focus:bg-brand-50/40 focus:outline-none disabled:bg-surface-alt disabled:text-muted";

export function TextInput({
  className,
  invalid,
  ...rest
}: { invalid?: boolean } & InputHTMLAttributes<HTMLInputElement>) {
  return (
    <input
      className={cx(CONTROL, "h-10", invalid ? "border-rose" : "border-line", className)}
      {...rest}
    />
  );
}

export function TextArea({
  className,
  invalid,
  ...rest
}: { invalid?: boolean } & TextareaHTMLAttributes<HTMLTextAreaElement>) {
  return (
    <textarea
      className={cx(CONTROL, "min-h-[92px] py-2.5 leading-relaxed", invalid ? "border-rose" : "border-line", className)}
      {...rest}
    />
  );
}

export function SelectInput({
  className,
  children,
  ...rest
}: SelectHTMLAttributes<HTMLSelectElement>) {
  return (
    <div className="relative">
      <select
        className={cx(CONTROL, "h-10 cursor-pointer appearance-none border-line pr-9", className)}
        {...rest}
      >
        {children}
      </select>
      <Icon
        name="chevronDown"
        className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted"
        strokeWidth={2}
      />
    </div>
  );
}

export function Toggle({
  checked,
  onChange,
  label,
  description,
}: {
  checked: boolean;
  onChange: (value: boolean) => void;
  label: string;
  description?: string;
}) {
  return (
    <button
      type="button"
      onClick={() => onChange(!checked)}
      className="flex w-full items-center justify-between gap-4 rounded-xl border border-line bg-white px-4 py-3 text-left transition-colors hover:border-brand-200"
    >
      <span>
        <span className="block text-[13.5px] font-semibold text-ink">{label}</span>
        {description ? <span className="mt-0.5 block text-[12px] leading-snug text-muted">{description}</span> : null}
      </span>
      <span
        className={cx(
          "relative h-6 w-11 shrink-0 rounded-full transition-colors duration-200",
          checked ? "bg-jade-400" : "bg-[#CFD7E3]",
        )}
      >
        <span
          className={cx(
            "absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all duration-200",
            checked ? "left-[22px]" : "left-0.5",
          )}
        />
      </span>
    </button>
  );
}

/* ------------------------------------------------------------------ */
/* Feedback                                                            */
/* ------------------------------------------------------------------ */

export function ProgressBar({
  value,
  tone = "brand",
  className,
  height = "h-2",
}: {
  value: number | null;
  tone?: "brand" | "success" | "warning" | "danger" | "gold";
  className?: string;
  height?: string;
}) {
  const tones = {
    brand: "bg-brand-500",
    success: "bg-jade-400",
    warning: "bg-gold-400",
    danger: "bg-rose",
    gold: "bg-gold-400",
  } as const;
  const pct = value === null ? 0 : Math.max(0, Math.min(100, value));
  return (
    <div className={cx("w-full overflow-hidden rounded-full bg-[#E7EBF2]", height, className)}>
      <div
        className={cx("h-full rounded-full transition-[width] duration-700 ease-out", tones[tone])}
        style={{ width: `${pct}%` }}
      />
    </div>
  );
}

export function EmptyState({
  icon = "info",
  title,
  description,
  action,
}: {
  icon?: IconName;
  title: string;
  description?: string;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center">
      <span className="grid h-14 w-14 place-items-center rounded-2xl border border-line bg-surface-alt text-muted">
        <Icon name={icon} className="h-6 w-6" strokeWidth={1.6} />
      </span>
      <div>
        <p className="text-[15px] font-semibold text-ink">{title}</p>
        {description ? <p className="mx-auto mt-1 max-w-sm text-[13px] leading-relaxed text-muted">{description}</p> : null}
      </div>
      {action}
    </div>
  );
}

export function Skeleton({ className }: { className?: string }) {
  return <div className={cx("animate-pulse-soft rounded-lg bg-[#E6EAF2]", className)} />;
}

type ToastItem = { id: number; message: string; tone: Tone };
const ToastContext = createContext<{ push: (message: string, tone?: Tone) => void }>({ push: () => {} });

export function ToastProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<ToastItem[]>([]);
  const counter = useRef(0);

  const push = useCallback((message: string, tone: Tone = "brand") => {
    const id = ++counter.current;
    setItems((prev) => [...prev.slice(-2), { id, message, tone }]);
    setTimeout(() => setItems((prev) => prev.filter((t) => t.id !== id)), 3600);
  }, []);

  const value = useMemo(() => ({ push }), [push]);

  return (
    <ToastContext.Provider value={value}>
      {children}
      <div className="pointer-events-none fixed bottom-5 right-5 z-[100] flex w-[min(360px,calc(100vw-2.5rem))] flex-col gap-2">
        {items.map((item) => (
          <div
            key={item.id}
            className={cx(
              "animate-pop pointer-events-auto flex items-start gap-2.5 rounded-xl border px-4 py-3 shadow-[0_18px_40px_-18px_rgba(11,37,76,0.5)] backdrop-blur",
              TONES[item.tone],
              "bg-white/95",
            )}
          >
            <Icon name={item.tone === "danger" ? "alert" : item.tone === "success" ? "check" : "info"} className="mt-0.5 h-4 w-4 shrink-0" strokeWidth={2.1} />
            <p className="text-[13px] font-semibold leading-snug">{item.message}</p>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  );
}

export function useToast() {
  return useContext(ToastContext);
}

/* ------------------------------------------------------------------ */
/* Modal                                                               */
/* ------------------------------------------------------------------ */

export function Modal({
  open,
  onClose,
  title,
  subtitle,
  children,
  footer,
  size = "md",
}: {
  open: boolean;
  onClose: () => void;
  title: ReactNode;
  subtitle?: ReactNode;
  children: ReactNode;
  footer?: ReactNode;
  size?: "sm" | "md" | "lg" | "xl";
}) {
  const titleId = useId();

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
    };
    document.addEventListener("keydown", onKey);
    const previous = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = previous;
    };
  }, [open, onClose]);

  if (!open) return null;

  const widths = { sm: "max-w-md", md: "max-w-2xl", lg: "max-w-4xl", xl: "max-w-6xl" } as const;

  return (
    <div className="fixed inset-0 z-[90] flex items-start justify-center overflow-y-auto p-4 sm:p-6">
      <div
        className="animate-fade fixed inset-0 bg-[#171719]/50 backdrop-blur-[3px]"
        onClick={onClose}
        aria-hidden="true"
      />
      <div
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        className={cx(
          "animate-pop relative my-auto w-full overflow-hidden rounded-2xl border border-line bg-white shadow-[0_30px_80px_-24px_rgba(11,37,76,0.55)]",
          widths[size],
        )}
      >
        <header className="flex items-start justify-between gap-4 border-b border-line-soft bg-surface-alt px-5 py-4">
          <div>
            <h2 id={titleId} className="text-[16px] font-semibold text-ink">
              {title}
            </h2>
            {subtitle ? <p className="mt-0.5 text-[12.5px] text-muted">{subtitle}</p> : null}
          </div>
          <button
            type="button"
            onClick={onClose}
            className="grid h-8 w-8 place-items-center rounded-lg text-muted transition-colors hover:bg-white hover:text-ink"
            aria-label="Close dialog"
          >
            <Icon name="close" className="h-4 w-4" strokeWidth={2} />
          </button>
        </header>
        <div className="scrollbar-slim max-h-[calc(100vh-16rem)] overflow-y-auto px-5 py-5">{children}</div>
        {footer ? (
          <footer className="flex flex-wrap items-center justify-end gap-2 border-t border-line-soft bg-surface-alt px-5 py-3.5">
            {footer}
          </footer>
        ) : null}
      </div>
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Misc                                                                */
/* ------------------------------------------------------------------ */

export function Segmented<T extends string>({
  value,
  onChange,
  options,
  className,
}: {
  value: T;
  onChange: (value: T) => void;
  options: Array<{ value: T; label: string; icon?: IconName }>;
  className?: string;
}) {
  return (
    <div className={cx("inline-flex rounded-xl border border-line bg-surface-alt p-1", className)}>
      {options.map((option) => (
        <button
          key={option.value}
          type="button"
          onClick={() => onChange(option.value)}
          className={cx(
            "inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[12.5px] font-semibold transition-all duration-150",
            value === option.value
              ? "bg-white text-brand-700 shadow-[0_1px_3px_rgba(13,27,42,0.12)]"
              : "text-muted hover:text-ink",
          )}
        >
          {option.icon ? <Icon name={option.icon} className="h-3.5 w-3.5" strokeWidth={2} /> : null}
          {option.label}
        </button>
      ))}
    </div>
  );
}

export function StatPill({
  label,
  value,
  tone = "brand",
  icon,
}: {
  label: string;
  value: ReactNode;
  tone?: Tone;
  icon?: IconName;
}) {
  return (
    <div className={cx("flex items-center gap-2 rounded-xl border px-3 py-2", TONES[tone])}>
      {icon ? <Icon name={icon} className="h-3.5 w-3.5" strokeWidth={2} /> : null}
      <span className="text-[11.5px] font-semibold uppercase tracking-wide opacity-80">{label}</span>
      <span className="ml-auto text-[13px] font-bold tabular-nums">{value}</span>
    </div>
  );
}

export function SearchInput({
  value,
  onChange,
  placeholder = "Search…",
  className,
}: {
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
  className?: string;
}) {
  return (
    <div className={cx("relative", className)}>
      <Icon name="search" className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-faint" />
      <input
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder={placeholder}
        className={cx(CONTROL, "h-10 border-line pl-9 pr-8")}
      />
      {value ? (
        <button
          type="button"
          onClick={() => onChange("")}
          className="absolute right-2.5 top-1/2 grid h-5 w-5 -translate-y-1/2 place-items-center rounded text-faint hover:bg-[#EDF0F6] hover:text-ink"
          aria-label="Clear search"
        >
          <Icon name="close" className="h-3 w-3" strokeWidth={2.4} />
        </button>
      ) : null}
    </div>
  );
}

export function GradeChip({ grade, size = "md" }: { grade: string; size?: "sm" | "md" }) {
  const map: Record<string, string> = {
    "A+": "bg-jade-50 text-jade-600 border-jade-100",
    A: "bg-jade-50 text-jade-600 border-jade-100",
    "A-": "bg-brand-50 text-brand-700 border-brand-100",
    "B+": "bg-brand-50 text-brand-700 border-brand-100",
    B: "bg-[#E7F3F8] text-[#14627D] border-[#CDE6F0]",
    "B-": "bg-[#E7F3F8] text-[#14627D] border-[#CDE6F0]",
    "C+": "bg-gold-50 text-gold-600 border-gold-100",
    C: "bg-gold-50 text-gold-600 border-gold-100",
    D: "bg-[#FDF3E3] text-[#96600F] border-[#F6E2BE]",
    F: "bg-rose-soft text-rose border-[#F6D5DA]",
    "—": "bg-[#EEF1F6] text-faint border-[#DFE4EC]",
  };
  return (
    <span
      className={cx(
        "inline-grid place-items-center rounded-lg border font-bold tabular-nums",
        size === "sm" ? "h-6 min-w-6 px-1.5 text-[11px]" : "h-8 min-w-8 px-2 text-[13px]",
        map[grade] ?? map["—"],
      )}
    >
      {grade}
    </span>
  );
}
