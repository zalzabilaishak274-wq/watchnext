# deploy.ps1 - upload WatchNext ke GitHub dan Docker Hub
$ErrorActionPreference = "Continue"

function Cek($pesan) {
    if ($LASTEXITCODE -ne 0) {
        Write-Host "GAGAL: $pesan" -ForegroundColor Red
        exit 1
    }
}

if (-not (Test-Path "Dockerfile")) {
    Write-Host "Jalankan skrip ini di folder yang berisi Dockerfile." -ForegroundColor Red
    exit 1
}

$ghUser = Read-Host "Username GitHub"
$dhUser = Read-Host "Username Docker Hub"
$repo   = "watchnext"

# Identitas Git (hanya ditanya kalau belum ada)
if (-not (git config --global user.name)) {
    git config --global user.name (Read-Host "Nama untuk Git")
}
if (-not (git config --global user.email)) {
    git config --global user.email (Read-Host "Email untuk Git")
}

# Isi DOCKERHUB_USER di .env
if (Test-Path ".env") {
    (Get-Content ".env") -replace '^DOCKERHUB_USER=.*', "DOCKERHUB_USER=$dhUser" | Set-Content ".env"
}

# Ganti placeholder di README
if (Test-Path "README.md") {
    (Get-Content "README.md") `
        -replace '<USERNAME_GITHUB>', $ghUser `
        -replace '<USERNAME_DOCKERHUB>', $dhUser | Set-Content "README.md"
}

Write-Host "`n=== 1/2 GitHub ===" -ForegroundColor Cyan
if (-not (Test-Path ".git")) { git init; Cek "git init" }
git add .; Cek "git add"
git commit -m "WatchNext: aplikasi daftar tontonan berbasis Docker"
git branch -M main; Cek "git branch"
git remote remove origin 2>$null | Out-Null
git remote add origin "https://github.com/$ghUser/$repo.git"; Cek "git remote add"
git push -u origin main; Cek "git push (pastikan repository GitHub sudah dibuat dan login berhasil)"
Write-Host "GitHub selesai: https://github.com/$ghUser/$repo" -ForegroundColor Green

Write-Host "`n=== 2/2 Docker Hub ===" -ForegroundColor Cyan
docker login; Cek "docker login"
docker build -t "$dhUser/watchnext:latest" .; Cek "docker build"
docker push "$dhUser/watchnext:latest"; Cek "docker push"
Write-Host "Docker Hub selesai: https://hub.docker.com/r/$dhUser/watchnext" -ForegroundColor Green

Write-Host "`nSEMUA SELESAI." -ForegroundColor Green