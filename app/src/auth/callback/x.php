<?php

(function () {

    $Smarty = new SmartyClass();

    $redirect_url = BASE_URL;
    if (isset($_COOKIE['redirect_url'])) {
        $redirect_url = $_COOKIE['redirect_url'];
        setcookie('redirect_url', $redirect_url, time() - 86400);
    }

    $Smarty->location($redirect_url);

})();
