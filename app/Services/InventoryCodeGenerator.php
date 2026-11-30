<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class InventoryCodeGenerator
{
    /**
     * @var array<string, array{prefix: string, column: string, date_scoped?: bool}>
     */
    private const CODE_FIELDS = [
        'kategori' => ['prefix' => 'KAT', 'column' => 'kode_kategori'],
        'toolbox' => ['prefix' => 'TBX', 'column' => 'kode_toolbox'],
        'lemari' => ['prefix' => 'LMR', 'column' => 'kode_lemari'],
        'barang' => ['prefix' => 'BRG', 'column' => 'kode_barang'],
        'peminjaman' => ['prefix' => 'PJM', 'column' => 'kode_peminjaman', 'date_scoped' => true],
    ];

    public function nextFor(Model $model): string
    {
        $codeField = self::CODE_FIELDS[$model->getTable()] ?? null;

        if ($codeField === null) {
            throw new LogicException('Kode otomatis tidak dikonfigurasi untuk model ini.');
        }

        $prefix = $codeField['prefix'];
        $column = $codeField['column'];
        $codePrefix = ($codeField['date_scoped'] ?? false)
            ? $prefix.'-'.now()->format('Ymd')
            : $prefix;

        // ASVS 1.2.4: Query values are parameterized and the column comes from the fixed allow-list above.
        $lastNumber = 0;
        $pattern = '/\A'.preg_quote($codePrefix, '/').'-([0-9]+)\z/i';
        $existingCodes = $model->newQueryWithoutScopes()
            ->where($column, 'like', $codePrefix.'-%')
            ->pluck($column);

        foreach ($existingCodes as $existingCode) {
            if (preg_match($pattern, (string) $existingCode, $matches) === 1) {
                $lastNumber = max($lastNumber, (int) $matches[1]);
            }
        }

        do {
            $code = sprintf('%s-%03d', $codePrefix, ++$lastNumber);
        } while ($model->newQueryWithoutScopes()->where($column, $code)->exists());

        return $code;
    }
}
