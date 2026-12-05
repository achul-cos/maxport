import Link from "next/link";
import type { ReactNode } from "react";

/** Two-panel layout shared by login / register / password pages (layouts/guest.blade.php). */
export function AuthShell({ title, subtitle, children }: { title: string; subtitle?: string; children: ReactNode }) {
  return (
    <div className="grid min-h-screen lg:grid-cols-2">
      <aside className="hidden flex-col justify-between bg-hero p-12 lg:flex">
        <Link href="/" className="text-2xl font-extrabold tracking-tight text-ink-navy">
          MAXPORT
        </Link>
        <div>
          <p className="text-4xl font-extrabold leading-tight tracking-tight text-ink-navy">
            Maximize Your Export,
            <br />
            Minimize The Risk
          </p>
          <p className="mt-4 max-w-md text-ink-muted">
            Answer a short questionnaire and get a candidate HS classification plus the export checks to run next.
          </p>
        </div>
        <p className="text-xs text-ink-muted">A candidate classification is guidance, not an official customs ruling.</p>
      </aside>

      <main className="flex items-center justify-center bg-surface-raised px-6 py-12">
        <div className="w-full max-w-md">
          <Link href="/" className="mb-8 block text-xl font-extrabold tracking-tight text-ink-navy lg:hidden">
            MAXPORT
          </Link>
          <h1 className="text-3xl font-extrabold">{title}</h1>
          {subtitle ? <p className="mt-2 text-ink-muted">{subtitle}</p> : null}
          <div className="mt-8 space-y-5">{children}</div>
        </div>
      </main>
    </div>
  );
}
