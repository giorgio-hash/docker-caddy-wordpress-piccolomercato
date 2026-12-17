[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [string] $BackupDirectory,

    [Parameter(Mandatory)]
    [uri] $SiteUrl,

    [string[]] $SourceUrl = @(
        'http://piccolomercato.local',
        'https://piccolomercato.local',
        'http://piccolomercato.org',
        'https://piccolomercato.org'
    )
)

$ErrorActionPreference = 'Stop'
if (!$SiteUrl.IsAbsoluteUri -or $SiteUrl.Scheme -ne 'https' -or
    $SiteUrl.AbsolutePath -ne '/' -or $SiteUrl.Query -or $SiteUrl.Fragment -or $SiteUrl.UserInfo) {
    throw 'Indica la radice HTTPS del sito.'
}

$sourceRoot = (Resolve-Path -LiteralPath $BackupDirectory).Path
$sql = (Get-Item -LiteralPath (Join-Path $sourceRoot 'database.sql')).FullName
$uploads = (Get-Item -LiteralPath (Join-Path $sourceRoot 'uploads.tar.gz')).FullName
$archiveId = [Guid]::NewGuid().ToString('N')
$dbPath = "/tmp/piccolomercato-$archiveId.sql"
$archivePath = "/tmp/piccolomercato-$archiveId.tar.gz"
$projectRoot = Split-Path -Parent $PSScriptRoot
$target = $SiteUrl.GetLeftPart([UriPartial]::Authority)

function Invoke-Stack {
    & docker compose @args
    if ($LASTEXITCODE -ne 0) {
        throw "Docker Compose ha restituito il codice $LASTEXITCODE."
    }
}

Push-Location -LiteralPath $projectRoot
try {
    Invoke-Stack cp $uploads "wordpress:${archivePath}"
    Invoke-Stack exec -T --user www-data wordpress tar -tzf $archivePath | Out-Null
    Invoke-Stack cp $sql "db:${dbPath}"
    Invoke-Stack exec -T db sh /usr/local/bin/piccolomercato-restore-db $dbPath
    Invoke-Stack exec -T --user www-data wordpress tar -xzf $archivePath --no-same-owner -C wp-content/uploads

    foreach ($old in ($SourceUrl | Select-Object -Unique)) {
        $old = $old.TrimEnd('/')
        if (!$old -or $old -eq $target) {
            continue
        }
        $replacement = @('search-replace', $old, $target, '--all-tables-with-prefix', '--skip-columns=guid', '--precise', '--report-changed-only')
        Invoke-Stack exec -T --user www-data wordpress wp @replacement --dry-run
        Invoke-Stack exec -T --user www-data wordpress wp @replacement
    }

    Invoke-Stack exec -T --user www-data wordpress wp rewrite flush
    Invoke-Stack exec -T --user www-data wordpress wp core is-installed
} finally {
    & docker compose exec -T db rm -f -- $dbPath
    & docker compose exec -T wordpress rm -f -- $archivePath
    Pop-Location
}