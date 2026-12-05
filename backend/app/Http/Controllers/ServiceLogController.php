<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceLogRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServiceLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = $request->user()
            ->serviceLogs()
            ->orderByDesc('serviced_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $logs]);
    }

    public function store(ServiceLogRequest $request): JsonResponse
    {
        $userId = $request->user()->id;

        try {
            $log = $request->user()->serviceLogs()->create($request->validated());
        } catch (QueryException $e) {
            // error: fitur utama tidak jalan. Jangan catat getMessage(): memuat
            // SQL beserta nilai binding yang bisa berisi data pribadi.
            Log::error('servis.simpan_gagal', [
                'user_id' => $userId,
                'aksi' => 'menyimpan catatan servis',
                'sebab' => 'database tidak dapat diakses atau query gagal',
                'exception' => $e::class,
                'sqlstate' => $e->getCode(),
            ]);

            return response()->json(['message' => 'Layanan sedang bermasalah.'], 503);
        }

        Log::info('servis.tersimpan', [
            'user_id' => $userId,
            'aksi' => 'menyimpan catatan servis',
            'servis_id' => $log->id,
        ]);

        return response()->json(['data' => $log], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(['data' => $this->findOwned($request, $id)]);
    }

    public function update(ServiceLogRequest $request, string $id): JsonResponse
    {
        $log = $this->findOwned($request, $id);

        try {
            $log->update($request->validated());
        } catch (QueryException $e) {
            Log::error('servis.ubah_gagal', [
                'user_id' => $request->user()->id,
                'aksi' => 'mengubah catatan servis',
                'servis_id' => $log->id,
                'sebab' => 'database tidak dapat diakses atau query gagal',
                'exception' => $e::class,
                'sqlstate' => $e->getCode(),
            ]);

            return response()->json(['message' => 'Layanan sedang bermasalah.'], 503);
        }

        Log::info('servis.diperbarui', [
            'user_id' => $request->user()->id,
            'aksi' => 'mengubah catatan servis',
            'servis_id' => $log->id,
        ]);

        return response()->json(['data' => $log]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $log = $this->findOwned($request, $id);
        $log->delete();

        Log::info('servis.dihapus', [
            'user_id' => $request->user()->id,
            'aksi' => 'menghapus catatan servis',
            'servis_id' => $log->id,
        ]);

        return response()->json(['message' => 'Catatan dihapus.']);
    }

    /**
     * Cari hanya di catatan milik user yang login,
     * jadi catatan orang lain terbaca sebagai 404.
     */
    private function findOwned(Request $request, string $id)
    {
        return $request->user()->serviceLogs()->findOrFail($id);
    }
}
