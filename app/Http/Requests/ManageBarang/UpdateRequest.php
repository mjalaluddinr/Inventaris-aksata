<?php

namespace App\Http\Requests\ManageBarang;

use App\Models\Barang;
use App\Models\Lemari;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $unit = $this->input('satuan');

        if (is_string($unit)) {
            $this->merge(['satuan' => strtoupper($unit)]);
        }
    }

    public function rules(): array
    {
        $namaBarangRules = ['required', 'string', 'max:150'];
        if ($this->input('barang_form') === 'edit') {
            $barang = $this->route('barang');
            if ($barang instanceof Barang && $this->input('nama_barang') !== $barang->nama_barang) {
                $namaBarangRules[] = Rule::unique('barang', 'nama_barang')
                    ->whereNull('deleted_at')
                    ->ignore($barang);
            }
        }

        // ASVS 2.2.2/2.2.3: Validate location references and combinations at the server boundary.
        return [
            'barang_form' => ['required', Rule::in(['edit', 'status'])],
            'status_field' => ['exclude_unless:barang_form,status', 'required', Rule::in(['kondisi', 'kelayakan'])],
            'locations' => ['required_if:barang_form,edit', 'array', 'min:1', 'max:50'],
            'locations.*' => ['required', 'array:ruangan_id,lemari_id,toolbox_id,stok_total,stok_tersedia'],
            'locations.*.ruangan_id' => [
                'required',
                'uuid',
                Rule::exists('ruangan', 'ruangan_id'),
            ],
            'locations.*.lemari_id' => [
                'nullable',
                'uuid',
                Rule::exists('lemari', 'lemari_id')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'locations.*.toolbox_id' => [
                'nullable',
                'uuid',
                Rule::exists('toolbox', 'toolbox_id')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'locations.*.stok_total' => ['required', 'integer', 'min:0'],
            'locations.*.stok_tersedia' => ['required', 'integer', 'min:0'],
            'kategori_id' => [
                'required',
                'string',
                Rule::exists('kategori', 'kategori_id')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            // ASVS 2.2.1/2.2.2: Reject duplicate item names when an item's identity is edited.
            'nama_barang' => $namaBarangRules,
            'satuan' => ['required', Rule::in(['PCS', 'METER', 'UNIT', 'BUAH', 'ROLL', 'SET'])],
            'stok_total' => ['required', 'integer', 'min:0'],
            'stok_tersedia' => ['required', 'integer', 'min:0', 'lte:stok_total'],
            'kondisi' => ['exclude_unless:status_field,kondisi', 'required', Rule::in(['baru', 'lama'])],
            'kelayakan' => ['exclude_unless:status_field,kelayakan', 'required', Rule::in(['layak', 'tidak_layak'])],
            'spesifikasi' => ['nullable', 'string', 'max:255'],
            // ASVS 2.2.1/2.2.2: Validate uploaded image content and size at the request boundary.
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('barang_form') !== 'edit') {
                    return;
                }

                $locations = $this->input('locations', []);
                $cabinetIds = collect($locations)
                    ->pluck('lemari_id')
                    ->filter()
                    ->unique()
                    ->values();
                $cabinets = Lemari::query()
                    ->whereIn('lemari_id', $cabinetIds)
                    ->get(['lemari_id', 'ruangan_id'])
                    ->keyBy('lemari_id');
                $locationKeys = [];
                $stockTotal = 0;
                $stockAvailable = 0;

                foreach ($locations as $index => $location) {
                    $roomId = $location['ruangan_id'];
                    $cabinetId = $location['lemari_id'] ?? null;
                    $toolboxId = $location['toolbox_id'] ?? null;
                    $locationKey = $roomId.'|'.($cabinetId ?? '').'|'.($toolboxId ?? '');

                    if (isset($locationKeys[$locationKey])) {
                        $validator->errors()->add("locations.{$index}.toolbox_id", 'Lokasi barang yang sama tidak dapat dipilih lebih dari sekali.');
                    }

                    $locationKeys[$locationKey] = true;

                    if ($cabinetId !== null && $cabinets->get($cabinetId)?->ruangan_id !== $roomId) {
                        $validator->errors()->add("locations.{$index}.lemari_id", 'Lemari harus berada di ruangan yang dipilih.');
                    }

                    $stockTotal += (int) $location['stok_total'];
                    $stockAvailable += (int) $location['stok_tersedia'];

                    if ((int) $location['stok_tersedia'] > (int) $location['stok_total']) {
                        $validator->errors()->add("locations.{$index}.stok_tersedia", 'Stok tersedia tidak boleh melebihi stok di lokasi.');
                    }
                }

                // ASVS 2.2.1/2.2.2/2.2.3: Match location allocations to the declared item stock.
                $itemStockTotal = (int) $this->input('stok_total');
                if ($stockTotal < $itemStockTotal) {
                    $validator->errors()->add(
                        'stock_location_total',
                        'Jumlah total stok per lokasi tidak boleh kurang dari jumlah total stok barang.',
                    );
                } elseif ($stockTotal > $itemStockTotal) {
                    $validator->errors()->add(
                        'stock_location_total',
                        'Jumlah total stok per lokasi tidak boleh melebihi jumlah total stok barang.',
                    );
                }

                $itemStockAvailable = (int) $this->input('stok_tersedia');
                if ($stockAvailable < $itemStockAvailable) {
                    $validator->errors()->add(
                        'stock_location_available',
                        'Jumlah stok tersedia per lokasi tidak boleh kurang dari jumlah stok tersedia barang.',
                    );
                } elseif ($stockAvailable > $itemStockAvailable) {
                    $validator->errors()->add(
                        'stock_location_available',
                        'Jumlah stok tersedia per lokasi tidak boleh melebihi jumlah stok tersedia barang.',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'barang_form.required' => 'Jenis perubahan barang tidak valid.',
            'barang_form.in' => 'Jenis perubahan barang tidak valid.',
            'status_field.required' => 'Status barang yang akan diubah tidak valid.',
            'status_field.in' => 'Status barang yang akan diubah tidak valid.',
            'locations.required_if' => 'Minimal satu lokasi stok harus ditambahkan.',
            'locations.array' => 'Daftar lokasi stok tidak valid.',
            'locations.min' => 'Minimal satu lokasi stok harus ditambahkan.',
            'locations.max' => 'Maksimal 50 lokasi stok dapat ditambahkan.',
            'locations.*.ruangan_id.required' => 'Ruangan wajib dipilih untuk setiap lokasi.',
            'locations.*.ruangan_id.exists' => 'Ruangan tidak ditemukan atau sudah tidak aktif.',
            'locations.*.lemari_id.exists' => 'Lemari tidak ditemukan atau sudah tidak aktif.',
            'locations.*.toolbox_id.exists' => 'Toolbox tidak ditemukan atau sudah tidak aktif.',
            'locations.*.stok_total.required' => 'Jumlah stok lokasi wajib diisi.',
            'locations.*.stok_total.integer' => 'Jumlah stok lokasi harus berupa bilangan bulat.',
            'locations.*.stok_total.min' => 'Jumlah stok lokasi tidak boleh kurang dari nol.',
            'locations.*.stok_tersedia.required' => 'Stok tersedia lokasi wajib diisi.',
            'locations.*.stok_tersedia.integer' => 'Stok tersedia lokasi harus berupa bilangan bulat.',
            'locations.*.stok_tersedia.min' => 'Stok tersedia lokasi tidak boleh kurang dari nol.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak ditemukan atau sudah tidak aktif.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.unique' => 'Nama barang sudah digunakan oleh barang yang masih aktif.',
            'satuan.required' => 'Satuan wajib diisi.',
            'stok_total.required' => 'Jumlah barang wajib diisi.',
            'stok_tersedia.required' => 'Stok tersedia wajib diisi.',
            'stok_tersedia.lte' => 'Stok tersedia tidak boleh melebihi jumlah barang.',
            'kondisi.in' => 'Kondisi barang tidak valid.',
            'kelayakan.in' => 'Status kelayakan tidak valid.',
            'image.image' => 'File barang harus berupa gambar.',
            'image.uploaded' => 'Gambar gagal diunggah. Pastikan ukuran file maksimal 5 MB, lalu coba lagi.',
            'image.mimes' => 'Gambar barang harus berformat JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar barang maksimal 5 MB.',
        ];
    }
}
