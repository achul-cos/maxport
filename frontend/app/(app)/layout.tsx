import Link from "next/link";
import type { ReactNode } from "react";
import { NavLink } from "@/components/nav-link";
import { signOut } from "@/lib/actions/auth";
import { getCurrentUser } from "@/lib/dal";

/**
 * App shell. The questionnaire (products/*) is open to guests, so this layout
 * has two faces: sidebar for a registered account, a slim header for a guest.
 * (Auth is enforced per page by requireUser() and by RLS — not here.)
 */
export default async function AppLayout({ children }: { children: ReactNode }) {
  const user = await getCurrentUser();
  const registered = Boolean(user && !user.isAnonymous);

  if (!registered) {
    return (
      <div className="min-h-screen">
        <header className="flex items-center justify-between border-b border-line bg-surface-raised px-6 py-4">
          <Link href="/" className="text-xl font-extrabold tracking-tight text-ink-navy">
            MAXPORT
          </Link>
          <nav className="flex items-center gap-3">
            <Link href="/login" className="btn-ghost">
              Sign in
            </Link>
            <Link href="/register" className="btn-primary">
              Create account
            </Link>
          </nav>
        </header>
        <main className="mx-auto max-w-4xl px-6 py-10">{children}</main>
      </div>
    );
  }

  return (
    <div className="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
      <aside className="flex flex-col border-b border-line bg-surface p-4 lg:min-h-screen lg:border-r lg:border-b-0">
        <Link href="/dashboard" className="px-4 py-3 text-xl font-extrabold tracking-tight text-ink-navy">
          MAXPORT
        </Link>

        <nav className="mt-4 flex gap-1 overflow-x-auto lg:flex-col" aria-label="Main">
          <NavLink href="/dashboard" match="/dashboard">
            Dashboard
          </NavLink>
          <NavLink href="/products/new" match="/products">
            Products
          </NavLink>
          <span className="side-link cursor-not-allowed opacity-50" title="Coming soon">
            Verification
          </span>
          <NavLink href="/history" match="/history">
            History
          </NavLink>
        </nav>

        <div className="mt-4 border-t border-line pt-4 lg:mt-auto">
          <NavLink href="/profile" match="/profile">
            <span className="truncate">{user?.name ?? user?.email ?? "Profile"}</span>
          </NavLink>
          <form action={signOut}>
            <button type="submit" className="side-link w-full text-left">
              Sign out
            </button>
          </form>
        </div>
      </aside>

      <main className="px-6 py-10 lg:px-12">
        <div className="mx-auto max-w-5xl">{children}</div>
      </main>
    </div>
  );
}
