$solicitar = "c:\xampp\htdocs\VitaHome\views\paciente\solicitar.php"
$content = Get-Content $solicitar -Raw
$content = $content -replace '<form(?![^>]*data-ajax="true")', '<form data-ajax="true" data-redirect="' + "<?= \Core\View::url('paciente/dashboard') ?>" + '"'
$scriptTag = "<?php `$_scripts = '<script src=""' . \Core\View::asset('js/patient.js') . '""></script>'; ?>"
$content = $content + "`n" + $scriptTag
Set-Content -Path $solicitar -Value $content -Encoding UTF8

$encuestas = "c:\xampp\htdocs\VitaHome\views\paciente\encuestas\responder.php"
if (Test-Path $encuestas) {
    $content = Get-Content $encuestas -Raw
    $content = $content -replace '<form action="([^"]+)" method="POST" class="card p-5"(?![^>]*data-ajax="true")', '<form action="`$1" method="POST" class="card p-5" data-ajax="true" data-redirect="' + "<?= \Core\View::url('paciente/dashboard') ?>" + '"'
    $scriptTag = "<?php `$_scripts = '<script src=""' . \Core\View::asset('js/survey.js') . '""></script>'; ?>"
    $content = $content + "`n" + $scriptTag
    Set-Content -Path $encuestas -Value $content -Encoding UTF8
}

function Add-Script($file, $jsFiles) {
    if (Test-Path $file) {
        $content = Get-Content $file -Raw
        $tags = ""
        foreach ($js in $jsFiles) {
            $tags += "<script src=""<?= \Core\View::asset('js/$js') ?>""" + '></script>'
        }
        $scriptTag = "`n<?php `$_scripts = '$tags'; ?>"
        if (-not ($content -match "\`$_scripts")) {
            Set-Content -Path $file -Value ($content + $scriptTag) -Encoding UTF8
        }
    }
}

Add-Script "c:\xampp\htdocs\VitaHome\views\admin\dashboard.php" @("dashboard.js")
Add-Script "c:\xampp\htdocs\VitaHome\views\coordinador\dashboard.php" @("dashboard.js", "coordinator.js")
Add-Script "c:\xampp\htdocs\VitaHome\views\profesional\agenda.php" @("dashboard.js", "professional.js")
Add-Script "c:\xampp\htdocs\VitaHome\views\profesional\historia_clinica.php" @("history.js")
Add-Script "c:\xampp\htdocs\VitaHome\views\paciente\checkout.php" @("checkout.js")
Add-Script "c:\xampp\htdocs\VitaHome\views\paciente\dashboard\index.php" @("dashboard.js", "patient.js")
Add-Script "c:\xampp\htdocs\VitaHome\views\components\navbar.php" @("notifications.js")

# In main.php, make sure domain scripts are NOT hardcoded. We already added them as generic core, but we remove notifications.js, dashboard.js, etc. if they are there.
$main = "c:\xampp\htdocs\VitaHome\views\layouts\main.php"
$content = Get-Content $main -Raw
$content = $content -replace '<script src="<?= \\Core\\View::asset\(''js/(notifications|dashboard|patient|professional|coordinator|checkout|survey|history).js''\) ?>"></script>\s*', ''
Set-Content -Path $main -Value $content -Encoding UTF8
