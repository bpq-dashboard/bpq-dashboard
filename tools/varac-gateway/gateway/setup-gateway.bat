@echo off
rem Opens the gateway setup window (settings, connection tests, live log).
cd /d "%~dp0"
start "" pythonw.exe setup_gui.py
