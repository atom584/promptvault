Option Explicit
' Starts the PHP built-in server for PromptVault in a hidden window.
' If the port is already bound, PHP exits on its own without side effects.
Dim sh, fso, root, php
Set sh = CreateObject("WScript.Shell")
Set fso = CreateObject("Scripting.FileSystemObject")
root = fso.GetParentFolderName(fso.GetParentFolderName(WScript.ScriptFullName))
php = "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe"
sh.CurrentDirectory = root
sh.Run """" & php & """ -S 127.0.0.1:8099 -t """ & root & """", 0, False
