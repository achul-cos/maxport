"use client";

import Link from "next/link";
import { useActionState } from "react";
import { login } from "@/lib/actions/auth";
import { AuthPassthrough, FormMessage, SubmitButton, TextField } from "@/components/form";
import { Recaptcha } from "@/components/recaptcha";

export function LoginForm({ next, pending }: { next?: string; pending?: string }) {
  const [state, action] = useActionState(login, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <AuthPassthrough next={next} pending={pending} />
      <FormMessage state={state} />

      <TextField name="email" label="Email" type="email" autoComplete="username" required errors={state?.errors?.email} />
      <TextField
        name="password"
        label="Password"
        type="password"
        autoComplete="current-password"
        required
        errors={state?.errors?.password}
      />

      <div className="text-right">
        <Link href="/forgot-password" className="text-sm font-semibold text-brand-600 hover:underline">
          Forgot password?
        </Link>
      </div>

      <Recaptcha errors={state?.errors?.captcha} />
      <SubmitButton pendingText="Signing in…">Sign in</SubmitButton>
    </form>
  );
}
