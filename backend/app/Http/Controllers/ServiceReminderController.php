<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceReminderRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ServiceReminderController extends Controller
{
    /** Jarak minimal pengingat dari tanggal servis acuan. */
    private const MIN_HARI = 90;

    /** Batas pengingat aktif per pengguna. */
    private const MAKS_AKTIF = 3;

    public function index(Request $request): JsonResponse
    {
        $reminders = $request->user()
            ->serviceReminders()
            ->where('status', 'aktif')
            ->with('serviceLog:id,motor,serviced_at,service_type')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $reminders]);
    }

    public function store(ServiceReminderRequest $request): JsonResponse
    {
        $user = $request->user();

        // Acuan harus catatan servis milik pengguna. Milik orang lain = 404.
        $log = $user->serviceLogs()->findOrFail($request->integer('service_log_id'));

        $due = Carbon::parse($request->string('due_date')->toString())->startOfDay();
        $palingCepat = $log->serviced_at->copy()->addDays(self::MIN_HARI);

        // Aturan bisnis: servis berikutnya tidak masuk akal jika terlalu dekat.
        if ($due->lt($palingCepat)) {
            throw ValidationException::withMessages([
                'due_date' => 'Pengingat paling cepat '.self::MIN_HARI
                    .' hari setelah tanggal servis ('.$palingCepat->toDateString().').',
            ]);
        }

        if ($user->serviceReminders()->where('status', 'aktif')->count() >= self::MAKS_AKTIF) {
            return response()->json([
                'message' => 'Maksimal 3 pengingat aktif. Selesaikan salah satu dulu.',
            ], 409);
        }

        if ($user->serviceReminders()->where('service_log_id', $log->id)->exists()) {
            return response()->json(['message' => 'Catatan servis ini sudah punya pengingat.'], 409);
        }

        try {
            $reminder = $user->serviceReminders()->create([
                'service_log_id' => $log->id,
                'due_date' => $due->toDateString(),
                'note' => $request->input('note'),
                'status' => 'aktif',
            ]);
        } catch (QueryException $e) {
            // Dua permintaan bersamaan: batasan UNIQUE di basis data yang menang.
            if ($e->getCode() === '23000') {
                return response()->json(['message' => 'Catatan servis ini sudah punya pengingat.'], 409);
            }

            Log::error('pengingat.simpan_gagal', [
                'user_id' => $user->id,
                'aksi' => 'menyimpan pengingat servis',
                'sebab' => 'database tidak dapat diakses atau query gagal',
                'exception' => $e::class,
                'sqlstate' => $e->getCode(),
            ]);

            return response()->json(['message' => 'Layanan sedang bermasalah.'], 503);
        }

        Log::info('pengingat.tersimpan', [
            'user_id' => $user->id,
            'aksi' => 'menyimpan pengingat servis',
            'pengingat_id' => $reminder->id,
            'servis_id' => $log->id,
        ]);

        return response()->json([
            'data' => $reminder->load('serviceLog:id,motor,serviced_at,service_type'),
        ], 201);
    }

    public function selesai(Request $request, string $id): JsonResponse
    {
        $reminder = $request->user()->serviceReminders()->findOrFail($id);

        if ($reminder->status === 'selesai') {
            return response()->json(['message' => 'Pengingat ini sudah selesai.'], 409);
        }

        $reminder->update([
            'status' => 'selesai',
            'selesai_at' => now(),
        ]);

        Log::info('pengingat.selesai', [
            'user_id' => $request->user()->id,
            'aksi' => 'menyelesaikan pengingat servis',
            'pengingat_id' => $reminder->id,
        ]);

        return response()->json(['data' => $reminder]);
    }
}
