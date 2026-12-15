# Compile le moteur Rust en WebAssembly et le copie dans public/wasm
$ErrorActionPreference = "Stop"
Push-Location $PSScriptRoot
try {
    cargo test --quiet
    cargo build --release --target wasm32-unknown-unknown
    New-Item -ItemType Directory -Force ..\public\wasm | Out-Null
    Copy-Item target\wasm32-unknown-unknown\release\memory_engine.wasm ..\public\wasm\ -Force
    Write-Host "OK -> public/wasm/memory_engine.wasm"
} finally { Pop-Location }
