<?php

namespace App\Imports;

use App\Models\ActivityType;
use App\Models\Country;
use App\Models\Lead;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LeadsImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        return new Lead([
            'company_name' => $this->firstValue($row, ['company_name', 'company', 'company name', 'business name'], $row[0] ?? null),
            'director' => $this->firstValue($row, ['director', 'director name', 'contact person'], $row[1] ?? null),
            'phone' => $this->firstValue($row, ['phone', 'phone number', 'telephone', 'mobile'], $row[2] ?? null),
            'email' => $this->firstValue($row, ['email', 'email address'], $row[3] ?? null),
            'city' => $this->firstValue($row, ['city', 'town'], $row[4] ?? null),
            'address' => $this->firstValue($row, ['address', 'Address'], $row[5] ?? null),
            'country_id' => $this->resolveForeignKey($row, ['country_id', 'country', 'country name'], Country::class, 6),
            'activity_type_id' => $this->resolveForeignKey($row, ['activity_type_id', 'activity_type', 'activity type'], ActivityType::class, 7),
            'status' => $this->normalizeStatus($this->firstValue($row, ['status', 'Status'], $row[8] ?? 'New')),
        ]);
    }

    protected function firstValue(array $row, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            $normalizedKey = $this->normalizeHeading($key);

            foreach ($row as $rowKey => $value) {
                if ($this->normalizeHeading((string) $rowKey) === $normalizedKey && $value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        return $default;
    }

    protected function normalizeHeading(string $heading): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', $heading));
    }

    protected function resolveForeignKey(array $row, array $keys, string $modelClass, int $fallback)
    {
        $value = $this->firstValue($row, $keys, $row[$fallback] ?? null);

        if ($value === null || $value === '') {
            throw new \InvalidArgumentException(sprintf('%s is required.', $keys[0]));
        }

        if (is_numeric($value)) {
            $id = (int) $value;

            if (!$modelClass::query()->whereKey($id)->exists()) {
                throw new \InvalidArgumentException(sprintf('%s "%s" was not found.', $keys[0], $value));
            }

            return $id;
        }

        $lookup = trim((string) $value);
        $id = $modelClass::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($lookup)])
            ->value('id');

        if ($id === null) {
            throw new \InvalidArgumentException(sprintf('%s "%s" was not found.', $keys[0], $lookup));
        }

        return $id;
    }

    protected function normalizeStatus($value)
    {
        $status = trim((string) ($value ?? 'New'));

        if ($status === '') {
            return 'New';
        }

        $aliases = [
            'new' => 'New',
            'contacted' => 'Contacted',
            'email sent' => 'Email Sent',
            'email_sent' => 'Email Sent',
            'email-sent' => 'Email Sent',
            'converted' => 'Converted',
            'lost' => 'Lost',
        ];

        $normalized = strtolower(str_replace(['_', '-'], ' ', $status));

        return $aliases[$normalized] ?? $status;
    }
}