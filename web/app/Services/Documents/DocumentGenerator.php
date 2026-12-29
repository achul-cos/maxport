<?php

namespace App\Services\Documents;

use App\Models\ExportDocument;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Throwable;

/**
 * Builds the DOCX file of a document from its stored data and the template.
 * Totals are always calculated here (never typed by the user).
 */
class DocumentGenerator
{
    /** @return array{subtotal: float, discount: float, additional_charges: float, freight: float, insurance: float, grand_total: float} */
    public function totals(array $data): array
    {
        $subtotal = round((float) ($data['quantity'] ?? 0) * (float) ($data['unit_price'] ?? 0), 2);
        $discount = round((float) ($data['discount'] ?? 0), 2);
        $additional = round((float) ($data['additional_charges'] ?? 0), 2);
        $freight = round((float) ($data['freight'] ?? 0), 2);
        $insurance = round((float) ($data['insurance'] ?? 0), 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'additional_charges' => $additional,
            'freight' => $freight,
            'insurance' => $insurance,
            'grand_total' => round($subtotal - $discount + $additional + $freight + $insurance, 2),
        ];
    }

    /** Creates the DOCX, stores it on the private disk and updates the record. */
    public function generate(ExportDocument $document): ExportDocument
    {
        $definition = DocumentDefinitions::available($document->document_type)
            ?? throw new InvalidArgumentException("Document type not available: {$document->document_type}");

        $templatePath = resource_path('templates/documents/'.$definition['template']);
        if (! is_file($templatePath)) {
            throw new RuntimeException("Template file not found: {$definition['template']}");
        }

        $tmp = tempnam(sys_get_temp_dir(), 'maxport_doc_');

        try {
            $processor = new TemplateProcessor($templatePath);
            $values = $this->templateValues($document);

            foreach ($values['scalars'] as $key => $value) {
                $processor->setValue($key, $this->escape($value));
            }
            // One row per goods line (only for templates that have a table of goods).
            // Today there is exactly one (one case = one product), but the call already works for several rows.
            if (! empty($definition['row_key']) && ! empty($values['items'])) {
                $processor->cloneRowAndSetValues($definition['row_key'], array_map(
                    fn (array $row) => array_map(fn ($v) => $this->escape($v), $row),
                    $values['items']
                ));
            }

            $processor->saveAs($tmp);

            $path = "documents/{$document->user_id}/{$document->id}.docx";
            // Keep the storage-disk configuration from the existing main branch.
            $disk = config('filesystems.documents_disk', 'local');
            $contents = file_get_contents($tmp);

            if ($contents === false || ! Storage::disk($disk)->put($path, $contents)) {
                throw new RuntimeException('Writing the generated document failed.');
            }

            $document->forceFill([
                'status' => 'generated',
                'file_disk' => $disk,
                'file_path' => $path,
                'file_format' => 'docx',
                'file_size' => strlen($contents),
                'generated_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            $document->forceFill(['status' => 'failed'])->save();
            report($e);

            throw new RuntimeException('The document file could not be generated.', 0, $e);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        return $document;
    }

    /** @return array{scalars: array<string,string>, items: array<int, array<string,string>>} */
    public function templateValues(ExportDocument $document): array
    {
        return match ($document->document_type) {
            DocumentDefinitions::PACKING_LIST => $this->packingListValues($document),
            DocumentDefinitions::SHIPPING_INSTRUCTION => $this->shippingInstructionValues($document),
            DocumentDefinitions::PEB_DRAFT => $this->pebDraftValues($document),
            default => $this->invoiceValues($document),
        };
    }

    /** @return array{scalars: array<string,string>, items: array<int, array<string,string>>} */
    private function invoiceValues(ExportDocument $document): array
    {
        $d = $document->data;
        $t = $this->totals($d);
        $currency = (string) ($d['currency'] ?? '');
        $money = fn (float $v) => $this->money($v, $currency);
        $opt = fn (string $key) => $this->text($d[$key] ?? null);

        $consigneeSame = empty($d['consignee_name']);
        $hsUnverified = (new DocumentPrefiller())->hsIsUnverified($document->source_snapshot ?? []);

        $scalars = [
            'invoice_number' => $opt('invoice_number'),
            'invoice_date' => $this->date($d['invoice_date'] ?? null),
            'reference_number' => $opt('reference_number'),
            'currency' => $this->text($currency),

            'exporter_name' => $opt('exporter_name'),
            'exporter_address' => $opt('exporter_address'),
            'exporter_email' => $opt('exporter_email'),
            'exporter_phone' => $opt('exporter_phone'),
            'exporter_nib' => $opt('exporter_nib'),
            'exporter_npwp' => $opt('exporter_npwp'),

            'buyer_name' => $opt('buyer_name'),
            'buyer_address' => $opt('buyer_address'),
            'consignee_name' => $consigneeSame ? 'Same as buyer' : $opt('consignee_name'),
            'consignee_address' => $consigneeSame ? '-' : $opt('consignee_address'),

            'incoterms' => $opt('incoterms'),
            'named_place' => $opt('named_place'),
            'payment_method' => $this->text(DocumentDefinitions::PAYMENT_METHODS[$d['payment_method'] ?? ''] ?? ($d['payment_method'] ?? null)),
            'payment_terms' => $opt('payment_terms'),
            'port_of_loading' => $opt('port_of_loading'),
            'port_of_destination' => $opt('port_of_destination'),

            'subtotal' => $money($t['subtotal']),
            'discount' => $money($t['discount']),
            'additional_charges' => $money($t['additional_charges']),
            'freight' => $money($t['freight']),
            'insurance' => $money($t['insurance']),
            'grand_total' => $money($t['grand_total']),

            'hs_note' => $hsUnverified
                ? '* HS Code is a candidate suggested by MAXPORT and has NOT been verified. Confirm it before any official use.'
                : '',
        ];

        $items = [[
            'item_no' => '1',
            'item_name' => $opt('product_name'),
            'item_description' => $opt('product_description'),
            'item_hs' => ($d['hs_code'] ?? '') !== '' ? $d['hs_code'].($hsUnverified ? ' *' : '') : '-',
            'item_origin' => $opt('country_of_origin'),
            'item_qty' => $this->quantity($d['quantity'] ?? 0),
            'item_unit' => $opt('unit'),
            'item_unit_price' => $this->number((float) ($d['unit_price'] ?? 0)),
            'item_total' => $this->number($t['subtotal']),
        ]];

        return ['scalars' => $scalars, 'items' => $items];
    }

    /** @return array{scalars: array<string,string>, items: array<int, array<string,string>>} */
    private function packingListValues(ExportDocument $document): array
    {
        $d = $document->data;
        $opt = fn (string $key) => $this->text($d[$key] ?? null);
        $hsUnverified = (new DocumentPrefiller())->hsIsUnverified($document->source_snapshot ?? []);
        $consigneeSame = empty($d['consignee_name']);
        $packages = (int) ($d['number_of_packages'] ?? 0);
        $packageType = DocumentDefinitions::PACKAGE_TYPES[$d['package_type'] ?? ''] ?? ($d['package_type'] ?? null);

        $l = (float) ($d['length_cm'] ?? 0);
        $w = (float) ($d['width_cm'] ?? 0);
        $h = (float) ($d['height_cm'] ?? 0);
        $hasDims = $l > 0 && $w > 0 && $h > 0;
        $dims = $hasDims ? $this->quantity($l).' x '.$this->quantity($w).' x '.$this->quantity($h).' cm' : '-';
        $volume = ($hasDims && $packages > 0) ? number_format($l * $w * $h / 1000000 * $packages, 3, '.', ',').' m3' : '-';

        $scalars = [
            'packing_list_number' => $opt('packing_list_number'),
            'packing_list_date' => $this->date($d['packing_list_date'] ?? null),
            'reference_invoice_number' => $opt('reference_invoice_number'),

            'exporter_name' => $opt('exporter_name'),
            'exporter_address' => $opt('exporter_address'),
            'exporter_email' => $opt('exporter_email'),
            'exporter_phone' => $opt('exporter_phone'),

            'buyer_name' => $opt('buyer_name'),
            'buyer_address' => $opt('buyer_address'),
            'consignee_name' => $consigneeSame ? 'Same as buyer' : $opt('consignee_name'),
            'consignee_address' => $consigneeSame ? '-' : $opt('consignee_address'),

            'total_packages' => $packages > 0 ? (string) $packages.' '.$this->text($packageType) : '-',
            'total_net_weight' => $this->quantity($d['net_weight_kg'] ?? 0).' kg',
            'total_gross_weight' => $this->quantity($d['gross_weight_kg'] ?? 0).' kg',
            'total_volume' => $volume,
            'marks_and_numbers' => $opt('marks_and_numbers'),

            'hs_note' => $hsUnverified
                ? '* HS Code is a candidate suggested by MAXPORT and has NOT been verified. Confirm it before any official use.'
                : '',
        ];

        $items = [[
            'item_no' => '1',
            'item_name' => $opt('product_name'),
            'item_description' => $opt('product_description'),
            'item_hs' => ($d['hs_code'] ?? '') !== '' ? $d['hs_code'].($hsUnverified ? ' *' : '') : '-',
            'item_qty' => $this->quantity($d['quantity'] ?? 0),
            'item_unit' => $opt('unit'),
            'item_packages' => $packages > 0 ? (string) $packages : '-',
            'item_package_type' => $this->text($packageType),
            'item_net' => $this->quantity($d['net_weight_kg'] ?? 0),
            'item_gross' => $this->quantity($d['gross_weight_kg'] ?? 0),
            'item_dims' => $dims,
        ]];

        return ['scalars' => $scalars, 'items' => $items];
    }

    /** @return array{scalars: array<string,string>, items: array<int, array<string,string>>} */
    private function shippingInstructionValues(ExportDocument $document): array
    {
        $d = $document->data;
        $opt = fn (string $key) => $this->text($d[$key] ?? null);
        $hsUnverified = (new DocumentPrefiller())->hsIsUnverified($document->source_snapshot ?? []);
        $notifySame = empty($d['notify_name']);
        $packages = (int) ($d['number_of_packages'] ?? 0);
        $packageType = DocumentDefinitions::PACKAGE_TYPES[$d['package_type'] ?? ''] ?? ($d['package_type'] ?? null);
        $hs = ($d['hs_code'] ?? '') !== '' ? $d['hs_code'].($hsUnverified ? ' *' : '') : '-';

        return ['scalars' => [
            'si_number' => $opt('si_number'),
            'si_date' => $this->date($d['si_date'] ?? null),
            'booking_number' => $opt('booking_number'),
            'shipping_date' => $this->date($d['shipping_date'] ?? null),

            'shipper_name' => $opt('shipper_name'),
            'shipper_address' => $opt('shipper_address'),
            'shipper_contact' => $opt('shipper_contact'),

            'consignee_name' => $opt('consignee_name'),
            'consignee_address' => $opt('consignee_address'),
            'notify_name' => $notifySame ? 'Same as consignee' : $opt('notify_name'),
            'notify_address' => $notifySame ? '-' : $opt('notify_address'),

            'port_of_loading' => $opt('port_of_loading'),
            'port_of_destination' => $opt('port_of_destination'),
            'place_of_receipt' => $opt('place_of_receipt'),
            'place_of_delivery' => $opt('place_of_delivery'),
            'vessel_name' => $opt('vessel_name'),
            'voyage_number' => $opt('voyage_number'),

            'goods_description' => $opt('goods_description'),
            'hs_code_display' => $hs,
            'number_of_packages' => $packages > 0 ? (string) $packages.' '.$this->text($packageType) : '-',
            'gross_weight' => $this->quantity($d['gross_weight_kg'] ?? 0).' kg',
            'measurement' => ($d['measurement_cbm'] ?? '') !== '' ? $this->quantity($d['measurement_cbm']).' m3' : '-',
            'container_information' => $opt('container_information'),
            'freight_terms' => $this->text(DocumentDefinitions::FREIGHT_TERMS[$d['freight_terms'] ?? ''] ?? null),
            'shipping_instructions' => $opt('shipping_instructions'),

            'hs_note' => $hsUnverified
                ? '* HS Code is a candidate suggested by MAXPORT and has NOT been verified. Confirm it before any official use.'
                : '',
        ], 'items' => []];
    }

    /**
     * PEB Draft: data preparation sheet only. No official registration number and no duty/tax/levy
     * calculation. The transaction value is only quantity x unit price; FOB is shown only when typed.
     *
     * @return array{scalars: array<string,string>, items: array<int, array<string,string>>}
     */
    private function pebDraftValues(ExportDocument $document): array
    {
        $d = $document->data;
        $opt = fn (string $key) => $this->text($d[$key] ?? null);
        $hsUnverified = (new DocumentPrefiller())->hsIsUnverified($document->source_snapshot ?? []);
        $currency = (string) ($d['currency'] ?? '');
        $packages = (int) ($d['number_of_packages'] ?? 0);
        $packageType = DocumentDefinitions::PACKAGE_TYPES[$d['package_type'] ?? ''] ?? ($d['package_type'] ?? null);
        $filled = fn (string $key) => trim((string) ($d[$key] ?? '')) !== '';

        return ['scalars' => [
            'peb_marker' => DocumentDefinitions::PEB_MARKER,
            'peb_reference_number' => $opt('peb_reference_number'),
            'peb_prepared_date' => $this->date($d['peb_prepared_date'] ?? null),
            'customs_office' => $opt('customs_office'),

            'exporter_name' => $opt('exporter_name'),
            'exporter_address' => $opt('exporter_address'),
            'exporter_nib' => $opt('exporter_nib'),
            'exporter_npwp' => $opt('exporter_npwp'),

            'buyer_name' => $opt('buyer_name'),
            'buyer_address' => $opt('buyer_address'),
            'destination_country' => $opt('destination_country'),

            'product_name' => $opt('product_name'),
            'goods_description' => $opt('goods_description'),
            'hs_code_display' => $filled('hs_code') ? $d['hs_code'].($hsUnverified ? ' *' : '') : '-',
            'country_of_origin' => $opt('country_of_origin'),
            'origin_region' => $opt('origin_region'),
            'quantity' => $filled('quantity') ? trim($this->quantity($d['quantity']).' '.($d['unit'] ?? '')) : '-',
            'net_weight' => $filled('net_weight_kg') ? $this->quantity($d['net_weight_kg']).' kg' : '-',
            'gross_weight' => $filled('gross_weight_kg') ? $this->quantity($d['gross_weight_kg']).' kg' : '-',
            'packages' => $packages > 0 ? $packages.' '.$this->text($packageType) : '-',

            'currency' => $this->text($currency),
            'unit_price' => $filled('unit_price') ? $this->money((float) $d['unit_price'], $currency) : '-',
            'transaction_value' => ($filled('quantity') && $filled('unit_price'))
                ? $this->money($this->totals($d)['subtotal'], $currency)
                : '-',
            'fob_value' => $filled('fob_value') ? $this->money((float) $d['fob_value'], $currency) : 'Not provided',

            'port_of_loading' => $opt('port_of_loading'),
            'port_of_destination' => $opt('port_of_destination'),
            'export_date' => $this->date($d['export_date'] ?? null),
            'transport_mode' => $this->text(DocumentDefinitions::TRANSPORT_MODES[$d['transport_mode'] ?? ''] ?? null),
            'vessel_name' => $opt('vessel_name'),
            'voyage_number' => $opt('voyage_number'),
            'container_numbers' => $opt('container_numbers'),

            'incoterms' => $opt('incoterms'),
            'payment_method' => $this->text(DocumentDefinitions::PAYMENT_METHODS[$d['payment_method'] ?? ''] ?? ($d['payment_method'] ?? null)),

            'invoice_number' => $opt('invoice_number'),
            'invoice_date' => $this->date($d['invoice_date'] ?? null),
            'packing_list_number' => $opt('packing_list_number'),
            'packing_list_date' => $this->date($d['packing_list_date'] ?? null),

            'export_permits' => $opt('export_permits'),
            'foreign_exchange_bank' => $opt('foreign_exchange_bank'),
            'additional_notes' => $opt('additional_notes'),

            'hs_note' => $hsUnverified
                ? '* HS Code is a candidate suggested by MAXPORT and has NOT been verified. Confirm it before any official use.'
                : '',
        ], 'items' => []];
    }

    private function text(mixed $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? '-' : $value;
    }

    private function date(mixed $value): string
    {
        return $value ? \Illuminate\Support\Carbon::parse($value)->format('d F Y') : '-';
    }

    private function number(float $value): string
    {
        return number_format($value, 2, '.', ',');
    }

    private function money(float $value, string $currency): string
    {
        return trim($currency.' '.$this->number($value));
    }

    private function quantity(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ','), '0'), '.');
    }

    /** Escape XML characters and turn new lines into Word line breaks. */
    private function escape(string $value): string
    {
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return str_replace(["\r\n", "\n"], '</w:t><w:br/><w:t xml:space="preserve">', $value);
    }
}
