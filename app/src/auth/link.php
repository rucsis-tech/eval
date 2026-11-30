<?php

$Smarty = new SmartyClass();

$Smarty->actionGET(function ($Smarty) {
    $redirect_url = $_GET['redirect_url'];
    $provider = $_GET['prv'] ?? null;

    if ($provider === 'line') {
        $state = \classes\auth\AuthLineClass::getLoginState();
        $url = \classes\auth\AuthLineClass::getLoginURL($redirect_url, $state);
    }

    if ($provider === 'google') {
        $state = \classes\auth\AuthGoogleClass::getLoginState();
        $url = \classes\auth\AuthGoogleClass::getLoginURL($redirect_url, $state);
    }


    $Smarty->location($url);

});