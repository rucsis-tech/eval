@echo off
cd /d "%~dp0"

:: --- 送信先URLをここに定義 ---
set "URL=http://176.34.40.22:1080/cms/tool_local/_auto.php"

:: スクリプト名の後ろに %URL% を付けてPowerShellに引き渡します
powershell -NoProfile -ExecutionPolicy Bypass -File "upload.ps1" "%URL%"