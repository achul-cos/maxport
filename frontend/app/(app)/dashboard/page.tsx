import type { Metadata } from "next";
import Link from "next/link";
import { formatDate, SessionBadge } from "@/components/session-badge";
import { getStats, listExportSessions, requireUser } from "@/lib/dal";

export const metadata: Metadata = { title: "Dashboard" };

export default async function DashboardPage() {
  const user = await requireUser("/dashboard");
  const [stats, recent] = await Promise.all([getStats(), listExportSessions(5)]);

  const tiles = [
    { label: "Total screenings", value: stats.total },
    { label: "In progress", value: stats.pending },
    { label: "Candidate found", value: stats.approved },
  ];

  return (
    <div className="space-y-8">
      <header className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl font-extrabold">Welcome{user.name ? `, ${user.name}` : ""}</h1>
          <p className="mt-1 text-ink-muted">Maximize Your Export, Minimize The Risk.</p>
        </div>
        <Link href="/products/new" className="btn-primary">
          New screening
        </Link>
      </header>

      <section className="grid gap-4 sm:grid-cols-3" aria-label="Summary">
        {tiles.map((t) => (
          <div key={t.label} className="card p-6">
            <p className="field-label-plain text-ink-muted">{t.label}</p>
            <p className="mt-2 text-4xl font-extrabold">{t.value}</p>
          </div>
        ))}
      </section>

      <section className="card">
        <div className="flex items-center justify-between border-b border-line px-6 py-4">
          <h2 className="font-bold">Recent activity</h2>
          <Link href="/history" className="text-sm font-semibold text-brand-600 hover:underline">
            View all
          </Link>
        </div>

        {recent.length === 0 ? (
          <p className="px-6 py-10 text-center text-ink-muted">
            No screenings yet.{" "}
            <Link href="/products/new" className="font-semibold text-brand-600 hover:underline">
              Start your first one
            </Link>
            .
          </p>
        ) : (
          <ul className="divide-y divide-line">
            {recent.map((s) => (
              <li key={s.id}>
                <Link href={`/products/${s.id}`} className="flex items-center justify-between gap-4 px-6 py-4 hover:bg-surface-sunken">
                  <span>
                    <span className="block font-semibold">{s.material}</span>
                    <span className="block text-sm text-ink-muted">
                      {s.category_name} · {formatDate(s.updated_at)}
                    </span>
                  </span>
                  <SessionBadge session={s} />
                </Link>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  );
}
