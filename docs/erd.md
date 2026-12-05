# ERD — Pengingat Servis

## Diagram

```mermaid
erDiagram
    users ||--o{ service_logs : "mencatat"
    users ||--o{ service_reminders : "memiliki"
    service_logs ||--o| service_reminders : "dijadwalkan ulang"

    users {
        bigint id PK
        string name
        string email UK
        string password
    }

    service_logs {
        bigint id PK
        bigint user_id FK
        string motor
        date serviced_at
        int odometer_km
        string service_type
        int cost
    }

    service_reminders {
        bigint id PK
        bigint user_id FK
        bigint service_log_id FK,UK
        date due_date
        enum status "aktif|selesai"
        string note
        timestamp selesai_at
        timestamps created_at_updated_at
    }
```

Relasi `service_logs ||--o| service_reminders` berarti **satu** catatan servis
paling banyak punya **satu** pengingat. Relasi `users ||--o{ service_reminders`
berarti satu pengguna boleh punya banyak pengingat.

## Batasan yang dijaga basis data

| Batasan | Alasan |
|---------|--------|
| `service_reminders.user_id` → `users.id`, `ON DELETE CASCADE` | Pengingat tidak boleh hidup tanpa pemilik. |
| `service_reminders.service_log_id` → `service_logs.id`, `ON DELETE CASCADE` | Pengingat mengacu pada catatan servis; bila catatan dihapus, pengingat ikut hilang. |
| `UNIQUE (service_log_id)` | Satu catatan servis hanya satu pengingat, termasuk saat dua permintaan datang bersamaan. |
| `NOT NULL` pada `user_id`, `service_log_id`, `due_date`, `status` | Pengingat tanpa acuan atau tanggal tidak bermakna. |
| `ENUM('aktif','selesai')` pada `status` | Status di luar dua nilai itu tidak bisa masuk. |
| Indeks `(user_id, status, due_date)` | Mempercepat daftar pengingat aktif milik satu pengguna yang diurutkan jatuh tempo. |

## Aturan yang dijaga aplikasi

Dua aturan berikut bergantung pada data lain sehingga tidak bisa ditulis
sebagai `CHECK` biasa di MySQL:

1. **Jarak minimal 90 hari** dari `service_logs.serviced_at` ke
   `service_reminders.due_date`. Diperiksa di `ServiceReminderController`
   sebelum menyimpan.
2. **Maksimal 3 pengingat aktif per pengguna.** Dihitung dari baris
   `service_reminders` dengan `status = 'aktif'` milik pengguna tersebut.

Keduanya tetap diuji lewat HTTP sehingga perilakunya terkunci.
