<?php

$Smarty = new SmartyClass();

$Smarty->actionGET(function ($Smarty) {
    $redirect_url = $_GET['redirect_url'] ?? BASE_URL . '/';
    $provider = $_GET['prv'] ?? null;

    $url = '/';
    $state = '';



    if ($provider === 'line') {
        $state = \classes\auth\AuthLineClass::getLoginState();
        $url = \classes\auth\AuthLineClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'google') {
        $state = \classes\auth\AuthGoogleClass::getLoginState();
        $url = \classes\auth\AuthGoogleClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'x') {
        $state = \classes\auth\AuthXClass::getLoginState();
        $url = \classes\auth\AuthXClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'mail') {
        $state = \classes\auth\AuthMailClass::getLoginState();
        $url = \classes\auth\AuthMailClass::getLoginURL($redirect_url, $state);
    }

    if (!empty($_GET['lk'])) {
        User::where('uid', User::logined()->uid)->update(['link_state' => $state]);
    }

    $Smarty->location($url);

});