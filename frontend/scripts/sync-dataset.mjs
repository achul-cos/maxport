// Copies the AI Engineer's dataset (backend-ai/usb-c-cable-dataset/) into
// lib/compliance/data/ so it is bundled with the app. backend-ai/ stays the
// single source of truth: lib/compliance/data/ is generated and git-ignored,
// so the two can never drift apart.
//
// Runs automatically before dev / build / test (see package.json).
import { copyFileSync, existsSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const source = join(here, '..', '..', 'backend-ai', 'usb-c-cable-dataset');
const target = join(here, '..', 'lib', 'compliance', 'data');

// Only what the engine reads (see lib/compliance/dataset.ts).
const files = ['02_clarification_questions.json', '07_sources.json'];

mkdirSync(target, { recursive: true });

const missingSource = files.filter((f) => !existsSync(join(source, f)));

if (missingSource.length === 0) {
  for (const f of files) copyFileSync(join(source, f), join(target, f));
  console.log(`[sync-dataset] copied ${files.length} files from backend-ai/usb-c-cable-dataset`);
} else if (files.every((f) => existsSync(join(target, f)))) {
  console.warn('[sync-dataset] backend-ai/ not found; using the previously synced copy in lib/compliance/data/');
} else {
  console.error(
    `[sync-dataset] cannot find ${missingSource.join(', ')} in ${source}.\n` +
      '  Run from a full checkout of the repo. On Vercel, enable\n' +
      '  "Include source files outside of the Root Directory in the Build Step" (Project Settings → General).',
  );
  process.exit(1);
}
