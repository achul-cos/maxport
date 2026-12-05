"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import type { ReactNode } from "react";

export function NavLink({ href, match, children }: { href: string; match: string; children: ReactNode }) {
  const pathname = usePathname();
  const active = pathname === match || pathname.startsWith(`${match}/`);

  return (
    <Link href={href} aria-current={active ? "page" : undefined} className={active ? "side-link-active" : "side-link"}>
      {children}
    </Link>
  );
}
