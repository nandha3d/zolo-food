<#
.SYNOPSIS
    Builds release APKs for Zolo Food (Customer) and Zolo Food Delivery (Delivery Partner)
    pointed to https://food.animazon.in and copies them into .\releases\.
.DESCRIPTION
    Run this script from a standard Windows PowerShell terminal (outside any TLS-intercepted sandbox proxy)
    so Flutter/Dart can fetch pub.dev dependencies cleanly.
#>

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $MyInvocation.MyCommand.Path
$ReleaseDir = Join-Path $Root "releases"
New-Item -ItemType Directory -Force -Path $ReleaseDir | Out-Null

$Apps = @(
    @{
        Name   = "Zolo Food (Customer)"
        Dir    = Join-Path $Root "app\foodking-customer-app"
        OutApk = Join-Path $ReleaseDir "zolo-food-customer.apk"
    },
    @{
        Name   = "Zolo Food Delivery (Partner)"
        Dir    = Join-Path $Root "app\foodking-delivery-app"
        OutApk = Join-Path $ReleaseDir "zolo-food-delivery-partner.apk"
    }
)

foreach ($app in $Apps) {
    Write-Host "`n=== Building $($app.Name) ===" -ForegroundColor Cyan
    Push-Location $app.Dir
    try {
        flutter pub get
        if ($LASTEXITCODE -ne 0) { throw "flutter pub get failed for $($app.Name)" }

        flutter build apk --release
        if ($LASTEXITCODE -ne 0) { throw "flutter build apk failed for $($app.Name)" }

        $BuiltApk = Join-Path $app.Dir "build\app\outputs\flutter-apk\app-release.apk"
        if (-not (Test-Path $BuiltApk)) { throw "Built APK not found at $BuiltApk" }

        Copy-Item -Path $BuiltApk -Destination $app.OutApk -Force
        $sizeMB = [math]::Round((Get-Item $app.OutApk).Length / 1MB, 2)
        Write-Host "Ready: $($app.OutApk) ($sizeMB MB)" -ForegroundColor Green
    }
    finally {
        Pop-Location
    }
}

Write-Host "`nAll APKs built successfully in $ReleaseDir" -ForegroundColor Green
