import Image from "next/image";
import type { ReactNode, SVGProps } from "react";

const P = {
  dashboard: (
    <>
      <rect x="3" y="3" width="7.5" height="9" rx="1.6" />
      <rect x="13.5" y="3" width="7.5" height="5.5" rx="1.6" />
      <rect x="13.5" y="12" width="7.5" height="9" rx="1.6" />
      <rect x="3" y="15.5" width="7.5" height="5.5" rx="1.6" />
    </>
  ),
  students: (
    <>
      <circle cx="9.5" cy="8" r="3.3" />
      <path d="M3.8 19.5v-1.2a3.9 3.9 0 0 1 3.9-3.9h3.6a3.9 3.9 0 0 1 3.9 3.9v1.2" />
      <path d="M16.2 5.4a3.3 3.3 0 0 1 0 5.4" />
      <path d="M18 19.5v-1.1a3.9 3.9 0 0 0-2.3-3.5" />
    </>
  ),
  calendar: (
    <>
      <rect x="3" y="5" width="18" height="16" rx="2.4" />
      <path d="M8 3v4M16 3v4M3 10h18" />
      <path d="m9 15 2 2 4-4.2" />
    </>
  ),
  clipboard: (
    <>
      <path d="M9 4.5h6V6H9V4.5Z" />
      <path d="M15 5.2h1.8A2.2 2.2 0 0 1 19 7.4v11.4a2.2 2.2 0 0 1-2.2 2.2H7.2A2.2 2.2 0 0 1 5 18.8V7.4a2.2 2.2 0 0 1 2.2-2.2H9" />
      <path d="M8.6 12h6.8M8.6 15.8h4.4" />
    </>
  ),
  award: (
    <>
      <circle cx="12" cy="9" r="5.2" />
      <path d="m8.6 13.4-1.5 7.2 4.9-2.5 4.9 2.5-1.5-7.2" />
    </>
  ),
  chart: (
    <>
      <path d="M3.5 20.2h17" />
      <path d="M6.8 20v-5.6M11.6 20V5.4M16.4 20v-8.6" />
    </>
  ),
  megaphone: (
    <>
      <path d="M4.5 10v3.6a1.4 1.4 0 0 0 1.4 1.4h1.9l7.2 3.9V5.1L7.8 9H5.9a1.4 1.4 0 0 0-1.4 1Z" />
      <path d="M18.2 9a4.4 4.4 0 0 1 0 6" />
      <path d="M7.8 15.2V19" />
    </>
  ),
  settings: (
    <>
      <circle cx="12" cy="12" r="3" />
      <path d="M12 2.8v2.6M12 18.6v2.6M2.8 12h2.6M18.6 12h2.6M5.5 5.5l1.9 1.9M16.6 16.6l1.9 1.9M18.5 5.5l-1.9 1.9M7.4 16.6l-1.9 1.9" />
    </>
  ),
  search: (
    <>
      <circle cx="11" cy="11" r="6.6" />
      <path d="m15.9 15.9 4.4 4.4" />
    </>
  ),
  plus: <path d="M12 5.2v13.6M5.2 12h13.6" />,
  minus: <path d="M5.2 12h13.6" />,
  pencil: (
    <>
      <path d="M4 20h4.2L19 9.2a2.1 2.1 0 0 0-3-3L5.2 17V20Z" />
      <path d="m14.6 5.6 3 3" />
    </>
  ),
  trash: (
    <>
      <path d="M4.2 6.8h15.6M9.4 6.8V5.2a1.2 1.2 0 0 1 1.2-1.2h2.8a1.2 1.2 0 0 1 1.2 1.2v1.6" />
      <path d="m6.6 6.8.9 12.3a1.6 1.6 0 0 0 1.6 1.5h5.8a1.6 1.6 0 0 0 1.6-1.5l.9-12.3" />
      <path d="M10.4 10.6v6.2M13.6 10.6v6.2" />
    </>
  ),
  close: <path d="M6.4 6.4 17.6 17.6M17.6 6.4 6.4 17.6" />,
  check: <path d="m5 12.6 4.6 4.6L19 6.8" />,
  chevronDown: <path d="m6.5 9.5 5.5 5.5 5.5-5.5" />,
  chevronRight: <path d="m9.5 6 6 6-6 6" />,
  chevronLeft: <path d="m14.5 6-6 6 6 6" />,
  arrowRight: <path d="M4.5 12h14M13.5 6.8 18.8 12l-5.3 5.2" />,
  arrowUpRight: (
    <>
      <path d="M7.8 16.2 16.2 7.8" />
      <path d="M9.4 7.8h6.8v6.8" />
    </>
  ),
  download: (
    <>
      <path d="M12 4v11" />
      <path d="m7.8 10.8 4.2 4.2 4.2-4.2" />
      <path d="M4.8 19.5h14.4" />
    </>
  ),
  upload: (
    <>
      <path d="M12 16.5v-11" />
      <path d="m7.8 9.7 4.2-4.2 4.2 4.2" />
      <path d="M4.8 19.5h14.4" />
    </>
  ),
  logout: (
    <>
      <path d="M14.5 4.2h3.3a2 2 0 0 1 2 2v11.6a2 2 0 0 1-2 2h-3.3" />
      <path d="m10.2 8.2-3.8 3.8 3.8 3.8" />
      <path d="M6.4 12h9.4" />
    </>
  ),
  user: (
    <>
      <circle cx="12" cy="8.2" r="3.6" />
      <path d="M5 20a7 7 0 0 1 14 0" />
    </>
  ),
  filter: <path d="M4.2 5.8h15.6l-6.2 7.2v5.4l-3.2 1.6v-7L4.2 5.8Z" />,
  bell: (
    <>
      <path d="M6.2 9.6a5.8 5.8 0 0 1 11.6 0c0 4 1.4 5.4 1.4 5.4H4.8s1.4-1.4 1.4-5.4Z" />
      <path d="M10.2 18.2a2 2 0 0 0 3.6 0" />
    </>
  ),
  clock: (
    <>
      <circle cx="12" cy="12" r="8.2" />
      <path d="M12 7.6V12l3.2 1.9" />
    </>
  ),
  alert: (
    <>
      <path d="M12 3.8 2.9 19.8h18.2L12 3.8Z" />
      <path d="M12 9.8v4.4M12 17v.2" />
    </>
  ),
  info: (
    <>
      <circle cx="12" cy="12" r="8.4" />
      <path d="M12 11.2v5M12 8.2v.2" />
    </>
  ),
  mail: (
    <>
      <rect x="3" y="5.2" width="18" height="13.6" rx="2.2" />
      <path d="m3.8 7.2 8.2 5.8 8.2-5.8" />
    </>
  ),
  phone: (
    <path d="M6.4 3.4h2.9l1.5 4.3-2 1.4a12.2 12.2 0 0 0 5.9 5.9l1.4-2 4.3 1.5v2.9a2 2 0 0 1-2.2 2A16.8 16.8 0 0 1 4.4 5.6a2 2 0 0 1 2-2.2Z" />
  ),
  pin: (
    <>
      <path d="M12 21s6.8-5.6 6.8-10.8A6.8 6.8 0 0 0 5.2 10.2C5.2 15.4 12 21 12 21Z" />
      <circle cx="12" cy="10" r="2.4" />
    </>
  ),
  menu: <path d="M4 7h16M4 12h16M4 17h16" />,
  book: (
    <>
      <path d="M4.5 5.6A2.6 2.6 0 0 1 7.1 3H19v14.4H7.1a2.6 2.6 0 0 0-2.6 2.6V5.6Z" />
      <path d="M19 17.6V21H7.1a2.6 2.6 0 0 1-2.6-2.6" />
      <path d="M8.6 7.6h6.4" />
    </>
  ),
  graduation: (
    <>
      <path d="m3 9.2 9-4 9 4-9 4-9-4Z" />
      <path d="M7.2 11.4v4.2c0 1.6 2.2 2.9 4.8 2.9s4.8-1.3 4.8-2.9v-4.2" />
      <path d="M21 9.2v5.2" />
    </>
  ),
  layers: (
    <>
      <path d="m12 3.2 8.8 4.6L12 12.4 3.2 7.8 12 3.2Z" />
      <path d="m3.2 12.6 8.8 4.6 8.8-4.6" />
    </>
  ),
  spark: <path d="M13.2 2.8 5.4 13.6h5.6l-1.2 7.6 7.8-10.8h-5.6l1.2-7.6Z" />,
  shield: (
    <>
      <path d="M12 3.2 5.4 5.9v5.9c0 4.1 2.9 7.5 6.6 8.8 3.7-1.3 6.6-4.7 6.6-8.8V5.9L12 3.2Z" />
      <path d="m9.4 11.9 1.9 1.9 3.4-3.6" />
    </>
  ),
  refresh: (
    <>
      <path d="M20 11.4a8 8 0 0 0-13.8-4.6L4 9" />
      <path d="M4 12.6a8 8 0 0 0 13.8 4.6L20 15" />
      <path d="M4 4.6V9h4.4M20 19.4V15h-4.4" />
    </>
  ),
  file: (
    <>
      <path d="M13.8 3.2H7.4a2 2 0 0 0-2 2v13.6a2 2 0 0 0 2 2h9.2a2 2 0 0 0 2-2V7.6l-4.8-4.4Z" />
      <path d="M13.8 3.2v4.4h4.8" />
      <path d="M8.8 13h6.4M8.8 16.6h4.4" />
    </>
  ),
  target: (
    <>
      <circle cx="12" cy="12" r="8.2" />
      <circle cx="12" cy="12" r="4.2" />
      <circle cx="12" cy="12" r="0.9" />
    </>
  ),
  external: (
    <>
      <path d="M14.2 4.6h5.2v5.2" />
      <path d="M19.4 4.6 11.6 12.4" />
      <path d="M18 14v4.4a1.8 1.8 0 0 1-1.8 1.8H5.8A1.8 1.8 0 0 1 4 18.4V8a1.8 1.8 0 0 1 1.8-1.8h4.4" />
    </>
  ),
  save: (
    <>
      <path d="M5.2 5.2h10.4l3.2 3.2v10.4H5.2V5.2Z" />
      <path d="M8.6 5.2v4.4h6.2V5.2" />
      <path d="M8.6 18.8v-5h6.8v5" />
    </>
  ),
  trending: (
    <>
      <path d="M3.6 17.2 9.8 11l3.8 3.8 6.8-7" />
      <path d="M15.6 7.8h4.8v4.8" />
    </>
  ),
  eye: (
    <>
      <path d="M2.8 12S6.4 6.2 12 6.2 21.2 12 21.2 12 17.6 17.8 12 17.8 2.8 12 2.8 12Z" />
      <circle cx="12" cy="12" r="2.8" />
    </>
  ),
  lock: (
    <>
      <rect x="5" y="10.6" width="14" height="9.4" rx="2.2" />
      <path d="M8.4 10.6V8a3.6 3.6 0 0 1 7.2 0v2.6" />
    </>
  ),
  dots: (
    <>
      <circle cx="12" cy="5.4" r="1.4" fill="currentColor" stroke="none" />
      <circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none" />
      <circle cx="12" cy="18.6" r="1.4" fill="currentColor" stroke="none" />
    </>
  ),
  flag: (
    <>
      <path d="M6.2 3.4v17.2" />
      <path d="M6.2 5h11.4l-2.1 3.6 2.1 3.6H6.2" />
    </>
  ),
  print: (
    <>
      <path d="M7 9V4.4h10V9" />
      <rect x="4" y="9" width="16" height="7" rx="1.8" />
      <path d="M7 14h10v5.6H7V14Z" />
    </>
  ),
  send: <path d="M20.8 3.4 3.6 10.2l7 2.6 2.6 7 7.6-16.4Zm0 0-9.6 9.4" />,
};

export type IconName = keyof typeof P;

export function Icon({
  name,
  className = "h-5 w-5",
  strokeWidth = 1.7,
  ...rest
}: { name: IconName; className?: string; strokeWidth?: number } & Omit<SVGProps<SVGSVGElement>, "name">) {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={strokeWidth}
      strokeLinecap="round"
      strokeLinejoin="round"
      className={className}
      aria-hidden="true"
      {...rest}
    >
      {P[name] as ReactNode}
    </svg>
  );
}

export function UniversityLogo({ className = "h-auto w-36" }: { className?: string }) {
  return (
    <Image
      src="/brand/city-university-logo.png"
      alt="City University Bangladesh — creating a culture of excellence"
      width={210}
      height={111}
      className={className}
      priority
    />
  );
}
