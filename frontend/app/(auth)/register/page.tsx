import type { Metadata } from "next";
import Link from "next/link";
import { AuthShell } from "@/components/auth/auth-shell";
import { GoogleButton } from "@/components/auth/google-button";
import { RegisterForm } from "@/components/auth/register-form";
import { first, noticeFor } from "@/lib/notices";
import { isUuid, safeNext } from "@/lib/redirects";

export const metadata: Metadata = { title: "Create account" };

export default async function RegisterPage(props: PageProps<"/register">) {
  const params = await props.searchParams;
  const next = first(params.next) ? safeNext(first(params.next)) : undefined;
  const pending = isUuid(first(params.pending)) ? first(params.pending) : undefined;
  const notice = noticeFor(first(params.notice));

  return (
    <AuthShell title="Create your account" subtitle="Free. It takes a minute, and your answers are kept.">
      {notice ? <p className="alert-info">{notice}</p> : null}

      <GoogleButton next={next} pending={pending} />
      <RegisterForm next={next} pending={pending} />

      <p className="text-center text-sm text-ink-muted">
        Already registered?{" "}
        <Link
          href={pending ? `/login?pending=${pending}` : "/login"}
          className="font-semibold text-brand-600 hover:underline"
        >
          Sign in
        </Link>
      </p>
    </AuthShell>
  );
}
