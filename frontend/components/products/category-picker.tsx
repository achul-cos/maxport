"use client";

import { useActionState, useState } from "react";
import { FieldErrors, FormMessage, SubmitButton } from "@/components/form";
import type { Category, Material } from "@/lib/compliance/catalog";
import { startScreening } from "@/lib/actions/products";

export function CategoryPicker({
  categories,
  materials,
}: {
  categories: readonly Category[];
  materials: Readonly<Record<string, readonly Material[]>>;
}) {
  const [state, action] = useActionState(startScreening, undefined);
  const [category, setCategory] = useState<string>(categories.find((c) => c.available)?.key ?? "");
  const [material, setMaterial] = useState<string>("");

  const options = materials[category] ?? [];

  return (
    <form action={action} className="space-y-8">
      <FormMessage state={state} />

      <fieldset>
        <legend className="field-label">1 · Product category</legend>
        <div className="mt-3 grid gap-3 sm:grid-cols-2">
          {categories.map((c) => (
            <label
              key={c.key}
              className={`card flex cursor-pointer items-start gap-3 p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 ${
                c.available ? "" : "cursor-not-allowed opacity-60"
              }`}
            >
              <input
                type="radio"
                name="category_key"
                value={c.key}
                checked={category === c.key}
                disabled={!c.available}
                onChange={() => {
                  setCategory(c.key);
                  setMaterial("");
                }}
                className="mt-1"
              />
              <span>
                <span className="block font-semibold">
                  {c.name} {c.available ? null : <span className="badge-neutral ml-1">Coming soon</span>}
                </span>
                <span className="block text-sm text-ink-muted">{c.description}</span>
              </span>
            </label>
          ))}
        </div>
      </fieldset>

      <fieldset>
        <legend className="field-label">2 · Material</legend>
        {options.length === 0 ? (
          <p className="mt-3 text-sm text-ink-muted">Choose an available category first.</p>
        ) : (
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            {options.map((m) => (
              <label
                key={m.name}
                className={`card flex cursor-pointer items-center gap-3 p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 ${
                  m.available ? "" : "cursor-not-allowed opacity-60"
                }`}
              >
                <input
                  type="radio"
                  name="material"
                  value={m.name}
                  checked={material === m.name}
                  disabled={!m.available}
                  onChange={() => setMaterial(m.name)}
                />
                <span className="font-semibold">
                  {m.name} {m.available ? null : <span className="badge-neutral ml-1">Coming soon</span>}
                </span>
              </label>
            ))}
          </div>
        )}
        <FieldErrors messages={state?.errors?.material} />
      </fieldset>

      <div className="max-w-xs">
        {material ? (
          <SubmitButton pendingText="Preparing questionnaire…">Continue</SubmitButton>
        ) : (
          <button type="button" disabled className="btn-primary btn-block">
            Continue
          </button>
        )}
      </div>
    </form>
  );
}
