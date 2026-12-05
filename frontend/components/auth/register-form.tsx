"use client";

import { useActionState } from "react";
import { register } from "@/lib/actions/auth";
import { AuthPassthrough, FormMessage, SubmitButton, TextField } from "@/components/form";
import { Recaptcha } from "@/components/recaptcha";

export function RegisterForm({ next, pending }: { next?: string; pending?: string }) {
  const [state, action] = useActionState(register, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <AuthPassthrough next={next} pending={pending} />
      <FormMessage state={state} />

      <TextField name="name" label="Full name" autoComplete="name" required errors={state?.errors?.name} />
      <TextField name="email" label="Email" type="email" autoComplete="username" required errors={state?.errors?.email} />
      <TextField
        name="password"
        label="Password"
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

      <Recaptcha errors={state?.errors?.captcha} />
      <SubmitButton pendingText="Creating account…">Create account</SubmitButton>
    </form>
  );
}
