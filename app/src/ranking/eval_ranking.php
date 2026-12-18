<?php
//本日の好走確率ランキング

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //ページへのアクセス年月日時
    $now_date_time = date("Ymd H:i:s");
    //var_dump($now_date_time);

    //ページへのアクセス年月日
    $now_date = date("Ymd");
    //var_dump($now_date);

    //ページへのアクセス当週の開催日リスト
    $now_week_list = Race::getKaisaiDays();
    //var_dump($now_week_list);

    //ページへのアクセス前週の開催日リスト
    $last_week_list = Race::getKaisaiDays( strtotime( '-7 day', strtotime($now_date_time)) );
    //var_dump($last_week_list);

    //引数の有無と$base_dayの設定
    if( empty($_GET['code']) ){
        $base_day = str_replace("-", "", $now_week_list[0]);
    }else{
        $base_day = $_GET['code'];
    }
    //$base_day = "20261205"; //デバックダミー／実際には該当する開催日を充てる
    //var_dump($base_day);


    $target_days = [];
    foreach ($last_week_list as $item) {
        $target_days[] = $item;
    }
    foreach ($now_week_list as $item) {
        $target_days[] = $item;
    }

    //$target_daysが3つ以上になるので当週を優先した数の調整
    if (count($now_week_list)>=3) {
        $target_days = [];
        foreach ($now_week_list as $item) {
            $target_days[] = $item;
        }
    }else{
        array_splice($target_days, 0, 1);
    }
    //var_dump($target_days);


    //該当する日付タブのリスト
    $true_count = 0;
    $week = ['日', '月', '火', '水', '木', '金', '土'];
    $date01 = new DateTime($target_days[0]);
    $w01 = $date01->format('w');
    $display_date01 = $date01->format('n/j') . '(' . $week[$w01] . ')';
    $date_code01 = $date01->format('Ymd');
    if ($date_code01 == $base_day) {
        $is_active01 = true;
        $true_count = 1;
    }else{
        $is_active01 = false;
    }

    $date02 = new DateTime($target_days[1]);
    $w02 = $date02->format('w');
    $display_date02 = $date02->format('n/j') . '(' . $week[$w02] . ')';
    $date_code02 = $date02->format('Ymd');
    if ($date_code02 == $base_day) {
        $is_active02 = true;
        $true_count = 1;
    }else{
        $is_active02 = false;
    }

    $date03 = new DateTime($target_days[2]);
    $w03 = $date03->format('w');
    $display_date03 = $date03->format('n/j') . '(' . $week[$w03] . ')';
    $date_code03 = $date03->format('Ymd');
    if ($date_code03 == $base_day) {
        $is_active03 = true;
        $true_count = 1;
    }else{
        $is_active03 = false;
    }

    $kaisai_date_list = array(
        array (
            "display_date" => $display_date01,
            "date_code" => $date_code01,
            "is_active" => $is_active01,
        ),
        array (
            "display_date" => $display_date02,
            "date_code" => $date_code02,
            "is_active" => $is_active02,
        ),
        array (
            "display_date" => $display_date03,
            "date_code" => $date_code03,
            "is_active" => $is_active03,
        ),
    );

    if ($true_count == 0) {
        for ($i=0; $i<count($kaisai_date_list); $i++){
            if ( $kaisai_date_list[$i]["date_code"] == str_replace("-", "", $now_week_list[0]) ) {
                $kaisai_date_list[$i]["is_active"] = true;
            }
        }
    }


    $Smarty->assign('kaisai_date_list', $kaisai_date_list);
    //var_dump($kaisai_date_list);


    //-------------------------------------
    //Evalベースデータ勝利確率取得（開催日別）
    //-------------------------------------
    $BaseDayRates = BaseData::defaultUmaQuery()
        ->all();
    //var_dump($BaseDayRates);
    foreach ($BaseDayRates as $BaseDayRate) {
        $BaseDayRate->datalize();
    }

    $base_day_rate_list = [];
    foreach ($BaseDayRates as $items) {
        if ( substr($items -> race_code, 0, 8) == $base_day) {
            
            if (!empty($items->info)) {
                $data = json_decode($items->info ?? '', true);
                //var_dump($data["kishumei_ryakusho"]);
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
                    "chakujun" => $items -> chakujun,
                    "kishumei" => $data["kishumei_ryakusho"],
                );
            }
        }
    }
    //単勝確率が既定の数値（本来はCMSから取得）より低いものを削除
    $display_rate = 150;
    for($i=0; $i<count($base_day_rate_list); $i++) {
        if ($base_day_rate_list[$i]["tansho_b"] < $display_rate ) {
            unset($base_day_rate_list[$i]);
        }
    }
    //勝利確率で高いもの順
    array_multisort(array_column($base_day_rate_list, 'tansho_b'), SORT_DESC, $base_day_rate_list);
    //var_dump($base_day_rate_list);

    if (!empty($base_day_rate_list)) {
        $day = $base_day;
        $kaisai_list = Race::getKaisaiList($day);
        $kaisai_code_list = array_keys($kaisai_list);
        $race_info_tmp = [];
        for($i=0; $i<count($kaisai_code_list); $i++) {
            $race_info_tmp[] = $kaisai_list[$kaisai_code_list[$i]]->races;
        }

        //var_dump($race_info_tmp[0][0]->info);

        for($i=0; $i<count($race_info_tmp); $i++) {
            for($j=0; $j<count($race_info_tmp[$i]); $j++) {

                for($k=0; $k<count($base_day_rate_list[$k]); $k++) {
                    if ( $race_info_tmp[$i][$j]->info["race_code"] == $base_day_rate_list[$k]["race_code"] ) {
                        $base_day_rate_list[$k]["race_name"] = $race_info_tmp[$i][$j]->info["kyosomei"];
                        $base_day_rate_list[$k]["race_no"] = intval($race_info_tmp[$i][$j]->info["race_bango"]);
                        $base_day_rate_list[$k]["hasso_jikoku"] = $race_info_tmp[$i][$j]->info["hasso_jikoku"];
                        $base_day_rate_list[$k]["place_code"] = substr($race_info_tmp[$i][$j]->info["race_code"], 8, 2);
                        $base_day_rate_list[$k]["commit"] = $race_info_tmp[$i][$j]->info["commit"];
                    }
                }

            }
        }
    }

    $Smarty->assign('base_day_rate_list', $base_day_rate_list);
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