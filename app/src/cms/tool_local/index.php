<?php

$Smarty = new SmartyCMSClass();

// 取得
$Smarty->auth('WindexList', 'windex');

$WindexDay = null;
$WindexRaces = [];


$target_day = $_GET['target_day'] ?? ToolLocal::day(time());
$time = strtotime($target_day);
$Target = null;
$days = [];
for ($i = -4; $i <= 2; $i++) {
    $day = date('Y-m-d', $time + $i * 86400);
    $days[$day] = ['day' => App::date("m月d日(ww)", strtotime($day))];
    $days[$day]['Kaisai'] = [];
    if (empty($target_day)) $target_day = $day;
    // windex_day 確認
    $Day = Race::getKaisaiDay($day);
    $days[$day]['Windex'] = $Day;

}

$Smarty->assign('days', json_decode(json_encode($days), true));
$Smarty->assign('target_day', $target_day);
$Smarty->assign('day', App::date("m月d日(ww)", strtotime($target_day)));
$Smarty->assign('Target', $Target);


// 対象日の情報取得
$YYYYMMDD = Race::toYYYYMMDD($target_day);
$WindexDay = Race::getKaisaiDay($target_day);


// レース一覧
$need_list = $WindexDay->work('local_list', ['ALL' => ToolLocal::$DEFAULT_ALL_POINT]);
$WindexRaces = ToolLocal::defaultRaceQuery($target_day)->all();
foreach ($WindexRaces as $WindexRace) {
    ToolLocal::cast($WindexRace)->datalizeRace();
    // 開催ポイント
    if (!isset($need_list[$WindexRace->place])) $need_list[$WindexRace->place] =  ToolLocal::$DEFAULT_POINT;

    // ポイント消費
    $WindexRace->point_count = Point::table('point_origin')
        ->where('category', 'IN', [Point::CATEGORY_BASEDATA_RACE, Point::CATEGORY_CONTENT_CANCEL])
        ->where('identifier', $WindexRace->race_code)
        ->count();
}
if (isset($_REQUEST['start_at'])) {
    $WindexDay->save(['start_at' => $_REQUEST['start_at']], 'race_day');
    foreach ($need_list as $key => $points) $need_list[$key] = $_REQUEST[$key];
    $WindexDay->work(['local_list' => $need_list]);
    $WindexDay->saveWork('race_day');
}

$Smarty->assign('WindexDay', $WindexDay);
$Smarty->assign('WindexRaces', $WindexRaces);
$Smarty->assign('PLACES', Race::PLACES);
$Smarty->assign('need_list', $need_list);


$Smarty->displayCMS("tool_local/index.tpl");

pre($WindexRaces, '$WindexRaces');
pre($need_list);
