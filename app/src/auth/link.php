<?php

use classes\auth\AuthClass;

$Smarty = new SmartyClass();

$Smarty->actionGET(function ($Smarty) {
    $redirect_url = $_GET['redirect_url'] ?? BASE_URL ;
    $provider = $_GET['prv'] ?? '';
    $type = $_GET['type'] ?? '';

    $url = '/';
    $state = '';
    $state_type = AuthClass::STATE_LOGIN;
    if ($type == 'entry') $state_type = AuthClass::STATE_ENTRY;
    if ($type == 'link') $state_type = AuthClass::STATE_LINK;

    if ($provider === 'line') {
        $state = \classes\auth\AuthLineClass::getLoginState($state_type);
        $url = \classes\auth\AuthLineClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'google') {
        $state = \classes\auth\AuthGoogleClass::getLoginState($state_type);
        $url = \classes\auth\AuthGoogleClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'x') {
        $state = \classes\auth\AuthXClass::getLoginState($state_type);
        $url = \classes\auth\AuthXClass::getLoginURL($redirect_url, $state);

    } else if ($provider === 'mail') {
        $state = \classes\auth\AuthMailClass::getLoginState($state_type);
        $url = \classes\auth\AuthMailClass::getLoginURL($redirect_url, $state);
    }

    if ($state_type == AuthClass::STATE_LINK) {
        User::where('uid', User::logined()->uid)->update(['link_state' => $state]);
    }

    $Smarty->location($url);

});