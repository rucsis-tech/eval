<?php

use classes\auth\AuthClass;
use classes\SessionClass;

(function () {

    $Smarty = new SmartyClass();

    if (empty($Smarty->Member->uid)) {
        SessionClass::destroy();
        $this->location('/error', '会員情報が取得できません');
    }
    if (empty(SessionClass::$STATE_TYPE)) {
        SessionClass::destroy();
        $this->location('/error', '不正なアクセスです(state)');
    }

    $Smarty->redirectAuth();



})();
