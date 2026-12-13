$ErrorActionPreference = 'Stop'
$projectPath = Split-Path -Parent $PSScriptRoot
Push-Location $projectPath
$containers = @()
try {
    if (!(Test-Path .env.demo-test)) { throw 'Ejecuta primero scripts/configure-embedded-demo.ps1.' }
    $portLine = Get-Content .env.demo-test | Where-Object { $_ -match '^APP_PORT=\d+$' }
    if (@($portLine).Count -ne 1) { throw 'APP_PORT de ensayo inválido.' }
    $port = [int]($portLine -replace '^APP_PORT=', '')
    $runId = Get-Date -Format yyyyMMddHHmmss
    foreach ($suffix in @('a', 'b')) {
        $name = "portal-free-demo-test-$runId-$suffix"
        & docker run -d --name $name --label portal.demo-test=true --memory=512m --memory-swap=512m --env-file .env.demo-test -p "127.0.0.1:${port}:10000" portal-campanas:free-demo | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo crear el contenedor nuevo de ensayo.' }
        $containers += $name
        $ready = $false
        for ($attempt = 0; $attempt -lt 120; $attempt++) {
            try {
                $health = Invoke-RestMethod "http://127.0.0.1:$port/api/ready" -TimeoutSec 2
                if ($health.status -eq 'ok') { $ready = $true; break }
            } catch { }
            $status = & docker inspect --format '{{.State.Status}}' $name
            if ($status -eq 'exited') { throw "El arranque de $name falló; revisa docker logs sin compartir valores privados." }
            Start-Sleep -Seconds 1
        }
        if (!$ready) { throw 'La demo no estuvo disponible dentro del tiempo de ensayo.' }
        Get-Content scripts/check-embedded-demo.php -Raw | & docker exec -e DEMO_CHECK=fresh -i $name php
        if ($LASTEXITCODE -ne 0) { throw 'Falló la comprobación de datos iniciales.' }
        & node --env-file=.env.demo-test scripts/test-render.mjs $name
        if ($LASTEXITCODE -ne 0) { throw 'Falló el recorrido HTTP de la demo.' }
        Get-Content scripts/check-embedded-demo.php -Raw | & docker exec -i $name php
        if ($LASTEXITCODE -ne 0) { throw 'Falló la conservación de campañas, contraseñas o 2FA.' }
        & docker stop $name | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo detener el contenedor de ensayo.' }
        Write-Host "OK: $name quedó detenido; sus datos se conservan localmente."
    }
    Write-Host 'OK: dos contenedores nuevos reconstruyeron la demo sin Compose, volúmenes ni configuración manual de DB.'
} finally {
    foreach ($name in $containers) { & docker stop $name 2>$null | Out-Null }
    Pop-Location
}
