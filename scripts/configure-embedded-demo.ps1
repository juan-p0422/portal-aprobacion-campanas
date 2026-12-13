param([int]$Port = 18084)
$ErrorActionPreference = 'Stop'
if ($Port -lt 1024 -or $Port -gt 65535) { throw 'Puerto HTTP local fuera de rango.' }
$projectPath = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectPath '.env.demo-test'
if (Test-Path -LiteralPath $envPath) {
    Write-Host '.env.demo-test ya existe; se conserva sin mostrarlo.'
    return
}
function New-DemoSecret {
    $bytes = New-Object byte[] 32
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $generator.GetBytes($bytes) } finally { $generator.Dispose() }
    return [Convert]::ToBase64String($bytes)
}
$template = Get-Content -LiteralPath (Join-Path $projectPath '.env.production.example') -Raw
foreach ($key in @('APP_KEY', 'DB_PASSWORD', 'DEMO_AGENCY_PASSWORD', 'DEMO_AURORA_PASSWORD', 'DEMO_NUBE_PASSWORD')) {
    $value = New-DemoSecret
    if ($key -eq 'APP_KEY') { $value = 'base64:' + $value }
    $template = $template.Replace(($key + '='), ($key + '=' + $value))
}
$template = $template.Replace('APP_URL=https://portal.example.test', "APP_URL=http://127.0.0.1:$Port")
$template = $template.Replace('SANCTUM_STATEFUL_DOMAINS=portal.example.test', "SANCTUM_STATEFUL_DOMAINS=127.0.0.1:$Port")
$template = $template.Replace('SESSION_SECURE_COOKIE=true', 'SESSION_SECURE_COOKIE=false').Replace('TRUSTED_PROXIES=*', 'TRUSTED_PROXIES=')
$template += "`nAPP_PORT=$Port`nDEMO_TEST=true`n"
[IO.File]::WriteAllText($envPath, $template, (New-Object Text.UTF8Encoding $false))
Write-Host 'Claves aleatorias del ensayo guardadas en .env.demo-test, sin mostrarlas.'
