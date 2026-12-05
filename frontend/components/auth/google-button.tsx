import { signInWithGoogle } from "@/lib/actions/auth";
import { AuthPassthrough } from "@/components/form";

/** Hidden entirely unless Google sign-in is configured (same "optional" pattern as Laravel's GOOGLE_CLIENT_ID). */
export function GoogleButton({ next, pending }: { next?: string; pending?: string }) {
  if (process.env.NEXT_PUBLIC_GOOGLE_ENABLED !== "true") return null;

  return (
    <>
      <form action={signInWithGoogle}>
        <AuthPassthrough next={next} pending={pending} />
        <button type="submit" className="btn-secondary btn-block">
          Continue with Google
        </button>
      </form>
      <p className="flex items-center gap-4 text-xs font-semibold uppercase tracking-label text-ink-subtle before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line">
        or
      </p>
    </>
  );
}
