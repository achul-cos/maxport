import Link from "next/link";
import { SessionBadge } from "@/components/session-badge";
import type { ExportSession } from "@/lib/types";

/** The verdict of a completed session (products/show.blade.php, completed branch). */
export function ResultView({ session }: { session: ExportSession }) {
  const result = session.result;

  return (
    <div className="space-y-6">
      <header className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="text-3xl font-extrabold">{session.material}</h1>
          <p className="mt-1 text-ink-muted">{session.category_name}</p>
        </div>
        <SessionBadge session={session} />
      </header>

      {result ? (
        <section className={result.verdict === "pass" ? "alert-success" : "alert-warning"}>
          <p className="font-semibold">{result.summary}</p>
        </section>
      ) : null}

      {result?.issues.length ? (
        <section className="card p-6">
          <h2 className="font-bold">Next steps</h2>
          <ol className="mt-4 space-y-4">
            {result.issues.map((issue, i) => (
              <li key={issue.title} className="flex gap-4">
                <span className="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                  {i + 1}
                </span>
                <span>
                  <span className="block font-semibold">{issue.title}</span>
                  <span className="block text-sm text-ink-muted">{issue.detail}</span>
                </span>
              </li>
            ))}
          </ol>
        </section>
      ) : null}

      <p className="text-sm text-ink-subtle">
        This is a candidate classification to guide your next checks — not an official customs ruling and not a statement that
        your shipment is compliant.
      </p>

      <div className="flex gap-3">
        <Link href="/history" className="btn-secondary">
          Back to history
        </Link>
        <Link href="/products/new" className="btn-primary">
          New screening
        </Link>
      </div>
    </div>
  );
}
