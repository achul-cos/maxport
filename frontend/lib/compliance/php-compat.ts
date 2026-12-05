/**
 * Small, deliberate emulation of the PHP 8 semantics the original Laravel
 * engine relied on (Laravel's filled()/blank(), is_numeric(), filter_var(
 * FILTER_VALIDATE_BOOLEAN), `(string)` casts, loose comparison). The
 * compliance port must give byte-identical verdicts to the PHP engine, and
 * several of its behaviours only make sense in terms of these rules — see
 * __fixtures__/ for the PHP-generated ground truth this is tested against.
 *
 * Only what the engine actually needs is implemented. Answers are scalar JSON
 * values (string | number | boolean | null); arrays/objects are handled
 * defensively but are not part of the contract.
 */

const NUMERIC_RE = /^[ \t\n\r\v\f]*[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?[ \t\n\r\v\f]*$/;

/** PHP trim(): strips only the given bytes (default " \t\n\r\0\x0B"), never Unicode spaces. */
export function phpTrim(value: string, chars = ' \t\n\r\0\x0B'): string {
  let start = 0;
  let end = value.length;
  while (start < end && chars.includes(value[start])) start++;
  while (end > start && chars.includes(value[end - 1])) end--;
  return value.slice(start, end);
}

/** PHP 8.2+ strtolower(): ASCII-only, locale-independent. */
export function asciiLower(value: string): string {
  return value.replace(/[A-Z]/g, (c) => String.fromCharCode(c.charCodeAt(0) + 32));
}

/** PHP ucfirst(): ASCII-only uppercase of the first byte. */
export function ucfirst(value: string): string {
  if (value === '') return value;
  const first = value[0];
  return (first >= 'a' && first <= 'z' ? first.toUpperCase() : first) + value.slice(1);
}

/** PHP is_numeric(): numbers, and numeric strings (leading/trailing whitespace allowed since PHP 8). */
export function isNumeric(value: unknown): value is number | string {
  if (typeof value === 'number') return true;
  if (typeof value === 'string') return NUMERIC_RE.test(value);
  return false;
}

/** Numeric value of something for which isNumeric() is true. */
export function toNumber(value: number | string): number {
  return typeof value === 'number' ? value : Number(value);
}

/** PHP `(float)` for a value known to be numeric, or null — the engine's asFloat(). */
export function asFloat(value: unknown): number | null {
  return isNumeric(value) ? toNumber(value) : null;
}

/** Laravel blank(): null, whitespace-only strings and empty arrays are blank; 0, '0' and false are not. */
export function blank(value: unknown): boolean {
  if (value === null || value === undefined) return true;
  if (typeof value === 'string') return phpTrim(value) === '';
  if (typeof value === 'number' || typeof value === 'boolean') return false;
  if (Array.isArray(value)) return value.length === 0;
  if (typeof value === 'object') return Object.keys(value).length === 0;
  return !value;
}

export function filled(value: unknown): boolean {
  return !blank(value);
}

/** PHP `(string)` cast for scalars. */
export function phpString(value: unknown): string {
  if (value === null || value === undefined) return '';
  if (typeof value === 'boolean') return value ? '1' : '';
  if (typeof value === 'string') return value;
  if (typeof value === 'number') return String(value);
  return 'Array';
}

/**
 * filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE):
 * "1"/"true"/"on"/"yes" → true; "0"/"false"/"off"/"no"/"" → false; anything
 * else → null. Case-insensitive, surrounding whitespace ignored. null → false.
 */
export function filterBoolean(value: unknown): boolean | null {
  if (value !== null && typeof value === 'object') return null;

  const s = asciiLower(phpTrim(phpString(value), ' \t\r\v\n'));

  if (s === '1' || s === 'true' || s === 'on' || s === 'yes') return true;
  if (s === '0' || s === 'false' || s === 'off' || s === 'no' || s === '') return false;

  return null;
}

function toBool(value: unknown): boolean {
  if (value === null || value === undefined) return false;
  if (typeof value === 'boolean') return value;
  if (typeof value === 'number') return value !== 0;
  if (typeof value === 'string') return value !== '' && value !== '0';
  if (Array.isArray(value)) return value.length > 0;
  return true;
}

function cmp<T extends number | string>(a: T, b: T): number {
  return a < b ? -1 : a > b ? 1 : 0;
}

/**
 * PHP 8 loose comparison (the `<=>` family used by ==, !=, <, <=, >, >=) for
 * scalars. Returns <0, 0, >0.
 *
 *  - either side bool        → both compared as bool (false < true)
 *  - number vs number        → numeric
 *  - number vs numeric str   → numeric
 *  - number vs non-numeric   → the number is cast to string, compared as strings
 *  - string vs string        → numeric if BOTH numeric, otherwise bytewise
 */
export function looseCompare(a: unknown, b: unknown): number {
  if (typeof a === 'boolean' || typeof b === 'boolean') {
    const x = toBool(a);
    const y = toBool(b);
    return x === y ? 0 : x ? 1 : -1;
  }

  if (typeof a === 'number' && typeof b === 'number') return cmp(a, b);

  if (typeof a === 'number' && typeof b === 'string') {
    return isNumeric(b) ? cmp(a, toNumber(b)) : cmp(String(a), b);
  }

  if (typeof a === 'string' && typeof b === 'number') {
    return isNumeric(a) ? cmp(toNumber(a), b) : cmp(a, String(b));
  }

  if (typeof a === 'string' && typeof b === 'string') {
    return isNumeric(a) && isNumeric(b) ? cmp(toNumber(a), toNumber(b)) : cmp(a, b);
  }

  // Not reachable for scalar answers; keep deterministic rather than throw.
  return cmp(phpString(a), phpString(b));
}
