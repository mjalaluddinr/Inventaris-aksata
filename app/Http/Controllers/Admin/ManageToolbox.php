<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageToolbox\StoreRequest;
use App\Http\Requests\ManageToolbox\UpdateRequest;
use App\Models\Toolbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManageToolbox extends Controller
{
    public function index(Request $request): View|string
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $toolboxes = Toolbox::query()
            ->withCount([
                'lokasiBarangs' => fn (Builder $query) => $query->whereHas('barang'),
            ])
            ->addSelect([
                'jumlah_barang' => DB::table('lokasi_barang')
                    ->join('barang', 'barang.barang_id', '=', 'lokasi_barang.barang_id')
                    ->selectRaw('count(distinct lokasi_barang.barang_id)')
                    ->whereNull('barang.deleted_at')
                    ->whereColumn('lokasi_barang.toolbox_id', 'toolbox.toolbox_id'),
                'jumlah_stok_barang' => DB::table('lokasi_barang')
                    ->join('barang', 'barang.barang_id', '=', 'lokasi_barang.barang_id')
                    ->selectRaw('coalesce(sum(lokasi_barang.stok_total), 0)')
                    ->whereNull('barang.deleted_at')
                    ->whereColumn('lokasi_barang.toolbox_id', 'toolbox.toolbox_id'),
            ])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_toolbox', 'like', '%'.$search.'%')
                        ->orWhere('nama_toolbox', 'like', '%'.$search.'%')
                        ->orWhere('keterangan', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('kode_toolbox')
            ->paginate(10)
            ->withQueryString();

        /** @var View $renderedView */
        $renderedView = view('pages.admin.wadah', compact('toolboxes', 'filters'));

        return $renderedView->fragmentIf($request->ajax(), 'toolbox-results');
    }

    public function store(StoreRequest $request): RedirectResponse|JsonResponse
    {
        $attributes = $request->safe()->only(['nama_toolbox', 'keterangan']);

        try {
            DB::transaction(function () use ($attributes): void {
                Toolbox::query()->create($attributes);
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            if ($request->expectsJson()) {
                throw ValidationException::withMessages([
                    'nama_toolbox' => 'Kode toolbox tidak dapat dibuat karena sudah digunakan.',
                ]);
            }

            return back()->withInput()->with('error', 'Kode toolbox tidak dapat dibuat karena sudah digunakan.');
        }

        $message = "Toolbox {$attributes['nama_toolbox']} berhasil ditambahkan.";
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 201);
        }

        $destination = $request->validated('return_to') === 'toolbox'
          ? 'admin.toolbox.index'
          : 'admin.barang';

        return redirect()->route($destination)
            ->with('success', "Toolbox {$attributes['nama_toolbox']} berhasil ditambahkan.");
    }

    public function update(UpdateRequest $request, Toolbox $toolbox): RedirectResponse|JsonResponse
    {
        $attributes = $request->safe()->only(['nama_toolbox', 'keterangan']);
        $toolbox->update($attributes);

        if ($request->expectsJson()) {
            return response()->json(['message' => "Toolbox {$toolbox->nama_toolbox} berhasil diperbarui."]);
        }

        return redirect()->route('admin.toolbox.index')
            ->with('success', "Toolbox {$toolbox->nama_toolbox} berhasil diperbarui.");
    }

    public function destroy(Request $request, Toolbox $toolbox): RedirectResponse|JsonResponse
    {
        // ASVS V2.2.1: Enforce the location-usage rule before deactivating a toolbox.
        if ($toolbox->lokasiBarangs()->whereHas('barang')->exists()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Toolbox tidak dapat dihapus karena masih digunakan oleh lokasi barang.',
                ], 409);
            }

            return redirect()->route('admin.toolbox.index')
                ->with('error', 'Toolbox tidak dapat dihapus karena masih digunakan oleh lokasi barang.');
        }

        $toolbox->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => "Toolbox {$toolbox->nama_toolbox} berhasil dihapus."]);
        }

        return redirect()->route('admin.toolbox.index')
            ->with('success', "Toolbox {$toolbox->nama_toolbox} berhasil dihapus.");
    }
}
