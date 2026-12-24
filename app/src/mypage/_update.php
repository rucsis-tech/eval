<?php

$ApiApp = new ApiApp();
$ApiApp->action(function (ApiApp $API, $request) {
    $result = [];

    $User = User::logined();
    if (empty($User->uid)) throw new Exception('ログインしていません');


    $Member = Member::getMember($User->uid);

    $old = $Member->distribute_work;
    if (isset($request['nCampaign'])) $Member->json('distribute_work', ['nCampaign' => $request['nCampaign'] ? 1 : 0]);
    if (isset($request['nRace'])) $Member->json('distribute_work', ['nRace' => $request['nRace'] ? 1 : 0]);
    if (isset($request['nPoint'])) $Member->json('distribute_work', ['nPoint' => $request['nPoint'] ? 1 : 0]);
    if ($old != $Member->distribute_work) {
        Member::table('member_distribute')->where("uid", $Member->uid)->update(['work' => $Member->distribute_work]);
    }

    return $result;

});