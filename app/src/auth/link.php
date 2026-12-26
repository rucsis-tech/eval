<?php

use classes\auth\AuthClass;

$Smarty = new SmartyClass();

$Smarty->actionGET(function ($Smarty) {
    $auth_redirect = $_GET['redirect_url'] ?? BASE_URL;

    $provider = $_GET['prv'] ?? '';
    $type = $_GET['type'] ?? '';

    $url = '/';
    $state = '';
    $state_type = AuthClass::STATE_LOGIN;
    if ($type == 'entry') $state_type = AuthClass::STATE_ENTRY;
    if ($type == 'link') $state_type = AuthClass::STATE_LINK;

    if ($provider === 'line') {
        $state = \classes\auth\AuthLineClass::getLoginState($state_type);
        $url = \classes\auth\AuthLineClass::getLoginURL(BASE_URL, $state);

    } else if ($provider === 'google') {
        $state = \classes\auth\AuthGoogleClass::getLoginState($state_type);
        $url = \classes\auth\AuthGoogleClass::getLoginURL(BASE_URL, $state);

    } else if ($provider === 'x') {
        $state = \classes\auth\AuthXClass::getLoginState($state_type);
        $url = \classes\auth\AuthXClass::getLoginURL(BASE_URL . config('X_CALLBACK_REDIRECT'), $state);

    } else if ($provider === 'mail') {
        $state = \classes\auth\AuthMailClass::getLoginState($state_type);
        $url = \classes\auth\AuthMailClass::getLoginURL(BASE_URL, $state);
    }

    if ($state_type == AuthClass::STATE_LINK) {
        $User = User::where('uid', User::logined()->uid)->first();
        if (empty($User)) $Smarty->location('/error', 'ログインしていません');
        $User->save(['link_state' => $state]);
        $auth_redirect = '/mypage/mypage';
    }

    setcookie('auth_redirect', $auth_redirect, time() + 86400, '/');
    $Smarty->location($url);

});