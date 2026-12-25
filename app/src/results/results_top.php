<?php
//的中実績

/** 券種表示名 → 画面キー（馬連15点ボックス等の4券種） */
function results_kenshu_key(string $label): ?string {
    $map = [
        '馬連' => 'uma',
        '馬単' => 'utan',
        '3連複' => 'sanpuku',
        '3連単' => 'santan',
    ];
    return $map[trim($label)] ?? null;
}

function results_kenshu_label(string $key): string {
    $map = [
        'uma' => '馬連',
        'utan' => '馬単',
        'sanpuku' => '3連複',
        'santan' => '3連単',
    ];
    return $map[$key] ?? $key;
}

function results_hasso_disp($hasso_jikoku): string {
    $t = preg_replace('/\D/', '', (string)$hasso_jikoku);
    if (strlen($t) >= 4) {
        return substr($t, 0, 2) . ':' . substr($t, 2, 2);
    }
    return (string)$hasso_jikoku;
}

function results_hasso_sort_key($hasso_jikoku): int {
    $t = preg_replace('/\D/', '', (string)$hasso_jikoku);
    if (strlen($t) >= 4) {
        return (int)substr($t, 0, 4);
    }
    return 0;
}

/** BaseData の好走確率系（10倍スケール）→ 順位付け用の数値（÷10） */
function results_prob_pct_from_storage($val): ?float {
    if ($val === null || $val === '') {
        return null;
    }
    if (!is_numeric($val)) {
        return null;
    }
    return (float)$val / 10;
}

/** race_uma.info の着順（00・空は未確定） */
function results_chakujun_positive(array $uma): ?int {
    $raw = $uma['chakujun'] ?? '';
    if ($raw === '' || $raw === '00') {
        return null;
    }
    $n = (int)$raw;
    return $n > 0 ? $n : null;
}

/** race_info の commit（5〜7＝結果確定。TOP／sim_top と同じ判定） */
function results_race_result_commit($race_info_row): int {
    if (!$race_info_row) {
        return 0;
    }
    $race_result = [];
    if (!empty($race_info_row->result)) {
        if (is_string($race_info_row->result)) {
            $decoded = json_decode($race_info_row->result, true);
            $race_result = is_array($decoded) ? $decoded : [];
        } elseif (is_array($race_info_row->result)) {
            $race_result = $race_info_row->result;
        }
    }
    $ri_commit = $race_info_row->json('info', 'commit');
    return (int)($race_result['commit'] ?? $ri_commit ?? 0);
}

/**
 * Eval好走確率（勝利B＝tansho_b）の降順で馬番→順位（1始まり）
 *
 * @param list<array<string,mixed>> $uma_list Race::getUmaList の戻り
 * @return array<int,int> umaban => rank
 */
function results_build_prob_rank_by_umaban(string $race_code, array $uma_list): array {
    $shutsuba = array_values(array_filter($uma_list, static function ($u) {
        return is_array($u) && (int)($u['umaban'] ?? 0) > 0;
    }));

    try {
        $BaseRates = BaseData::defaultUmaQuery($race_code)->all();
        foreach ($BaseRates as $BaseRate) {
            $BaseRate->datalize();
        }
    } catch (Throwable $e) {
        $BaseRates = [];
    }

    $sort_val_by_ub = [];
    foreach ($BaseRates as $items) {
        $ub = (int)$items->umaban;
        $tansho_b = results_prob_pct_from_storage($items->tansho_b ?? null);
        if ($tansho_b !== null) {
            $sort_val_by_ub[$ub] = $tansho_b;
        }
    }

    $sort_rows = [];
    foreach ($shutsuba as $uma_row) {
        $ub = (int)($uma_row['umaban'] ?? 0);
        if (!isset($sort_val_by_ub[$ub])) {
            continue;
        }
        $sort_rows[] = [
            'ub' => $ub,
            'sort' => $sort_val_by_ub[$ub],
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

/**
 * シート用 1〜3着（race_uma 着順 + BaseData による好走確率順位）
 *
 * @return array{ready:bool,fin:list<array{pos:int,umaban:int,name:string,ev:int,pop:int}>}
 */
function results_finish_for_race(string $race_code): array {
    $empty = ['ready' => false, 'fin' => []];

    $commit = results_race_result_commit(
        Race::table('race_info')->where('race_code', $race_code)->first()
    );
    if ($commit < 5 || $commit > 7) {
        return $empty;
    }

    $uma_list = Race::getUmaList($race_code);
    if (!is_array($uma_list) || $uma_list === []) {
        return $empty;
    }

    $rank_by_ub = results_build_prob_rank_by_umaban($race_code, $uma_list);

    $fin = [];
    foreach ($uma_list as $uma_row) {
        if (!is_array($uma_row)) {
            continue;
        }
        $cj = results_chakujun_positive($uma_row);
        if ($cj === null || $cj > 3) {
            continue;
        }
        $ub = (int)($uma_row['umaban'] ?? 0);
        $nk = (int)($uma_row['ninki'] ?? 0);
        $fin[] = [
            'pos' => $cj,
            'umaban' => $ub,
            'name' => (string)($uma_row['bamei'] ?? ''),
            'ev' => (int)($rank_by_ub[$ub] ?? 99),
            'pop' => $nk > 0 ? $nk : 0,
        ];
    }
    usort($fin, static function ($a, $b) {
        return $a['pos'] <=> $b['pos'];
    });

    if ($fin === []) {
        return $empty;
    }

    return ['ready' => true, 'fin' => $fin];
}

/** @param list<array<string,mixed>> $races */
function results_day_stats(array $races, bool $is_today): array {
  $n = count($races);
  $pair = $n;
  $trio = 0;
  $man = 0;
  $best_yen = null;
  $best_type = '';
  $best_race = '';
  foreach ($races as $race) {
    $has_trio = false;
    foreach ($race['pay_chips'] as $chip) {
      if ($chip['key'] === 'sanpuku' || $chip['key'] === 'santan') {
        $has_trio = true;
      }
      if ($chip['pay'] >= 10000) {
        $man++;
      }
      if ($best_yen === null || $chip['pay'] > $best_yen) {
        $best_yen = $chip['pay'];
        $best_type = $chip['label'];
        $best_race = $race['race_place'] . $race['race_num'] . 'R';
      }
    }
    if ($has_trio) {
      $trio++;
    }
  }
  $pct_pair = $n ? (int)round($pair / $n * 100) : 0;
  $pct_trio = $n ? (int)round($trio / $n * 100) : 0;

  return [
    'n' => $n,
    'sched' => $n,
    'pair' => $pair,
    'trio' => $trio,
    'man' => $man,
    'pct_pair' => $pct_pair,
    'pct_trio' => $pct_trio,
    'best_yen' => $best_yen,
    'best_type' => $best_type,
    'best_race' => $best_race,
    'is_today' => $is_today,
  ];
}

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //-------------------------------------
    // Info（type=news）＝的中速報。title から日付・レース・券種・払戻を分解する
    //-------------------------------------
    $now_ymd = date('Ymd');
    $NewsInfos_base = Info::where('type', 'news')
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($NewsInfos_base as $NewsInfo_base) {
        $NewsInfo_base->datalize();
    }

    //titleだけをピックアップして配列化
    $hit_data_base = [];
    for ($i = 0; $i < count($NewsInfos_base); $i++) {
        $hit_data_base[] = $NewsInfos_base[$i]->title;
    }
    //var_dump($hit_data_base);

  // 対象日（切り替えタブ用）＝ title 先頭8桁のユニーク
  $hit_day_list_base = [];
  for ($i = 0; $i < count($hit_data_base); $i++) {
    $hit_day_list_base[] = substr($hit_data_base[$i], 0, 8);
  }
  $hit_day_list_base2 = array_values(array_unique($hit_day_list_base));
  sort($hit_day_list_base2);
  //var_dump($hit_day_list_base2);

  $week = ['日', '月', '火', '水', '木', '金', '土'];
  $hit_day_list = [];
  foreach ($hit_day_list_base2 as $items) {
    $date_tmp = DateTime::createFromFormat('Ymd', $items);
    if (!$date_tmp) {
      continue;
    }
    $w_tmp = $date_tmp->format('w');
    $hit_day_list[] = [
      'display_date' => $date_tmp->format('n/j') . '(' . $week[$w_tmp] . ')',
      'kaisai_day' => $items,
    ];
  }
  //var_dump($hit_day_list);

  // title 1件＝1券種の的中。同一レースは後段で race_code 単位にまとめる
  $hit_data_list = [];
  $start_word = '/';
  $end_word = '*';

  for ($i = 0; $i < count($hit_data_base); $i++) {
    $race_code_tmp = substr($hit_data_base[$i], 0, 16);
    $place_code = substr($race_code_tmp, 8, 2);
    $race_place_tmp = Race::PLACES[$place_code] ?? '';
    $race_place_tmp = trim($race_place_tmp);
    $race_num_tmp = (int)substr($hit_data_base[$i], 14, 2);

    $race_name_tmp = '';
    $race_hasso_tmp = '';
    $race_info_tmp = Race::table('race_info')->where('race_code', $race_code_tmp)->first();
    if ($race_info_tmp) {
      $race_name_tmp = $race_info_tmp->json('info', 'kyosomei');
      $race_hasso_tmp = $race_info_tmp->json('info', 'hasso_jikoku');
    }

    $hit_kenshu_tmp = '';
    $start_pos_tmp = mb_strpos($hit_data_base[$i], $start_word);
    if ($start_pos_tmp !== false) {
      $start_tmp = $start_pos_tmp + mb_strlen($start_word);
      $end_pos_tmp = mb_strpos($hit_data_base[$i], $end_word, $start_tmp);
      if ($end_pos_tmp !== false) {
        $hit_kenshu_tmp = mb_substr($hit_data_base[$i], $start_tmp, $end_pos_tmp - $start_tmp);
      }
    }

    $hit_pay_tmp = (int)substr(strrchr($hit_data_base[$i], $end_word), 1);

    $hit_data_list[] = [
      'race_code' => $race_code_tmp,
      'kaisai_day' => substr($race_code_tmp, 0, 8),
      'race_place' => $race_place_tmp,
      'race_num' => $race_num_tmp,
      'race_name' => $race_name_tmp,
      'race_hasso' => $race_hasso_tmp,
      'hit_kenshu' => $hit_kenshu_tmp,
      'hit_pay' => $hit_pay_tmp,
    ];
  }
  //var_dump($hit_data_list);

  // 日付タブ1枚＝パネル1枚（的中レース一覧・サマリー用JSONを同梱）
  $races_by_day = [];
  foreach ($hit_data_list as $hit) {
    $day = $hit['kaisai_day'];
    $rc = $hit['race_code'];
    if (!isset($races_by_day[$day][$rc])) {
      $place_code = substr($rc, 8, 2);
      $races_by_day[$day][$rc] = [
        'race_code' => $rc,
        'kaisai_day' => $day,
        'race_place' => $hit['race_place'],
        'race_num' => $hit['race_num'],
        'race_name' => $hit['race_name'],
        'race_hasso' => $hit['race_hasso'],
        'race_hasso_disp' => results_hasso_disp($hit['race_hasso']),
        'hasso_sort' => results_hasso_sort_key($hit['race_hasso']),
        'area' => ((int)$place_code >= 30) ? 'local' : 'jra',
        'pay' => [],
        'href' => '/?rc=' . rawurlencode($rc),
        'row_key' => $hit['race_place'] . '_' . $hit['race_num'],
      ];
    }
    $key = results_kenshu_key((string)$hit['hit_kenshu']);
    if ($key !== null) {
      $races_by_day[$day][$rc]['pay'][$key] = $hit['hit_pay'];
    }
  }

  $active_day = '';
  foreach ($hit_day_list as $tab) {
    if ($tab['kaisai_day'] === $now_ymd) {
      $active_day = $now_ymd;
      break;
    }
  }
  if ($active_day === '' && !empty($hit_day_list)) {
    $active_day = $hit_day_list[count($hit_day_list) - 1]['kaisai_day'];
  }

  // ハーフモーダル用：同一 race_code は1回だけ DB から 1〜3着を組み立てる
  $finish_by_race_code = [];
  foreach ($races_by_day as $day_races_map) {
    foreach ($day_races_map as $rc => $_race) {
      if (!isset($finish_by_race_code[$rc])) {
        $finish_by_race_code[$rc] = results_finish_for_race($rc);
      }
    }
  }

  $results_days = [];
  foreach ($hit_day_list as $tab) {
    $day_code = $tab['kaisai_day'];
    $is_today = ($day_code === $now_ymd);
    $day_races = array_values($races_by_day[$day_code] ?? []);
    usort($day_races, function ($a, $b) {
      return $b['hasso_sort'] <=> $a['hasso_sort'];
    });

    foreach ($day_races as $ri => &$race) {
      $pay_chips = [];
      $is_man = false;
      $chip_order = ['uma', 'utan', 'sanpuku', 'santan'];
      foreach ($chip_order as $pkey) {
        if (!isset($race['pay'][$pkey])) {
          continue;
        }
        $pay = (int)$race['pay'][$pkey];
        if ($pay >= 10000) {
          $is_man = true;
        }
        $pay_chips[] = [
          'key' => $pkey,
          'label' => results_kenshu_label($pkey),
          'pay' => $pay,
          'pay_disp' => number_format($pay),
          'is_man' => ($pay >= 10000),
        ];
      }
      $race['pay_chips'] = $pay_chips;
      $race['is_man'] = $is_man;
      $race['has_trio'] = isset($race['pay']['sanpuku']) || isset($race['pay']['santan']);
      $race['row_index'] = $ri;
      $race['badge_d'] = number_format(min($ri, 12) * 0.05, 2, '.', '');
      $race['badge_d_man'] = number_format(min($ri, 12) * 0.05 + 0.08, 2, '.', '');
      $finish_pack = $finish_by_race_code[$race['race_code']] ?? ['ready' => false, 'fin' => []];
      $race['finish_json'] = json_encode(
          $finish_pack,
          JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
      );
    }
    unset($race);

    $by_scope = [
      'total' => $day_races,
      'jra' => array_values(array_filter($day_races, function ($r) {
        return $r['area'] === 'jra';
      })),
      'local' => array_values(array_filter($day_races, function ($r) {
        return $r['area'] === 'local';
      })),
    ];
    $stats_by_scope = [];
    foreach ($by_scope as $scope => $scoped_races) {
      $stats_by_scope[$scope] = results_day_stats($scoped_races, $is_today);
    }

    $results_days[] = [
      'display_date' => $tab['display_date'],
      'kaisai_day' => $day_code,
      'is_today' => $is_today,
      'is_active' => ($day_code === $active_day),
      'races' => $day_races,
      'stats_json' => json_encode($stats_by_scope, JSON_UNESCAPED_UNICODE),
      'ranking_href' => '/ranking/eval_ranking',
      'ranking_note' => $is_today
        ? '本日の好走確率ランキングへ'
        : ($tab['display_date'] . 'の確定ランキングで答え合わせ'),
    ];
  }

  // 日付チップはモック同様・左が古い日／右が新しい日
  $hit_day_nav_list = [];
  //foreach (array_reverse($hit_day_list) as $tab) {
  foreach ($hit_day_list as $tab) {
    $hit_day_nav_list[] = [
      'display_date' => $tab['display_date'],
      'kaisai_day' => $tab['kaisai_day'],
      'is_today' => ($tab['kaisai_day'] === $now_ymd),
      'is_active' => ($tab['kaisai_day'] === $active_day),
    ];
  }

  $Smarty->assign('hit_data_list', $hit_data_list);
  $Smarty->assign('hit_day_list', $hit_day_list);
  $Smarty->assign('hit_day_nav_list', $hit_day_nav_list);
  $Smarty->assign('results_days', $results_days);
  $Smarty->assign('results_active_day', $active_day);
  $Smarty->assign('results_now_ymd', $now_ymd);
  $Smarty->assign('results_now_label', date('H:i'));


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
        //'gnav_active' => 'hit',
        //'member_type' => 'free',  // マイページの確認用に仮指定
        //'is_login' => true,  // マイページの確認用に仮指定
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "的中実績";
    $title_url = $home_url . "results/results_top";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("results/results_top.tpl");

})();