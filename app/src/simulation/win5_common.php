<?php
// WIN5 対象レースの並び・発走表示（sim_top / sim_win5 共通）

/** 1レースの結果・払戻し公開（TOP／sim_top と同じ commit 5〜7） */
function simulation_win5_race_result_open($race): bool {
    $ri = is_array($race->info ?? null) ? $race->info : [];
    $race_result = [];
    if (!empty($race->result)) {
        if (is_string($race->result)) {
            $decoded = json_decode($race->result, true);
            $race_result = is_array($decoded) ? $decoded : [];
        } elseif (is_array($race->result)) {
            $race_result = $race->result;
        }
    }
    $commit = (int)($race_result['commit'] ?? $ri['commit'] ?? 0);

    return $commit >= 5 && $commit <= 7;
}

/** WIN5 対象レースがすべて結果確定済みか */
function simulation_win5_all_races_result_open(array $win5_race_objects): bool {
    if ($win5_race_objects === []) {
        return false;
    }
    foreach ($win5_race_objects as $race) {
        if (!simulation_win5_race_result_open($race)) {
            return false;
        }
    }

    return true;
}

/** @return int 発走時刻の比較用（HHMM）。未設定は末尾扱い */
function simulation_hasso_sort_key($hasso_jikoku): int {
    $t = preg_replace('/\D/', '', (string)$hasso_jikoku);
    if (strlen($t) >= 4) {
        return (int)substr($t, 0, 4);
    }

    return 99999;
}

function simulation_hasso_display($hasso_jikoku): string {
    $raw = trim((string)$hasso_jikoku);
    if ($raw === '') {
        return '';
    }
    $digits = preg_replace('/\D/', '', $raw);
    if (strlen($digits) >= 4) {
        return substr($digits, 0, 2) . ':' . substr($digits, 2, 2);
    }

    return $raw;
}

/** WIN5 販売締切表示（最早対象レースの発走の N 分前・既定5分） */
function simulation_win5_sale_deadline_display($hasso_jikoku, int $minutes_before = 5): string {
    $t = preg_replace('/\D/', '', (string)$hasso_jikoku);
    if (strlen($t) < 4) {
        return '';
    }
    $h = (int)substr($t, 0, 2);
    $m = (int)substr($t, 2, 2);
    $total = $h * 60 + $m - $minutes_before;
    if ($total < 0) {
        return '';
    }
    $nh = intdiv($total, 60);
    $nm = $total % 60;

    return sprintf('%02d:%02d', $nh, $nm);
}

/** @param array<string, mixed> $a @param array<string, mixed> $b */
function simulation_win5_compare_race_info(array $a, array $b): int {
    $ka = simulation_hasso_sort_key($a['hasso_jikoku'] ?? '');
    $kb = simulation_hasso_sort_key($b['hasso_jikoku'] ?? '');
    if ($ka !== $kb) {
        return $ka <=> $kb;
    }
    $ba = (int)($a['race_bango'] ?? 0);
    $bb = (int)($b['race_bango'] ?? 0);
    if ($ba !== $bb) {
        return $ba <=> $bb;
    }

    return strcmp((string)($a['race_code'] ?? ''), (string)($b['race_code'] ?? ''));
}

function simulation_win5_compare_race_objects($a, $b): int {
    $ia = is_array($a->info ?? null) ? $a->info : [];
    $ib = is_array($b->info ?? null) ? $b->info : [];

    return simulation_win5_compare_race_info($ia, $ib);
}

/** @param array<string, mixed> $a @param array<string, mixed> $b */
function simulation_win5_compare_races_row(array $a, array $b): int {
    $ka = (int)($a['hasso_sort_key'] ?? 99999);
    $kb = (int)($b['hasso_sort_key'] ?? 99999);
    if ($ka !== $kb) {
        return $ka <=> $kb;
    }
    $ba = (int)($a['race_bango'] ?? 0);
    $bb = (int)($b['race_bango'] ?? 0);
    if ($ba !== $bb) {
        return $ba <=> $bb;
    }

    return strcmp((string)($a['race_code'] ?? ''), (string)($b['race_code'] ?? ''));
}

function simulation_kaisai_day_yyyymmdd($kaisai_day): string {
    $d = preg_replace('/\D/', '', (string)$kaisai_day);

    return strlen($d) >= 8 ? substr($d, 0, 8) : '';
}

/** race_kaisai.day の表記ゆれ（YYYYMMDD / YYYY-MM-DD）に対応して開催リスト取得 */
function simulation_win5_kaisai_list_for_day($kaisai_day): array {
    $ymd = simulation_kaisai_day_yyyymmdd($kaisai_day);
    if ($ymd === '') {
        return [];
    }
    $dashed = substr($ymd, 0, 4) . '-' . substr($ymd, 4, 2) . '-' . substr($ymd, 6, 2);
    $list = Race::getKaisaiList($dashed);
    if ($list !== []) {
        return $list;
    }

    return Race::getKaisaiList($ymd);
}

/** BaseData 好走確率系の10倍スケール → 表示用％（÷10） */
function simulation_prob_pct_from_storage($val) {
    if ($val === null || $val === '') {
        return $val;
    }
    if (!is_numeric($val)) {
        return $val;
    }

    return (float)$val / 10;
}

function simulation_prob_pct_display($val) {
    if ($val === null || $val === '') {
        return '';
    }
    if (!is_numeric($val)) {
        return (string)$val;
    }

    return number_format((float)$val, 1, '.', '');
}

/**
 * WIN5 用：前日公開値（A側 tansho / tan_kitai）を出走馬行へマージ
 *
 * @param array<int, array<string, mixed>> $uma_list
 */
function simulation_win5_merge_basedata_a(array &$uma_list, string $race_code): void {
    if ($race_code === '' || $uma_list === []) {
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

    $by_ub = [];
    foreach ($base_rows as $items) {
        $ub = (int)$items->umaban;
        $by_ub[$ub] = [
            'tansho' => $items->tansho,
            'tan_kitai' => $items->tan_kitai,
        ];
    }

    foreach ($uma_list as $i => $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        if ($ub < 1 || !isset($by_ub[$ub])) {
            continue;
        }
        $tansho_storage = $by_ub[$ub]['tansho'];
        $tan_kitai_a = $by_ub[$ub]['tan_kitai'];
        $tansho_pct = simulation_prob_pct_from_storage($tansho_storage);

        $uma_list[$i]['win_a_storage'] = $tansho_storage;
        $uma_list[$i]['win_a_disp'] = simulation_prob_pct_display($tansho_pct);
        $uma_list[$i]['win_a_pct'] = is_numeric($tansho_pct) ? (float)$tansho_pct : null;
        $uma_list[$i]['tan_kitai_a'] = $tan_kitai_a;
        $uma_list[$i]['tan_kitai_a_disp'] = ($tan_kitai_a !== null && $tan_kitai_a !== '' && is_numeric($tan_kitai_a))
            ? (string)(int)round((float)$tan_kitai_a)
            : '';
        // 好走確率の強調（TOP/sim_top と同様・表示 % で勝利≥8%）
        $uma_list[$i]['prob_hi_win'] = (
            is_numeric($tansho_pct) && (float)$tansho_pct >= 8
        );
        $uma_list[$i]['ev_hi_win'] = (
            $tan_kitai_a !== null && $tan_kitai_a !== '' && (float)$tan_kitai_a > 100
        );
    }
}

/** @param array<int, array<string, mixed>> $uma_list */
function simulation_win5_build_hit_probs_by_umaban(array $uma_list): array {
    $out = [];
    foreach ($uma_list as $uma_list_row) {
        if (!is_array($uma_list_row)) {
            continue;
        }
        $ub = (int)($uma_list_row['umaban'] ?? 0);
        if ($ub < 1) {
            continue;
        }
        $pct = $uma_list_row['win_a_pct'] ?? null;
        if ($pct === null || !is_numeric($pct)) {
            continue;
        }
        $out[(string)$ub] = (float)$pct;
    }

    return $out;
}

/** BaseData 1行に好走確率系が入っているか（TOP 同様・datalize 後を見る） */
function simulation_basedata_row_has_prob($row): bool {
    try {
        $row->datalize();
    } catch (Throwable $e) {
        return false;
    }
    foreach (['tansho_b', 'tan_kitai_b', 'tansho', 'win_rate'] as $key) {
        $val = $row->$key ?? null;
        if ($val === null || $val === '') {
            continue;
        }
        if (is_numeric($val) && (float)$val == 0.0) {
            continue;
        }
        return true;
    }

    return false;
}

/** 開催日（race_code 先頭8桁）の6時間前を過ぎているか（index.php / sim_top の has_prob_data と同基準） */
function simulation_kaisai_prob_public_time_reached(string $race_code, string $now_date_time = ''): bool {
    if ($now_date_time === '') {
        $now_date_time = date('Ymd H:i:s');
    }
    $kaisai_day = (strlen($race_code) >= 8) ? substr($race_code, 0, 8) : '';
    if ($kaisai_day === '') {
        return false;
    }

    return strtotime('-6 hour', strtotime($kaisai_day)) <= strtotime($now_date_time);
}

/** 当日 WIN5 全レースのいずれかで好走確率（TOP の has_prob_data と同基準）が1頭でもあれば true */
function simulation_win5_day_has_prob_data(array $win5_list, string $now_date_time = ''): bool {
    if ($now_date_time === '') {
        $now_date_time = date('Ymd H:i:s');
    }
    $has_prob_values = false;
    $kaisai_day = '';
    foreach ($win5_list as $race) {
        $race_code = (string)($race->race_code ?? '');
        if ($race_code === '') {
            continue;
        }
        try {
            $base_rows = BaseData::defaultUmaQuery($race_code)->all();
        } catch (Throwable $e) {
            $base_rows = [];
        }
        foreach ($base_rows as $row) {
            if (simulation_basedata_row_has_prob($row)) {
                $has_prob_values = true;
                if ($kaisai_day === '') {
                    $kaisai_day = substr($race_code, 0, 8);
                }
                break 2;
            }
        }
    }
    if (!$has_prob_values || $kaisai_day === '') {
        return false;
    }

    return simulation_kaisai_prob_public_time_reached($kaisai_day, $now_date_time);
}

/** 開催日 YYYYMMDD の販売締切（HH:MM）を過ぎたか。開催日が過去なら true、未来なら false */
function simulation_win5_sale_deadline_passed(string $kaisai_day_yyyymmdd, string $deadline_hhmm): bool {
    if ($kaisai_day_yyyymmdd === '') {
        return false;
    }
    $today = date('Ymd');
    if ($kaisai_day_yyyymmdd < $today) {
        return true;
    }
    if ($kaisai_day_yyyymmdd > $today) {
        return false;
    }
    if ($deadline_hhmm === '') {
        return false;
    }
    $dl = simulation_hasso_sort_key($deadline_hhmm);
    if ($dl === 99999) {
        return false;
    }

    return (int)date('Hi') >= $dl;
}