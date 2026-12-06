@echo off
rem === HENALLUX Event - arret (Docker) ===
rem Arrete et supprime les conteneurs. Le code et la base de donnees
rem (database\database.sqlite) restent intacts dans ce dossier.
cd /d "%~dp0"
docker compose down
echo.
echo Application arretee.
pause
