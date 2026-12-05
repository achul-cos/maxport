import { z } from 'zod';

/**
 * Category/material picker contents (port of the CATEGORIES / MATERIALS
 * constants in ProductScreeningController.php).
 *
 * Only Insulated Wires/Cables → USB-C Cable has a real questionnaire behind it
 * (backend-ai/usb-c-cable-dataset/) — every other category/material is marked
 * unavailable and shown as "Coming Soon" rather than silently falling back to
 * placeholder content. Keep these `available` flags in sync with
 * BackendAiComplianceEngine.isAvailable().
 */

export interface Category {
  key: string;
  name: string;
  description: string;
  available: boolean;
}

export interface Material {
  name: string;
  available: boolean;
}

export const CATEGORIES: readonly Category[] = [
  { key: 'electrical-machines', name: 'Electrical Machines', description: 'Motors, inverters & apparatus', available: false },
  { key: 'telecommunications', name: 'Telecommunications', description: 'Routers, switches & antennas', available: false },
  { key: 'semiconductors', name: 'Semiconductor Devices', description: 'ICs, diodes & sensor chips', available: false },
  { key: 'capacitors', name: 'Electrical Capacitors', description: 'Ceramic, film & electrolytic', available: false },
  { key: 'wires-cables', name: 'Insulated Wires / Cables', description: 'Power, data & control cables', available: true },
];

export const MATERIALS: Readonly<Record<string, readonly Material[]>> = {
  'electrical-machines': [],
  telecommunications: [],
  semiconductors: [],
  capacitors: [],
  'wires-cables': [
    { name: 'USB-C Cable', available: true },
    { name: 'PVC Insulated Cable', available: false },
    { name: 'XLPE Insulated Cable', available: false },
    { name: 'Rubber Insulated Cable', available: false },
    { name: 'Fiber Optic Cable', available: false },
  ],
};

export const createSessionSchema = z.object({
  category_key: z.enum(CATEGORIES.map((c) => c.key) as [string, ...string[]]),
  material: z.string().min(1).max(255),
});

export type CreateSessionInput = z.infer<typeof createSessionSchema>;

export function findCategory(key: string): Category | undefined {
  return CATEGORIES.find((c) => c.key === key);
}

export function findMaterial(categoryKey: string, name: string): Material | undefined {
  return (MATERIALS[categoryKey] ?? []).find((m) => m.name === name);
}

export function isSelectable(categoryKey: string, materialName: string): boolean {
  return Boolean(findCategory(categoryKey)?.available && findMaterial(categoryKey, materialName)?.available);
}
