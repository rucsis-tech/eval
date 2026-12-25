<?php
//開催日程

//過去のレース結果
define ("ERROR_NONE", 0 );
define ("ERROR_PARAM_FORMAT", 1 );
define ("ERROR_PARAM_YEAR", 1 );
define ("ERROR_PARAM_MONTH", 2 );
define ("ERROR_NO_DATA", 3 );
define ('FIRST_YEAR', 2026);    // 遷移用年リストの最古年（上限は schedule_max_ym＝DB）
/** 月切替「‹」で遡れる下限（YYYYMM） */
define ('SCHEDULE_MIN_YM', '202612');
/** 日別リンクなしの設定日（この日付以前・同日を含む、YYYYMMDD） */
define ('SCHEDULE_TOP_LINK_CUTOFF_YMD', '20261220');
/** race_kaisai に存在する最終開催日から表示上限 YYYYMM を得る */
function schedule_load_max_ym(): string {
    $min_day = substr(SCHEDULE_MIN_YM, 0, 4) . '-' . substr(SCHEDULE_MIN_YM, 4, 2) . '-01';
    $row = Race::select(['MAX(day) AS max_day'])
        ->from('race_kaisai')
        ->where('day', '>=', $min_day)
        ->first();
    $max_day = ($row && !empty($row->max_day)) ? (string)$row->max_day : '';
    if ($max_day === '') {
        return SCHEDULE_MIN_YM;
    }
    $digits = preg_replace('/\D/', '', $max_day);
    if (strlen($digits) >= 6) {
        return substr($digits, 0, 6);
    }

    return SCHEDULE_MIN_YM;
}

//--------------------------------------------------
// 引数のチェック
//--------------------------------------------------
function validateYmCode(string $ym, string $schedule_max_ym): int
{
    if (!preg_match('/^(20\d{2})(0[1-9]|1[0-2])$/', $ym, $matches)) {
        return ERROR_PARAM_FORMAT; // 無効な書式
    }
    $y = (int)substr($ym, 0, 4);
    if ($y < (int)date('Y') - 5) {
        return ERROR_PARAM_YEAR;
    }
    $m = (int)substr($ym, 4, 2);
    if ($m < 1 || $m > 12) {
        return ERROR_PARAM_MONTH;
    }
    if ($ym < SCHEDULE_MIN_YM) {
        return ERROR_PARAM_YEAR;
    }
    if ($schedule_max_ym !== '' && $ym > $schedule_max_ym) {
        return ERROR_PARAM_YEAR;
    }

    return ERROR_NONE;
}

/** 表示中 ym を ±1 ヶ月シフト（YYYYMM） */
function schedule_shift_ym(string $ym, int $delta): string {
    $y = (int)substr($ym, 0, 4);
    $m = (int)substr($ym, 4, 2);
    $m += $delta;
    while ($m < 1) {
        $m += 12;
        $y--;
    }
    while ($m > 12) {
        $m -= 12;
        $y++;
    }

    return sprintf('%04d%02d', $y, $m);
}

/** getWeekInfo の週が表示中 YYYYMM と日付が重なるか */
function schedule_week_overlaps_ym(array $week_info, string $ym): bool {
    $y = substr($ym, 0, 4);
    $m = substr($ym, 4, 2);
    $month_start = $y . '-' . $m . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    $week_start = (string)($week_info['start_day'] ?? '');
    $week_end = (string)($week_info['end_day'] ?? '');
    if ($week_start === '' || $week_end === '') {
        return false;
    }

    return $week_start <= $month_end && $week_end >= $month_start;
}
//==================================================

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    // 開催データが入っている最終月（› の上限・?ym= のクランプ）
    $schedule_max_ym = schedule_load_max_ym();

    //引数（年月を選択された場合の再読み込み用）
    if (empty($_GET['ym'])) {
        //引数が無ければアクセス年月
        $ym = date('Ym');
        $day = date('Ymd');
    } else {
        $ym = (string)$_GET['ym'];
        $day = $ym . '01';
    }

    $error_code = validateYmCode($ym, $schedule_max_ym);
    if ($error_code != ERROR_NONE) {
        $ym = date('Ym');
        $error_code = ERROR_NONE;
    }
    // サービス開始前／未登録の未来月はクランプ（直リンク ?ym= も含む）
    if ($ym < SCHEDULE_MIN_YM) {
        $ym = SCHEDULE_MIN_YM;
    }
    if ($ym > $schedule_max_ym) {
        $ym = $schedule_max_ym;
    }

    $current_year = substr($ym, 0, 4);
    $current_month = substr($ym, 4, 2);
    $Smarty->assign('current_year', $current_year);
    $Smarty->assign('current_month', $current_month);

    $schedule_has_prev = ($ym > SCHEDULE_MIN_YM);
    $prev_ym = $schedule_has_prev ? schedule_shift_ym($ym, -1) : '';
    $next_ym = schedule_shift_ym($ym, 1);
    $schedule_has_next = ($next_ym <= $schedule_max_ym);
    $Smarty->assign('schedule_min_ym', SCHEDULE_MIN_YM);
    $Smarty->assign('schedule_top_link_cutoff_ymd', SCHEDULE_TOP_LINK_CUTOFF_YMD);
    $Smarty->assign('schedule_max_ym', $schedule_max_ym);
    $Smarty->assign('schedule_has_prev', $schedule_has_prev);
    $Smarty->assign('schedule_has_next', $schedule_has_next);
    $Smarty->assign('prev_ym', $prev_ym);
    $Smarty->assign('next_ym', $next_ym);

    //var_dump($current_year, $current_month);

    $ly = max((int)substr($schedule_max_ym, 0, 4), FIRST_YEAR);
    $y = $ly - FIRST_YEAR + 1;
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
        if (schedule_week_overlaps_ym($kaisai_week_info_tmp, $ym)) {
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



    //=========================================
    //速報リストの取得（全頁共通）
    //=========================================
    $now_date = date('Y-m-d');
    $NewsInfos_base = Info::where('type', 'news')
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($NewsInfos_base as $NewsInfo_base) {
            $NewsInfo_base->datalize();
    }

    $NewsInfos = [];
    foreach ($NewsInfos_base as $items)  {
        if (substr($items->start_at, 0, 10) == $now_date) {
            $NewsInfos[] = $items;
        }
    }
    $hit_count = count($NewsInfos);
    //最下部のassign に代入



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
        //'member_type' => 'guest',
        //'is_login' => false,
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "開催日程";
    $title_url = $home_url . "schedule/schedule";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("schedule/schedule.tpl");

})();