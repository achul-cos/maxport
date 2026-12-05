"use client";

import Script from "next/script";
import { FieldErrors } from "./form";

/** Google reCAPTCHA v2 checkbox — renders nothing unless NEXT_PUBLIC_CAPTCHA_SITE_KEY is set. */
export function Recaptcha({ errors }: { errors?: string[] }) {
  const siteKey = process.env.NEXT_PUBLIC_CAPTCHA_SITE_KEY;

  if (!siteKey) return null;

  return (
    <div>
      <div className="g-recaptcha" data-sitekey={siteKey} />
      <FieldErrors messages={errors} />
      <Script src="https://www.google.com/recaptcha/api.js" strategy="lazyOnload" />
    </div>
  );
}
