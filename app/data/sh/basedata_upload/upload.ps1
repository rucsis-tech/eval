
# 必ずスクリプトの「一番最初」にこの Param ブロックを書いてください
param(
    [string]$UploadUrl
)

# --- 設定エリア（追加） ---
$TargetDir = $PSScriptRoot
$SuccessDir = Join-Path $TargetDir "sent" # 送信済みフォルダ
$apiKey = "03216549831032135633464642313"
# -------------------------

# 念のため、パスが正しく取得できているか確認（デバッグ用）
Write-Host "対象フォルダ: $TargetDir" -ForegroundColor Yellow

# 送信済みフォルダがなければ自動作成
if (-not (Test-Path $SuccessDir)) {
    New-Item -ItemType Directory -Path $SuccessDir | Out-Null
}

# フォルダ内のCSVファイルをすべて取得
$csvFiles = Get-ChildItem -Path $TargetDir -Filter "*.csv"

if ($csvFiles.Count -eq 0) {
    Write-Host "アップロードするCSVファイルがありません。" -ForegroundColor Yellow
    pause
    exit
}

Write-Host "CSVファイルのアップロードを開始します..." -ForegroundColor Cyan

foreach ($file in $csvFiles) {
    Write-Host "アップロード中: $($file.Name)..." -NoNewline

    try {
        #$Form = @{            file = Get-Item $file.FullName        }
        #$response = Invoke-RestMethod -Uri $UploadUrl -Method Post -Form $Form

        # 古いPowerShell(5.1)でファイルを送るためのデータ整形
        $boundary = [System.Guid]::NewGuid().ToString()
        $LF = "`r`n"

        $fileBytes = [System.IO.File]::ReadAllBytes($file.FullName)
        $enc = [System.Text.Encoding]::GetEncoding("UTF-8")

        # リクエストボディの組み立て
        $bodyLines = (
            "--$boundary",
            "Content-Disposition: form-data; name=`"api_key`"",
            "",
            $apiKey,

            "--$boundary",
            "Content-Disposition: form-data; name=`"file`"; filename=`"$($file.Name)`"",
            "Content-Type: text/csv",
            ""
        ) -join $LF

        $headerBytes = $enc.GetBytes($bodyLines + $LF)
        $footerBytes = $enc.GetBytes($LF + "--$boundary--" + $LF)

        # 全てのデータを結合
        $requestBytes = New-Object Byte[] ($headerBytes.Length + $fileBytes.Length + $footerBytes.Length)
        [System.Buffer]::BlockCopy($headerBytes, 0, $requestBytes, 0, $headerBytes.Length)
        [System.Buffer]::BlockCopy($fileBytes, 0, $requestBytes, $headerBytes.Length, $fileBytes.Length)
        [System.Buffer]::BlockCopy($footerBytes, 0, $requestBytes, ($headerBytes.Length + $fileBytes.Length), $footerBytes.Length)

        # 送信実行
        $response = Invoke-RestMethod -Uri $UploadUrl -Method Post -ContentType "multipart/form-data; boundary=$boundary" -Body $requestBytes

        if ($response.Trim() -eq "OK") {
            Write-Host " [成功]" -ForegroundColor Green
            # 成功したら「processed」フォルダに移動（同名ファイルがあれば上書き）
            Move-Item -Path $file.FullName -Destination $SuccessDir -Force
        } else {
            Write-Host " [失敗]" -ForegroundColor Red
            Write-Warning "エラー詳細: $_"
        }

        Write-Host $response

    }
    catch {
        Write-Host " [失敗]" -ForegroundColor Red
        Write-Warning "エラー詳細: $_"
    }
}
pause


