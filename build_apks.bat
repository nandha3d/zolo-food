@echo off
setlocal enabledelayedexpansion

set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"
set "RELEASE_DIR=%ROOT%\releases"
set "LOG_FILE=%ROOT%\build_apks.log"
if not exist "%RELEASE_DIR%" mkdir "%RELEASE_DIR%"

> "%LOG_FILE%" echo Build started: %date% %time%

echo.
echo === Building Zolo Food (Customer) ===
>> "%LOG_FILE%" echo === Building Zolo Food (Customer) ===
pushd "%ROOT%\app\foodking-customer-app"
call flutter pub get >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    popd
    echo ERROR: flutter pub get failed for Customer app. Check %LOG_FILE%
    powershell -NoProfile -Command "Get-Content '%LOG_FILE%' -Tail 25"
    exit /b 1
)
call flutter build apk --release >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    popd
    echo ERROR: flutter build apk failed for Customer app. Check %LOG_FILE%
    powershell -NoProfile -Command "Get-Content '%LOG_FILE%' -Tail 30"
    exit /b 1
)
copy /y "%ROOT%\app\foodking-customer-app\build\app\outputs\flutter-apk\app-release.apk" "%RELEASE_DIR%\zolo-food-customer.apk" >nul
popd
echo Ready: %RELEASE_DIR%\zolo-food-customer.apk

echo.
echo === Building Zolo Food Delivery (Partner) ===
>> "%LOG_FILE%" echo === Building Zolo Food Delivery (Partner) ===
pushd "%ROOT%\app\foodking-delivery-app"
call flutter pub get >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    popd
    echo ERROR: flutter pub get failed for Delivery app. Check %LOG_FILE%
    powershell -NoProfile -Command "Get-Content '%LOG_FILE%' -Tail 25"
    exit /b 1
)
call flutter build apk --release >> "%LOG_FILE%" 2>&1
if errorlevel 1 (
    popd
    echo ERROR: flutter build apk failed for Delivery app. Check %LOG_FILE%
    powershell -NoProfile -Command "Get-Content '%LOG_FILE%' -Tail 30"
    exit /b 1
)
copy /y "%ROOT%\app\foodking-delivery-app\build\app\outputs\flutter-apk\app-release.apk" "%RELEASE_DIR%\zolo-food-delivery-partner.apk" >nul
popd
echo Ready: %RELEASE_DIR%\zolo-food-delivery-partner.apk

echo.
echo All APKs built successfully in %RELEASE_DIR%
echo Full log: %LOG_FILE%
endlocal
