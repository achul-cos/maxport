/**
 * Banner texts that can be requested through the URL (`?notice=…`, `?status=…`).
 * A whitelist on purpose: arbitrary text from a query string would let anyone
 * craft a link that shows a message of their choosing on our pages.
 */
const NOTICES = {
  "guest-submitted": "You're all set! Create a free account to see your compliance result.",
  "password-reset": "Your password has been reset. Sign in with your new password.",
} as const;

const ERRORS = {
  google: "Could not sign in with Google. Please try again.",
  callback: "That sign-in link is invalid or has expired. Please try again.",
} as const;

export function noticeFor(key: string | string[] | undefined): string | null {
  return typeof key === "string" && key in NOTICES ? NOTICES[key as keyof typeof NOTICES] : null;
}

export function errorFor(key: string | string[] | undefined): string | null {
  return typeof key === "string" && key in ERRORS ? ERRORS[key as keyof typeof ERRORS] : null;
}

/** First value of a query param (Next gives `string | string[] | undefined`). */
export function first(value: string | string[] | undefined): string | undefined {
  return Array.isArray(value) ? value[0] : value;
}
