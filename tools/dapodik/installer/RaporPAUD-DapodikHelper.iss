; RaporPAUD Dapodik Helper — per-user Windows wizard installer
; Build with Build-Installer.ps1. Do not compile a generic/unpinned release.
#define AppName "RaporPAUD Dapodik Helper"
#define AppVersion "0.2.0"
#define AppPublisher "RaporPAUD"
#define AppExeName "RaporPAUD-DapodikHelper.ps1"

[Setup]
AppId={{C4F1D516-2AC2-4EEB-A88E-55CB50113E1C}
AppName={#AppName}
AppVersion={#AppVersion}
AppPublisher={#AppPublisher}
DefaultDirName={localappdata}\Programs\RaporPAUD\DapodikHelper
DefaultGroupName={#AppName}
DisableProgramGroupPage=yes
PrivilegesRequired=lowest
ArchitecturesInstallIn64BitMode=x64
OutputBaseFilename=RaporPAUD-DapodikHelper-Setup
Compression=lzma2
SolidCompression=yes
WizardStyle=modern
UninstallDisplayIcon={app}\{#AppExeName}
SetupLogging=yes

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Messages]
english.WelcomeLabel1=Selamat datang di pemasangan {#AppName}
english.WelcomeLabel2=Wizard ini akan memasang helper lokal Dapodik untuk akun Windows Anda saja.%n%nToken Web Service tidak disertakan atau disimpan oleh installer.
english.FinishedLabel=Helper terpasang. Buka kembali browser dan mulai dari menu Impor Dapodik di RaporPAUD.

[Files]
Source: "{#PreparedDir}\RaporPAUD-DapodikHelper.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "{#PreparedDir}\README-INSTALL.md"; DestDir: "{app}"; Flags: ignoreversion
Source: "{#PreparedDir}\Uninstall-Helper.ps1"; DestDir: "{app}"; Flags: ignoreversion

[Registry]
; Register the custom URL scheme only for the current Windows account.
Root: HKCU; Subkey: "Software\Classes\raporpaud-dapodik"; ValueType: string; ValueName: ""; ValueData: "URL:RaporPAUD Dapodik Helper"; Flags: uninsdeletekey
Root: HKCU; Subkey: "Software\Classes\raporpaud-dapodik"; ValueType: string; ValueName: "URL Protocol"; ValueData: ""
Root: HKCU; Subkey: "Software\Classes\raporpaud-dapodik\DefaultIcon"; ValueType: string; ValueName: ""; ValueData: "{sys}\WindowsPowerShell\v1.0\powershell.exe,0"
Root: HKCU; Subkey: "Software\Classes\raporpaud-dapodik\shell\open\command"; ValueType: string; ValueName: ""; ValueData: """{sys}\WindowsPowerShell\v1.0\powershell.exe"" -NoLogo -NoProfile -ExecutionPolicy Bypass -File ""{app}\{#AppExeName}"" ""%1"""

[UninstallDelete]
Type: filesandordirs; Name: "{app}"
