"use client";

import type { ComponentProps, ReactNode } from "react";
import { useFormStatus } from "react-dom";
import type { FormState } from "@/lib/types";

export function SubmitButton({
  children,
  pendingText,
  className = "btn-primary btn-block",
}: {
  children: ReactNode;
  pendingText?: string;
  className?: string;
}) {
  const { pending } = useFormStatus();

  return (
    <button type="submit" disabled={pending} className={className}>
      {pending ? (pendingText ?? "Please wait…") : children}
    </button>
  );
}

export function FieldErrors({ messages }: { messages?: string[] }) {
  if (!messages?.length) return null;

  return (
    <ul className="mt-1.5 space-y-0.5 text-sm text-danger-600" role="alert">
      {messages.map((m) => (
        <li key={m}>{m}</li>
      ))}
    </ul>
  );
}

export function TextField({
  name,
  label,
  errors,
  className = "field-filled",
  ...input
}: {
  name: string;
  label: string;
  errors?: string[];
} & Omit<ComponentProps<"input">, "name" | "className"> & { className?: string }) {
  return (
    <div>
      <label htmlFor={name} className="field-label">
        {label}
      </label>
      <input
        id={name}
        name={name}
        aria-invalid={errors?.length ? true : undefined}
        className={`mt-2 ${className} ${errors?.length ? "field-error" : ""}`}
        {...input}
      />
      <FieldErrors messages={errors} />
    </div>
  );
}

/** Form-level outcome: a failure, or a success notice when `state.ok`. */
export function FormMessage({ state }: { state: FormState }) {
  if (!state?.message) return null;

  return (
    <p className={state.ok ? "alert-success" : "alert-danger"} role={state.ok ? "status" : "alert"}>
      {state.message}
    </p>
  );
}

/** Hidden inputs that carry the post-login destination and a guest's pending session through an auth form. */
export function AuthPassthrough({ next, pending }: { next?: string; pending?: string }) {
  return (
    <>
      {next ? <input type="hidden" name="next" value={next} /> : null}
      {pending ? <input type="hidden" name="pending" value={pending} /> : null}
    </>
  );
}
