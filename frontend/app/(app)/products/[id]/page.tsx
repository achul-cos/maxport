import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Questionnaire } from "@/components/products/questionnaire";
import { ResultView } from "@/components/products/result-view";
import { getExportSession } from "@/lib/dal";

export const metadata: Metadata = { title: "Screening" };

export default async function ProductSessionPage(props: PageProps<"/products/[id]">) {
  const { id } = await props.params;

  // RLS: another user's session (or a malformed id) simply isn't found.
  const session = await getExportSession(id);

  if (!session) notFound();

  return session.status === "completed" ? <ResultView session={session} /> : <Questionnaire session={session} />;
}
