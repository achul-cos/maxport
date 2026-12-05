import { describeStatus } from "@/lib/dal";
import type { ExportSession } from "@/lib/types";

const TONE = { warning: "badge-warning", success: "badge-success", danger: "badge-danger" } as const;

export function SessionBadge({ session }: { session: Pick<ExportSession, "status" | "result"> }) {
  const { label, tone } = describeStatus(session);

  return <span className={TONE[tone]}>{label}</span>;
}

export const formatDate = (iso: string) =>
  new Intl.DateTimeFormat("en-US", { month: "short", day: "numeric", year: "numeric" }).format(new Date(iso));
