$ErrorActionPreference = 'Stop'
$projectPath = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectPath '.env.docker'
if (Test-Path -LiteralPath $envPath) {
    Write-Host '.env.docker ya existe; se conserva sin cambios.'
    return
}

function New-PrivateValue {
    $bytes = New-Object byte[] 32
    $generator = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $generator.GetBytes($bytes) }
    finally { $generator.Dispose() }
    return [Convert]::ToBase64String($bytes)
}

$template = Get-Content -LiteralPath (Join-Path $projectPath '.env.docker.example') -Raw
$template = $template.Replace('APP_KEY=', ('APP_KEY=base64:' + (New-PrivateValue)))
$template = $template.Replace('DB_PASSWORD=', ('DB_PASSWORD=' + (New-PrivateValue)))
$template = $template.Replace('MARIADB_ROOT_PASSWORD=', ('MARIADB_ROOT_PASSWORD=' + (New-PrivateValue)))
# DEMO_PASSWORD se deja vacío: configúralo en privado solo si vas a ejecutar el seeder local.
[System.IO.File]::WriteAllText($envPath, $template, (New-Object System.Text.UTF8Encoding $false))
Write-Host '.env.docker creado con claves aleatorias. No lo compartas ni lo agregues a Git.'
