<?php

$Smarty = new SmartyClass();

$Smarty->actionGET(function ($Smarty) {
    $redirect_url = $_GET['redirect_url'];
    $provider = $_GET['prv'] ?? null;

    if ($provider === 'line') {
        $state = \classes\auth\AuthLineClass::getLoginState();
        $url = \classes\auth\AuthLineClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'google') {
        $state = \classes\auth\AuthGoogleClass::getLoginState();
        $url = \classes\auth\AuthGoogleClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'x') {
        $state = \classes\auth\AuthXClass::getLoginState();
        $url = \classes\auth\AuthXClass::getLoginURL($redirect_url, $state);

    } else {

        $url = '/';

    }

    $Smarty->location($url);

});