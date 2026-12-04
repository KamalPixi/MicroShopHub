<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Currency;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ManagesProductForm
{
    public $bulkVariationPrice = '';
    public $bulkVariationStock = '';

    public function getCurrencySymbolProperty(): string
    {
        return Currency::getActive()->symbol ?? '$';
    }

    public function resolveMediaUrl(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Storage::disk('media')->exists($path)) {
            return Storage::disk('media')->url($path);
        }

        return Storage::url($path);
    }

    public function toggleRelatedProduct(string $productId): void
    {
        $ids = array_map('strval', (array) $this->relatedProducts);
        if (in_array($productId, $ids, true)) {
            $this->relatedProducts = array_values(array_diff($ids, [$productId]));
        } else {
            $ids[] = $productId;
            $this->relatedProducts = array_values(array_unique($ids));
        }
    }

    public function toggleAttributeSelection(int $attributeId): void
    {
        $selected = array_map('intval', (array) $this->selectedAttributes);
        if (in_array($attributeId, $selected, true)) {
            $this->selectedAttributes = array_values(array_diff($selected, [$attributeId]));
            unset($this->attributeValues[$attributeId]);
        } else {
            $selected[] = $attributeId;
            $this->selectedAttributes = array_values(array_unique($selected));
            if (! isset($this->attributeValues[$attributeId])) {
                $this->attributeValues[$attributeId] = [];
            }
        }
    }

    public function toggleAttributeValue(int $attributeId, int $valueId): void
    {
        $selected = array_map('intval', (array) $this->selectedAttributes);
        if (! in_array($attributeId, $selected, true)) {
            $selected[] = $attributeId;
            $this->selectedAttributes = array_values(array_unique($selected));
        }

        $current = array_map('strval', (array) ($this->attributeValues[$attributeId] ?? []));
        $valStr = (string) $valueId;

        if (in_array($valStr, $current, true)) {
            $this->attributeValues[$attributeId] = array_values(array_diff($current, [$valStr]));
        } else {
            $current[] = $valStr;
            $this->attributeValues[$attributeId] = array_values(array_unique($current));
        }
    }

    public function applyBulkVariationPrice(): void
    {
        if ($this->bulkVariationPrice === '' || ! is_numeric($this->bulkVariationPrice) || (float) $this->bulkVariationPrice < 0) {
            return;
        }

        $price = number_format((float) $this->bulkVariationPrice, 2, '.', '');
        foreach ($this->variations as $index => $_) {
            $this->variations[$index]['price'] = $price;
        }
    }

    public function applyBulkVariationStock(): void
    {
        if ($this->bulkVariationStock === '' || ! is_numeric($this->bulkVariationStock) || (int) $this->bulkVariationStock < 0) {
            return;
        }

        $stock = (int) $this->bulkVariationStock;
        foreach ($this->variations as $index => $_) {
            $this->variations[$index]['stock'] = $stock;
        }
    }

    public function removeVariation(int $index): void
    {
        unset($this->variations[$index]);
        $this->variations = array_values($this->variations);
    }

    public function addAttributeValueField(): void
    {
        $this->newAttribute['values'][] = '';
    }

    public function removeAttributeValueField(int $index): void
    {
        unset($this->newAttribute['values'][$index]);
        $this->newAttribute['values'] = array_values($this->newAttribute['values']);
    }

    public function saveNewAttribute(): void
    {
        $this->validate([
            'newAttribute.name' => 'required|string|max:255',
            'newAttribute.values' => 'required|array|min:1',
            'newAttribute.values.*' => 'required|string|max:255',
        ]);

        $attribute = Attribute::create(['name' => trim((string) $this->newAttribute['name'])]);
        foreach ($this->newAttribute['values'] as $value) {
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                AttributeValue::create(['attribute_id' => $attribute->id, 'value' => $trimmed]);
            }
        }

        if (property_exists($this, 'productAttributes')) {
            $this->productAttributes = Attribute::with('values')->get();
        }

        $selected = array_map('intval', (array) $this->selectedAttributes);
        if (! in_array($attribute->id, $selected, true)) {
            $selected[] = $attribute->id;
            $this->selectedAttributes = $selected;
        }

        $this->attributeValues[$attribute->id] = $attribute->values()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $this->newAttribute = ['name' => '', 'values' => ['']];
    }

    public function addMeasurementColumn(): void
    {
        $this->measurementColumns[] = '';
        foreach ($this->measurementRows as $i => $_) {
            $this->measurementRows[$i]['values'][] = '';
        }
    }

    public function removeMeasurementColumn(int $colIndex): void
    {
        array_splice($this->measurementColumns, $colIndex, 1);
        foreach ($this->measurementRows as $i => $_) {
            array_splice($this->measurementRows[$i]['values'], $colIndex, 1);
        }
    }

    public function addMeasurementRow(): void
    {
        $this->measurementRows[] = [
            'label' => '',
            'values' => array_fill(0, count($this->measurementColumns), ''),
        ];
    }

    public function removeMeasurementRow(int $rowIndex): void
    {
        array_splice($this->measurementRows, $rowIndex, 1);
    }

    public function applyMeasurementPreset(string $preset): void
    {
        $isInch = $this->measurementUnit === 'inch';

        switch ($preset) {
            case 'bottoms':
            case 'pants':
                $this->measurementColumns = ['Waist', 'Hip', 'Thigh', 'Length'];
                $this->measurementRows = $isInch ? [
                    ['label' => '28 / S',   'values' => ['28', '37', '22', '39']],
                    ['label' => '30 / M',   'values' => ['30', '39', '23', '39.5']],
                    ['label' => '32 / L',   'values' => ['32', '41', '24', '40']],
                    ['label' => '34 / XL',  'values' => ['34', '43', '25', '41']],
                    ['label' => '36 / XXL', 'values' => ['36', '45', '26', '42']],
                ] : [
                    ['label' => '28 / S',   'values' => ['71', '94', '56', '98']],
                    ['label' => '30 / M',   'values' => ['76', '99', '58', '100']],
                    ['label' => '32 / L',   'values' => ['81', '104', '61', '102']],
                    ['label' => '34 / XL',  'values' => ['86', '109', '63', '104']],
                    ['label' => '36 / XXL', 'values' => ['91', '114', '66', '106']],
                ];
                break;

            case 'dress':
                $this->measurementColumns = ['Bust', 'Waist', 'Hip', 'Length'];
                $this->measurementRows = $isInch ? [
                    ['label' => 'S',   'values' => ['34.5', '27.5', '37', '37.5']],
                    ['label' => 'M',   'values' => ['36', '29', '38.5', '38']],
                    ['label' => 'L',   'values' => ['38', '31', '40', '39']],
                    ['label' => 'XL',  'values' => ['40', '32.5', '42', '40']],
                    ['label' => 'XXL', 'values' => ['42', '34', '44', '41']],
                ] : [
                    ['label' => 'S',   'values' => ['88', '70', '94', '95']],
                    ['label' => 'M',   'values' => ['92', '74', '98', '97']],
                    ['label' => 'L',   'values' => ['96', '78', '102', '99']],
                    ['label' => 'XL',  'values' => ['100', '82', '106', '101']],
                    ['label' => 'XXL', 'values' => ['104', '86', '110', '103']],
                ];
                break;

            case 'shoes':
                $this->measurementColumns = ['EU Size', 'UK Size', 'Foot Length'];
                $this->measurementRows = $isInch ? [
                    ['label' => '39', 'values' => ['39', '6', '9.6']],
                    ['label' => '40', 'values' => ['40', '6.5', '9.8']],
                    ['label' => '41', 'values' => ['41', '7.5', '10.2']],
                    ['label' => '42', 'values' => ['42', '8', '10.4']],
                    ['label' => '43', 'values' => ['43', '9', '10.8']],
                    ['label' => '44', 'values' => ['44', '9.5', '11.0']],
                ] : [
                    ['label' => '39', 'values' => ['39', '6', '24.5']],
                    ['label' => '40', 'values' => ['40', '6.5', '25.0']],
                    ['label' => '41', 'values' => ['41', '7.5', '26.0']],
                    ['label' => '42', 'values' => ['42', '8', '26.5']],
                    ['label' => '43', 'values' => ['43', '9', '27.5']],
                    ['label' => '44', 'values' => ['44', '9.5', '28.0']],
                ];
                break;

            case 'tops':
            default:
                $this->measurementColumns = ['Chest / Bust', 'Shoulder', 'Length', 'Sleeve'];
                $this->measurementRows = $isInch ? [
                    ['label' => 'S',   'values' => ['38', '16.5', '27', '8']],
                    ['label' => 'M',   'values' => ['40', '17.5', '28', '8.5']],
                    ['label' => 'L',   'values' => ['42', '18.5', '29', '9']],
                    ['label' => 'XL',  'values' => ['44', '19.5', '30', '9.5']],
                    ['label' => 'XXL', 'values' => ['46', '20.5', '31', '10']],
                ] : [
                    ['label' => 'S',   'values' => ['96', '42', '68', '20']],
                    ['label' => 'M',   'values' => ['102', '44', '70', '21']],
                    ['label' => 'L',   'values' => ['108', '46', '72', '22']],
                    ['label' => 'XL',  'values' => ['114', '48', '74', '23']],
                    ['label' => 'XXL', 'values' => ['120', '50', '76', '24']],
                ];
                break;
        }
    }

    protected function buildMeasurementsPayload(): ?array
    {
        if (! $this->hasMeasurements) {
            return null;
        }

        $rows = array_values(array_filter($this->measurementRows, fn ($r) => trim($r['label'] ?? '') !== ''));
        if (empty($rows) || empty($this->measurementColumns)) {
            return null;
        }

        $colCount = count($this->measurementColumns);
        $rows = array_map(function ($row) use ($colCount) {
            $vals = array_slice(array_pad($row['values'] ?? [], $colCount, ''), 0, $colCount);

            return ['label' => $row['label'], 'values' => $vals];
        }, $rows);

        return [
            'unit' => $this->measurementUnit,
            'columns' => array_values($this->measurementColumns),
            'rows' => $rows,
        ];
    }

    protected function buildVariationsFromCombinations(\Illuminate\Support\Collection $attributeLookup, bool $preserveExisting = true, bool $includeNullId = false): array
    {
        $valueSets = [];
        foreach ($this->selectedAttributes as $attrId) {
            if (empty($this->attributeValues[$attrId] ?? [])) {
                $this->addError("attributeValues.{$attrId}", 'Select at least one value.');

                return [];
            }
            $valueSets[$attrId] = $this->attributeValues[$attrId];
        }

        $existingBySignature = [];
        if ($preserveExisting) {
            foreach ($this->variations as $existing) {
                $existingBySignature[$this->variationSignature($existing['attribute_values'] ?? [])] = $existing;
            }
        }

        $combinations = $this->cartesianCombinations($valueSets);
        $baseSku = Str::slug($this->sku ?: $this->name ?: 'product');
        $built = [];

        foreach ($combinations as $combo) {
            $sig = $this->variationSignature($combo);
            if (isset($existingBySignature[$sig])) {
                $built[] = $existingBySignature[$sig];
                continue;
            }

            $valueNames = [];
            foreach ($combo as $attrId => $valId) {
                $attr = $attributeLookup->find($attrId);
                $val = $attr ? $attr->values->find($valId) : null;
                $valueNames[] = $val ? Str::slug($val->value) : (string) $valId;
            }

            $row = [
                'attribute_values' => $combo,
                'sku' => $baseSku . '-' . implode('-', $valueNames),
                'price' => $this->price ?? 0,
                'stock' => 0,
            ];

            if ($includeNullId) {
                $row = ['id' => null] + $row;
            }

            $built[] = $row;
        }

        return $built;
    }

    private function variationSignature(array $attributeValues): string
    {
        ksort($attributeValues);

        return collect($attributeValues)
            ->map(fn ($valId, $attrId) => $attrId . ':' . $valId)
            ->implode('|');
    }

    private function cartesianCombinations(array $input): array
    {
        $result = [[]];
        foreach ($input as $key => $values) {
            $append = [];
            foreach ($result as $item) {
                foreach ($values as $value) {
                    $item[$key] = $value;
                    $append[] = $item;
                }
            }
            $result = $append;
        }

        return $result;
    }

    protected function generateMediaFilename(string $type, $file, ?int $index = null): string
    {
        $baseSlug = Str::slug($this->slug ?: $this->name ?: 'product');
        $skuPart = ! empty($this->sku) ? '-' . Str::slug($this->sku) : '';
        $typePart = $index !== null ? "{$type}-{$index}" : $type;
        $timePart = time();
        $randPart = Str::lower(Str::random(6));
        $ext = Str::lower($file->getClientOriginalExtension() ?: 'jpg');

        return "{$baseSlug}-{$typePart}{$skuPart}-{$timePart}-{$randPart}.{$ext}";
    }
}
