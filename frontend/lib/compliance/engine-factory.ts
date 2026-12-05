import { BackendAiComplianceEngine } from './engine';
import { type ComplianceEngine, ComplianceEngineError } from './types';

/**
 * Picks the engine from COMPLIANCE_ENGINE (padanan AppServiceProvider). Only
 * `backend_ai` — the AI Engineer's deterministic rule engine — is ported. The
 * Gemini and Anthropic engines of the Laravel app were deliberately left out
 * of this migration; asking for them fails loudly instead of silently falling
 * back to a different engine.
 */
export function getEngine(): { name: string; engine: ComplianceEngine } {
  const name = process.env.COMPLIANCE_ENGINE ?? 'backend_ai';

  if (name !== 'backend_ai') {
    throw new ComplianceEngineError(`COMPLIANCE_ENGINE="${name}" is not available in the Next.js build; only "backend_ai" is ported.`);
  }

  return { name, engine: new BackendAiComplianceEngine() };
}
