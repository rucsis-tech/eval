<?php

(function () {

    $Smarty = new SmartyClass();

    $message = $_COOKIE["app_message"] ?? 'エラーが発生しました';
    setcookie("app_message", "", time() - 3600, '/');

    $Smarty->assign('title', 'エラー');
    $Smarty->assign('message', $message);
    $Smarty->assign('btn_link', '/');
    $Smarty->assign('btn_text', 'TOPへ戻る');
    $Smarty->display('message.tpl');


})();