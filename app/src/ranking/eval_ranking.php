<?php
//本日の好走確率ランキング

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);


    //-------------------------------------
    //Evalベースデータ勝利確率取得（レース別）
    //-------------------------------------
    $base_rc = "2026120506050101"; //実際には該当するレースコードを充てる
    //$base_rc = $raceCode;
    //レースコードをセットすると該当レースのみ、全体を取得したい場合は開催日を用いて別の呼び出し方法
    $BaseRates = BaseData::defaultUmaQuery($base_rc)
        ->all();
    foreach ($BaseRates as $BaseRate) {
        $BaseRate->datalize();
    }
    //var_dump($BaseRates);

    $base_rate_list = [];
    foreach ($BaseRates as $items) {
        $base_rate_list[] = array (
            "race_code" => $items -> race_code,
            "umaban"  => $items -> umaban,
            "bamei"  => $items -> name,
            "tansho" => $items -> tansho,
            "nichaku" => $items -> nichaku,
            "sanchaku" => $items -> sanchaku,
            "tansho_b" => $items -> tansho_b,
            "tan_kitai_b" => $items -> tan_kitai_b,
            "fuku_kitai_b" => $items -> fuku_kitai_b,
            "win_rate" => $items -> win_rate,
        );
    }
    //var_dump($base_rate_list);


    //Evalベースデータ勝利確率取得（開催日別）
    $base_day = "20261205"; //実際には該当する開催日を充てる
    $BaseDayRates = BaseData::defaultUmaQuery()
        ->all();
    foreach ($BaseDayRates as $BaseDayRate) {
        $BaseDayRate->datalize();
    }
    //var_dump($BaseDayRates);

    $base_day_rate_list = [];
    foreach ($BaseDayRates as $items) {
        if ( substr($items -> race_code, 0, 8) == $base_day) { 
            $base_day_rate_list[] = array (
                "race_code" => $items -> race_code,
                "umaban"  => $items -> umaban,
                "bamei"  => $items -> name,
                "tansho" => $items -> tansho,
                "nichaku" => $items -> nichaku,
                "sanchaku" => $items -> sanchaku,
                "tansho_b" => $items -> tansho_b,
                "tan_kitai_b" => $items -> tan_kitai_b,
                "fuku_kitai_b" => $items -> fuku_kitai_b,
            );
        }
    }
    //勝利確率で高いもの順
    array_multisort(array_column($base_day_rate_list, 'tansho_b'), SORT_DESC, $base_day_rate_list);
    //var_dump($base_day_rate_list);




    // フルパス記述用トップURL取得
    $protocol = (empty($_SERVER['HTTPS']) ? 'https://' : 'https://'); //取得できていないので必ずhttpsにする
    $host = $_SERVER['HTTP_HOST'];
    $home_url = $protocol . $host . "/";
    $Smarty->assign('home_url', $home_url);

	//パンくず情報
	$first_name = "";
	$first_url = "";
	$second_name = "";
	$second_url = "";
	$third_name = "";
	$third_url = "";
	$fourth_name = "";
	$fourth_url = "";

    $Smarty->assign('first_name', $first_name);
    $Smarty->assign('second_name', $second_name);
    $Smarty->assign('third_name', $third_name);
    $Smarty->assign('fourth_name', $fourth_name);
    $Smarty->assign('first_url', $first_url);
    $Smarty->assign('second_url', $second_url);
    $Smarty->assign('third_url', $third_url);
    $Smarty->assign('fourth_url', $fourth_url);

    $Smarty->assign([
        'gnav_active' => 'ranking',
        'member_type' => 'guest',
        'is_login' => false,
        'user_point' => 7777,
        'today_hit_count' => 14,
        'mypage_active' => false,
    ]);

    $title = "本日の好走確率ランキング";
    $title_url = $home_url . "ranking/eval_ranking";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("ranking/eval_ranking.tpl");

})();