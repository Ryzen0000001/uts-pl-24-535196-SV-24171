$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$dir = (New-Item -ItemType Directory -Force .p12).FullName
$failed = @()
foreach ($service in 'backend','frontend') {
    $tag = "uts-pl-${service}:local"
    $archive = Join-Path $dir "$service.tar"
    try {
        docker build -t $tag "./$service"
        if ($LASTEXITCODE) { throw 'build gagal' }
        docker save -o $archive $tag
        if ($LASTEXITCODE) { throw 'ekspor image gagal' }
        $json = docker run --rm -v "${dir}:/scan:ro" -v trivy-p12-cache:/root/.cache/trivy aquasec/trivy:0.69.2 image --input "/scan/$service.tar" --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed --format json
        if ($LASTEXITCODE) { throw 'Trivy gagal' }
        $report = $json -join [Environment]::NewLine | ConvertFrom-Json
        if (!$report.ArtifactName) { throw 'laporan tidak valid' }
        $json | Set-Content (Join-Path $dir "$service.json") -Encoding UTF8
        $items = @($report.Results | ForEach-Object { $_.Vulnerabilities } | Where-Object { $_ })
        $high = @($items | Where-Object Severity -eq HIGH).Count
        $critical = @($items | Where-Object Severity -eq CRITICAL).Count
        "$tag | HIGH $high | CRITICAL $critical"
        $items | Select-Object VulnerabilityID,PkgName,InstalledVersion,FixedVersion,Severity | Format-Table
    } catch {
        Write-Warning "$service $_"
        $failed += $service
    } finally {
        if (Test-Path -LiteralPath $archive) { Remove-Item -LiteralPath $archive }
    }
}
if ($failed.Count) { throw "Pemindaian belum lengkap untuk $failed" }
