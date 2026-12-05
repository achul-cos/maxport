import type { Metadata } from "next";
import Link from "next/link";
import { AuthShell } from "@/components/auth/auth-shell";
import { ResetPasswordForm } from "@/components/auth/password-forms";
import { getCurrentUser } from "@/lib/dal";

export const metadata: Metadata = { title: "Reset password" };

export default async function ResetPasswordPage() {
  // The emailed link signs the user in with a short-lived recovery session
  // (see app/auth/callback/route.ts); without one there is nothing to reset.
  const user = await getCurrentUser();
  const valid = Boolean(user && !user.isAnonymous);

  return (
    <AuthShell title="Choose a new password">
      {valid ? (
        <ResetPasswordForm />
      ) : (
        <>
          <p className="alert-danger">This password reset link is invalid or has expired.</p>
          <p className="text-center text-sm">
            <Link href="/forgot-password" className="font-semibold text-brand-600 hover:underline">
              Request a new link
            </Link>
          </p>
        </>
      )}
    </AuthShell>
  );
}
