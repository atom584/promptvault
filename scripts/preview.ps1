$root = Split-Path -Parent $PSScriptRoot
$port = 8099
$url = "http://127.0.0.1:$port/login.php"

function Test-Port {
    [bool](Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
}

if (-not (Test-Port)) {
    $vbs = Join-Path $PSScriptRoot 'serve-hidden.vbs'
    Start-Process wscript.exe -ArgumentList "`"$vbs`"" -WindowStyle Hidden
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 200
        if (Test-Port) { break }
    }
}

Start-Process "C:\Program Files\Google\Chrome\Application\chrome.exe" $url
