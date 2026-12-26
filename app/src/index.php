<?php
//TOP（確率テーブル）

//--------------------------------------------------
// 引数のチェック
//--------------------------------------------------
use classes\SessionClass;

define ("ERROR_NONE", 0 );
define ("ERROR_PARAM_FORMAT", 1 );
define ("ERROR_NO_KAISAI_DATA", 10 );
define ("ERROR_NO_BACHU_DATA", 11 );

define ("TAB_MODE_AUTO", 0 );
define ("TAB_MODE_SHUTUBA", 1 );
define ("TAB_MODE_KEKKA", 2 );  // 引数としては受け付けない

function validateRaceCode( $rc )
{
    if (strlen($rc) != 16 || !ctype_digit($rc)){
        return ERROR_PARAM_FORMAT;
    }else{
        $year  = substr($rc, 0, 4);
        $month = substr($rc, 4, 2);
        $day   = substr($rc, 6, 2);
        if( !checkdate((int)$month, (int)$day, (int)$year) ){
            return ERROR_PARAM_FORMAT;   // 書式エラー
        }
        if( $year < 2026 ) return ERROR_PARAM_FORMAT;

        $jyo  = (int)substr($rc, 8, 2);
        if( $jyo < 1 || $jyo > 10 ) return ERROR_PARAM_FORMAT;

        $kai  = (int)substr($rc, 10, 2);
        if( $kai > 12 ) return ERROR_PARAM_FORMAT;

        $nichi  = (int)substr($rc, 12, 2);
        if( $kai > 13 ) return ERROR_PARAM_FORMAT;

        $r  = (int)substr($rc, 14, 2);
        if( $r < 1 || $r > 12 ) return ERROR_PARAM_FORMAT;
    }
    return ERROR_NONE;
}

/*　BaseData の好走確率系は10倍スケールで渡される → 表示・判定は % 相当（÷10） */
function top_prob_pct_from_storage($val) {
    if ($val === null || $val === '') {
        return $val;
    }
    if (!is_numeric($val)) {
        return $val;
    }
    return (float)$val / 10;
}

/** 好走確率の画面表示（小数第1位・例 7 → 7.0） */
function top_prob_pct_display($val) {
    if ($val === null || $val === '') {
        return '';
    }
    if (!is_numeric($val)) {
        return (string)$val;
    }
    return number_format((float)$val, 1, '.', '');
}

/**
 * Eval好走確率（勝利B＝tansho_b）の降順で馬番→順位（1始まり）
 *
 * @param list<array<string,mixed>> $uma_list
 * @return array<int,int> umaban => rank
 */
function top_build_prob_rank_by_umaban(array $uma_list): array {
    $sort_rows = [];
    foreach ($uma_list as $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub < 1) {
            continue;
        }
        $tansho_b = $uma_row['tansho_b'] ?? null;
        if ($tansho_b === null || $tansho_b === '' || !is_numeric($tansho_b)) {
            continue;
        }
        $sort_rows[] = [
            'ub' => $ub,
            'sort' => (float)$tansho_b,
        ];
    }
    usort($sort_rows, static function ($a, $b) {
        $cmp = $b['sort'] <=> $a['sort'];
        if ($cmp !== 0) {
            return $cmp;
        }
        return $a['ub'] <=> $b['ub'];
    });

    $rank_by_ub = [];
    $rank = 0;
    foreach ($sort_rows as $row) {
        $rank++;
        $rank_by_ub[$row['ub']] = $rank;
    }

    return $rank_by_ub;
}


(function () {

    $Smarty = new SmartyClass();

    if (SessionClass::$STATE_TYPE) $Smarty->redirectAuth();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    $error_code = 0;
    //ページへのアクセス年月日時
    $now_date_time = date("Ymd H:i:s");
    //var_dump($now_date_time);
    //ページへのアクセス年月日
    $now_date = date('Y-m-d');
    //var_dump($now_date);
    //ページへのアクセス当週の開催日リスト
    $now_week_list = Race::getKaisaiDays();
    //var_dump($now_week_list);

    //--------------------------------------------------
    // レース情報取得
    //--------------------------------------------------

    $current_date = "";
    $current_jyo = "";		    // 01:札幌 02:函館 03:福島 04:新潟 05:東京 06:中山 07:中京 08:京都 09:阪神 10:小倉
    $current_raceNo = "";           // RR：レース番号
    $raceCode = "";         // YYYYMMDDBBKKNNRR:年月日場回日レースの16文字
    $kaisai_list = [];      // 日付、場所のドロップダウンリスト用
    $race_list = [];
    $bachu_race_joho = [];  // 馬柱上段のレース情報表示用
    $bachu_uma_joho = [];   // 馬柱の馬情報
    $chakujun_list = [];    // 結果・払戻の着順リスト

    if( empty($_GET['rc']) ){
        //開催日があれば開催日の最初のレースを採用する
        if ( !empty($_GET['code'])){
            $code = $_GET['code'];
            $kaisai_list_base = Race::getKaisaiList($code);
            //デフォルト開催場所が東西裏未対応
            $raceCode = array_key_first($kaisai_list_base) . "01";
        }else{
            //レースコードが無い場合にデフォルトのレースコードを採用する
            $kaisai_days_base = Race::getKaisaiDays();
            for($i=0; $i<count($kaisai_days_base); $i++){
                if ($kaisai_days_base[$i] == $now_date) {
                    $kaisai_list_base = Race::getKaisaiList($kaisai_days_base[$i]);
                    break;
                }
            }
            if ( empty($kaisai_list_base) ) {
                $kaisai_list_base = Race::getKaisaiList($kaisai_days_base[0]);
            }
            $raceCode = array_key_first($kaisai_list_base) . "01";
        }
    }else{
        $raceCode = $_GET['rc'];
        if (strlen($raceCode) == 14){
            $raceCode = $raceCode . "01";
        }
        $error_code =  validateRaceCode( $raceCode );
    }

    // レースコードからカレントデートやその他の情報をセット
    if( $error_code != ERROR_NONE  ){
        // レースコードのフォーマットエラー
    }else{
        $current_date = substr($raceCode, 0, 8 );
        $current_jyo = substr($raceCode, 8, 2 );
        $current_raceNo = substr($raceCode, 14, 2 );
        $day = $current_date;
        $kaisai_days = Race::getKaisaiDays(strtotime($day));
    }

    $tab_mode = TAB_MODE_AUTO;      // 0:自動、1:出馬表
    if( !empty($_GET['t']) ){
        $tab_mode = $_GET['t'];
        if (strlen($tab_mode) != 1 || !ctype_digit($tab_mode)){
            $tab_mode = TAB_MODE_AUTO;
        }else{
            if( $tab_mode != TAB_MODE_AUTO && $tab_mode != TAB_MODE_SHUTUBA ){
                $tab_mode = TAB_MODE_AUTO;
            }
        }
    }

    // 開催リスト取得
    $kaisai_list = Race::getKaisaiList($day);
    $Smarty->assign('kaisai_list', $kaisai_list );
    //var_dump($kaisai_list);

    // 開催４タブリスト作成
    if ( count($kaisai_days) >= 3 ) { //3日開催か？※3日開催が2週続く場合は未対応
        $first_day = $kaisai_days[0];
        $second_day = $kaisai_days[1];
        $third_day = $kaisai_days[2];
        $fourth_day = date('Y-m-d', strtotime('+7 day', strtotime($kaisai_days[0])));
    }else{
        if ( count($kaisai_days) == 2 ) { //開催日が2日あるか？
            $first_day = $kaisai_days[0];
            $second_day = $kaisai_days[1];
            $third_day = date('Y-m-d', strtotime('+7 day', strtotime($kaisai_days[0])));
            if ( $third_day == "2027-01-02") {//年末年始だけの特別対応
                $third_day = "2027-01-04";
            }
            $fourth_day = date('Y-m-d', strtotime('+8 day', strtotime($kaisai_days[0])));
            if ( $fourth_day == "2027-01-03") {//年末年始だけの特別対応
                $fourth_day = "2027-01-05";
            }
        }else{
            if ( count($kaisai_days) == 1 ) { //開催日が1日か？年末年始などの変則の場合はそれぞれ都度対応
                $first_day = $kaisai_days[0];
                $second_day = date('Y-m-d', strtotime('+7 day', strtotime($kaisai_days[0])));
                $third_day = date('Y-m-d', strtotime('+8 day', strtotime($kaisai_days[0])));
                $fourth_day = date('Y-m-d', strtotime('+14 day', strtotime($kaisai_days[0])));
            }else{
                $first_day = "";
                $second_day = "";
                $third_day = "";
                $fourth_day = "";
            }
        }
    }
    $target_days = [$first_day, $second_day, $third_day, $fourth_day];
    //var_dump($target_days);

    $week = ['日', '月', '火', '水', '木', '金', '土'];
    $date01 = new DateTime($target_days[0]);
    $w01 = $date01->format('w');
    $display_date01 = $date01->format('n/j') . '(' . $week[$w01] . ')';
    $date_code01 = $date01->format('Ymd');
    $is_now_week01 = false;
    $is_next_week01 = false;
    $is_prev_week01 = false;
    $status_key01 = "none";
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] == $target_days[0]) {
            $is_now_week01 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] < $target_days[0] && $is_now_week01 == false) {
            $is_next_week01 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] > $target_days[0] && $is_now_week01 == false) {
            $is_prev_week01 = true;
        }
    }
    $date_tmp01 = Race::getKaisaiList($target_days[0]);
    $date_tmp01_firstkey = array_key_first($date_tmp01);
    if (!empty($date_tmp01_firstkey)){
        $date_tmp01_first_rc = $date_tmp01[$date_tmp01_firstkey]->races[0]->race_code;
        $date_tmp01_uma= Race::getUmaList($date_tmp01_first_rc);
        if (!empty($date_tmp01_uma)) {
            if ($date_tmp01_uma[0]['umaban'] == 0) {
                $status_key01 = "entry";
            }else{
                if ( strtotime('-6 hour', strtotime($date_code01)) > strtotime($now_date_time) ) {
                    $status_key01 = "card";
                }else{
                    if ( strtotime('+9 hour', strtotime($date_code01)) < strtotime($now_date_time) ) {
                        $status_key01 = "prov";
                    }else{
                        $status_key01 = "live";
                    }
                }
            }
        }
    }
    if ($is_prev_week01 == true && $target_days[0] < date('Y-m-d')) {
        $status_key01 = "done";
    }


    $date02 = new DateTime($target_days[1]);
    $w02 = $date02->format('w');
    $display_date02 = $date02->format('n/j') . '(' . $week[$w02] . ')';
    $date_code02 = $date02->format('Ymd');
    $is_now_week02 = false;
    $is_next_week02 = false;
    $is_prev_week02 = false;
    $status_key02 = "none";
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] == $target_days[1]) {
            $is_now_week02 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] < $target_days[1] && $is_now_week02 == false) {
            $is_next_week02 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] > $target_days[1] && $is_now_week02 == false) {
            $is_prev_week02 = true;
        }
    }
    $date_tmp02 = Race::getKaisaiList($target_days[1]);
    $date_tmp02_firstkey = array_key_first($date_tmp02);
    if (!empty($date_tmp02_firstkey)){
        $date_tmp02_first_rc = $date_tmp02[$date_tmp02_firstkey]->races[0]->race_code;
        $date_tmp02_uma= Race::getUmaList($date_tmp02_first_rc);
        if (!empty($date_tmp02_uma)) {
            if ($date_tmp02_uma[0]['umaban'] == 0) {
                $status_key02 = "entry";
            }else{
                if ( strtotime('-6 hour', strtotime($date_code02)) > strtotime($now_date_time) ) {
                    $status_key02 = "card";
                }else{
                    if ( strtotime('+9 hour', strtotime($date_code02)) < strtotime($now_date_time) ) {
                        $status_key02 = "prov";
                    }else{
                        $status_key02 = "live";
                    }
                }
            }
        }
    }
    if ($is_prev_week02 == true && $target_days[1] < date('Y-m-d')) {
        $status_key02 = "done";
    }

    $date03 = new DateTime($target_days[2]);
    $w03 = $date03->format('w');
    $display_date03 = $date03->format('n/j') . '(' . $week[$w03] . ')';
    $date_code03 = $date03->format('Ymd');
    $is_now_week03 = false;
    $is_next_week03 = false;
    $is_prev_week03 = false;
    $status_key03 = "none";
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] == $target_days[2]) {
            $is_now_week03 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] < $target_days[2] && $is_now_week03 == false) {
            $is_next_week03 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] > $target_days[2] && $is_now_week03 == false) {
            $is_prev_week03 = true;
        }
    }
    $date_tmp03 = Race::getKaisaiList($target_days[2]);
    $date_tmp03_firstkey = array_key_first($date_tmp03);
    if (!empty($date_tmp03_firstkey)){
        $date_tmp03_first_rc = $date_tmp03[$date_tmp03_firstkey]->races[0]->race_code;
        $date_tmp03_uma= Race::getUmaList($date_tmp03_first_rc);
        if (!empty($date_tmp03_uma)) {
            if ($date_tmp03_uma[0]['umaban'] == 0) {
                $status_key03 = "entry";
            }else{
                if ( strtotime('-6 hour', strtotime($date_code03)) > strtotime($now_date_time) ) {
                    $status_key03 = "card";
                }else{
                    if ( strtotime('+9 hour', strtotime($date_code03)) < strtotime($now_date_time) ) {
                        $status_key03 = "prov";
                    }else{
                        $status_key03 = "live";
                    }
                }
            }
        }
    }
    if ($is_prev_week03 == true && $target_days[2] < date('Y-m-d')) {
        $status_key03 = "done";
    }

    $date04 = new DateTime($target_days[3]);
    $w04 = $date04->format('w');
    $display_date04 = $date04->format('n/j') . '(' . $week[$w04] . ')';
    $date_code04 = $date04->format('Ymd');
    $is_now_week04 = false;
    $is_next_week04 = false;
    $is_prev_week04 = false;
    $status_key04 = "none";
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] == $target_days[3]) {
            $is_now_week04 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] < $target_days[3] && $is_now_week04 == false) {
            $is_next_week04 = true;
        }
    }
    for ($i=0; $i<count($now_week_list); $i++) {
        if ($now_week_list[$i] > $target_days[3] && $is_now_week04 == false) {
            $is_prev_week04 = true;
        }
    }
    $date_tmp04 = Race::getKaisaiList($target_days[3]);
    $date_tmp04_firstkey = array_key_first($date_tmp04);
    if (!empty($date_tmp04_firstkey)){
        $date_tmp04_first_rc = $date_tmp04[$date_tmp04_firstkey]->races[0]->race_code;
        $date_tmp04_uma= Race::getUmaList($date_tmp04_first_rc);
        if (!empty($date_tmp04_uma)) {
            if ($date_tmp04_uma[0]['umaban'] == 0) {
                $status_key04 = "entry";
            }else{
                if ( strtotime('-6 hour', strtotime($date_code04)) > strtotime($now_date_time) ) {
                    $status_key04 = "card";
                }else{
                    if ( strtotime('+9 hour', strtotime($date_code04)) < strtotime($now_date_time) ) {
                        $status_key04 = "prov";
                    }else{
                        $status_key04 = "live";
                    }
                }
            }
        }
    }
    if ($is_prev_week04 == true && $target_days[3] < date('Y-m-d')) {
        $status_key04 = "done";
    }

    $kaisai_date_list = array(
        array (
            "display_date" => $display_date01,
            "date_code" => $date_code01,
            "is_now_week" => $is_now_week01,
            "is_next_week" => $is_next_week01,
            "is_prev_week" => $is_prev_week01,
            "status_key" => $status_key01
        ),
        array (
            "display_date" => $display_date02,
            "date_code" => $date_code02,
            "is_now_week" => $is_now_week02,
            "is_next_week" => $is_next_week02,
            "is_prev_week" => $is_prev_week02,
            "status_key" => $status_key02
        ),
        array (
            "display_date" => $display_date03,
            "date_code" => $date_code03,
            "is_now_week" => $is_now_week03,
            "is_next_week" => $is_next_week03,
            "is_prev_week" => $is_prev_week03,
            "status_key" => $status_key03
        ),
        array (
            "display_date" => $display_date04,
            "date_code" => $date_code04,
            "is_now_week" => $is_now_week04,
            "is_next_week" => $is_next_week04,
            "is_prev_week" => $is_prev_week04,
            "status_key" => $status_key04
        )
    );
    //var_dump($kaisai_date_list);

    //$kaisai_date_list に　開催週中のtrue がひとつでもあるか？
    $is_now_week = false;
    for ($i=0; $i<count($kaisai_date_list); $i++) {
        if ($kaisai_date_list[$i]['is_now_week'] == true) {
            $is_now_week = true;
            break;
        }
    }
    $Smarty->assign('is_now_week', $is_now_week);
    //var_dump($is_now_week);

    //テスト用ベタ置き（仮）
    /*
    $kaisai_date_list = array(
        array (
            "display_date" => "11/8(日)",
            "date_code" => "20261108"
        ),
        array (
            "display_date" => "11/14(土)",
            "date_code" => "20261114"
        ),
        array (
            "display_date" => "11/15(日)",
            "date_code" => "20261115"
        )
    );
    */

    //var_dump($kaisai_date_list);


    $kaisai_code = "";
    if ( empty($raceCode) ) {
        $kaisai_code = array_key_first($kaisai_list);
        $raceCode = $kaisai_code . "01";
        $current_date = $kaisai_code;
        $current_jyo = substr($kaisai_code, 8, 2 );
        $current_raceNo = "01";
    }else{
        $kaisai_code = substr($raceCode, 0, 14 );
    }
    $Smarty->assign('current_kaisaiCode', $kaisai_code );


    $race_list = $kaisai_list[$kaisai_code]->races;
    $current_raceCode = $raceCode;

    $Smarty->assign('race_list', $race_list );          // レース番号のドロップダウンリスト用
    $Smarty->assign('current_date', $current_date );
    $Smarty->assign('current_jyo', $current_jyo );
    $Smarty->assign('current_raceNo', $current_raceNo );
    $Smarty->assign('current_raceCode', $current_raceCode );

    //var_dump($kaisai_list);
    //開催日全体の発送時刻リスト
    $hasso_all_list = [];
    foreach ($kaisai_list as $kaisai) {
            for ($i=0; $i<count($kaisai->races); $i++) {
                $hasso_all_list[] = array(
                    "day" => $kaisai->day,
                    "place_code" => $kaisai->place,
                    "race_code" => $kaisai->races[$i]->race_code,
                    "hasso_jikoku" => $kaisai->races[$i]->info['hasso_jikoku']
                );
            }
        }

    //発送時刻を並び替え
    array_multisort(array_column($hasso_all_list, 'hasso_jikoku'), SORT_ASC, $hasso_all_list);

    $Smarty->assign('hasso_all_list', $hasso_all_list);
    //var_dump($hasso_all_list);

    //直近の発送時刻間近の3レースを取得
    $now = date("Y-m-d H:i");
    $pick_array_num = 0;
    for ($i=0; $i<count($hasso_all_list); $i++) {
        $hasso_time = strtotime($hasso_all_list[$i]['day']. ' ' . $hasso_all_list[$i]['hasso_jikoku']);
        if ($hasso_time > $now) {
            $pick_array_num = $i;
            break;
        }
    }
    $hasso_near_list = [];
    if ($pick_array_num > 0) {
        $hasso_near_list = array_slice($hasso_all_list, $pick_array_num, 3);
    }
    $Smarty->assign('hasso_near_list', $hasso_near_list);
    //var_dump($hasso_near_list);



    // 日付・開催場タブ用 ?rc=（同 R を優先、無い・中止時は同日同開催の先頭有効レース）
    $resolveTabRaceRc = static function (array $races, string $kaisai_code, string $race_no_suffix): string {
        if ($kaisai_code === '' || $races === []) {
            return '';
        }
        $race_to_rc = static function ($race) use ($kaisai_code): string {
            if (!empty($race->race_code)) {
                return (string)$race->race_code;
            }
            $info = is_array($race->info ?? null) ? $race->info : [];
            $bango = (int)($info['race_bango'] ?? 0);
            if ($bango >= 1) {
                return $kaisai_code . sprintf('%02d', $bango);
            }
            return '';
        };
        $first_valid_rc = static function (array $races) use ($race_to_rc): string {
            foreach ($races as $race) {
                $info = is_array($race->info ?? null) ? $race->info : [];
                if ((int)($info['commit'] ?? 0) === 9) {
                    continue;
                }
                $rc = $race_to_rc($race);
                if ($rc !== '') {
                    return $rc;
                }
            }
            return '';
        };

        $race_bango = (int)$race_no_suffix;
        $picked_race = null;
        foreach ($races as $race) {
            $info = is_array($race->info ?? null) ? $race->info : [];
            $bango = (int)($info['race_bango'] ?? 0);
            if ($bango === $race_bango) {
                $picked_race = $race;
                break;
            }
            if ($bango === 0 && !empty($race->race_code)
                && substr((string)$race->race_code, -2) === $race_no_suffix) {
                $picked_race = $race;
                break;
            }
        }
        if ($picked_race !== null) {
            $pinfo = is_array($picked_race->info ?? null) ? $picked_race->info : [];
            if ((int)($pinfo['commit'] ?? 0) !== 9) {
                $rc = $race_to_rc($picked_race);
                if ($rc !== '') {
                    return $rc;
                }
            }
        }
        return $first_valid_rc($races);
    };

    $current_day_ymd = $current_date !== '' ? substr($current_date, 0, 8) : substr($raceCode, 0, 8);
    $race_no_suffix = sprintf('%02d', (int)($current_raceNo !== '' ? $current_raceNo : 1));
    $prefer_jyo = $current_jyo;
    $load_day_ymd = str_replace('-', '', $day);
    foreach ($kaisai_date_list as &$date_tab) {
        $ymd = $date_tab['date_code'];
        $tab_day = substr($ymd, 0, 4) . '-' . substr($ymd, 4, 2) . '-' . substr($ymd, 6, 2);
        if ($ymd === $load_day_ymd && !empty($kaisai_list)) {
            $day_list = $kaisai_list;
        } else {
            $day_list = Race::getKaisaiList($tab_day);
        }
        $rc = '';
        if (!empty($day_list)) {
            $picked_code = null;
            foreach ($day_list as $kaisai) {
                if ((string)$kaisai->place === (string)$prefer_jyo) {
                    $picked_code = $kaisai->kaisai_code;
                    break;
                }
            }
            if ($picked_code === null) {
                $first = reset($day_list);
                $picked_code = $first->kaisai_code;
            }
            $races = $day_list[$picked_code]->races ?? [];
            $rc = $resolveTabRaceRc($races, (string)$picked_code, $race_no_suffix);
        }
        $date_tab['href'] = $rc !== '' ? ('?rc=' . $rc) : '#';
        $date_tab['is_current'] = ($ymd === $current_day_ymd);
    }
    unset($date_tab);
    $Smarty->assign('kaisai_date_list', $kaisai_date_list);


    // 開催場タブ（表示中日の開催一覧・R 番号維持、不可時は先頭有効レース）
    $venue_tab_day = substr($current_day_ymd, 0, 4) . '-'
        . substr($current_day_ymd, 4, 2) . '-'
        . substr($current_day_ymd, 6, 2);
    if ($current_day_ymd === $load_day_ymd && !empty($kaisai_list)) {
        $venue_day_list = $kaisai_list;
    } else {
        $venue_day_list = Race::getKaisaiList($venue_tab_day);
    }
    $kaisai_place_list = [];
    $venue_rows = !empty($venue_day_list) ? array_values($venue_day_list) : [];
    usort($venue_rows, static function ($a, $b) {
        $pla = (int)$a->place;
        $plb = (int)$b->place;
        $la = $pla >= 30;
        $lb = $plb >= 30;
        if ($la !== $lb) {
            return $la <=> $lb;
        }
        return $pla <=> $plb;
    });
    foreach ($venue_rows as $kaisai) {
        $place = (string)$kaisai->place;
        $info = is_array($kaisai->info ?? null) ? $kaisai->info : [];
        $keibajo_category = $info['keibajo_category'] ?? '';
        $label = $info['keibajo'] ?? (Race::PLACES[$place] ?? $place);
        $is_local = ((int)$place >= 30);
        $is_current = ($place === (string)$current_jyo);
        $class = trim(($is_local ? 'local' : '') . ($is_current ? ' on' : ''));
        $venue_races = is_array($kaisai->races ?? null) ? $kaisai->races : [];
        $venue_rc = $resolveTabRaceRc($venue_races, (string)$kaisai->kaisai_code, $race_no_suffix);
        $kaisai_place_list[] = [
            'label' => trim($label),
            'href' => $venue_rc !== '' ? ('?rc=' . $venue_rc) : '#',
            'is_current' => $is_current,
            'is_local' => $is_local,
            'class' => $class,
            'keibajo_category' => $keibajo_category,
        ];
    }
    //東西裏で並び替え
    array_multisort(array_column($kaisai_place_list, 'keibajo_category'), SORT_ASC, $kaisai_place_list);

    $Smarty->assign('kaisai_place_list', $kaisai_place_list);
    //var_dump($kaisai_place_list);

    // レース番号タブ（現在の開催・?rc= で遷移）
    $current_race_bango = (int)$race_no_suffix;
    $race_tab_list = [];
    if (!empty($race_list) && is_iterable($race_list)) {
        foreach ($race_list as $race) {
            $info = is_array($race->info ?? null) ? $race->info : [];
            $bango = (int)($info['race_bango'] ?? 0);
            if ($bango < 1) {
                continue;
            }
            $commit = (int)($info['commit'] ?? 0);
            $suffix = sprintf('%02d', $bango);
            $rc = !empty($race->race_code) ? $race->race_code : ($kaisai_code . $suffix);
            $is_current = ($bango === $current_race_bango);
            // 発走済みグレーアウト: 結果確定のみ（commit 5-7）
            $is_done = ($commit >= 5 && $commit <= 7);
            $class = trim(($is_done ? 'done' : '') . ($is_current ? ' on' : ''));
            $race_tab_list[] = [
                'label' => $bango . 'R',
                'href' => '?rc=' . $rc,
                'class' => $class,
                'race_bango' => $bango,
            ];
        }
        usort($race_tab_list, static function ($a, $b) {
            return $a['race_bango'] <=> $b['race_bango'];
        });
    }
    $Smarty->assign('race_tab_list', $race_tab_list);

    //レース情報取得
    $race_joho = [];
    $current_race = null;
    $race_bango_int = (int)$current_raceNo;
    foreach ($race_list as $race) {
        $rinfo = is_array($race->info ?? null) ? $race->info : [];
        if ((int)($rinfo['race_bango'] ?? 0) === $race_bango_int) {
            $current_race = $race;
            break;
        }
    }
    if ($current_race === null || empty($current_race->info) || (int)($current_race->info['commit'] ?? 0) === 9) {
        $error_code = ERROR_NO_BACHU_DATA;
        //競争中止や該当するレース番号がなかった場合の対応
        $result_open = 0;
        $need_points = 10000;
        goto _999;
    }

    $ri = $current_race->info;
    $kaisai_info = is_array($kaisai_list[$kaisai_code]->info ?? null)
        ? $kaisai_list[$kaisai_code]->info
        : [];
    $jyo_name = trim($ri['keibajo'] ?? $kaisai_info['keibajo'] ?? (Race::PLACES[$current_jyo] ?? ''));
    $race_bango = (int)($ri['race_bango'] ?? $race_bango_int);
    $track = (string)($ri['track'] ?? '');
    $kyori = (int)($ri['kyori'] ?? 0);
    $course_label = $track . ($kyori > 0 ? $kyori . 'm' : '');
    $baba_labels = ['情報なし', '良', '稍重', '重', '不良'];
    $baba_code = (int)($ri['baba_code'] ?? 0);
    if ($baba_code === 0) {
        $baba_text = trim((string)($ri['baba'] ?? ''));
        if ($baba_text !== '') {
            $flip = array_flip($baba_labels);
            $baba_code = $flip[$baba_text] ?? 0;
        }
    }
    if ($baba_code === 0) {
        if ($track === '芝' && isset($kaisai_info['baba_shiba_code'])) {
            $baba_code = (int)$kaisai_info['baba_shiba_code'];
        } elseif (str_contains($track, 'ダ') && isset($kaisai_info['baba_dirt_code'])) {
            $baba_code = (int)$kaisai_info['baba_dirt_code'];
        } elseif ($track === '芝' && !empty($kaisai_info['baba_shiba'])) {
            $flip = array_flip($baba_labels);
            $baba_code = $flip[trim($kaisai_info['baba_shiba'])] ?? 0;
        } elseif (str_contains($track, 'ダ') && !empty($kaisai_info['baba_dirt'])) {
            $flip = array_flip($baba_labels);
            $baba_code = $flip[trim($kaisai_info['baba_dirt'])] ?? 0;
        }
    }
    $going = $baba_labels[$baba_code] ?? $baba_labels[0];
    $hasso = trim((string)($ri['hasso_jikoku'] ?? ''));
    if ($hasso !== '' && strlen($hasso) === 4 && ctype_digit($hasso)) {
        $hasso = substr($hasso, 0, 2) . ':' . substr($hasso, 2, 2);
    }
    $race_joho = [
        'jyo_name' => $jyo_name,
        'race_bango' => $race_bango,
        'kyosomei' => trim((string)($ri['kyosomei'] ?? '')),
        'course_label' => $course_label,
        'going' => $going,
        'hasso' => $hasso,
    ];


    //出走馬情報取得

    //var_dump($current_raceCode);
    $race_uma_list = Race::getUmaList($current_raceCode);
    if (!is_array($race_uma_list)) {
        $race_uma_list = [];
    }
    //var_dump($current_raceCode);

    // 結果ビュー用（中身は生の info 配列・着順で並べ替えのみ）
    $race_uma_list_by_chakujun = $race_uma_list;
    usort($race_uma_list_by_chakujun, static function ($a, $b) {
        return (int)($a['chakujun'] ?? 0) <=> (int)($b['chakujun'] ?? 0);
    });
    // $race_uma_list, $race_uma_list_by_chakujunのアサインはレース公開ブロック下に移動


    // 結果・払戻（commit 5〜7＝レース確定。haraimodoshi は race_info.result 内）
    $result_open = 0;
    $payout_rows = [];
    $race_result = [];
    if (!empty($current_race->result)) {
        if (is_string($current_race->result)) {
            $decoded = json_decode($current_race->result, true);
            $race_result = is_array($decoded) ? $decoded : [];
        } elseif (is_array($current_race->result)) {
            $race_result = $current_race->result;
        }
    }
    $commit = (int)($race_result['commit'] ?? $ri['commit'] ?? 0);
    if ($commit >= 5 && $commit <= 7) {
        $result_open = 1;
    }
    if ($result_open === 1) {
        $haraimodoshi = $race_result['haraimodoshi'] ?? [];
        if (!is_array($haraimodoshi)) {
            $haraimodoshi = [];
        }
        $payout_kind_map = [
            'tansho' => '単勝',
            'fukusho' => '複勝',
            'umaren' => '馬連',
            'wide' => 'ワイド',
            'umatan' => '馬単',
            'sanrenpuku' => '3連複',
            'sanrentan' => '3連単',
        ];
        $payout_arrow_keys = ['umatan', 'sanrentan'];
        foreach ($payout_kind_map as $pkey => $plabel) {
            $items = $haraimodoshi[$pkey] ?? [];
            if (!is_array($items) || $items === []) {
                continue;
            }
            $combo_lines = [];
            $yen_lines = [];
            foreach ($items as $pitem) {
                if (!is_array($pitem)) {
                    continue;
                }
                $umaban = trim((string)($pitem['umaban'] ?? ''));
                if ($umaban !== '' && in_array($pkey, $payout_arrow_keys, true)) {
                    $umaban = str_replace('-', '→', $umaban);
                }
                $combo_lines[] = $umaban !== '' ? $umaban : '−';
                $kingaku = trim((string)($pitem['kingaku'] ?? ''));
                $yen_lines[] = $kingaku !== '' ? $kingaku . '円' : '−';
            }
            if ($combo_lines === []) {
                continue;
            }
            $payout_rows[] = [
                'kind' => $plabel,
                'combo_lines' => $combo_lines,
                'yen_lines' => $yen_lines,
            ];
        }
    }
    if ($result_open === 0) {
        $tab_mode = TAB_MODE_SHUTUBA;
    } elseif ($tab_mode === TAB_MODE_AUTO && $result_open === 1) {
        $tab_mode = TAB_MODE_KEKKA;
    }

    //--------------------------------------------------
    // TOP レース公開（特別登録・出馬表と、確率公開出馬表との出し分け）
    // 優先: 取得データの有無（特別登録=umaban0／出走馬>0／BaseData の確率・期待値）
    //--------------------------------------------------
    // 特別登録（umaban0）と出走馬に分割。好走確率の有無は BaseData マージ後に判定する
    $race_uma_special = [];
    $race_uma_shutsuba = [];
    foreach ($race_uma_list as $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? -1);
        if ($ub === 0) {
            $race_uma_special[] = $uma_row;
            continue;
        }
        if ($ub > 0) {
            $race_uma_shutsuba[] = $uma_row;
        }
    }

    // 出馬表の確率テーブル用（特別登録馬は含めない）
    $race_uma_list_prob = $race_uma_shutsuba;
    $race_uma_list_by_chakujun = array_values(array_filter(
        $race_uma_list_by_chakujun,
        static function ($uma_row) {
            return is_array($uma_row) && (int)($uma_row['umaban'] ?? 0) > 0;
        }
    ));

    //--------------------------------------------------
    // Eval BaseData（basedata_uma）→ 出走馬行へ最小マージ
    // tpl は tansho_b / fukusho_b / tan_kitai_b / fuku_kitai_b を表示（好走確率のみ ÷10）。
    // 妙味チップ用フラグ ev_hi_win / ev_hi_fuku のみ PHP で付与（期待値が 100% を超えるとき）
    //--------------------------------------------------
    $base_rc = $current_raceCode;
    try {
        $BaseRates = BaseData::defaultUmaQuery($base_rc)->all();
        foreach ($BaseRates as $BaseRate) {
            $BaseRate->datalize();
        }
    } catch (Throwable $e) {
        $BaseRates = [];
    }

    $base_rate_by_umaban = [];
    foreach ($BaseRates as $items) {
        $ub = (int)$items->umaban;
        $base_rate_by_umaban[$ub] = [
            'tansho' => top_prob_pct_from_storage($items->tansho), // 公開時勝利確率（▲▼の基準）
            'tansho_b' => top_prob_pct_from_storage($items->tansho_b),
            'fukusho_b' => top_prob_pct_from_storage($items->fukusho_b ?? null),
            'tan_kitai_b' => $items->tan_kitai_b,
            'fuku_kitai_b' => $items->fuku_kitai_b,
            'nichaku' => top_prob_pct_from_storage($items->nichaku),
            'sanchaku' => top_prob_pct_from_storage($items->sanchaku),
        ];
    }

    $horse_count = count($race_uma_list_prob);
    foreach ($race_uma_list_prob as $i => $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub >= 1 && isset($base_rate_by_umaban[$ub])) {
            $base = $base_rate_by_umaban[$ub];
            $race_uma_list_prob[$i]['tansho'] = $base['tansho'];
            $race_uma_list_prob[$i]['nichaku'] = $base['nichaku'];
            $race_uma_list_prob[$i]['sanchaku'] = $base['sanchaku'];
            $race_uma_list_prob[$i]['tansho_b'] = $base['tansho_b'];
            $race_uma_list_prob[$i]['tan_kitai_b'] = $base['tan_kitai_b'];
            $race_uma_list_prob[$i]['fuku_kitai_b'] = $base['fuku_kitai_b'];

            // 複勝確率B: DB の fukusho_b を優先。空のときだけ2着内/3着内（暫定・頭数ベース）
            if ($base['fukusho_b'] !== null && $base['fukusho_b'] !== '') {
                $race_uma_list_prob[$i]['fukusho_b'] = $base['fukusho_b'];
            } elseif ($horse_count > 7) {
                $race_uma_list_prob[$i]['fukusho_b'] = $base['sanchaku'];
            } else {
                $race_uma_list_prob[$i]['fukusho_b'] = $base['nichaku'];
            }
        }
        if ($ub < 1) {
            continue;
        }

        // 好走確率の強調（.rate.hi）。勝利≥8%／複勝≥30%。tpl/JS は data-pw・data-pf
        $tansho_val = $race_uma_list_prob[$i]['tansho_b'] ?? null;
        $fukusho_val = $race_uma_list_prob[$i]['fukusho_b'] ?? null;
        $race_uma_list_prob[$i]['prob_hi_win'] = (
            $tansho_val !== null && $tansho_val !== '' && (float)$tansho_val >= 8
        );
        $race_uma_list_prob[$i]['prob_hi_fuku'] = (
            $fukusho_val !== null && $fukusho_val !== '' && (float)$fukusho_val >= 30
        );

        // 好走確率▲▼：公開時（tansho／2着内・3着内）と現在値（tansho_b／fukusho_b）のみ比較
        $tansho_pub = $race_uma_list_prob[$i]['tansho'] ?? null;
        $fuku_pub = $horse_count > 7
            ? ($race_uma_list_prob[$i]['sanchaku'] ?? null)
            : ($race_uma_list_prob[$i]['nichaku'] ?? null);
        $race_uma_list_prob[$i]['prob_diff_win'] = '';
        $race_uma_list_prob[$i]['prob_diff_fuku'] = '';
        // 単勝の場合
        if ($tansho_pub !== null && $tansho_pub !== ''
            && $tansho_val !== null && $tansho_val !== ''
            && is_numeric($tansho_pub) && is_numeric($tansho_val)
        ) {
            $pub_w = (float)$tansho_pub;
            $cur_w = (float)$tansho_val;
            if ($cur_w > $pub_w) {
                $race_uma_list_prob[$i]['prob_diff_win'] = 'up';
            } elseif ($cur_w < $pub_w) {
                $race_uma_list_prob[$i]['prob_diff_win'] = 'down';
            }
        }
        // 複勝の場合
        if ($fuku_pub !== null && $fuku_pub !== ''
            && $fukusho_val !== null && $fukusho_val !== ''
            && is_numeric($fuku_pub) && is_numeric($fukusho_val)
        ) {
            $pub_f = (float)$fuku_pub;
            $cur_f = (float)$fukusho_val;
            if ($cur_f > $pub_f) {
                $race_uma_list_prob[$i]['prob_diff_fuku'] = 'up';
            } elseif ($cur_f < $pub_f) {
                $race_uma_list_prob[$i]['prob_diff_fuku'] = 'down';
            }
        }

        // 妙味：期待値が100％を越える場合（#probTable td.rate.ev.hi の CSS チップ）。tpl/JS は data-hw・data-hf のみ参照
        $tan_kitai_val = $race_uma_list_prob[$i]['tan_kitai_b'] ?? null;
        $fuku_kitai_val = $race_uma_list_prob[$i]['fuku_kitai_b'] ?? null;
        $race_uma_list_prob[$i]['ev_hi_win'] = (
            $tan_kitai_val !== null && $tan_kitai_val !== '' && (float)$tan_kitai_val > 100
        );
        $race_uma_list_prob[$i]['ev_hi_fuku'] = (
            $fuku_kitai_val !== null && $fuku_kitai_val !== '' && (float)$fuku_kitai_val > 100
        );

        $race_uma_list_prob[$i]['tansho_b_disp'] = top_prob_pct_display($tansho_val);
        $race_uma_list_prob[$i]['fukusho_b_disp'] = top_prob_pct_display($fukusho_val);
    }
    // var_dump($race_uma_list_prob[0]);

    // 結果ビュー（着順）にも同じ項目を馬番でコピー（期待値4項目＋妙味フラグ）
    $base_prob_keys = [
        'tansho_b', 'fukusho_b', 'tan_kitai_b', 'fuku_kitai_b',
        'prob_hi_win', 'prob_hi_fuku', 'ev_hi_win', 'ev_hi_fuku',
    ];
    $prob_by_umaban = [];
    foreach ($race_uma_list_prob as $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub > 0) {
            $prob_by_umaban[$ub] = $uma_row;
        }
    }
    foreach ($race_uma_list_by_chakujun as $i => $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub < 1 || !isset($prob_by_umaban[$ub])) {
            continue;
        }
        foreach ($base_prob_keys as $key) {
            if (array_key_exists($key, $prob_by_umaban[$ub])) {
                $race_uma_list_by_chakujun[$i][$key] = $prob_by_umaban[$ub][$key];
            }
        }
    }

    $prob_rank_by_ub = top_build_prob_rank_by_umaban($race_uma_list_prob);
    foreach ($race_uma_list_by_chakujun as $i => $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub < 1 || !isset($prob_rank_by_ub[$ub])) {
            continue;
        }
        $race_uma_list_by_chakujun[$i]['probRank'] = $prob_rank_by_ub[$ub];
    }

    // 1頭でも tansho_b または tan_kitai_b が入っている & 開催日6時間前以降 → 好走確率公開フェーズへ（タブ status と同基準）
    $has_prob_data = false;
    $has_prob_values = false;
    foreach ($race_uma_list_prob as $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $tb = $uma_row['tansho_b'] ?? null;
        $tk = $uma_row['tan_kitai_b'] ?? null;
        if (($tb !== null && $tb !== '') || ($tk !== null && $tk !== '')) {
            $has_prob_values = true;
            break;
        }
    }
    if ($has_prob_values) {
        $kaisai_day = (strlen((string)$current_raceCode) >= 8)
            ? substr((string)$current_raceCode, 0, 8)
            : '';
        if ($kaisai_day !== ''
            && strtotime('-6 hour', strtotime($kaisai_day)) <= strtotime($now_date_time)
        ) {
            $has_prob_data = true;
        }
    }

    // レース公開段階の判定
    $top_race_phase = 'none';
    if ($result_open === 1) { // 4.結果・払戻しを公開 
        $top_race_phase = 'result';
    } elseif ($has_prob_data) { // 3.好走確率を公開
        $top_race_phase = 'prob'; 
    } elseif ($race_uma_shutsuba !== []) { // 2.出馬表を公開
        $top_race_phase = 'card';
    } elseif ($race_uma_special !== []) { // 1.特別登録を公開
        $top_race_phase = 'entry';
    } elseif ($race_uma_list === []) { // 0.データがないため未公開
        $top_race_phase = 'none';
    }

    $show_pre_view = in_array($top_race_phase, ['none', 'entry', 'card'], true);
    $show_live_prob_body = in_array($top_race_phase, ['prob', 'result'], true);

    // 公開段階ステップ（1〜4＝UIの4マスと一致。0＝未公開でどれも current にしない）
    // 1 entry（特別登録） 2 card（出馬表） 3 prob（好走確率公開） 4 result（結果・払戻し）
    $pre_view_steps_cur = 0;
    if ($top_race_phase === 'entry') {
        $pre_view_steps_cur = 1;
    } elseif ($top_race_phase === 'card') {
        $pre_view_steps_cur = 2;
    } elseif ($top_race_phase === 'prob') {
        $pre_view_steps_cur = 3;
    } elseif ($top_race_phase === 'result') {
        $pre_view_steps_cur = 4;
    }

    // 公開前の見出しと馬配列の切り替え　entry＝特別登録馬のみ / card＝出走馬のみ / none＝表なし 
    $pre_view_tag = 'none';
    $pre_view_horses = [];
    if ($top_race_phase === 'entry') {
        $pre_view_tag = 'entry';
        $pre_view_horses = $race_uma_special;
    } elseif ($top_race_phase === 'card') {
        $pre_view_tag = 'card';
        $pre_view_horses = $race_uma_shutsuba;
    }

    $pre_view_is_entry = ($top_race_phase === 'entry');
    $pre_view_count = count($pre_view_horses);

    //レース開催日をセットすると開催日のレース基本情報取得
    try {
        $BaseRace = BaseData::defaultRaceQuery(substr($base_rc, 0, 8))->all();
        foreach ($BaseRace as $BaseRaceItem) {
            $BaseRaceItem->datalizeRace();
        }
    } catch (Throwable $e) {
    }
    //var_dump($BaseRace);
    for($i=0; $i<count($BaseRace); $i++){
        if ($BaseRace[$i]->race_code == $raceCode) {
            $BaseRaceItem = $BaseRace[$i];
            break;
        }
    }
    //var_dump($BaseRaceItem);

    //レースの閲覧に必要な条件（初期はポイントのみ）
    $need_points = 10000;
    if (!empty($BaseRaceItem)) {
        $need_points = $BaseRaceItem->need_points;
    }
    $Smarty->assign('need_points', $need_points);
    //var_dump($need_points);


    $Smarty->assign('top_race_phase', $top_race_phase);
    $Smarty->assign('show_pre_view', $show_pre_view);
    $Smarty->assign('show_live_prob_body', $show_live_prob_body);
    $Smarty->assign('pre_view_tag', $pre_view_tag);
    $Smarty->assign('pre_view_steps_cur', $pre_view_steps_cur);
    $Smarty->assign('pre_view_horses', $pre_view_horses);
    $Smarty->assign('pre_view_is_entry', $pre_view_is_entry);
    $Smarty->assign('pre_view_count', $pre_view_count);
    $Smarty->assign('race_uma_special', $race_uma_special);
    $Smarty->assign('race_uma_shutsuba', $race_uma_shutsuba);

    $Smarty->assign('race_uma_list', $race_uma_list_prob);
    $Smarty->assign('race_uma_list_by_chakujun', $race_uma_list_by_chakujun);

    $Smarty->assign('result_open', $result_open);
    $Smarty->assign('payout_rows', $payout_rows);
    $Smarty->assign('tab_mode', $tab_mode);

//データない時は、nullを返します。
_999:

    if (!isset($race_joho)) {
        $race_joho = [];
    }
    $Smarty->assign('race_joho', $race_joho);

    if (!isset($race_uma_list)) {
        $Smarty->assign('race_uma_list', []);
    }
    if (!isset($race_uma_list_by_chakujun)) {
        $Smarty->assign('race_uma_list_by_chakujun', []);
    }
    if (!isset($top_race_phase)) {
        $Smarty->assign('top_race_phase', 'none');
    }
    if (!isset($show_pre_view)) {
        $Smarty->assign('show_pre_view', false);
    }
    if (!isset($show_live_prob_body)) {
        $Smarty->assign('show_live_prob_body', false);
    }
    if (!isset($pre_view_tag)) {
        $Smarty->assign('pre_view_tag', 'none');
    }
    if (!isset($pre_view_steps_cur)) {
        $Smarty->assign('pre_view_steps_cur', 0);
    }
    if (!isset($pre_view_horses)) {
        $Smarty->assign('pre_view_horses', []);
    }
    if (!isset($pre_view_is_entry)) {
        $Smarty->assign('pre_view_is_entry', false);
    }
    if (!isset($pre_view_count)) {
        $Smarty->assign('pre_view_count', 0);
    }
    if (!isset($race_uma_special)) {
        $Smarty->assign('race_uma_special', []);
    }
    if (!isset($race_uma_shutsuba)) {
        $Smarty->assign('race_uma_shutsuba', []);
    }
    if (!isset($result_open)) {
        $Smarty->assign('result_open', 0);
    }
    if (!isset($payout_rows)) {
        $Smarty->assign('payout_rows', []);
    }
    if (!isset($tab_mode)) {
        $Smarty->assign('tab_mode', TAB_MODE_SHUTUBA);
    }


    //速報リストの取得
    //速報マーキー用    
    $now_date = date('Y-m-d');
    $NewsInfos_base = Info::where('type', 'news')
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($NewsInfos_base as $NewsInfo_base) {
            $NewsInfo_base->datalize();
    }
    //var_dump($NewsInfos_base);

    $NewsInfos = [];
    foreach ($NewsInfos_base as $items)  {
        if (substr($items->start_at, 0, 10) == $now_date) {
            $NewsInfos[] = $items;
        }
    }

    $hit_count = count($NewsInfos);
    $Smarty->assign('NewsInfos', $NewsInfos);
    //var_dump($NewsInfos);

    
    //トピックスリストの取得
    $TopicsInfos_base = Info::where('type', 'topic')
        ->where('publish', 1)
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($TopicsInfos_base as $TopicsInfo_base) {
        $TopicsInfo_base->datalize();
    }

    //初期リリース用コンテンツ
    //$TopicsInfos_base = [];
    $TopicsInfos_base = array(
        array(
            'id' => 2,
            'category' => 'ニュース',
            'title' => '✨｜プレ体験会｜Evalサブスク会員限定｜新サービス『Eval Mode』プレ体験会を実施中',
            'start_at' => '2026-12-25 18:00',
            'end_at' => '2027-01-01',
            'hero_image' => '/images/topics/id2_header.png',
            'hero_image_alt' => 'Eval Mode プレ体験会',
        ),    
    );
    $Smarty->assign('TopicsInfos', $TopicsInfos_base);
    //var_dump($TopicsInfos_base);


    //お知らせの取得
    $Infos_base = Info::where('type', 'info')
        ->where('publish', 1)
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($Infos_base as $InfosInfo_base) {
        $InfosInfo_base->datalize();
    }
    $Smarty->assign('Infos', $Infos_base);
    //var_dump($Infos_base);

   //$Smarty->Member->gift_point = 1000;
   $has_license = false; //デフォルトはfalse
   $uid = $Smarty->Member->uid;
   if (!empty($uid)) {
       //サブスクユーザーなら"　解放だが、現時点ではpoint_onlyの判別無し
       if ($Smarty->Member->member_type == "subsc") {
          $has_license = true;
       }
       //必要ポイントが0なら解放
       if ($need_points == 0) {
            $has_license = true;
       }
       //レース閲覧ライセンス確認
       $license = BaseData::defaultRaceQuery(substr($raceCode,0,8),substr($raceCode,8,2),$uid) ->all();
       $race_num = intval(substr($raceCode,14,2));
       if (!empty($license[$race_num-1]->licensed_at)) {
          $has_license = true;
       }
   }
   if ($result_open == 1) {
       $has_license = true;
   }
    $Smarty->assign('has_license', $has_license);
    //var_dump($has_license);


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

    // TOPのみのタイトル出し分け用フラグ
    $Smarty->assign('is_top', true);

    $Smarty->assign([
        'show_pc_top' => true,          // true: nav_pc.tpl（ホーム追加バナー・速報ティッカー・アンケート帯）
        'show_campaign_modal' => false,  // true: partials/modal.tpl（キャンペーン告知モーダル）
        'show_reg_banner' => true,      // true: 下部ナビ上の無料登録追従バナー（非ログイン向け）
        'show_footer' => true,          // layout/footer.tpl（非表示時はキーごと省略）
        //'member_type' => 'free',       // テスト用に勝利確率・単勝期待値の表示制限で使用。ドロワー内アカウント欄: guest | free | subsc
        //'is_login' => false,            // false: ヘッダー右「ログイン」／true: 「マイページ」＋/mypage へ
        'user_point' => 7777,           // ヘッダーの保有ポイント表示（未ログイン時は 0 想定）
        'today_hit_count' => $hit_count,        // 下部ナビ「的中実績」の .hit-badge 件数
        'mypage_active' => false,       // true: ヘッダー .icon-mypage に is-active（マイページ画面など）
    ]);

    $title = "TOP（確率テーブル）";
    $title_url = $home_url;
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("index.tpl");

})();