# Script để forward Redis port từ WSL2 sang Windows
$wslIp = (wsl hostname -I).Trim()
$windowsIp = "0.0.0.0"
$port = 6379

Write-Host "WSL2 IP: $wslIp"
Write-Host "Forwarding port $port from WSL2 to Windows..."

# Xóa rule cũ nếu có
netsh interface portproxy delete v4tov4 listenport=$port listenaddress=$windowsIp

# Thêm rule mới
netsh interface portproxy add v4tov4 listenport=$port listenaddress=$windowsIp connectport=$port connectaddress=$wslIp

# Kiểm tra
netsh interface portproxy show all

Write-Host "`nRedis port forwarding completed!"
Write-Host "You can now connect to Redis at 127.0.0.1:$port from Windows"
