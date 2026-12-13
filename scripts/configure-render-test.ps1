$ErrorActionPreference = 'Stop'
$projectPath = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectPath '.env.render-test'
if (Test-Path -LiteralPath $envPath) {
    Write-Host '.env.render-test ya existe; se conserva sin cambios.'
    return
}

function New-TestSecret {
    $bytes = New-Object byte[] 32
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $generator.GetBytes($bytes) }
    finally { $generator.Dispose() }
    return [Convert]::ToBase64String($bytes)
}

$template = Get-Content -LiteralPath (Join-Path $projectPath '.env.render-test.example') -Raw
foreach ($key in @('APP_KEY', 'DB_PASSWORD', 'MARIADB_ROOT_PASSWORD', 'SMOKE_PASSWORD')) {
    $value = New-TestSecret
    if ($key -eq 'APP_KEY') { $value = 'base64:' + $value }
    $template = $template.Replace(($key + '='), ($key + '=' + $value))
}
[IO.File]::WriteAllText($envPath, $template, (New-Object Text.UTF8Encoding $false))
Write-Host 'Entorno privado de pruebas creado sin mostrar claves.'
