<?php

use classes\SessionClass;

(function () {

    $token = SessionClass::checkWebSession();
    SessionClass::destroy($token);
    setcookie('uid', '', time() - 86400, '/');

    $redirect_url = $_REQUEST['redirect_url'] ?? '/';
    if (!str_contains($redirect_url, BASE_URL)) $redirect_url = BASE_URL;

    header("Location: {$redirect_url}");

})();