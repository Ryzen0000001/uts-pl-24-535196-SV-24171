<?php

namespace Tests\Feature;

use App\Models\ServiceLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tes perilaku pengingat servis. Ditulis sebelum fitur ada: seluruh tes di
 * berkas ini harus GAGAL lebih dulu (lihat laporan/p11b/bukti/merah.txt),
 * lalu lulus tanpa diubah setelah fitur dikerjakan.
 */
class ServiceReminderTest extends TestCase
{
    use RefreshDatabase;

    private function log(User $user, string $servicedAt = '2026-10-12'): ServiceLog
    {
        return ServiceLog::factory()->create([
            'user_id' => $user->id,
            'serviced_at' => $servicedAt,
        ]);
    }

    /**
     * 2026-10-12 + 90 hari = 2027-01-10, jadi 2027-01-15 (95 hari) valid.
     */
    private function payload(ServiceLog $log, array $override = []): array
    {
        return array_merge([
            'service_log_id' => $log->id,
            'due_date' => '2027-01-15',
            'note' => 'Servis rutin berikutnya',
        ], $override);
    }

    public function test_tamu_mendapat_401(): void
    {
        $this->getJson('/api/service-reminders')->assertUnauthorized();
        $this->postJson('/api/service-reminders', [])->assertUnauthorized();
        $this->patchJson('/api/service-reminders/1/selesai')->assertUnauthorized();
    }

    public function test_membuat_pengingat_mengembalikan_201(): void
    {
        $user = User::factory()->create();
        $log = $this->log($user);
        Sanctum::actingAs($user);

        $this->postJson('/api/service-reminders', $this->payload($log))
            ->assertCreated()
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.due_date', '2027-01-15')
            ->assertJsonPath('data.service_log_id', $log->id);

        $this->assertDatabaseHas('service_reminders', [
            'user_id' => $user->id,
            'service_log_id' => $log->id,
            'status' => 'aktif',
        ]);
    }

    public function test_jatuh_tempo_kurang_dari_90_hari_ditolak(): void
    {
        $user = User::factory()->create();
        $log = $this->log($user, '2026-10-12');
        Sanctum::actingAs($user);

        // 2027-01-05 hanya 85 hari setelah servis: terlalu dekat.
        $this->postJson('/api/service-reminders', $this->payload($log, ['due_date' => '2027-01-05']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('due_date')
            ->assertJsonPath(
                'errors.due_date.0',
                'Pengingat paling cepat 90 hari setelah tanggal servis (2027-01-10).',
            );

        $this->assertDatabaseCount('service_reminders', 0);
    }

    public function test_maksimal_tiga_pengingat_aktif(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $logs = collect(range(1, 4))->map(fn ($i) => $this->log($user, "2026-10-0{$i}"));

        foreach ($logs->take(3) as $log) {
            $this->postJson('/api/service-reminders', $this->payload($log))->assertCreated();
        }

        $this->postJson('/api/service-reminders', $this->payload($logs[3]))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Maksimal 3 pengingat aktif. Selesaikan salah satu dulu.');

        $this->assertDatabaseCount('service_reminders', 3);
    }

    public function test_satu_catatan_servis_satu_pengingat(): void
    {
        $user = User::factory()->create();
        $log = $this->log($user);
        Sanctum::actingAs($user);

        $this->postJson('/api/service-reminders', $this->payload($log))->assertCreated();

        $this->postJson('/api/service-reminders', $this->payload($log, ['due_date' => '2027-02-01']))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Catatan servis ini sudah punya pengingat.');

        $this->assertDatabaseCount('service_reminders', 1);
    }

    public function test_tidak_bisa_menyentuh_pengingat_orang_lain(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherLog = $this->log($other);
        Sanctum::actingAs($user);

        // Catatan servis milik orang lain tidak bisa dijadikan acuan.
        $this->postJson('/api/service-reminders', $this->payload($otherLog))->assertNotFound();

        // Pengingat milik orang lain tidak bisa diselesaikan.
        $other->serviceReminders()->create([
            'service_log_id' => $otherLog->id,
            'due_date' => '2027-01-15',
            'status' => 'aktif',
        ]);

        $reminder = $other->serviceReminders()->first();
        $this->patchJson("/api/service-reminders/{$reminder->id}/selesai")->assertNotFound();
    }

    public function test_menyelesaikan_pengingat_membebaskan_slot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $logs = collect(range(1, 4))->map(fn ($i) => $this->log($user, "2026-10-0{$i}"));

        $ids = [];
        foreach ($logs->take(3) as $log) {
            $ids[] = $this->postJson('/api/service-reminders', $this->payload($log))
                ->assertCreated()
                ->json('data.id');
        }

        $this->patchJson("/api/service-reminders/{$ids[0]}/selesai")
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->postJson('/api/service-reminders', $this->payload($logs[3]))->assertCreated();

        $this->assertDatabaseCount('service_reminders', 4);
    }

    public function test_menyelesaikan_dua_kali_ditolak(): void
    {
        $user = User::factory()->create();
        $log = $this->log($user);
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/service-reminders', $this->payload($log))
            ->assertCreated()
            ->json('data.id');

        $this->patchJson("/api/service-reminders/{$id}/selesai")->assertOk();

        $this->patchJson("/api/service-reminders/{$id}/selesai")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pengingat ini sudah selesai.');
    }

    public function test_daftar_hanya_pengingat_aktif_milik_sendiri_dan_urut(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $logA = $this->log($user, '2026-10-01');
        $logB = $this->log($user, '2026-10-02');

        $this->postJson('/api/service-reminders', $this->payload($logA, ['due_date' => '2027-02-01']))->assertCreated();
        $this->postJson('/api/service-reminders', $this->payload($logB, ['due_date' => '2027-01-15']))->assertCreated();

        $otherLog = $this->log($other, '2026-10-03');
        $other->serviceReminders()->create([
            'service_log_id' => $otherLog->id,
            'due_date' => '2027-01-01',
            'status' => 'aktif',
        ]);

        $response = $this->getJson('/api/service-reminders')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Urut dari jatuh tempo terdekat, bukan dari id.
        $this->assertSame('2027-01-15', $response->json('data.0.due_date'));
        $this->assertSame($logB->id, $response->json('data.0.service_log_id'));
    }
}
