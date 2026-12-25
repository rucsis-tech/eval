<?php
//本日の好走確率ランキング

/* BaseData の好走確率系は10倍スケール → 表示・判定は % 相当（÷10） */
function ranking_prob_pct_from_storage($val) {
    if ($val === null || $val === '') {
        return null;
    }
    if (!is_numeric($val)) {
        return $val;
    }
    return (float)$val / 10;
}

function ranking_prob_pct_display($val) {
    if ($val === null || $val === '') {
        return '';
    }
    if (!is_numeric($val)) {
        return (string)$val;
    }
    return number_format((float)$val, 1, '.', '');
}

function ranking_hasso_disp($hasso_jikoku) {
    $t = preg_replace('/\D/', '', (string)$hasso_jikoku);
    if (strlen($t) >= 4) {
        return substr($t, 0, 2) . ':' . substr($t, 2, 2);
    }
    return (string)$hasso_jikoku;
}

/** 開催日 YYYYMMDD の好走確率公開時刻到達（TOP index.php の has_prob_data と同基準＝開催日0時の6時間前） */
function ranking_kaisai_prob_public_time_reached(string $day_code, string $now_date_time): bool {
    if ($day_code === '' || strlen($day_code) < 8) {
        return false;
    }
    if ($now_date_time === '') {
        $now_date_time = date('Ymd H:i:s');
    }

    return strtotime('-6 hour', strtotime($day_code)) <= strtotime($now_date_time);
}

/**
 * 当該開催日タブで好走確率ランキングを出すか（TOP と同様：値あり & 公開時刻到達／過去日は時刻不要）
 *
 * @param array<int, array<string, mixed>> $source_rows
 */
function ranking_day_has_prob_data(
    string $day_code,
    array $source_rows,
    string $now_date_time,
    bool $is_archive
): bool {
    if ($source_rows === []) {
        return false;
    }
    if ($is_archive) {
        return true;
    }

    return ranking_kaisai_prob_public_time_reached($day_code, $now_date_time);
}

/** ログイン前ゲスト向けマスク（過去日以外＝当日・未来・4位以下） */
const RANKING_GUEST_MASK_LIMIT = 3;
const RANKING_GUEST_LOCK_MSG = '無料登録で4位以下を表示';

function ranking_apply_guest_mask(string $member_type, bool $is_archive): bool {
    return !$is_archive && $member_type === 'guest';
}

/** ゲストロック行：順位・鍵文言のみ（HTML に実データを載せない） */
function ranking_scrub_locked_row(int $rank, string $lock_msg): array {
    return [
        'rank' => $rank,
        'locked' => true,
        'lock_msg' => $lock_msg,
    ];
}

/**
 * エリア・指標ごとにソートし、会員マスクを付けた表示用行配列を返す
 *
 * @param array<int, array<string, mixed>> $source_rows
 * @return array<int, array<string, mixed>>
 */
function ranking_build_list_rows(
    array $source_rows,
    string $area_filter,
    string $sort_key,
    bool $guest_mask,
    int $mask_limit,
    string $lock_msg
): array {
    $rows = $source_rows;
    if ($area_filter !== 'all') {
        $rows = array_values(array_filter($rows, function ($r) use ($area_filter) {
            return ($r['area'] ?? '') === $area_filter;
        }));
    }
    usort($rows, function ($a, $b) use ($sort_key) {
        return ((float)($b[$sort_key] ?? 0)) <=> ((float)($a[$sort_key] ?? 0));
    });
    $out = [];
    foreach ($rows as $i => $row) {
        $rank = $i + 1;
        if ($guest_mask && $rank > $mask_limit) {
            $out[] = ranking_scrub_locked_row($rank, $lock_msg);
            continue;
        }
        $row['rank'] = $rank;
        $row['locked'] = false;
        $row['lock_msg'] = '';
        $out[] = $row;
    }
    return $out;
}

/** 勝利/複勝 × 対象エリアの一覧パターン（Smarty で切替表示） */
function ranking_list_variants_for_day(
    array $source_rows,
    bool $guest_mask,
    string $lock_msg
): array {
    $defs = [
        ['mode' => 'win', 'area' => 'all', 'sort' => 'sort_win'],
        ['mode' => 'win', 'area' => 'jra', 'sort' => 'sort_win'],
        ['mode' => 'win', 'area' => 'local', 'sort' => 'sort_win'],
        ['mode' => 'fuku', 'area' => 'all', 'sort' => 'sort_fuku'],
        ['mode' => 'fuku', 'area' => 'jra', 'sort' => 'sort_fuku'],
        ['mode' => 'fuku', 'area' => 'local', 'sort' => 'sort_fuku'],
    ];
    $variants = [];
    foreach ($defs as $def) {
        $variants[] = [
            'mode' => $def['mode'],
            'area' => $def['area'],
            'is_default' => ($def['mode'] === 'win' && $def['area'] === 'all'),
            'rows' => ranking_build_list_rows(
                $source_rows,
                $def['area'],
                $def['sort'],
                $guest_mask,
                RANKING_GUEST_MASK_LIMIT,
                $lock_msg
            ),
        ];
    }
    return $variants;
}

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
    $ranking_date_suffix = function ($date_code) use ($now_date) {
        if ($date_code < $now_date) {
            return '・確定';
        }
        if ($date_code === $now_date) {
            return '・本日';
        }
        return '';
    };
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
            "date_suffix" => $ranking_date_suffix($date_code01),
            "is_active" => $is_active01,
        ),
        array (
            "display_date" => $display_date02,
            "date_code" => $date_code02,
            "date_suffix" => $ranking_date_suffix($date_code02),
            "is_active" => $is_active02,
        ),
        array (
            "display_date" => $display_date03,
            "date_code" => $date_code03,
            "date_suffix" => $ranking_date_suffix($date_code03),
            "is_active" => $is_active03,
        ),
    );

    if ($true_count == 0) {
        for ($i = 0; $i < count($kaisai_date_list); $i++) {
            $kaisai_date_list[$i]['is_active'] = false;
        }
        for ($i = 0; $i < count($kaisai_date_list); $i++) {
            if ($kaisai_date_list[$i]['date_code'] == str_replace('-', '', $now_week_list[0])) {
                $kaisai_date_list[$i]['is_active'] = true;
                break;
            }
        }
    }

    $Smarty->assign('kaisai_date_list', $kaisai_date_list);
    //var_dump($kaisai_date_list);

    // フルパス記述用トップURL取得
    $protocol = (empty($_SERVER['HTTPS']) ? 'https://' : 'https://'); //取得できていないので必ずhttpsにする
    $host = $_SERVER['HTTP_HOST'];
    $home_url = $protocol . $host . "/";
    $Smarty->assign('home_url', $home_url);

    $member_type = (string)($Smarty->Member->member_type ?? 'guest');

    //-------------------------------------
    //Evalベースデータ勝利確率取得（開催日別）
    //-------------------------------------
    $BaseDayRates = BaseData::defaultUmaQuery()
        ->all();
    //var_dump($BaseDayRates);
    foreach ($BaseDayRates as $BaseDayRate) {
        $BaseDayRate->datalize();
    }

    // 単勝確率が既定の数値（本来はCMS「ランキング掲載ルール」から取得）より低いものを削除
    // モック掲載＝勝利確率15%以上 → ストレージ尺度では 150（表示は ÷10）
    $display_rate = 150;
    $min_prob_pct = (int)($display_rate / 10);
    $rule_label = '勝利確率' . $min_prob_pct . '%以上';
    // 開催日（race_code 先頭8桁）ごとにランキング行を集める
    $rows_by_day = [];
    foreach ($BaseDayRates as $items) {
        if (empty($items->info)) {
            continue;
        }
        $day_key = substr($items->race_code, 0, 8);
        $data = json_decode($items->info ?? '', true);
        //var_dump($data["kishumei_ryakusho"]);
        // 複勝確率（TOP と同様：8頭超は3着内率・7頭以下は2着内率をフォールバック）
        $tosu = (int)($data['tosu'] ?? 0);
        $fukusho_raw = $items->fukusho_b ?? null;
        if ($fukusho_raw === null || $fukusho_raw === '') {
            $fukusho_raw = $tosu > 7 ? $items->sanchaku : $items->nichaku;
        }
        $tb = $items->tansho_b;
        if ($tb === null || $tb === '' || !is_numeric($tb)) {
            continue;
        }
        $win_pct = ranking_prob_pct_from_storage($tb);
        if ($win_pct === null || $win_pct === '' || !is_numeric($win_pct) || (float)$win_pct < $min_prob_pct) {
            continue;
        }
        $place_code = substr($items->race_code, 8, 2);
        $place_name = Race::PLACES[$place_code] ?? '';
        $place_name = trim($place_name);
        $is_local = ((int)$place_code >= 30);
        $fuku_pct = ranking_prob_pct_from_storage($fukusho_raw);
        $tan_kitai = $items->tan_kitai_b;
        $rows_by_day[$day_key][] = [
            'race_code' => $items->race_code,
            'umaban' => $items->umaban,
            'bamei' => $items->name,
            'kishumei' => $data['kishumei_ryakusho'] ?? '',
            'tansho_b' => $items->tansho_b,
            'chakujun' => (int)($items->chakujun ?? 0),
            'place_code' => $place_code,
            'place_name' => $place_name,
            'area' => $is_local ? 'local' : 'jra',
            'race_no' => (int)($data['race_bango'] ?? 0),
            'hasso_jikoku' => $data['hasso_jikoku'] ?? '',
            'commit' => $data['commit'] ?? null,
            'sort_win' => $win_pct,
            'sort_fuku' => $fuku_pct,
            'tansho_b_disp' => ranking_prob_pct_display($win_pct),
            'fukusho_b_disp' => ranking_prob_pct_display($fuku_pct),
            'ev_disp' => is_numeric($tan_kitai) ? (string)(int)round((float)$tan_kitai) : '',
            'ev_hi' => is_numeric($tan_kitai) && (float)$tan_kitai > 100,
            'prob_win_mid' => $win_pct !== null && $win_pct < 18,
            'prob_fuku_mid' => $fuku_pct !== null && $fuku_pct < 18,
        ];
    }

    // 開催日ごとに race_info からレース名・発走時刻・確定フラグを引く
    $race_meta_by_day = [];
    foreach ($kaisai_date_list as $tab) {
        $day_code = $tab['date_code'];
        $race_meta_by_day[$day_code] = [];
        $kaisai_list = Race::getKaisaiList($day_code);
        foreach ($kaisai_list as $kaisai) {
            foreach ($kaisai->races as $race) {
                if (!empty($race->info['race_code'])) {
                    $race_meta_by_day[$day_code][$race->info['race_code']] = $race->info;
                }
            }
        }
    }

    // 日付タブ1件＝Smarty の rk-day-panel 1枚分（一覧・サマリー・注記・CTA）
    $ranking_days = [];
    foreach ($kaisai_date_list as $tab) {
        $day_code = $tab['date_code'];
        $is_archive = ($day_code < $now_date);
        $is_today = ($day_code === $now_date);
        $raw_rows = $rows_by_day[$day_code] ?? [];
        $has_prob_data = ranking_day_has_prob_data($day_code, $raw_rows, $now_date_time, $is_archive);
        if (!$has_prob_data) {
            $raw_rows = [];
        }
        $meta = $race_meta_by_day[$day_code] ?? [];

        // BaseData 行にレースマスタの不足項目を補完
        $display_rows = [];
        foreach ($raw_rows as $raw) {
            $rc = $raw['race_code'];
            if (isset($meta[$rc])) {
                $info = $meta[$rc];
                if (empty($raw['race_no'])) {
                    $raw['race_no'] = (int)($info['race_bango'] ?? 0);
                }
                if ($raw['hasso_jikoku'] === '' && !empty($info['hasso_jikoku'])) {
                    $raw['hasso_jikoku'] = $info['hasso_jikoku'];
                }
                if ($raw['commit'] === null && isset($info['commit'])) {
                    $raw['commit'] = $info['commit'];
                }
            }
            $raw['hasso_disp'] = ranking_hasso_disp($raw['hasso_jikoku']);
            $raw['is_final'] = !empty($raw['commit']);
            $raw['has_result'] = ($raw['chakujun'] > 0);
            // TOP は ?rc= でレース指定（?code= は開催日 YYYYMMDD 用）。当該馬ハイライトは未実装
            $raw['href'] = '/?rc=' . rawurlencode($rc);
            $display_rows[] = $raw;
        }

        // ログイン前のみ・過去日以外で4位以下をマスク（確定アーカイブは全公開／無料・サブスクは常に全公開）
        $guest_mask = ranking_apply_guest_mask($member_type, $is_archive);
        $list_variants = ranking_list_variants_for_day(
            $display_rows,
            $guest_mask,
            RANKING_GUEST_LOCK_MSG
        );
        $default_rows = $list_variants[0]['rows'] ?? [];
        $visible_unlocked = 0;
        foreach ($default_rows as $row) {
            if (empty($row['locked'])) {
                $visible_unlocked++;
            }
        }

        // サマリー帯：終了馬の成績（1〜3着数・3着内率）— 掲載全頭ベース
        $finished = array_filter($display_rows, function ($r) {
            return $r['chakujun'] > 0;
        });
        $c1 = count(array_filter($finished, function ($r) {
            return $r['chakujun'] === 1;
        }));
        $c2 = count(array_filter($finished, function ($r) {
            return $r['chakujun'] === 2;
        }));
        $c3 = count(array_filter($finished, function ($r) {
            return $r['chakujun'] === 3;
        }));
        $fin_n = count($finished);
        $rate = $fin_n ? (int)round(($c1 + $c2 + $c3) / $fin_n * 100) : 0;

        // if ($is_archive) {
        //     $note = '※ 確定アーカイブ：全レース終了後に最終確率・結果・期待値の最終値で凍結（以後不変）。過去日はどなたでも全て閲覧できます。掲載＝'
        //         . $rule_label;
        // } else {
        //     $note = '※ デイリー掲載（掲載＝' . $rule_label . '・管理画面で設定）。毎日前日18:00に公開し、確率は表示した時点の値です（発走約30分前に最終補正され、掲載馬・順位が変わることがあります）。発走後も馬は残り、着順が流れ込みます。表示中 '
        //         . $visible_unlocked . '頭／対象 ' . count($display_rows) . '頭。';
        // }

        $cta = null;
        if ($guest_mask && $has_prob_data) {
            $cta = [
                'cls' => 'guest',
                'lead' => '4位以下のランキングは<b>無料登録</b>で<br>すべて見られます',
                'sub' => 'メールアドレスだけ・30秒で完了',
                'btn' => '今すぐ無料登録 ▶',
                'href' => '/auth/entry',
            ];
        } elseif ($is_archive && $member_type === 'guest') {
            $cta = [
                'cls' => 'guest',
                'lead' => '<b>今日の</b>確率上位馬は<br>無料登録でチェックできます',
                'sub' => '昨日の成績は答え合わせ済み。今日の上位馬は毎朝更新',
                'btn' => '今すぐ無料登録 ▶',
                'href' => '/auth/entry',
            ];
        }

        $ranking_days[] = [
            'date_code' => $day_code,
            'display_date' => $tab['display_date'],
            'is_active' => $tab['is_active'],
            'is_archive' => $is_archive,
            'is_today' => $is_today,
            'has_prob_data' => $has_prob_data,
            'guest_mask' => $guest_mask,
            'guest_lock_msg' => RANKING_GUEST_LOCK_MSG,
            'list_variants' => $list_variants,
            'stats' => [
                'total' => count($display_rows),
                'finished' => $fin_n,
                'c1' => $c1,
                'c2' => $c2,
                'c3' => $c3,
                'rate' => $rate,
            ],
            // 'note' => $note,
            'cta' => $cta,
        ];
    }

    // アクティブ日の一覧（従来 assign・デバッグ用）
    $base_day_rate_list = [];
    foreach ($ranking_days as $rd) {
        if (!empty($rd['is_active'])) {
            foreach ($rd['list_variants'] as $variant) {
                if (!empty($variant['is_default'])) {
                    $base_day_rate_list = $variant['rows'];
                    break 2;
                }
            }
        }
    }
    $Smarty->assign('ranking_days', $ranking_days);
    $Smarty->assign('base_day_rate_list', $base_day_rate_list);
    //var_dump($base_day_rate_list);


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
        //'gnav_active' => 'ranking',
        //'member_type' => $member_type,
        //'is_login' => ($member_type !== 'guest'),
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "本日の好走確率ランキング";
    $title_url = $home_url . "ranking/eval_ranking";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("ranking/eval_ranking.tpl");

})();