import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createSessionSchema, isSelectable } from '@/lib/compliance/catalog';
import { getEngine } from '@/lib/compliance/engine-factory';
import { ComplianceEngineError } from '@/lib/compliance/types';
import { decodeGuestToken, encodeGuestToken } from '@/lib/guest';
import { verifyRecaptcha } from '@/lib/recaptcha';
import { isUuid, safeNext } from '@/lib/redirects';

const GUEST = '3f2a1c9e-7b4d-4e0a-9c1f-2d5b8a6e4f10';
const now = 1_900_000_000;

describe('guest hand-over token (lib/guest.ts)', () => {
  beforeEach(() => {
    process.env.GUEST_CLAIM_SECRET = 'test-secret-one';
  });

  it('round-trips a valid token', () => {
    expect(decodeGuestToken(encodeGuestToken(GUEST, now + 60), now)).toBe(GUEST);
  });

  it('rejects an expired token', () => {
    expect(decodeGuestToken(encodeGuestToken(GUEST, now - 1), now)).toBeNull();
  });

  it('rejects a token whose user id was swapped (the claim-someone-else attack)', () => {
    const victim = '00000000-0000-4000-8000-000000000001';
    const [, expires, signature] = encodeGuestToken(GUEST, now + 60).split('.');

    expect(decodeGuestToken(`${victim}.${expires}.${signature}`, now)).toBeNull();
  });

  it('rejects a token whose expiry was extended', () => {
    const [userId, , signature] = encodeGuestToken(GUEST, now + 60).split('.');

    expect(decodeGuestToken(`${userId}.${now + 999_999}.${signature}`, now)).toBeNull();
  });

  it('rejects a token signed with a different secret', () => {
    const token = encodeGuestToken(GUEST, now + 60);
    process.env.GUEST_CLAIM_SECRET = 'a-different-secret';

    expect(decodeGuestToken(token, now)).toBeNull();
  });

  it.each(['', 'garbage', 'a.b', 'a.b.c.d', `${GUEST}.notanumber.sig`])('rejects malformed token %j', (token) => {
    expect(decodeGuestToken(token, now)).toBeNull();
  });
});

describe('redirect safety (lib/redirects.ts)', () => {
  it.each(['/dashboard', '/products/new', '/products/abc?x=1#frag'])('keeps same-site path %s', (path) => {
    expect(safeNext(path)).toBe(path);
  });

  it.each(['//evil.example', 'https://evil.example', 'http://evil.example/x', '/\\evil.example', 'javascript:alert(1)', '', undefined, null, 42, ['/a']])(
    'refuses %j (open redirect)',
    (value) => {
      expect(safeNext(value)).toBe('/dashboard');
    },
  );

  it('uses the supplied fallback', () => {
    expect(safeNext('//evil.example', '/')).toBe('/');
  });

  it('isUuid accepts UUIDs only', () => {
    expect(isUuid(GUEST)).toBe(true);
    for (const bad of ['', '123', `${GUEST}x`, `../${GUEST}`, `${GUEST}\n`, null, undefined, 7]) expect(isUuid(bad)).toBe(false);
  });
});

describe('reCAPTCHA verification (lib/recaptcha.ts)', () => {
  const realFetch = globalThis.fetch;

  afterEach(() => {
    globalThis.fetch = realFetch;
    delete process.env.CAPTCHA_SECRET_KEY;
    vi.restoreAllMocks();
  });

  const mockFetch = (impl: () => Promise<unknown>) => {
    const fn = vi.fn(impl);
    globalThis.fetch = fn as unknown as typeof fetch;
    return fn;
  };

  it('is a no-op when no secret is configured (local dev / CI)', async () => {
    const fetchSpy = mockFetch(async () => {
      throw new Error('must not be called');
    });

    expect(await verifyRecaptcha(undefined)).toEqual({ ok: true });
    expect(fetchSpy).not.toHaveBeenCalled();
  });

  it('requires a token once a secret is configured', async () => {
    process.env.CAPTCHA_SECRET_KEY = 's';
    mockFetch(async () => ({ ok: true, json: async () => ({ success: true }) }));

    for (const token of [undefined, null, '', 123]) {
      expect(await verifyRecaptcha(token)).toEqual({ ok: false, error: 'Please confirm the CAPTCHA before continuing.' });
    }
  });

  it('accepts a token Google confirms', async () => {
    process.env.CAPTCHA_SECRET_KEY = 's';
    const fetchSpy = mockFetch(async () => ({ ok: true, json: async () => ({ success: true }) }));

    expect(await verifyRecaptcha('token')).toEqual({ ok: true });
    expect(String((fetchSpy.mock.calls[0] as unknown[])[0])).toBe('https://www.google.com/recaptcha/api/siteverify');
  });

  it.each([
    ['Google says no', async () => ({ ok: true, json: async () => ({ success: false }) })],
    ['Google returns an error status', async () => ({ ok: false, json: async () => ({ success: true }) })],
    ['the network fails', async () => Promise.reject(new Error('offline'))],
    ['the response is not JSON', async () => ({ ok: true, json: async () => Promise.reject(new SyntaxError('bad')) })],
  ])('fails closed when %s', async (_name, impl) => {
    process.env.CAPTCHA_SECRET_KEY = 's';
    mockFetch(impl);

    expect(await verifyRecaptcha('token')).toEqual({ ok: false, error: 'The CAPTCHA verification failed. Please try again.' });
  });
});

describe('catalog & engine selection', () => {
  it('only USB-C cable is selectable; everything else is "Coming soon"', () => {
    expect(isSelectable('wires-cables', 'USB-C Cable')).toBe(true);
    expect(isSelectable('wires-cables', 'PVC Insulated Cable')).toBe(false);
    expect(isSelectable('semiconductors', 'USB-C Cable')).toBe(false);
    expect(isSelectable('nope', 'USB-C Cable')).toBe(false);
  });

  it('validates the create-session input', () => {
    expect(createSessionSchema.safeParse({ category_key: 'wires-cables', material: 'USB-C Cable' }).success).toBe(true);
    expect(createSessionSchema.safeParse({ category_key: 'drop table', material: 'x' }).success).toBe(false);
    expect(createSessionSchema.safeParse({ category_key: 'wires-cables', material: '' }).success).toBe(false);
    expect(createSessionSchema.safeParse({ category_key: 'wires-cables', material: 'x'.repeat(256) }).success).toBe(false);
  });

  it('defaults to backend_ai and refuses engines that were not ported, rather than falling back', () => {
    delete process.env.COMPLIANCE_ENGINE;
    expect(getEngine().name).toBe('backend_ai');

    process.env.COMPLIANCE_ENGINE = 'gemini';
    expect(() => getEngine()).toThrow(ComplianceEngineError);

    delete process.env.COMPLIANCE_ENGINE;
  });
});
