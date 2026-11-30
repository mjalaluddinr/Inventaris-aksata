<?php

namespace App\Models;

use App\Services\InventoryCodeGenerator;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kategori extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'kategori';

    protected $primaryKey = 'kategori_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'keterangan',
    ];

    protected static function booted(): void
    {
        static::creating(function (Kategori $kategori): void {
            if (blank($kategori->kode_kategori)) {
                $kategori->kode_kategori = app(InventoryCodeGenerator::class)->nextFor($kategori);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class, 'kategori_id', 'kategori_id');
    }
}
