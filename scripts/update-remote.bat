@echo off
setlocal EnableExtensions DisableDelayedExpansion
rem Run update-remote.sh with the Bash included in Git for Windows.
rem Usage: update-remote.bat [--dry-run ^| --yes] [ENV_FILE]

rem Do not use "where bash": it may find the WSL launcher.
set "GIT_BASH="
for /f "delims=" %%G in ('where git 2^>nul') do (
  if not defined GIT_BASH if exist "%%~dpG..\bin\bash.exe" set "GIT_BASH=%%~dpG..\bin\bash.exe"
)
for %%D in ("%ProgramFiles%\Git" "%LocalAppData%\Programs\Git") do (
  if not defined GIT_BASH if exist "%%~D\bin\bash.exe" set "GIT_BASH=%%~D\bin\bash.exe"
)
if not defined GIT_BASH (
  echo Git for Windows was not found. Install it from https://gitforwindows.org/
  set "RESULT=1"
  goto :finish
)

set "CHERE_INVOKING=1"
"%GIT_BASH%" --login "%~dp0update-remote.sh" %*
set "RESULT=%ERRORLEVEL%"

:finish
rem Keep the window open when started by double-clicking.
if "%~1"=="" pause
exit /b %RESULT%
