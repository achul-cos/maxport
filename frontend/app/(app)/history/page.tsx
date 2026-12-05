import type { Metadata } from "next";
import Link from "next/link";
import { formatDate, SessionBadge } from "@/components/session-badge";
import { listExportSessions, requireUser } from "@/lib/dal";

export const metadata: Metadata = { title: "History" };

export default async function HistoryPage() {
  await requireUser("/history");
  const sessions = await listExportSessions();

  return (
    <div className="space-y-6">
      <header className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl font-extrabold">History</h1>
          <p className="mt-1 text-ink-muted">Every screening you&apos;ve started, newest first.</p>
        </div>
        <Link href="/products/new" className="btn-primary">
          New screening
        </Link>
      </header>

      {sessions.length === 0 ? (
        <div className="card px-6 py-12 text-center text-ink-muted">Nothing here yet.</div>
      ) : (
        <div className="card overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead className="border-b border-line text-xs uppercase tracking-label text-ink-subtle">
              <tr>
                <th className="px-6 py-3 font-bold">Material</th>
                <th className="px-6 py-3 font-bold">Category</th>
                <th className="px-6 py-3 font-bold">Updated</th>
                <th className="px-6 py-3 font-bold">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-line">
              {sessions.map((s) => (
                <tr key={s.id} className="hover:bg-surface-sunken">
                  <td className="px-6 py-4 font-semibold">
                    <Link href={`/products/${s.id}`} className="hover:underline">
                      {s.material}
                    </Link>
                  </td>
                  <td className="px-6 py-4 text-ink-muted">{s.category_name}</td>
                  <td className="px-6 py-4 text-ink-muted">{formatDate(s.updated_at)}</td>
                  <td className="px-6 py-4">
                    <SessionBadge session={s} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
