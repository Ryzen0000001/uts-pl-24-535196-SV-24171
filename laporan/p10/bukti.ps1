# Skenario bukti P10: log stdout, /health, healthcheck dua arah, batas log.
# Jalankan dari akar repo: powershell -ExecutionPolicy Bypass -File .\laporan\p10\bukti.ps1
$out = "laporan/p10/bukti"
$base = "http://localhost:8080"
$tmp = Join-Path $env:TEMP "p10-bukti"
New-Item -ItemType Directory -Force $out | Out-Null
New-Item -ItemType Directory -Force $tmp | Out-Null

function Tunggu($status, $service = "backend") {
    $id = docker compose ps -q $service
    for ($i = 0; $i -lt 60; $i++) {
        $s = docker inspect --format '{{.State.Health.Status}}' $id 2>$null
        if ($s -eq $status) { return }
        Start-Sleep -Seconds 3
    }
    Write-Warning "Timeout menunggu status $status untuk $service"
}

function Simpan($nama, [scriptblock]$cmd) {
    "### $nama ($(Get-Date -Format s))" | Out-File "$out\$nama.txt" -Encoding utf8
    & $cmd 2>&1 | Out-File "$out\$nama.txt" -Append -Encoding utf8
}

function Kirim($url, $namaFile, $json, [string[]]$curlArgs) {
    $path = Join-Path $tmp $namaFile
    Set-Content -Path $path -Value $json -Encoding ascii -NoNewline
    $all = @("-s", "-o", "NUL", "-w", "%{http_code}", $url) + $curlArgs + @("--data-binary", "@$path")
    & curl.exe @all
}

Tunggu "healthy"

# Login untuk memperoleh token (log info auth.login_berhasil).
$loginJson = (@{email='demo@example.com';password=$env:DEMO_PASSWORD} | ConvertTo-Json -Compress)
$loginPath = Join-Path $tmp "login.json"
Set-Content -Path $loginPath -Value $loginJson -Encoding ascii -NoNewline
$login = curl.exe -s -X POST "$base/api/login" -H "Accept: application/json" -H "Content-Type: application/json" --data-binary "@$loginPath" | ConvertFrom-Json
$token = $login.token

$authHeaders = @("-H", "Accept: application/json", "-H", "Content-Type: application/json", "-H", "Authorization: Bearer $token")

# info: menyimpan catatan servis (data valid).
$simpan = '{"motor":"Vario 125","serviced_at":"2026-12-05","odometer_km":24500,"service_type":"Ganti oli mesin","cost":60000,"workshop":"AHASS Sleman","notes":"bukti P10"}'
$kode = Kirim "$base/api/service-logs" "simpan.json" $simpan $authHeaders
$kode | Out-File "$out\0-http-simpan.txt" -Encoding utf8

# warning: validasi gagal (nilai sengaja salah; hanya nama field yang dicatat).
$invalid = '{"motor":"","serviced_at":"2026-12-05","odometer_km":"banyak","service_type":"","cost":-1}'
$kode = Kirim "$base/api/service-logs" "validasi.json" $invalid $authHeaders
$kode | Out-File "$out\0-http-validasi.txt" -Encoding utf8

# warning: login gagal.
$salah = '{"email":"demo@example.com","password":"salah"}'
$kode = Kirim "$base/api/login" "login-salah.json" $salah @("-H", "Accept: application/json", "-H", "Content-Type: application/json")
$kode | Out-File "$out\0-http-login-gagal.txt" -Encoding utf8

Start-Sleep -Seconds 2
Simpan "1-ps-sehat" { docker compose ps }
Simpan "2-health-sehat" { curl.exe -i -s "$base/health" }
Simpan "3-log-terstruktur" { docker compose logs --no-log-prefix --tail 50 backend }
Simpan "3b-log-batas" { docker inspect --format '{{json .HostConfig.LogConfig}}' (docker compose ps -q backend) }
Simpan "3c-log-file" { docker inspect --format '{{json .LogPath}}' (docker compose ps -q backend) }

# Matikan db dengan sengaja.
docker compose stop db | Out-Null
Tunggu "unhealthy" "backend"
Simpan "4-ps-sakit" { docker compose ps }
Simpan "5-health-sakit" { curl.exe -i -s "$base/health" }
Simpan "6-log-sakit" { docker compose logs --no-log-prefix --tail 60 backend }

# Nyalakan lagi.
docker compose start db | Out-Null
Tunggu "healthy" "backend"
Simpan "7-ps-pulih" { docker compose ps }
Simpan "8-health-pulih" { curl.exe -i -s "$base/health" }

Write-Host "Selesai. Hasil ada di $out\"
