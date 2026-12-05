import type { Metadata } from "next";
import { CategoryPicker } from "@/components/products/category-picker";
import { CATEGORIES, MATERIALS } from "@/lib/compliance/catalog";

export const metadata: Metadata = { title: "New screening" };

export default function NewProductPage() {
  return (
    <div className="space-y-8">
      <header>
        <h1 className="text-3xl font-extrabold">New screening</h1>
        <p className="mt-1 max-w-2xl text-ink-muted">
          Tell us what you&apos;re exporting, then answer a few questions. No account needed to start — only to see your result.
        </p>
        <p className="mt-3 max-w-2xl text-sm text-ink-subtle">
          Today the rule engine covers USB-C cables only; other categories are on the roadmap.
        </p>
      </header>

      <CategoryPicker categories={CATEGORIES} materials={MATERIALS} />
    </div>
  );
}
