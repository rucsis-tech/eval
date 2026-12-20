<?php
$Smarty = new SmartyClass();
$Smarty->actionPost(function ($Smarty) {

    $uid = $Smarty->Member->uid;
    // 受信パラメータ -------------------------------
    $rc = $_POST['rc'] ?? 0;
    $return_url = "/?rc={$rc}";

    //rc実在判定の部分を追加
    $BaseDataRc = true;

    if (empty($uid)) $Smarty->location("/auth/login?redirect_url={$return_url}");
    if ($BaseDataRc) $Smarty->location($return_url);

    $resut = BaseData::buy($uid,$rc);

    $Smarty->location($return_url);

});