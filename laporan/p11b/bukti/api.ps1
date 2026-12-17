# Bukti API fitur pengingat servis (P11b).
# Jalankan dari akar repo: powershell -ExecutionPolicy Bypass -File .\laporan\p11b\bukti\api.ps1
$base = "http://localhost:8080"
$out = "laporan/p11b/bukti/api.txt"
$tmp = Join-Path $env:TEMP "p11b-api"
New-Item -ItemType Directory -Force $tmp | Out-Null
New-Item -ItemType Directory -Force (Split-Path $out) | Out-Null

function Kirim($method, $url, $json, $token) {
    $path = Join-Path $tmp ([guid]::NewGuid().ToString() + ".json")
    Set-Content -Path $path -Value $json -Encoding ascii -NoNewline
    $args = @("-s", "-w", "`n%{http_code}", "-X", $method, $url,
        "-H", "Accept: application/json", "-H", "Content-Type: application/json")
    if ($token) { $args += @("-H", "Authorization: Bearer $token") }
    if ($json) { $args += @("--data-binary", "@$path") }
    $raw = & curl.exe @args
    $code = $raw[-1]
    $body = ($raw[0..($raw.Count - 2)] -join "`n")
    return @{ code = $code; body = $body }
}

function Tulis($judul, $hasil) {
    "### $judul => HTTP $($hasil.code)" | Out-File $out -Append -Encoding utf8
    $hasil.body | Out-File $out -Append -Encoding utf8
    "" | Out-File $out -Append -Encoding utf8
}

"### Bukti API pengingat servis ($(Get-Date -Format s))" | Out-File $out -Encoding utf8
"" | Out-File $out -Append -Encoding utf8

# 1. Masuk sebagai akun demo.
$login = Kirim "POST" "$base/api/login" (@{email='demo@example.com';password=$env:DEMO_PASSWORD} | ConvertTo-Json -Compress) $null
$token = ($login.body | ConvertFrom-Json).token
Tulis "1. login demo" $login

# 2. Catatan servis acuan A dan B.
$logA = Kirim "POST" "$base/api/service-logs" '{"motor":"Vario 125","serviced_at":"2026-10-12","odometer_km":24500,"service_type":"Ganti oli mesin","cost":60000,"workshop":"AHASS Sleman"}' $token
Tulis "2a. buat catatan servis A (2026-10-12)" $logA
$idA = ($logA.body | ConvertFrom-Json).data.id

$logB = Kirim "POST" "$base/api/service-logs" '{"motor":"NMAX 155","serviced_at":"2026-11-20","odometer_km":9100,"service_type":"Servis rutin","cost":85000,"workshop":"Yamaha Ringroad"}' $token
Tulis "2b. buat catatan servis B (2026-11-20)" $logB
$idB = ($logB.body | ConvertFrom-Json).data.id

# 3. Pengingat valid: 2027-01-15 adalah 95 hari setelah 2026-10-12.
Tulis "3a. pengingat A jatuh tempo 2027-01-15 (valid, 95 hari)" (Kirim "POST" "$base/api/service-reminders" "{`"service_log_id`":$idA,`"due_date`":`"2027-01-15`",`"note`":`"Ganti oli berikutnya`"}" $token)
Tulis "3b. pengingat B jatuh tempo 2027-03-01 (valid)" (Kirim "POST" "$base/api/service-reminders" "{`"service_log_id`":$idB,`"due_date`":`"2027-03-01`",`"note`":`"Servis rutin 10 ribu km`"}" $token)

# 4. Aturan bisnis: jatuh tempo hanya 11 hari setelah servis B.
Tulis "4. pengingat B jatuh tempo 2026-12-01 (11 hari, harus 422)" (Kirim "POST" "$base/api/service-reminders" "{`"service_log_id`":$idB,`"due_date`":`"2026-12-01`"}" $token)

# 5. Aturan bisnis: catatan servis A sudah punya pengingat.
Tulis "5. pengingat kedua untuk catatan A (harus 409)" (Kirim "POST" "$base/api/service-reminders" "{`"service_log_id`":$idA,`"due_date`":`"2027-02-01`"}" $token)

# 6. Daftar pengingat aktif.
$daftar = Kirim "GET" "$base/api/service-reminders" $null $token
Tulis "6. daftar pengingat aktif" $daftar
$idReminder = ($daftar.body | ConvertFrom-Json).data[0].id

# 7. Tandai selesai, lalu daftar lagi.
Tulis "7a. tandai pengingat $idReminder selesai" (Kirim "PATCH" "$base/api/service-reminders/$idReminder/selesai" "" $token)
Tulis "7b. tandai lagi (harus 409)" (Kirim "PATCH" "$base/api/service-reminders/$idReminder/selesai" "" $token)
Tulis "7c. daftar setelah satu selesai" (Kirim "GET" "$base/api/service-reminders" $null $token)

Write-Host "Selesai. Hasil ada di $out"
