#Requires -Version 5.1
<#
.SYNOPSIS
  Daily development helper script for CeLOE LMS.

.PARAMETER RemoteDb
  Connect local Docker app (Laravel + Nginx + Vite) to the remote MariaDB 11
  hosted on NixOS via Cloudflare Zero Trust TCP tunnel (`docker-compose.remote-db.yml`).
  Also enabled automatically if `USE_REMOTE_DB=true` is set in `.env`.

.PARAMETER ResetDb
  Wipes and re-runs all migrations and seeders on the active database.

.PARAMETER Seed
  Seeds the active database with default demo accounts and courses without wiping.
#>
param(
    [switch]$RemoteDb,
    [switch]$ResetDb,
    [switch]$Seed
)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

if (-not (Test-Path .env)) { & "$PSScriptRoot\setup.ps1" }

# Auto-detect USE_REMOTE_DB=true from .env
if (-not $RemoteDb -and (Test-Path .env)) {
    if (Select-String -Path .env -Pattern '^\s*USE_REMOTE_DB\s*=\s*true\s*$' -Quiet) {
        $RemoteDb = $true
    }
}

$composeArgs = @()
if ($RemoteDb) {
    $composeArgs = @('-f', 'docker-compose.yml', '-f', 'docker-compose.override.yml', '-f', 'docker-compose.remote-db.yml')
}

if ($ResetDb) {
    if ($RemoteDb) {
        Write-Warning "You are about to wipe and re-seed the REMOTE NixOS MariaDB database!"
        $confirm = Read-Host "Type 'yes' to continue"
        if ($confirm -ne 'yes') {
            Write-Host "Aborted." -ForegroundColor Yellow
            exit 0
        }
    }
    Write-Host "Resetting database (migrate:fresh --seed)..." -ForegroundColor Cyan
    docker compose @composeArgs exec app php artisan migrate:fresh --seed --force
    Write-Host "Database has been refreshed and seeded with demo accounts!" -ForegroundColor Green
    exit 0
}

if ($Seed) {
    Write-Host "Seeding database..." -ForegroundColor Cyan
    docker compose @composeArgs exec app php artisan db:seed --force
    Write-Host "Database seeded successfully!" -ForegroundColor Green
    exit 0
}

if ($RemoteDb) {
    Write-Host "Starting local dev stack connected to REMOTE NixOS MariaDB via Cloudflare TCP Tunnel..." -ForegroundColor Cyan
}
docker compose @composeArgs up --build
