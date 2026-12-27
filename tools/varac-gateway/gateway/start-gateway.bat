@echo off
rem Starts the BPQ <-> VarAC VMail Gateway (N3MEL) in the background.
rem Run setup_gui.py first to make gwconfig.ini. Task Scheduler can run this at logon.
cd /d "%~dp0"
start "" pythonw.exe bpqvmail.py
