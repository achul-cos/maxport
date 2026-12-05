"use client";

import { useActionState, useEffect, useMemo, useRef, useState } from "react";
import { FieldErrors, SubmitButton } from "@/components/form";
import { missingAnswers, questionApplies } from "@/lib/compliance/finalizer";
import type { Question } from "@/lib/compliance/types";
import { submitScreening } from "@/lib/actions/products";
import { createClient } from "@/lib/supabase/client";
import type { ExportSession } from "@/lib/types";

type Answers = Record<string, string>;
type SaveState = "idle" | "saving" | "saved" | "error";

/** Saved answers are strings (form fields); tolerate anything else a past engine may have stored. */
function toStrings(answers: ExportSession["answers"]): Answers {
  return Object.fromEntries(Object.entries(answers ?? {}).map(([k, v]) => [k, v == null ? "" : String(v)]));
}

export function Questionnaire({ session }: { session: ExportSession }) {
  const [answers, setAnswers] = useState<Answers>(() => toStrings(session.answers));
  const [saveState, setSaveState] = useState<SaveState>("idle");
  const [state, action] = useActionState(submitScreening.bind(null, session.id), undefined);
  const first = useRef(true);

  const set = (key: string, value: string) => setAnswers((prev) => ({ ...prev, [key]: value }));

  const visible = useMemo(() => session.questions.filter((q) => questionApplies(q, answers)), [session.questions, answers]);
  const hidden = session.questions.filter((q) => !visible.includes(q));
  const remaining = missingAnswers(session.questions, answers).length;

  // Autosave (ProductScreeningController::saveProgress): straight from the
  // browser. RLS only lets the owner write `answers` of an in-progress session.
  useEffect(() => {
    if (first.current) {
      first.current = false;
      return;
    }

    setSaveState("saving");

    const timer = setTimeout(async () => {
      const { error } = await createClient().from("export_sessions").update({ answers }).eq("id", session.id);

      setSaveState(error ? "error" : "saved");
    }, 700);

    return () => clearTimeout(timer);
  }, [answers, session.id]);

  return (
    <form action={action} className="space-y-6">
      <header>
        <h1 className="text-3xl font-extrabold">{session.material}</h1>
        <p className="mt-1 text-ink-muted">{session.category_name}</p>
        <p className="mt-3 text-sm text-ink-subtle" aria-live="polite">
          {remaining === 0 ? "All questions answered." : `${remaining} question${remaining === 1 ? "" : "s"} left`} ·{" "}
          {saveState === "saving" && "Saving…"}
          {saveState === "saved" && "Progress saved"}
          {saveState === "error" && "Couldn't save progress"}
          {saveState === "idle" && "Your answers are saved as you go"}
        </p>
      </header>

      <ol className="space-y-4">
        {visible.map((q, index) => (
          <li key={q.key} className="card p-5">
            <QuestionField question={q} index={index} answers={answers} onChange={set} />
          </li>
        ))}
      </ol>

      {/* Answers to questions that no longer apply are still submitted, like the Blade form did. */}
      {hidden.map((q) =>
        answers[q.key] ? <input key={q.key} type="hidden" name={`answers[${q.key}]`} value={answers[q.key]} /> : null,
      )}

      <FieldErrors messages={state?.errors?.submit} />

      <div className="max-w-sm">
        <SubmitButton pendingText="Scoring…">Submit for compliance review</SubmitButton>
      </div>
    </form>
  );
}

function QuestionField({
  question: q,
  index,
  answers,
  onChange,
}: {
  question: Question;
  index: number;
  answers: Answers;
  onChange: (key: string, value: string) => void;
}) {
  const name = `answers[${q.key}]`;
  const value = answers[q.key] ?? "";
  const detailKey = `${q.key}_detail`;

  return (
    <fieldset>
      <legend className="font-semibold">
        <span className="mr-2 text-ink-subtle">{index + 1}.</span>
        {q.label}
      </legend>
      {q.reason ? <p className="mt-1 text-sm text-ink-muted">{q.reason}</p> : null}

      <div className="mt-3">
        {q.type === "boolean" || q.type === "boolean_plus_text" ? (
          <div className="flex gap-6">
            {["true", "false"].map((v) => (
              <label key={v} className="flex items-center gap-2">
                <input type="radio" name={name} value={v} checked={value === v} onChange={() => onChange(q.key, v)} />
                {v === "true" ? "Yes" : "No"}
              </label>
            ))}
          </div>
        ) : q.type === "enum" ? (
          <select name={name} value={value} onChange={(e) => onChange(q.key, e.target.value)} className="field-outline max-w-xs">
            <option value="">Select…</option>
            {q.options?.map((o) => (
              <option key={o.value} value={o.value}>
                {o.label}
              </option>
            ))}
          </select>
        ) : (
          <div className="flex max-w-xs items-center gap-2">
            <input
              name={name}
              value={value}
              onChange={(e) => onChange(q.key, e.target.value)}
              type={q.type === "number" || q.type === "integer" ? "number" : "text"}
              step={q.type === "integer" ? 1 : "any"}
              inputMode={q.type === "number" || q.type === "integer" ? "decimal" : undefined}
              className="field-outline"
            />
            {q.unit ? <span className="text-sm text-ink-muted">{q.unit}</span> : null}
          </div>
        )}

        {q.type === "boolean_plus_text" ? (
          <input
            name={`answers[${detailKey}]`}
            value={answers[detailKey] ?? ""}
            onChange={(e) => onChange(detailKey, e.target.value)}
            placeholder="Add details"
            aria-label={`${q.label} — details`}
            className="field-outline mt-3"
          />
        ) : null}
      </div>

      {q.source ? <p className="mt-3 text-xs text-ink-subtle">Source: {q.source}</p> : null}
    </fieldset>
  );
}
