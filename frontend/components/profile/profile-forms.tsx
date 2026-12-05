"use client";

import { useActionState } from "react";
import { deleteAccount, updatePassword, updateProfile } from "@/lib/actions/account";
import { FormMessage, SubmitButton, TextField } from "@/components/form";

export function ProfileForm({ name, email }: { name: string; email: string }) {
  const [state, action] = useActionState(updateProfile, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <FormMessage state={state} />
      <TextField name="name" label="Name" defaultValue={name} autoComplete="name" required className="field-outline" errors={state?.errors?.name} />
      <TextField
        name="email"
        label="Email"
        type="email"
        defaultValue={email}
        autoComplete="username"
        required
        className="field-outline"
        errors={state?.errors?.email}
      />
      <div className="max-w-xs">
        <SubmitButton pendingText="Saving…">Save</SubmitButton>
      </div>
    </form>
  );
}

export function PasswordForm({ hasPassword }: { hasPassword: boolean }) {
  const [state, action] = useActionState(updatePassword, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <FormMessage state={state} />
      {hasPassword ? (
        <TextField
          name="current_password"
          label="Current password"
          type="password"
          autoComplete="current-password"
          className="field-outline"
          errors={state?.errors?.current_password}
        />
      ) : (
        <p className="text-sm text-ink-muted">You signed in with Google, so you don&apos;t have a password yet. Set one below if you&apos;d like.</p>
      )}
      <TextField
        name="password"
        label="New password"
        type="password"
        autoComplete="new-password"
        minLength={8}
        className="field-outline"
        errors={state?.errors?.password}
      />
      <TextField
        name="password_confirmation"
        label="Confirm password"
        type="password"
        autoComplete="new-password"
        className="field-outline"
        errors={state?.errors?.password_confirmation}
      />
      <div className="max-w-xs">
        <SubmitButton pendingText="Saving…">Update password</SubmitButton>
      </div>
    </form>
  );
}

export function DeleteAccountForm({ hasPassword }: { hasPassword: boolean }) {
  const [state, action] = useActionState(deleteAccount, undefined);

  return (
    <form action={action} className="space-y-5" noValidate>
      <FormMessage state={state} />
      <p className="text-sm text-ink-muted">
        Deleting your account permanently removes your profile and every screening you&apos;ve saved. This can&apos;t be undone.
      </p>
      <TextField
        name="confirmation"
        label={hasPassword ? "Confirm with your password" : "Type your email address to confirm"}
        type={hasPassword ? "password" : "text"}
        autoComplete={hasPassword ? "current-password" : "off"}
        required
        className="field-outline"
        errors={state?.errors?.confirmation}
      />
      <div className="max-w-xs">
        <SubmitButton className="btn-danger btn-block" pendingText="Deleting…">
          Delete account
        </SubmitButton>
      </div>
    </form>
  );
}
