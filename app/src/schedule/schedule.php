<?php
//開催日程

//過去のレース結果
define ("ERROR_NONE", 0 );
define ("ERROR_PARAM_FORMAT", 1 );
define ("ERROR_PARAM_YEAR", 1 );
define ("ERROR_PARAM_MONTH", 2 );
define ("ERROR_NO_DATA", 3 );
define ("FIRST_YEAR", 2026 );    // 選択可能な最終年
define ("LAST_YEAR", 2026 );    // 選択可能な最終年
//--------------------------------------------------
// 引数のチェック
//--------------------------------------------------
function validateYmCode( $ym )
{
    if( !preg_match('/^(20\d{2})(0[1-9]|1[0-2])$/', $ym, $matches) ) {
        return ERROR_PARAM_FORMAT; // 無効な書式
    }
    $y = substr( $ym, 0, 4 );
    if( $y < date("Y")-5 || $y > LAST_YEAR ){
        return ERROR_PARAM_YEAR;
    }
    $m = substr( $ym, 4, 2 );
    if( $m < 1 || $m > 12 ){
        return ERROR_PARAM_MONTH;
    }
    return ERROR_NONE;
}
//==================================================

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //引数（年月を選択された場合の再読み込み用）
    if( empty($_GET['ym']) ){
        //引数が無ければアクセス年月
        $ym = date('Ym');
        $day = date('Ymd');
    }else{
        $ym = $_GET['ym'];
        $day = $ym."01";
    }



    $error_code =validateYmCode( $ym );
    if( $error_code != ERROR_NONE ){
        $ym = date('Ym');
        $error_code = ERROR_NONE;
    }

    $current_year = substr( $ym, 0, 4);
    $current_month = substr( $ym, 4, 2);
    $Smarty->assign('current_year', $current_year);
    $Smarty->assign('current_month', $current_month);

    //var_dump($current_year, $current_month);


    $ly = LAST_YEAR;
    $y = LAST_YEAR - FIRST_YEAR + 1;
    $years = [];
    for ($i = 0; $i < $y; $i++) $years[] = $ly - $i;

    $months = [];
    for ($i = 1; $i <= 12; $i++) $months[] = $i;

    $Smarty->assign('years', $years);           // 遷移用の年リスト
    $Smarty->assign('months', $months);         // 遷移用の月リスト

    //var_dump($years, $months);


    //開催情報取得
    //該当する月の1日から始めて、その月の開催日をリスト化
    $ym_first_day = $ym."01";
    $kaisai_week_info = [];

    $tmp_day = strtotime($ym_first_day);

    for($i=0; $i<6; $i++) {
        $kaisai_week_info_tmp = Race::getWeekInfo($tmp_day);
        if ( substr($kaisai_week_info_tmp["next_day"], 5, 2) == $current_month ) {
            $kaisai_week_info[] = Race::getKaisaiDays(strtotime($kaisai_week_info_tmp["start_day"]));
        }
        $tmp_day = strtotime( $kaisai_week_info_tmp["next_day"] );
    }
    //var_dump($kaisai_week_info);
    $Smarty->assign('kaisai_week_info', $kaisai_week_info );

    //該当月の全ての開催週ごとに情報をセット
    $schedule_list = [];
    for ($i=0; $i<count($kaisai_week_info); $i++) {
        foreach($kaisai_week_info[$i] as $day) {
            //var_dump($day);
            //開催日ごとにレース情報を取得
            $kaisai_list_tmp = Race::getKaisaiList($day);
            //var_dump($kaisai_list_tmp);
            //そのレース情報から存在する開催コードを取得（配列のキーがコードになっている）
            $keys_tmp = array_keys($kaisai_list_tmp);
            //var_dump($keys_tmp);

                //その開催コードごとに「開催場所」「重賞レース名」をセット
                $kaisai_place_tmp = [];
                $kaisaiday_tmp = "";
                $win5_on = 0;
                for ($j=0; $j<count($keys_tmp); $j++) {
                    $kaisai_place_tmp["race_code"] = $keys_tmp[$j];
                    $kaisai_place_tmp["place"] = substr($keys_tmp[$j], 8, 2);
                    $kaisai_place_tmp["place_category"] = $kaisai_list_tmp[$keys_tmp[$j]]->info["keibajo_category"];

                        //重賞があればセット
                        $kaisai_place_tmp["grade_race_name"] = "";
                        for ($k=0; $k<count($kaisai_list_tmp[$keys_tmp[$j]]->races); $k++) {
                            if ( $kaisai_list_tmp[$keys_tmp[$j]]->races[$k]->info["grade"] > 0 ) {
                                $kaisai_place_tmp["grade_race_name"] = $kaisai_list_tmp[$keys_tmp[$j]]->races[$k]->info["kyosomei"];
                            }
                            //var_dump($kaisai_list_tmp[$keys_tmp[$j]]->races[$k]->info["win5"]);
                            if ( $kaisai_list_tmp[$keys_tmp[$j]]->races[$k]->info["win5"] > 0 ) {
                                $win5_on = 1;
                            }
                        }

                    $schedule_list_tmp[ substr($keys_tmp[$j], 0, 8) ][] = $kaisai_place_tmp;
                    $kaisaiday_tmp = substr($keys_tmp[$j], 0, 8);
                }
                array_multisort(array_column($schedule_list_tmp[$kaisaiday_tmp], 'place_category'), SORT_ASC, $schedule_list_tmp[$kaisaiday_tmp]);
                $schedule_list_tmp[$kaisaiday_tmp]["win5_on"] = $win5_on;


        }
    }
    $schedule_list = $schedule_list_tmp;

    $Smarty->assign('schedule_list', $schedule_list );
    //var_dump($schedule_list);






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
        'member_type' => 'guest',
        'is_login' => false,
        'user_point' => 7777,
        'today_hit_count' => 14,
        'mypage_active' => false,
    ]);

    $title = "開催日程";
    $title_url = $home_url . "schedule/schedule";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("schedule/schedule.tpl");

})();