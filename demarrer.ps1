# Lance le Memory des 150 : recompile le moteur Rust si besoin, puis démarre Laravel
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot
$env:Path = "$env:USERPROFILE\.cargo\bin;$env:Path"
if (-not (Test-Path public\wasm\memory_engine.wasm) -or
    (Get-Item engine\src\lib.rs).LastWriteTime -gt (Get-Item public\wasm\memory_engine.wasm).LastWriteTime) {
    & .\engine\build.ps1
}
Start-Process "http://127.0.0.1:8000"
php artisan serve --port=8000
