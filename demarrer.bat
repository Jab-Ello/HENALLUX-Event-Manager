@echo off
setlocal

rem === HENALLUX Event - demarrage local (Docker) ===
rem Seul prerequis : Docker Desktop. PHP et Composer tournent dans un
rem conteneur (voir docker-compose.yml et docker\dev\Dockerfile) : rien
rem d'autre n'est installe sur le PC. Pour arreter : arreter.bat.

set "URL=http://localhost:8000/connexion"

cd /d "%~dp0"

where docker >nul 2>nul
if errorlevel 1 (
    echo [ERREUR] Docker est introuvable. Installez Docker Desktop :
    echo https://www.docker.com/products/docker-desktop/
    pause
    exit /b 1
)

docker info >nul 2>nul
if errorlevel 1 (
    echo Demarrage de Docker Desktop...
    if exist "%ProgramFiles%\Docker\Docker\Docker Desktop.exe" start "" "%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
    if exist "%LocalAppData%\Programs\DockerDesktop\Docker Desktop.exe" start "" "%LocalAppData%\Programs\DockerDesktop\Docker Desktop.exe"
    docker desktop start >nul 2>nul
    echo Attente du moteur Docker ^(jusqu'a 2 minutes^)...
    powershell -NoProfile -Command "$t=0; while ($t -lt 120) { docker info *> $null; if ($LASTEXITCODE -eq 0) { exit 0 }; Start-Sleep 3; $t+=3 }; exit 1"
    if errorlevel 1 (
        echo [ERREUR] Docker Desktop ne repond pas. Lancez-le a la main puis relancez ce script.
        pause
        exit /b 1
    )
)

echo Demarrage de l'application ^(la premiere fois, la construction de l'image prend quelques minutes^)...
docker compose up -d --build --wait
if errorlevel 1 (
    echo [ERREUR] Le demarrage a echoue. Detail ci-dessous :
    docker compose logs --tail 40 app
    pause
    exit /b 1
)

start "" "%URL%"

echo.
echo Application lancee sur %URL%
echo Elle tourne en arriere-plan : vous pouvez fermer cette fenetre.
echo Pour l'arreter : double-cliquez sur arreter.bat
echo.
pause
