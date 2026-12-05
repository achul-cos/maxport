import Link from "next/link";

export default function Home() {
  return (
    <div className="min-h-screen">
      <header className="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
        <span className="text-xl font-extrabold tracking-tight text-ink-navy">MAXPORT</span>
        <nav className="flex items-center gap-3">
          <Link href="/login" className="btn-ghost">
            Sign in
          </Link>
          <Link href="/register" className="btn-primary">
            Create account
          </Link>
        </nav>
      </header>

      <main className="mx-auto max-w-6xl px-6 py-20">
        <p className="field-label text-brand-600">Export screening</p>
        <h1 className="mt-4 max-w-3xl text-5xl font-extrabold leading-tight text-ink-navy">
          Maximize Your Export, Minimize The Risk.
        </h1>
        <p className="mt-6 max-w-2xl text-lg text-ink-muted">
          Answer a short questionnaire about your product and get a candidate HS classification, plus the export checks to run
          next for shipping from Indonesia to Singapore.
        </p>

        <div className="mt-10 flex flex-wrap gap-3">
          <Link href="/products/new" className="btn-primary px-8 py-3">
            Start a screening
          </Link>
          <Link href="/login" className="btn-secondary px-8 py-3">
            Sign in
          </Link>
        </div>

        <p className="mt-6 max-w-2xl text-sm text-ink-subtle">
          No account needed to begin. Today the rule engine covers USB-C cables only — more categories are on the roadmap. A
          candidate classification is guidance, not an official customs ruling.
        </p>
      </main>
    </div>
  );
}
