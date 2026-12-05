# Golden fixtures

Dihasilkan dari engine PHP/Laravel **asli** (`BackendAiComplianceEngine`,
`TriggerEvaluator`, `ExportSessionFinalizer`) pada commit yang diberi tag
`laravel-final`. Ini patokan parity untuk port TypeScript di `lib/compliance/`.

- `evaluate.json`      — `cases[].a` (jawaban) → `results[cases[].r]` (verdict, summary, issues)
- `missing.json`       — `missingAnswers` dan `questionApplies` per set jawaban
- `trigger.json`       — `TriggerEvaluator::evaluate` dan `isParseable`
- `questionnaire.json` — keluaran `generateQuestionnaire` + `isAvailable`

Jangan diedit tangan. Kalau perilaku engine memang sengaja diubah, regenerasi
dari tag `laravel-final` (`git worktree add ../maxport-laravel laravel-final`,
lalu jalankan `generate-fixtures.php.txt` sebagai `.php` di sana).
