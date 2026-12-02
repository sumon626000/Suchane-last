[CmdletBinding()]
param(
    [switch]$LocalQa,
    [string]$BackendUrl,
    [string]$Keystore,
    [string]$KeyAlias = 'suchana',
    [string]$SdkRoot = $env:ANDROID_HOME,
    [string]$JavaHome = $env:JAVA_HOME,
    [int]$VersionCode = 1,
    [string]$VersionName = '1.0.0',
    [switch]$VerifiedAppLinks
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

function Invoke-BuildTool {
    param([string]$Tool, [string[]]$Arguments)
    & $Tool @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Tool failed with exit code $LASTEXITCODE." }
}

$project = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../..'))
if (-not $SdkRoot) { $SdkRoot = Join-Path $env:LOCALAPPDATA 'Android/Sdk' }
if (-not $JavaHome) { $JavaHome = 'C:/Program Files/Android/Android Studio/jbr' }
$env:JAVA_HOME = $JavaHome
$tools = Join-Path $SdkRoot 'build-tools/36.0.0'
$platform = Join-Path $SdkRoot 'platforms/android-36/android.jar'
foreach ($required in @($platform, "$tools/aapt2.exe", "$tools/d8.bat", "$tools/apksigner.bat", "$tools/zipalign.exe", "$JavaHome/bin/javac.exe", "$JavaHome/bin/jar.exe")) {
    if (-not (Test-Path -LiteralPath $required -PathType Leaf)) { throw "Required build file is missing. $required" }
}
if ($VersionCode -lt 1 -or $VersionName -notmatch '^[0-9]+\.[0-9]+\.[0-9]+(?:[-.][a-zA-Z0-9]+)*$') { throw 'Set a positive version code and a valid version name.' }

if ($LocalQa) {
    if (-not $BackendUrl) { $BackendUrl = 'http://127.0.0.1:8002' }
    $package = 'bd.suchana.smtii.qa'
    $variant = 'qa'
    $keySuffix = 'SMT_APK_QA_PASSWORD'
    $env:SMT_APK_QA_PASSWORD = 'suchana-local-qa'
    if (-not $Keystore) {
        $qaDirectory = Join-Path $env:LOCALAPPDATA 'Suchana-QA'
        $null = New-Item -ItemType Directory -Force -Path $qaDirectory
        $Keystore = Join-Path $qaDirectory 'suchana-qa.p12'
        $KeyAlias = 'suchana-qa'
        if (-not (Test-Path -LiteralPath $Keystore)) {
            Invoke-BuildTool "$JavaHome/bin/keytool.exe" @('-genkeypair','-storetype','PKCS12','-keystore',$Keystore,
                '-storepass:env',$keySuffix,'-alias',$KeyAlias,'-keyalg','RSA','-keysize','3072','-validity','10000','-dname','CN=Suchana Local QA')
        }
    }
} else {
    $package = 'bd.suchana.smtii'
    $variant = 'release'
    $keySuffix = 'SMT_ANDROID_KEYSTORE_PASSWORD'
    if (-not $env:SMT_ANDROID_KEYSTORE_PASSWORD -or -not $Keystore) {
        throw 'Use the institute-approved keystore and set SMT_ANDROID_KEYSTORE_PASSWORD in this process.'
    }
}

$origin = $null
if (-not [Uri]::TryCreate($BackendUrl, [UriKind]::Absolute, [ref]$origin) -or $origin.UserInfo -or
    $origin.AbsolutePath -ne '/' -or $origin.Query -or $origin.Fragment -or
    ($origin.Scheme -ne 'https' -and -not ($LocalQa -and $origin.Scheme -eq 'http' -and $origin.Host -eq '127.0.0.1'))) {
    throw 'Supply an HTTPS site origin. The local QA build also supports http://127.0.0.1 using adb reverse.'
}
if ($VerifiedAppLinks -and ($LocalQa -or $origin.Scheme -ne 'https' -or $origin.HostNameType -ne 'Dns' -or -not $origin.IsDefaultPort)) {
    throw 'Verified App Links require the release variant and an approved HTTPS DNS host on its default port.'
}
$Keystore = (Resolve-Path -LiteralPath $Keystore).Path
$output = Join-Path $project "storage/app/private/android/$variant-v$VersionCode"
$stage = Join-Path $output 'build'
if (Test-Path -LiteralPath $output) { throw "Build directory already exists. Choose a new version code or archive the prior artifact. $output" }
$null = New-Item -ItemType Directory -Path $stage, "$stage/res/values", "$stage/res/values-bn", "$stage/res/xml", "$stage/res/drawable-nodpi", "$stage/classes", "$stage/dex"
$utf8 = [Text.UTF8Encoding]::new($false)

$manifest = (Get-Content -LiteralPath "$PSScriptRoot/AndroidManifest.xml" -Raw).Replace('PACKAGE_ID.camera', "$package.camera")
$deepLinks = ''
if ($VerifiedAppLinks) {
    $hostName = [Security.SecurityElement]::Escape($origin.Host)
    $deepLinks = @"
            <intent-filter android:autoVerify="true">
                <action android:name="android.intent.action.VIEW"/>
                <category android:name="android.intent.category.DEFAULT"/>
                <category android:name="android.intent.category.BROWSABLE"/>
                <data android:scheme="https" android:host="$hostName"/>
                <data android:path="/track"/>
                <data android:path="/verify"/>
                <data android:pathPrefix="/verify/"/>
                <data android:pathPrefix="/payments/return/"/>
            </intent-filter>
"@
}
[IO.File]::WriteAllText("$stage/AndroidManifest.xml", $manifest.Replace('<!-- VERIFIED_LINKS -->', $deepLinks), $utf8)
$escapedUrl = [Security.SecurityElement]::Escape($origin.AbsoluteUri)
$labels = if ($LocalQa) { @('Suchana QA', '&#2488;&#2498;&#2458;&#2472;&#2494; QA') } else { @('Suchana', '&#2488;&#2498;&#2458;&#2472;&#2494;') }
[IO.File]::WriteAllText("$stage/res/values/strings.xml", '<resources><string name="app_name">'+$labels[0]+'</string><string name="backend_url" translatable="false">'+$escapedUrl+'</string></resources>', $utf8)
[IO.File]::WriteAllText("$stage/res/values-bn/strings.xml", '<resources><string name="app_name">'+$labels[1]+'</string></resources>', $utf8)
$loopback = if ($LocalQa -and $origin.Scheme -eq 'http') {
    '<domain-config cleartextTrafficPermitted="true"><domain>127.0.0.1</domain></domain-config>'
} else { '' }
[IO.File]::WriteAllText("$stage/res/xml/network_security.xml", '<network-security-config><base-config cleartextTrafficPermitted="false"/>'+$loopback+'</network-security-config>', $utf8)
Copy-Item -LiteralPath "$project/public/images/pwa/icon-192.png" -Destination "$stage/res/drawable-nodpi/app_icon.png"
Invoke-BuildTool "$tools/aapt2.exe" @('compile','--dir',"$stage/res",'-o',"$stage/compiled.zip")
Invoke-BuildTool "$tools/aapt2.exe" @('link','-I',$platform,'--manifest',"$stage/AndroidManifest.xml",'-R',"$stage/compiled.zip",
    '--auto-add-overlay','--java',$stage,'--rename-manifest-package',$package,'--custom-package','bd.suchana.smtii',
    '--min-sdk-version','26','--target-sdk-version','36','--version-code',"$VersionCode",'--version-name',$VersionName,'-o',"$stage/unsigned.apk")
Invoke-BuildTool "$JavaHome/bin/javac.exe" @('--release','8','-encoding','UTF-8','-classpath',$platform,'-d',"$stage/classes",
    "$stage/bd/suchana/smtii/R.java","$PSScriptRoot/CaptureProvider.java","$PSScriptRoot/MainActivity.java")
Invoke-BuildTool "$JavaHome/bin/jar.exe" @('cf',"$stage/classes.jar",'-C',"$stage/classes",'.')
Invoke-BuildTool "$tools/d8.bat" @('--lib',$platform,'--min-api','26','--output',"$stage/dex","$stage/classes.jar")
Invoke-BuildTool "$JavaHome/bin/jar.exe" @('uf',"$stage/unsigned.apk",'-C',"$stage/dex",'classes.dex')
Invoke-BuildTool "$tools/zipalign.exe" @('-f','-p','4',"$stage/unsigned.apk","$stage/aligned.apk")
$apk = "$output/suchana-$variant-$VersionName.apk"
$signerArgs = @('sign','--ks',$Keystore,'--ks-key-alias',$KeyAlias,'--ks-pass',"env:$keySuffix")
if (-not $LocalQa -and $env:SMT_ANDROID_KEY_PASSWORD) { $signerArgs += @('--key-pass','env:SMT_ANDROID_KEY_PASSWORD') }
Invoke-BuildTool "$tools/apksigner.bat" ($signerArgs + @('--out',$apk,"$stage/aligned.apk"))
$certificate = Invoke-BuildTool "$tools/apksigner.bat" @('verify','--verbose','--print-certs',$apk)
$certificate | Write-Output
Invoke-BuildTool "$tools/zipalign.exe" @('-c','-p','4',$apk)
if ($VerifiedAppLinks) {
    $digest = ($certificate | Select-String 'certificate SHA-256 digest: ([0-9a-f]{64})').Matches[0].Groups[1].Value
    $fingerprint = ([regex]::Matches($digest.ToUpperInvariant(), '..').Value -join ':')
    $statement = [ordered]@{
        relation = @('delegate_permission/common.handle_all_urls')
        target = [ordered]@{ namespace = 'android_app'; package_name = $package; sha256_cert_fingerprints = @($fingerprint) }
    }
    [IO.File]::WriteAllText("$output/assetlinks.json", (ConvertTo-Json -InputObject @($statement) -Depth 5), $utf8)
}
Get-FileHash -Path $apk -Algorithm SHA256 | Format-List Algorithm,Hash,Path
