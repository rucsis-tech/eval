<?php

(function(){

    $Smarty = new SmartyCMSClass();

    $Errors = [];
    if ($Smarty->Admin->developer === User::DEVELOPER_ADMIN) {
        $Errors = ModelLog::from(App::logDB('error_log'))->orderBy('id', 'DESC')->limit(10)->all();
    }
    if (isset($_COOKIE['app_message'])) {
        $Smarty->assign('app_message', $_COOKIE['app_message']);
        setcookie('app_message', '', time() - 86400, '/');
    }

    $Smarty->assign('Errors', $Errors);
    $Smarty->displayCMS('common/top.tpl');



})();

