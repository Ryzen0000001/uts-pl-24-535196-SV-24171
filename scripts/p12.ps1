$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
docker compose config --quiet
if ($LASTEXITCODE) { throw 'Periksa .env dan Docker Compose' }
docker compose up -d --build --wait db backend frontend
if ($LASTEXITCODE) { throw 'Periksa docker compose ps dan logs' }
foreach ($svc in 'backend','frontend') {
    "docker compose exec -T $svc whoami"
    $user = docker compose exec -T $svc whoami
    $user
    if ($LASTEXITCODE -or $user -ne @{frontend='nginx';backend='app'}[$svc]) { throw "USER $svc tidak sesuai" }
}
docker compose exec -T backend sh -c 'test -w storage && test -w bootstrap/cache && test ! -w /app/artisan'
if ($LASTEXITCODE) { throw 'Periksa izin Laravel' }
docker compose ps --format 'table {{.Service}}\t{{.Status}}\t{{.Ports}}'
& "$PSScriptRoot/trivy.ps1"
