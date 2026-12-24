@echo off
cd /d "%~dp0"

:: --- 送信先URLをここに定義 ---
set "URL=http://13.112.18.166:1080/cms/tool_local/_auto.php"

:: スクリプト名の後ろに %URL% を付けてPowerShellに引き渡します
powershell -NoProfile -ExecutionPolicy Bypass -File "upload.ps1" "%URL%"