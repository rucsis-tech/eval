<?php
$Smarty = new SmartyClass();
$Smarty->actionPost(function ($Smarty) {

    $uid = $Smarty->Member->uid;
    // 受信パラメータ -------------------------------
    $rc = $_POST['rc'] ?? 0;
    $return_url = "/?rc={$rc}";

    //rc実在判定の部分を追加
    $BaseDataRc = Race::table('race_info')->where('race_code', $rc)->first();

    if (empty($uid)) $Smarty->location("/auth/login?redirect_url={$return_url}");
    if (empty($BaseDataRc)) $Smarty->location($return_url);

    $resut = BaseData::buy($uid,$rc);
    //var_dump($resut);
    //exit();

    $Smarty->location($return_url);

});