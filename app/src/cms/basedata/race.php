<?php

$Smarty = new SmartyCMSClass();

// 取得
$Smarty->auth('WindexList', 'windex');

$race_code = $_REQUEST['race_code'] ?? '';

// レース情報
$WindexRace = BaseData::defaultRaceQuery()->where('race_info.race_code', $race_code)->first();
BaseData::cast($WindexRace)->datalizeRace();
$place = $WindexRace->place;
$Smarty->assign('WindexRace', $WindexRace);
$Smarty->assign('PLACES', Race::PLACES);
$Smarty->assign('place', $place);

// 馬情報
$WindexUmas = BaseData::defaultUmaQuery()
    ->where('basedata_uma.race_code', $race_code)
    ->orderBy('umaban')
    ->all();
foreach ($WindexUmas as $WindexUma) {
    BaseData::cast($WindexUma)->datalize();
}
$Smarty->assign('WindexUmas', $WindexUmas);


// --------------------------------------------------
// ポイントでの購入

$CATEGORY_CONTENT_CANCEL = Point::CATEGORY_CONTENT_CANCEL;
$PointLogs = Point::from('point_origin')
    ->select(['point_origin.id AS oid', 'point_log.*', 'CANCEL.work AS reason'])
    ->where('point_origin.category', Point::CATEGORY_WINDEX_RACE)
    ->where('point_origin.identifier', $race_code)
    ->leftJoin(App::logDB('point_log'), 'point_log.origin_id=point_origin.id')
    ->leftJoin('point_origin AS CANCEL', "CANCEL.category='{$CATEGORY_CONTENT_CANCEL}' AND CANCEL.rid=point_origin.id")
    ->all();

if ($PointLogs) {
    $reason = $PointLogs[0]->json('reason', 'reason');
    $origin_id = $PointLogs[0]->oid;
}
$Smarty->assign('PointLogs', $PointLogs);
$Smarty->assign('reason', $reason ?? '');
$Smarty->assign('origin_id', $origin_id ?? 0);



$Smarty->displayCMS("basedata/race.tpl");

