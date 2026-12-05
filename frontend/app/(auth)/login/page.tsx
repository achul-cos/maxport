import type { Metadata } from "next";
import Link from "next/link";
import { AuthShell } from "@/components/auth/auth-shell";
import { GoogleButton } from "@/components/auth/google-button";
import { LoginForm } from "@/components/auth/login-form";
import { errorFor, first, noticeFor } from "@/lib/notices";
import { isUuid, safeNext } from "@/lib/redirects";

export const metadata: Metadata = { title: "Sign in" };

export default async function LoginPage(props: PageProps<"/login">) {
  const params = await props.searchParams;
  const next = first(params.next) ? safeNext(first(params.next)) : undefined;
  const pending = isUuid(first(params.pending)) ? first(params.pending) : undefined;
  const notice = noticeFor(first(params.notice)) ?? noticeFor(first(params.status));
  const error = errorFor(first(params.error));

  return (
    <AuthShell title="Welcome back" subtitle="Sign in to see your screening history and results.">
      {notice ? <p className="alert-success">{notice}</p> : null}
      {error ? <p className="alert-danger">{error}</p> : null}

      <GoogleButton next={next} pending={pending} />
      <LoginForm next={next} pending={pending} />

      <p className="text-center text-sm text-ink-muted">
        New to MAXPORT?{" "}
        <Link
          href={pending ? `/register?pending=${pending}` : "/register"}
          className="font-semibold text-brand-600 hover:underline"
        >
          Create an account
        </Link>
      </p>
    </AuthShell>
  );
}
