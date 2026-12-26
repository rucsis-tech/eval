<?php
//的中確率シミュレーション

// TOPと同じものを配置
//--------------------------------------------------
// 引数のチェック
//--------------------------------------------------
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

/* BaseData の好走確率系は10倍スケール → 表示・判定は % 相当（÷10）／TOP と同じ */
function sim_top_prob_pct_from_storage($val) {
    if ($val === null || $val === '') {
        return $val;
    }
    if (!is_numeric($val)) {
        return $val;
    }
    return (float)$val / 10;
}

function sim_top_prob_pct_display($val) {
    if ($val === null || $val === '') {
        return '';
    }
    if (!is_numeric($val)) {
        return (string)$val;
    }
    return number_format((float)$val, 1, '.', '');
}

/** @param array<int, array<string, mixed>> $race_uma_list */
function sim_top_resolve_has_license($Smarty, string $race_code, $need_points, int $result_open): bool {
    if ($result_open === 1) {
        return true;
    }
    if ($race_code === '' || strlen($race_code) !== 16) {
        return false;
    }
    $uid = $Smarty->Member->uid ?? '';
    if (empty($uid)) {
        return false;
    }
    if (($Smarty->Member->member_type ?? '') === 'subsc') {
        return true;
    }
    if ($need_points == 0) {
        return true;
    }
    try {
        $license_rows = BaseData::defaultRaceQuery(
            substr($race_code, 0, 8),
            substr($race_code, 8, 2),
            $uid
        )->all();
        $race_num = (int)substr($race_code, 14, 2);
        if (!empty($license_rows[$race_num - 1]->licensed_at)) {
            return true;
        }
    } catch (Throwable $e) {
        return false;
    }
    return false;
}

/** index.php と同じ：開催日の BaseRace を datalizeRace し、該当 race_code の need_points を返す */
function sim_top_need_points_for_race(string $race_code) {
    $need_points = 10000;
    if ($race_code === '' || strlen($race_code) !== 16) {
        return $need_points;
    }
    $BaseRace = [];
    $BaseRaceItem = null;
    try {
        $BaseRace = BaseData::defaultRaceQuery(substr($race_code, 0, 8))->all();
        foreach ($BaseRace as $row) {
            $row->datalizeRace();
        }
    } catch (Throwable $e) {
    }
    foreach ($BaseRace as $row) {
        if (($row->race_code ?? '') === $race_code) {
            $BaseRaceItem = $row;
            break;
        }
    }
    if (!empty($BaseRaceItem)) {
        $need_points = $BaseRaceItem->need_points;
    }
    return $need_points;
}

/** index.php の日付タブ1枠分（表示日・週フラグ・status_key） */
function sim_top_build_kaisai_date_tab_entry(string $target_day, array $now_week_list, string $now_date_time): array {
    static $week = ['日', '月', '火', '水', '木', '金', '土'];
    if ($target_day === '') {
        return [
            'display_date' => '',
            'date_code' => '',
            'is_now_week' => false,
            'is_next_week' => false,
            'is_prev_week' => false,
            'status_key' => 'none',
        ];
    }
    $date_obj = new DateTime($target_day);
    $display_date = $date_obj->format('n/j') . '(' . $week[(int)$date_obj->format('w')] . ')';
    $date_code = $date_obj->format('Ymd');
    $is_now_week = false;
    $is_next_week = false;
    $is_prev_week = false;
    foreach ($now_week_list as $d) {
        if ($d === $target_day) {
            $is_now_week = true;
        }
    }
    foreach ($now_week_list as $d) {
        if ($d < $target_day && !$is_now_week) {
            $is_next_week = true;
        }
    }
    foreach ($now_week_list as $d) {
        if ($d > $target_day && !$is_now_week) {
            $is_prev_week = true;
        }
    }
    $status_key = 'none';
    $day_list = Race::getKaisaiList($target_day);
    $first_key = is_array($day_list) ? array_key_first($day_list) : null;
    if ($first_key !== null && $first_key !== '') {
        $races = $day_list[$first_key]->races ?? [];
        $first_rc = $races[0]->race_code ?? null;
        if (!empty($first_rc)) {
            $uma = Race::getUmaList($first_rc);
            if (!empty($uma)) {
                if (($uma[0]['umaban'] ?? -1) == 0) {
                    $status_key = 'entry';
                } elseif (strtotime('-6 hour', strtotime($date_code)) > strtotime($now_date_time)) {
                    $status_key = 'card';
                } elseif (strtotime('+9 hour', strtotime($date_code)) < strtotime($now_date_time)) {
                    $status_key = 'prov';
                } else {
                    $status_key = 'live';
                }
            }
        }
    }
    if ($is_prev_week && $target_day < date('Y-m-d')) {
        $status_key = 'done';
    }
    return [
        'display_date' => $display_date,
        'date_code' => $date_code,
        'is_now_week' => $is_now_week,
        'is_next_week' => $is_next_week,
        'is_prev_week' => $is_prev_week,
        'status_key' => $status_key,
    ];
}

/** @param array<int, array<string, mixed>> $race_uma_shutsuba */
function sim_top_race_has_prob_data(array $race_uma_shutsuba, string $race_code, string $now_date_time = ''): bool {
    if ($race_uma_shutsuba === [] || $race_code === '') {
        return false;
    }
    if ($now_date_time === '') {
        $now_date_time = date('Ymd H:i:s');
    }
    $has_prob_values = false;
    try {
        $base_rows = BaseData::defaultUmaQuery($race_code)->all();
        foreach ($base_rows as $row) {
            $row->datalize();
            $tb = $row->tansho_b ?? null;
            $tk = $row->tan_kitai_b ?? null;
            if (($tb !== null && $tb !== '') || ($tk !== null && $tk !== '')) {
                $has_prob_values = true;
                break;
            }
        }
    } catch (Throwable $e) {
    }
    if (!$has_prob_values) {
        return false;
    }
    $kaisai_day = (strlen($race_code) >= 8) ? substr($race_code, 0, 8) : '';
    if ($kaisai_day === '') {
        return false;
    }

    return strtotime('-6 hour', strtotime($kaisai_day)) <= strtotime($now_date_time);
}

/** index.php の top_race_phase と同じ優先（none / entry / card / prob / result） */
function sim_top_resolve_race_phase(int $result_open, array $race_uma_list, string $race_code, string $now_date_time = ''): string {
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
    if ($result_open === 1) {
        return 'result';
    }
    if (sim_top_race_has_prob_data($race_uma_shutsuba, $race_code, $now_date_time)) {
        return 'prob';
    }
    if ($race_uma_shutsuba !== []) {
        return 'card';
    }
    if ($race_uma_special !== []) {
        return 'entry';
    }
    return 'none';
}

/** @param array<int, array<string, mixed>> $race_uma_list */
function sim_top_merge_basedata_probs(array &$race_uma_list, string $race_code): void {
    if ($race_code === '' || $race_uma_list === []) {
        return;
    }
    try {
        $base_rows = BaseData::defaultUmaQuery($race_code)->all();
        foreach ($base_rows as $row) {
            $row->datalize();
        }
    } catch (Throwable $e) {
        $base_rows = [];
    }

    $base_rate_by_umaban = [];
    foreach ($base_rows as $items) {
        $ub = (int)$items->umaban;
        $base_rate_by_umaban[$ub] = [
            'tansho' => sim_top_prob_pct_from_storage($items->tansho),
            'tansho_b' => sim_top_prob_pct_from_storage($items->tansho_b),
            'fukusho_b' => sim_top_prob_pct_from_storage($items->fukusho_b ?? null),
            'tan_kitai_b' => $items->tan_kitai_b,
            'fuku_kitai_b' => $items->fuku_kitai_b,
            'nichaku' => sim_top_prob_pct_from_storage($items->nichaku),
            'sanchaku' => sim_top_prob_pct_from_storage($items->sanchaku),
        ];
    }

    $horse_count = count($race_uma_list);
    foreach ($race_uma_list as $i => $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub >= 1 && isset($base_rate_by_umaban[$ub])) {
            $base = $base_rate_by_umaban[$ub];
            $race_uma_list[$i]['tansho_b'] = $base['tansho_b'];
            if ($base['fukusho_b'] !== null && $base['fukusho_b'] !== '') {
                $race_uma_list[$i]['fukusho_b'] = $base['fukusho_b'];
            } elseif ($horse_count > 7) {
                $race_uma_list[$i]['fukusho_b'] = $base['sanchaku'];
            } else {
                $race_uma_list[$i]['fukusho_b'] = $base['nichaku'];
            }
        }
        if ($ub < 1) {
            continue;
        }

        $tansho_val = $race_uma_list[$i]['tansho_b'] ?? null;
        $fukusho_val = $race_uma_list[$i]['fukusho_b'] ?? null;
        $race_uma_list[$i]['prob_hi_win'] = (
            $tansho_val !== null && $tansho_val !== '' && (float)$tansho_val >= 8
        );
        $race_uma_list[$i]['prob_hi_fuku'] = (
            $fukusho_val !== null && $fukusho_val !== '' && (float)$fukusho_val >= 30
        );
        $race_uma_list[$i]['tansho_b_disp'] = sim_top_prob_pct_display($tansho_val);
        $race_uma_list[$i]['fukusho_b_disp'] = sim_top_prob_pct_display($fukusho_val);
    }
}

/**
 * 出走馬の馬番一覧（馬番確定済み・取消/除外を除き、BaseData がある馬のみ）
 * @param array<int, array<string, mixed>> $race_uma_list
 * @param array<int, array<string, mixed>> $base_rate_by_umaban
 * @return int[]
 */
function sim_top_running_umabans(array $race_uma_list, array $base_rate_by_umaban): array {
    $umabans = [];
    foreach ($race_uma_list as $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub < 1 || !isset($base_rate_by_umaban[$ub])) {
            continue;
        }
        $cancel = (int)($uma_row['cancel'] ?? 0);
        if (in_array($cancel, [1, 2, 3], true)) {
            continue;
        }
        $umabans[$ub] = $ub;
    }
    $umabans = array_values($umabans);
    sort($umabans, SORT_NUMERIC);
    return $umabans;
}

/**
 * オッズ未取得時に、馬番から全券種の組み合わせを作る。
 * キーはオッズAPIと同じ（馬連・3連複は昇順、馬単・3連単は着順）。
 *
 * @param int[] $umabans
 * @return array{umaren: array<string, array<string, mixed>>, wide: array<string, array<string, mixed>>, umatan: array<string, array<string, mixed>>, sanrenpuku: array<string, array<string, mixed>>, sanrentan: array<string, array<string, mixed>>}
 */
function sim_top_build_all_combo_odds(array $umabans): array {
    $umaren = [];
    $wide = [];
    $umatan = [];
    $sanrenpuku = [];
    $sanrentan = [];
    $n = count($umabans);

    for ($i = 0; $i < $n; $i++) {
        $a = $umabans[$i];
        for ($j = 0; $j < $n; $j++) {
            if ($i === $j) {
                continue;
            }
            $b = $umabans[$j];
            $umatan_key = $a . '-' . $b;
            $umatan[$umatan_key] = [
                'kumiban' => $umatan_key,
                'odds' => null,
                'ninkijun' => null,
            ];
            if ($a < $b) {
                $umaren_key = $a . '-' . $b;
                $umaren[$umaren_key] = [
                    'kumiban' => $umaren_key,
                    'odds' => null,
                    'ninkijun' => null,
                ];
                $wide_key = $a . '-' . $b;
                $wide[$wide_key] = [
                    'kumiban' => $wide_key,
                    'odds' => null,
                    'ninkijun' => null,
                ];
            }
            for ($k = 0; $k < $n; $k++) {
                if ($k === $i || $k === $j) {
                    continue;
                }
                $c = $umabans[$k];
                $sanrentan_key = $a . '-' . $b . '-' . $c;
                $sanrentan[$sanrentan_key] = [
                    'kumiban' => $sanrentan_key,
                    'odds' => null,
                    'ninkijun' => null,
                ];
                if ($a < $b && $b < $c) {
                    $sanrenpuku_key = $a . '-' . $b . '-' . $c;
                    $sanrenpuku[$sanrenpuku_key] = [
                        'kumiban' => $sanrenpuku_key,
                        'odds' => null,
                        'ninkijun' => null,
                    ];
                }
            }
        }
    }

    return [
        'umaren' => $umaren,
        'wide' => $wide,
        'umatan' => $umatan,
        'sanrenpuku' => $sanrenpuku,
        'sanrentan' => $sanrentan,
    ];
}


(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);
    if ($ENV === 'DEVELOP' || $ENV === 'LOCAL') {
        $BASE_URL = "https://dev.eval-mode.com/";
    } else {
        $BASE_URL = "https://api.eval-mode.com/";
    }


    $error_code = 0;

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
        //レースコードが無い場合にデフォルトのレースコードを採用する
        $kaisai_days_base = Race::getKaisaiDays();
        $kaisai_list_base = Race::getKaisaiList($kaisai_days_base[0]);
        $raceCode = array_key_first($kaisai_list_base) . "01";
    }else{
        $raceCode = $_GET['rc'];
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

    if (!isset($kaisai_days)) {
        $kaisai_days = [];
    }
    if (!isset($day)) {
        $day = '';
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

  // TOP と同じステータス判定（日付タブ）
    $now_date_time = date('Ymd H:i:s');
    $now_week_list = Race::getKaisaiDays();
    $kaisai_date_list = [];
    foreach ($target_days as $target_day) {
        $kaisai_date_list[] = sim_top_build_kaisai_date_tab_entry(
            (string)$target_day,
            $now_week_list,
            $now_date_time
        );
    }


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

    //var_dump($race_list);


    // 日付タブ用 ?rc=（場・レース番号維持、不可時は先頭有効レース）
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
            // 基本は開催場タブ同様 kaisai_code＋R番号。race_code は実在・非中止時のみ採用
            $candidate = $picked_code . $race_no_suffix;
            $commit = $picked_race !== null
                ? (int)(is_array($picked_race->info ?? null) ? ($picked_race->info['commit'] ?? 0) : 0)
                : null;
            if ($picked_race !== null && $commit !== 9 && !empty($picked_race->race_code)) {
                $candidate = $picked_race->race_code;
            } elseif ($picked_race !== null && $commit === 9) {
                foreach ($races as $race) {
                    $info = is_array($race->info ?? null) ? $race->info : [];
                    if ((int)($info['commit'] ?? 0) !== 9) {
                        $candidate = !empty($race->race_code)
                            ? $race->race_code
                            : $picked_code . sprintf('%02d', (int)($info['race_bango'] ?? 1));
                        break;
                    }
                }
            }
            $rc = $candidate;
        }
        $date_tab['href'] = $rc !== '' ? ('?rc=' . $rc) : '#';
        $date_tab['is_current'] = ($ymd === $current_day_ymd);
    }
    unset($date_tab);
    $Smarty->assign('kaisai_date_list', $kaisai_date_list);

    // 開催場タブ（表示中日の開催一覧・R 番号はキープ、race の存在は見ない）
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
        $label = $info['keibajo'] ?? (Race::PLACES[$place] ?? $place);
        $is_local = ((int)$place >= 30);
        $is_current = ($place === (string)$current_jyo);
        $class = trim(($is_local ? 'local' : '') . ($is_current ? ' on' : ''));
        $kaisai_place_list[] = [
            'label' => trim($label),
            'href' => '?rc=' . $kaisai->kaisai_code . $race_no_suffix,
            'is_current' => $is_current,
            'is_local' => $is_local,
            'class' => $class,
        ];
    }
    $Smarty->assign('kaisai_place_list', $kaisai_place_list);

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
    if ($current_race === null && !empty($race_list[$current_raceNo + 0])) {
        $current_race = $race_list[$current_raceNo + 0];
    }

    if ($current_race === null || empty($current_race->info) || (int)($current_race->info['commit'] ?? 0) === 9) {
        $error_code = ERROR_NO_BACHU_DATA;
        //競争中止や該当するレース番号がなかった場合の対応
        header("Location: /");
        exit;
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

    // 結果確定（閲覧権・merge 前に判定）
    $result_open = 0;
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
    $need_points = sim_top_need_points_for_race((string)$current_raceCode);
    $has_license = sim_top_resolve_has_license($Smarty, (string)$current_raceCode, $need_points, $result_open);

    //出走馬情報取得

    //var_dump($current_raceCode);
    $race_uma_list = Race::getUmaList($current_raceCode);
    if (!is_array($race_uma_list)) {
        $race_uma_list = [];
    }
    if ($has_license) {
        sim_top_merge_basedata_probs($race_uma_list, (string)$current_raceCode);
    }
    //var_dump($race_uma_list);

    $sim_race_phase = sim_top_resolve_race_phase($result_open, $race_uma_list, (string)$current_raceCode, $now_date_time);
    // card 以前（未公開・特別登録のみ）＝シミュレーター本体は出さない
    $sim_show_preparing = in_array($sim_race_phase, ['none', 'entry', 'card'], true);

    $calc_prob_umaren = [];
    $calc_prob_umatan = [];
    $calc_prob_wide = [];
    $calc_prob_sanrenpuku = [];
    $calc_prob_sanrentan = [];

    // 閲覧権なし（sim_show_lock）では組み合わせ prob/kitai をクライアントへ渡さない
    if (!$sim_show_preparing && $has_license) {
    //--------------------------------------------------
    //的中確率と期待値の計算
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
            'tansho' => $items->tansho,
            'tansho_b' => $items->tansho_b,
            'tan_kitai_b' => $items->tan_kitai_b,
            'fuku_kitai_b' => $items->fuku_kitai_b,
            'nichaku' => $items->nichaku,
            'sanchaku' => $items->sanchaku,
        ];
    }
    //var_dump($base_rate_by_umaban);
    //exit;

    //オッズ情報取得
    $odds_data = [];
    $odds_url = $BASE_URL. "keiba/api/json/odds/odds.php?racecode=" . $current_raceCode;
    $headers = @get_headers($odds_url); //実在確認

    if ($headers && strpos($headers[0], '200') !== false) {
        $odds_data = file_get_contents($odds_url);
        $odds_data = json_decode($odds_data, true);
    }
    // オッズ未公開時は API が 200 で {"error":"empty"} を返すことがある
    if (!is_array($odds_data) || empty($odds_data['odds'])) {
        //オッズがない時は全券種の組み合わせを作成
        $umabans = sim_top_running_umabans($race_uma_list, $base_rate_by_umaban);
        $odds_data = [
            'odds' => sim_top_build_all_combo_odds($umabans),
        ];
    }
    //var_dump($odds_data);
    //exit;

    //オッズ情報があれば
    if (!empty($odds_data['odds'])) {
       //必要な券種のみに絞る
        $odds_data_umaren = [];
        $odds_data_umatan = [];
        $odds_data_wide = [];
        $odds_data_sanrenpuku = [];
        $odds_data_sanrentan = [];
        foreach ($odds_data['odds'] as $key => $value) {
            if ($key === 'umaren') {
                $odds_data_umaren = $value;
            } elseif ($key === 'umatan') {
                $odds_data_umatan = $value;
            } elseif ($key === 'wide') {
                $odds_data_wide = $value;
            } elseif ($key === 'sanrenpuku') {
                $odds_data_sanrenpuku = $value;
            } elseif ($key === 'sanrentan') {
                $odds_data_sanrentan = $value;
            }
        }
        //var_dump($odds_data_umaren);
        //var_dump($odds_data_umatan);
        //var_dump($odds_data_sanrenpuku);
        //var_dump($odds_data_sanrentan);
        //exit;

        //オッズ情報の組み合わせを生かして配列として扱う
        //その際にベースレートの情報から組み合わせごとの確率を計算する

        //馬連バージョン
        //1頭目の2着内率×2頭目の2着内率÷4で算出。0.1%未満は四捨五入。使用するデータはオッズ取得前後でAB切替
        //1頭目の複勝期待値×2頭目の複勝期待値×1.2で算出。1%未満は四捨五入。使用する期待値はオッズ取得前後でAB切替
        //keyを馬番に分解し、確率を算出
        //分母: prob は nichaku(10倍格納)の積÷10000、kitai は fuku_kitai_b(％)の積×1.2÷100
        foreach ($odds_data_umaren as $key => $value) {
            $odds_data_umaren_keys = explode('-', $key);
            $odds_data_umaren_key_1 = $odds_data_umaren_keys[0];
            $odds_data_umaren_key_2 = $odds_data_umaren_keys[1];
            $calc_prob_umaren [$key] = array( 
                'prob' => round($base_rate_by_umaban[$odds_data_umaren_key_1]['nichaku'] * $base_rate_by_umaban[$odds_data_umaren_key_2]['nichaku'] / 4 / 10000, 1),
                'kitai' => round($base_rate_by_umaban[$odds_data_umaren_key_1]['fuku_kitai_b'] * $base_rate_by_umaban[$odds_data_umaren_key_2]['fuku_kitai_b'] * 1.2 / 100, 1),
                'ninkijun' => $value['ninkijun'],
            );
        }

        //馬単バージョン
        //1頭目の単勝確率×2頭目の(2着内率-単勝確率)で算出。0.1%未満は四捨五入。使用するデータはオッズ取得前後でAB切替
        //1頭目の単勝期待値×2頭目の複勝期待値×1.2で算出。1%未満は四捨五入。使用する期待値はオッズ取得前後でAB切替
        //keyを馬番に分解し、確率を算出
        //参照するときは組み合わせ（key）の「-」を「→」に変換して参照する
        //分母: prob は確率系(10倍格納)の積÷10000、kitai は tan_kitai_b・fuku_kitai_b(％)の積×1.2÷100
        foreach ($odds_data_umatan as $key => $value) {
            $odds_data_umatan_keys = explode('-', $key);
            $odds_data_umatan_key_1 = $odds_data_umatan_keys[0];
            $odds_data_umatan_key_2 = $odds_data_umatan_keys[1];
            $calc_prob_umatan [$key] = array(
                'prob' => round($base_rate_by_umaban[$odds_data_umatan_key_1]['tansho_b'] * ($base_rate_by_umaban[$odds_data_umatan_key_2]['nichaku'] - $base_rate_by_umaban[$odds_data_umatan_key_2]['tansho_b']) / 10000, 1),
                'kitai' => round($base_rate_by_umaban[$odds_data_umatan_key_1]['tan_kitai_b'] * $base_rate_by_umaban[$odds_data_umatan_key_2]['fuku_kitai_b'] * 1.2 / 100, 1),
                'ninkijun' => $value['ninkijun'],
            );
        }

        //ワイドバージョン
        //1頭目の3着内率（全馬合計300%）×2頭目の3着内率（全馬合計300%）÷３
        //「1頭目の複勝期待値×2頭目の複勝期待値」
        //keyを馬番に分解し、確率を算出
        //分母: prob は sanchaku(10倍格納)の積÷10000、kitai は fuku_kitai_b(％)の積×1.2÷100
        foreach ($odds_data_wide as $key => $value) {
            $odds_data_wide_keys = explode('-', $key);
            $odds_data_wide_key_1 = $odds_data_wide_keys[0];
            $odds_data_wide_key_2 = $odds_data_wide_keys[1];
            $calc_prob_wide [$key] = array( 
                'prob' => round($base_rate_by_umaban[$odds_data_wide_key_1]['sanchaku'] * $base_rate_by_umaban[$odds_data_wide_key_2]['sanchaku'] / 3 / 10000, 1),
                'kitai' => round($base_rate_by_umaban[$odds_data_wide_key_1]['fuku_kitai_b'] * $base_rate_by_umaban[$odds_data_wide_key_2]['fuku_kitai_b']  / 100, 1),
                'ninkijun' => $value['ninkijun'],
            );
        }

        //3連複バージョン
        //1頭目の3着内率×2頭目の3着内率×3頭目の3着内率÷27で算出。0.1%未満は四捨五入。使用するデータあはオッズ取得前後でAB切替
        //1頭目の複勝期待値×2頭目の複勝期待値×3頭目の複勝期待値×1.5で算出。1%未満は四捨五入。使用する期待値はオッズ取得前後でAB切替
        //keyを馬番に分解し、確率を算出
        //分母: prob は sanchaku(10倍格納)の積÷1000000、kitai は fuku_kitai_b(％)の積×1.5÷10000
        foreach ($odds_data_sanrenpuku as $key => $value) {
            $odds_data_sanrenpuku_keys = explode('-', $key);
            $odds_data_sanrenpuku_key_1 = $odds_data_sanrenpuku_keys[0];
            $odds_data_sanrenpuku_key_2 = $odds_data_sanrenpuku_keys[1];
            $odds_data_sanrenpuku_key_3 = $odds_data_sanrenpuku_keys[2];
            $calc_prob_sanrenpuku [$key] = array(
                'prob' => round($base_rate_by_umaban[$odds_data_sanrenpuku_key_1]['sanchaku'] * $base_rate_by_umaban[$odds_data_sanrenpuku_key_2]['sanchaku'] * $base_rate_by_umaban[$odds_data_sanrenpuku_key_3]['sanchaku'] / 27 / 1000000, 1),
                'kitai' => round($base_rate_by_umaban[$odds_data_sanrenpuku_key_1]['fuku_kitai_b'] * $base_rate_by_umaban[$odds_data_sanrenpuku_key_2]['fuku_kitai_b'] * $base_rate_by_umaban[$odds_data_sanrenpuku_key_3]['fuku_kitai_b'] * 1.5 / 10000, 1),
                'ninkijun' => $value['ninkijun'],
            );
        }

        //3連単バージョン
        //1頭目の単勝確率×2頭目の(2着内率-単勝確率)×3頭目の(3着内率-2着内率)で算出。0.1%未満は四捨五入。
        //1頭目の単勝期待値×2頭目の複勝期待値×3頭目の複勝期待値×1.5で算出。1%未満は四捨五入。使用する期待値はオッズ取得前後でAB切替
        //keyを馬番に分解し、確率を算出
        //参照するときは組み合わせ（key）の「-」を「→」に変換して参照する
        //分母: prob は確率系(10倍格納)の積÷1000000、kitai は期待値(％)の積×1.5÷10000
        foreach ($odds_data_sanrentan as $key => $value) {
            $odds_data_sanrentan_keys = explode('-', $key);
            $odds_data_sanrentan_key_1 = $odds_data_sanrentan_keys[0];
            $odds_data_sanrentan_key_2 = $odds_data_sanrentan_keys[1];
            $odds_data_sanrentan_key_3 = $odds_data_sanrentan_keys[2];
            $calc_prob_sanrentan [$key] = array(
                'prob' => round(
                    $base_rate_by_umaban[$odds_data_sanrentan_key_1]['tansho_b']
                     * ($base_rate_by_umaban[$odds_data_sanrentan_key_2]['nichaku'] - $base_rate_by_umaban[$odds_data_sanrentan_key_2]['tansho_b'])
                     * ($base_rate_by_umaban[$odds_data_sanrentan_key_3]['sanchaku'] - $base_rate_by_umaban[$odds_data_sanrentan_key_3]['nichaku'])
                     / 1000000, 1),
                'kitai' => round(
                    $base_rate_by_umaban[$odds_data_sanrentan_key_1]['tan_kitai_b']
                     * $base_rate_by_umaban[$odds_data_sanrentan_key_2]['fuku_kitai_b']
                     * $base_rate_by_umaban[$odds_data_sanrentan_key_3]['fuku_kitai_b']
                     * 1.5 / 10000, 1),
                'ninkijun' => $value['ninkijun'],
            );
        }

    }

    } // !$sim_show_preparing

    //var_dump($calc_prob_umaren);
    //var_dump($calc_prob_umatan);
    //var_dump($calc_prob_sanrenpuku);
    //var_dump($calc_prob_sanrentan);
    //exit;

    $Smarty->assign('calc_prob_umaren', $calc_prob_umaren);
    $Smarty->assign('calc_prob_umatan', $calc_prob_umatan);
    $Smarty->assign('calc_prob_wide', $calc_prob_wide);
    $Smarty->assign('calc_prob_sanrenpuku', $calc_prob_sanrenpuku);
    $Smarty->assign('calc_prob_sanrentan', $calc_prob_sanrentan);

    

    // 結果ビュー用（中身は生の info 配列・着順で並べ替えのみ）
    $race_uma_list_by_chakujun = $race_uma_list;
    usort($race_uma_list_by_chakujun, static function ($a, $b) {
        return (int)($a['chakujun'] ?? 0) <=> (int)($b['chakujun'] ?? 0);
    });

    $Smarty->assign('race_uma_list', $race_uma_list);
    $Smarty->assign('race_uma_list_by_chakujun', $race_uma_list_by_chakujun);
    $Smarty->assign('sim_race_phase', $sim_race_phase);
    $Smarty->assign('sim_show_preparing', $sim_show_preparing);

    // 払戻（commit 5〜7＝レース確定。haraimodoshi は race_info.result 内）
    $payout_rows = [];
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
    if (!isset($result_open)) {
        $Smarty->assign('result_open', 0);
    }
    if (!isset($payout_rows)) {
        $Smarty->assign('payout_rows', []);
    }
    if (!isset($tab_mode)) {
        $Smarty->assign('tab_mode', TAB_MODE_SHUTUBA);
    }
    if (!isset($has_license)) {
        $has_license = false;
    }
    if (!isset($need_points)) {
        $need_points = sim_top_need_points_for_race((string)($current_raceCode ?? ''));
    }
    if (!isset($sim_race_phase)) {
        $sim_race_phase = 'none';
        $Smarty->assign('sim_race_phase', $sim_race_phase);
    }
    if (!isset($sim_show_preparing)) {
        $sim_show_preparing = false;
        $Smarty->assign('sim_show_preparing', $sim_show_preparing);
    }

    $sim_show_preparing_flag = (bool)$sim_show_preparing;
    $sim_show_lock = !$has_license && $error_code === ERROR_NONE && !$sim_show_preparing_flag
        && !in_array((string)$sim_race_phase, ['none', 'entry', 'card'], true);
    $sim_lock_label = '';
    if ($sim_show_lock) {
        $jn = trim($race_joho['jyo_name'] ?? '');
        $rb = (int)($race_joho['race_bango'] ?? 0);
        $sim_lock_label = ($jn !== '' ? $jn : '') . ($rb > 0 ? $rb . 'R' : '') . ' はまだ解放されていません';
    }
    $sim_acc_go_href = '/auth/entry';
    $sim_acc_go_sub = '無料登録で好走確率・期待値を見る';
    if ($sim_show_lock && ($Smarty->Member->member_type ?? 'guest') !== 'guest') {
        $sim_acc_go_href = '/?rc=' . rawurlencode((string)$current_raceCode);
        $sim_acc_go_sub = $need_points > 0
            ? ('無料チケット／' . (int)$need_points . 'pt／サブスク')
            : '';
    }

    $Smarty->assign('has_license', $has_license);
    $Smarty->assign('need_points', $need_points);
    $Smarty->assign('sim_show_lock', $sim_show_lock);
    $Smarty->assign('sim_lock_label', $sim_lock_label);
    $Smarty->assign('sim_acc_go_href', $sim_acc_go_href);
    $Smarty->assign('sim_acc_go_sub', $sim_acc_go_sub);
    if ($sim_show_lock) {
        $Smarty->assign('body_page_class', 'sim-locked');
    }


    //--------------------------------------------------
    // sim_win5へのリンクボタンの有無に使用 (sim_win5/php から改変)
    //--------------------------------------------------
    require_once __DIR__ . '/win5_common.php';

    // 開催日: sim_win5 は ?code=、sim_top は ?rc= の先頭8桁（YYYYMMDD）。rc 無しは sim_win5 と同様デフォルト日
    if (!empty($_GET['rc']) && strlen((string) $_GET['rc']) >= 8) {
        $kaisai_day = substr((string) $_GET['rc'], 0, 8);
        $kaisai_list_base = (!empty($kaisai_list) && isset($current_date)
            && simulation_kaisai_day_yyyymmdd($current_date) === simulation_kaisai_day_yyyymmdd($kaisai_day))
            ? $kaisai_list
            : simulation_win5_kaisai_list_for_day($kaisai_day);
    } else {
        $kaisai_days_base = Race::getKaisaiDays();
        $kaisai_day = $kaisai_days_base[0] ?? '';
        $kaisai_list_base = $kaisai_day !== '' ? simulation_win5_kaisai_list_for_day($kaisai_day) : [];
    }

    $win5_list = [];
    foreach ($kaisai_list_base as $item) {
        foreach ($item->races as $race) {
            if (($race->info['win5'] ?? 0) == 1) {
                $win5_list[] = $race;
            }
        }
    }
    usort($win5_list, 'simulation_win5_compare_race_objects');
    $win5_deadline_hasso = '';
    if (!empty($win5_list)) {
        $first_ri = is_array($win5_list[0]->info ?? null) ? $win5_list[0]->info : [];
        $win5_deadline_hasso = simulation_win5_sale_deadline_display($first_ri['hasso_jikoku'] ?? '');
    }
    $win5_day_yyyymmdd = simulation_kaisai_day_yyyymmdd($kaisai_day);
    $win5_has_prob_data = simulation_win5_day_has_prob_data($win5_list, $now_date_time);
    $win5_past_sale_deadline = simulation_win5_sale_deadline_passed($win5_day_yyyymmdd, $win5_deadline_hasso);
    $win5_is_past_kaisai_day = ($win5_day_yyyymmdd !== '' && $win5_day_yyyymmdd < date('Ymd'));
    $win5_show_top = (count($win5_list) > 0) && $win5_has_prob_data && !$win5_past_sale_deadline;
    $win5_show_bottom = (count($win5_list) > 0) && $win5_past_sale_deadline
        && ($win5_has_prob_data || $win5_is_past_kaisai_day);

    $Smarty->assign('win5_list', $win5_list);
    $Smarty->assign('show_win5_link', count($win5_list) > 0);
    $Smarty->assign('win5_deadline_hasso', $win5_deadline_hasso);
    $Smarty->assign('win5_has_prob_data', $win5_has_prob_data);
    $Smarty->assign('win5_show_top', $win5_show_top);
    $Smarty->assign('win5_show_bottom', $win5_show_bottom);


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
        'gnav_active' => 'sim',
        'user_point' => (int)($Smarty->Member->point ?? 0),
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "的中確率シミュレーション";
    $title_url = $home_url . "simulation/sim_top";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->assign('sim_calc_prob_json', json_encode([
        'umaren' => $calc_prob_umaren ?? [],
        'wide' => $calc_prob_wide ?? [],
        'umatan' => $calc_prob_umatan ?? [],
        'sanrenpuku' => $calc_prob_sanrenpuku ?? [],
        'sanrentan' => $calc_prob_sanrentan ?? [],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE));
    $Smarty->display("simulation/sim_top.tpl");

})();