import type { ReactNode } from "react";
import { Icon, type IconName } from "@/components/icons";
import { cx } from "@/lib/format";

export function PageHeader({
  eyebrow,
  title,
  description,
  icon,
  actions,
  className,
}: {
  eyebrow?: ReactNode;
  title: ReactNode;
  description?: ReactNode;
  icon?: IconName;
  actions?: ReactNode;
  className?: string;
}) {
  return (
    <header className={cx("mb-6 flex flex-wrap items-start justify-between gap-4", className)}>
      <div className="flex min-w-0 items-start gap-3.5">
        {icon ? (
          <span className="mt-0.5 grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-900 text-gold-300 shadow-[0_10px_24px_-14px_rgba(11,37,76,0.9)]">
            <Icon name={icon} className="h-5 w-5" strokeWidth={1.8} />
          </span>
        ) : null}
        <div className="min-w-0">
          {eyebrow ? (
            <p className="mb-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-600">{eyebrow}</p>
          ) : null}
          <h1 className="font-display text-[clamp(1.4rem,2.4vw,1.85rem)] font-semibold leading-tight text-ink">{title}</h1>
          {description ? <p className="mt-1.5 max-w-3xl text-[13.5px] leading-relaxed text-muted">{description}</p> : null}
        </div>
      </div>
      {actions ? <div className="flex flex-wrap items-center gap-2">{actions}</div> : null}
    </header>
  );
}
