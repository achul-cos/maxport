"use client";

import { useActionState } from "react";
import { requestPasswordReset, resetPassword } from "@/lib/actions/auth";
import { FormMessage, SubmitButton, TextField } from "@/components/form";

export function ForgotPasswordForm() {
  const [state, action] = useActionState(requestPasswordReset, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <FormMessage state={state} />
      <TextField name="email" label="Email" type="email" autoComplete="username" required errors={state?.errors?.email} />
      <SubmitButton pendingText="Sending…">Email password reset link</SubmitButton>
    </form>
  );
}

export function ResetPasswordForm() {
  const [state, action] = useActionState(resetPassword, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <FormMessage state={state} />
      <TextField
        name="password"
        label="New password"
        type="password"
        autoComplete="new-password"
        required
        minLength={8}
        errors={state?.errors?.password}
      />
      <TextField
        name="password_confirmation"
        label="Confirm password"
        type="password"
        autoComplete="new-password"
        required
        errors={state?.errors?.password_confirmation}
      />
      <SubmitButton pendingText="Saving…">Reset password</SubmitButton>
    </form>
  );
}
