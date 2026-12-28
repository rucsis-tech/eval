<?php
// 商品詳細（攻略ツール）

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);


    // 一覧・TOP からは tool_type / tool_id で遷移（本番は DB で商品を特定）
    $tool_type = isset($_GET['tool_type']) ? (string)$_GET['tool_type'] : '';
    $tool_id = isset($_GET['tool_id']) ? (string)$_GET['tool_id'] : '';
    $venue = isset($_GET['venue']) ? (int)$_GET['venue'] : 0;
    $race_number = isset($_GET['r']) ? (int)$_GET['r'] : 1;

    if ($tool_type === '' || $tool_id === '') {
        header('Location: /');
        exit();
    }

    $Smarty->assign('tool_type', $tool_type);
    $Smarty->assign('tool_id', $tool_id);
    $Smarty->assign('venue', $venue);
    $Smarty->assign('race_number', $race_number);
 
    // 攻略ツール商品（非 RELEASE ではダミー。RELEASE は今後 API／DB 化）
    $now_date = date('Y-m-d H:i:s');
    $tool_product = null;

    //該当日（$tool_id）全CSVデータ取得
    $local_race_datas = ToolLocal::defaultRaceQuery($tool_id)->all();
    foreach ($local_race_datas as $item) {
        $item->datalize();
    }
    //var_dump($local_race_datas);
    //exit();

    //該当日の開催情報（場所・レース数）
    if ($ENV !== 'RELEASE' && !empty($local_race_datas)) {

        //開催場所コードリスト
        $place_name_list = array (
            "30" => "門別",
            "35" => "盛岡",
            "36" => "水沢",
            "42" => "浦和",
            "43" => "船橋",
            "44" => "大井",
            "45" => "川崎",
            "46" => "金沢",
            "47" => "笠松",
            "48" => "名古屋",
            "50" => "園田",
            "51" => "姫路",
            "54" => "高知",
            "55" => "佐賀",
        );

        $place_code_list = [];
        foreach ($local_race_datas as $item) {
            $place_code_list[] = $item->place;
        }
        $place_code_list = array_unique($place_code_list);

        $place_list = [];
        foreach ($place_code_list as $key => $value) {
            $place_name = $place_name_list[$value];
            $place_list[] = array(
                "place_code" => $value,
                "place_name" => $place_name,
                "is_night" => false,    //ナイター: 開催データに区分が無いため今は false 固定
            );
        }
        usort($place_list, static function (array $a, array $b): int {
            return (int)$a['place_code'] <=> (int)$b['place_code'];
        });
        $Smarty->assign('place_list', $place_list);
        //var_dump($place_list);
        //exit();

        $week = ['日', '月', '火', '水', '木', '金', '土'];
        $date_tmp = new DateTime($tool_id);
        $w_tmp = $date_tmp->format('w');
        $display_date = $date_tmp->format('n/j') . '（' . $week[$w_tmp] . '）';
        $display_date2 = $date_tmp->format('n/j') . ' ' . $week[$w_tmp];

        $tool_product = [
            'tool_genre' => 'eval_local',
            'tool_label' => '地方競馬',
            'tool_icon' => 'horse_racing',
            'tool_title' => '地方競馬 好走確率',
            'tool_title_en' => 'LOCAL RACING',
            'tool_taisho_text' => $display_date. '地方 '. count($place_list) . '場 '. count($local_race_datas) . 'R',
            'tool_text' => '開催全場・全レースの勝利確率と複勝確率（前日公開値・補正なし）',
            'kaisai_code' => $tool_id,
            'kaisai_info' => '',
            'extra' => 'point_only',
            'extra_text' => '会員無料',
            'is_new' => false,
            'is_open' => false,
            'ambassador_name' => 'Eval公式',
            'start_at' => '2026-12-19 20:00',
            'content_tpl' => 'local', // ①地方 好走確率
            'price_type' => 'subfree',  // サブスク無料／それ以外はポイント（price-band・CTA と一致）
        ];
        $tool_product['tool_title_display'] = $tool_product['tool_title'] . '（' . $display_date2 . '）';
        if (strtotime($now_date) > strtotime($tool_product['start_at'])) {
            $tool_product['is_open'] = true;
        }

        //開催場所ごとの必要ポイント取得
        $race_day = Model::table('race_day')->first('day', $tool_id);
        $need_point_base = json_decode($race_day->work, true);
        $need_point_local = [];
        foreach ($place_list as $key => $value) {
            $need_point_local[$value['place_name']] = $need_point_base['local_list'][$value['place_code']];
        }
        $need_point_local['ALL'] = $need_point_base['local_list']['ALL'];
        $Smarty->assign('need_point_local', $need_point_local);
        //var_dump($need_point_local);
        //exit();

        $local_race_data_rc_betsu= [];
        foreach ($local_race_datas as $item) {
            for ($i = 0; $i < count($place_list); $i++) {
                if ($item->place == $place_list[$i]['place_code']) {
                    //is_locked確認
                    $is_locked = true;
                    if (!empty($Smarty->Member->uid)) {
                        $is_lock_check = ToolLocal::defaultRaceQuery($tool_id,$place_list[$i]['place_code'],$Smarty->Member->uid)->all();
                        foreach ($is_lock_check as $is_lock_check_item) {
                            $is_lock_check_item->datalize();
                        }    
                        if ($is_lock_check[intval (substr($item->race_code, 14, 2 ) ) - 1]->licensed_all_at !== null || $is_lock_check[intval (substr($item->race_code, 14, 2 ) ) - 1]->licensed_kaisai_at !== null) {
                            $is_locked = false;
                        } else {
                            $is_locked = true;
                        }
                    }
                    //無料で公開する場合は、ここで強制的に
                    //$is_locked = false;
                    $local_race_data_rc_betsu[$item->race_code] = array(
                        "kaisai_code" => substr($item->race_code, 0, 14),
                        "place" => $place_list[$i]['place_code'],
                        "place_name" => $place_list[$i]['place_name'],
                        "race_number" => intval (substr($item->race_code, 14, 2 ) ),
                        "race_name" => json_decode($item->info, true)['kyosomei'],
                        "hasso_jikoku" => json_decode($item->info, true)['hasso_jikoku'],
                        "track_kyori" => json_decode($item->info, true)['track_kyori'],
                        "tosu" => json_decode($item->info, true)['tosu'],
                        "is_locked" => $is_locked,
                    );
                }
            }   
        }
        $Smarty->assign('local_race_data_rc_betsu', $local_race_data_rc_betsu);
        //var_dump($local_race_data_rc_betsu);
        //exit();

        // 場別レース一覧（TOP の resolveTabRaceRc と同趣旨：同 R 優先、無ければ当該場の最大 R）
        $local_races_for_place = static function (string $place_code) use ($local_race_data_rc_betsu): array {
            $races = [];
            foreach ($local_race_data_rc_betsu as $rc => $row) {
                if ((string)$row['place'] === $place_code) {
                    $races[$rc] = $row;
                }
            }
            return $races;
        };
        $resolve_local_tab_rc = static function (array $races_for_place, int $want_r): string {
            if ($races_for_place === []) {
                return '';
            }
            $by_number = [];
            foreach ($races_for_place as $rc => $row) {
                $by_number[(int)$row['race_number']] = $rc;
            }
            ksort($by_number, SORT_NUMERIC);
            $numbers = array_keys($by_number);
            $max_r = (int)end($numbers);
            $first_rc = (string)reset($by_number);
            if ($want_r < 1) {
                $want_r = 1;
            }
            if (isset($by_number[$want_r])) {
                return (string)$by_number[$want_r];
            }
            if ($want_r > $max_r) {
                return (string)$by_number[$max_r];
            }
            for ($r = $want_r; $r >= 1; $r--) {
                if (isset($by_number[$r])) {
                    return (string)$by_number[$r];
                }
            }
            return $first_rc;
        };

        $race_bango_req = isset($_GET['r']) ? (int)$_GET['r'] : 0;
        $rc_get = isset($_GET['rc']) ? (string)$_GET['rc'] : '';
        if ($race_bango_req < 1 && $rc_get !== '' && isset($local_race_data_rc_betsu[$rc_get])) {
            $race_bango_req = (int)$local_race_data_rc_betsu[$rc_get]['race_number'];
        }
        if ($race_bango_req < 1) {
            $race_bango_req = 1;
        }

        if ($rc_get !== '' && isset($local_race_data_rc_betsu[$rc_get])) {
            $current_race_code = (string)$rc_get;
        } else {
            $venue_idx_req = isset($_GET['venue']) ? (int)$_GET['venue'] : 0;
            $venue_idx_req = max(0, min($venue_idx_req, count($place_list) - 1));
            $place_code_req = (string)$place_list[$venue_idx_req]['place_code'];
            $current_race_code = $resolve_local_tab_rc(
                $local_races_for_place($place_code_req),
                $race_bango_req
            );
            if ($current_race_code === '') {
                $current_race_code = (string)key($local_race_data_rc_betsu);
            }
        }
        $Smarty->assign('current_race_code', $current_race_code);

        $current_kaisai_code = substr($current_race_code, 0, 14);
        $Smarty->assign('current_kaisai_code', $current_kaisai_code);

        $current_place_code = substr($current_race_code, 8, 2);
        $Smarty->assign('current_place_code', $current_place_code);

        $current_race_number = (int)substr($current_race_code, 14, 2);
        $Smarty->assign('current_race_number', $current_race_number);

        $current_venue_idx = 0;
        foreach ($place_list as $idx => $pl) {
            if ((string)$pl['place_code'] === (string)$current_place_code) {
                $current_venue_idx = $idx;
                break;
            }
        }
        $Smarty->assign('current_venue_idx', $current_venue_idx);

        $detail_query_base = 'tool_type=' . rawurlencode($tool_type) . '&tool_id=' . rawurlencode($tool_id);
        $preserve_r = $current_race_number;
        $local_venue_tab_list = [];
        foreach ($place_list as $idx => $pl) {
            $tab_rc = $resolve_local_tab_rc(
                $local_races_for_place((string)$pl['place_code']),
                $preserve_r
            );
            $href = '/tools/tools_detail?' . $detail_query_base
                . '&venue=' . $idx
                . '&r=' . $preserve_r;
            if ($tab_rc !== '') {
                $href .= '&rc=' . rawurlencode($tab_rc);
            }
            $local_venue_tab_list[] = [
                'place_name' => $pl['place_name'],
                'href' => $href,
                'is_current' => ($idx === $current_venue_idx),
            ];
        }
        $Smarty->assign('local_venue_tab_list', $local_venue_tab_list);

        $local_race_tab_list = [];
        $current_place_for_tabs = (string)$place_list[$current_venue_idx]['place_code'];
        foreach ($local_race_data_rc_betsu as $rc => $row) {
            if ((string)$row['place'] !== $current_place_for_tabs) {
                continue;
            }
            $rn = (int)$row['race_number'];
            $local_race_tab_list[] = [
                'race_number' => $rn,
                'hasso_jikoku' => $row['hasso_jikoku'],
                'href' => '/tools/tools_detail?' . $detail_query_base
                    . '&venue=' . $current_venue_idx
                    . '&r=' . $rn
                    . '&rc=' . rawurlencode($rc),
                'is_current' => ((string)$rc === (string)$current_race_code),
            ];
        }
        usort($local_race_tab_list, static function (array $a, array $b): int {
            return $a['race_number'] <=> $b['race_number'];
        });
        $Smarty->assign('local_race_tab_list', $local_race_tab_list);


        //CSV出走データ取得
        $local_uma_datas = ToolLocal::defaultQuery()
            ->where('race_code', $current_race_code)
            ->all();
        foreach ($local_uma_datas as $item) {
            $item->datalize();
        }
        foreach ($local_uma_datas as $uma_data) {
            $uma_data -> jockey = json_decode($uma_data->work, true)['jockey'];
        }
        $lc_tosu = (int)($local_race_data_rc_betsu[$current_race_code]['tosu'] ?? 0);
        $win_sorted = $local_uma_datas;
        usort($win_sorted, static function ($a, $b) {
            return ((int)($b->tansho ?? 0)) <=> ((int)($a->tansho ?? 0));
        });
        $win_top_umaban = [];
        foreach (array_slice($win_sorted, 0, 3) as $top_item) {
            $win_top_umaban[] = (int)$top_item->umaban;
        }
        foreach ($local_uma_datas as $uma_data) {
            $waku = (int)($uma_data->wakuban ?? 1);
            if ($waku < 1) {
                $waku = 1;
            } elseif ($waku > 8) {
                $waku = 8;
            }
            $uma_data->display_waku = $waku;
            $place_raw = ($lc_tosu < 8) ? ($uma_data->nichaku ?? 0) : ($uma_data->sanchaku ?? 0);
            $uma_data->prob_tan_display = ((int)($uma_data->tansho ?? 0)) / 10;
            $uma_data->prob_place_display = ((int)$place_raw) / 10;
            $uma_data->hi_win = in_array((int)$uma_data->umaban, $win_top_umaban, true);
            $uma_data->hi_place = $uma_data->prob_place_display >= 50;
        }
        $Smarty->assign('local_uma_datas', $local_uma_datas);
        $Smarty->assign('lc_use_nichaku', $lc_tosu < 8);
        //var_dump($local_uma_datas);
        //exit();

        //has_licenseチェック（現在レース）
        $has_license = false;
        $local_race_license = [];
        if (!empty($Smarty->Member->uid)) {
            $local_race_license = ToolLocal::defaultRaceQuery($tool_id,$current_place_code,$Smarty->Member->uid)->all();
            foreach ($local_race_license as $item) {
                $item->datalize();
            }    
        }
        if (!empty($local_race_license)) {
            if ($local_race_license[$current_race_number - 1]->licensed_all_at !== null || $local_race_license[$current_race_number - 1]->licensed_kaisai_at !== null) {
                $has_license = true;
            }
        }

        //無料で公開する場合は、ここで強制的に true にする
        // $has_license = true;
        $Smarty->assign('has_license', $has_license);

        // サイド CTA：開催場ごとの購入済み（place_list の idx と対応）
        $place_license_list = [];
        foreach ($place_list as $idx => $pl) {
            $place_licensed = false;
            if (!empty($Smarty->Member->uid)) {
                $place_license_rows = ToolLocal::defaultRaceQuery($tool_id, $pl['place_code'], $Smarty->Member->uid)->all();
                foreach ($place_license_rows as $row) {
                    if ($row->licensed_all_at !== null || $row->licensed_kaisai_at !== null) {
                        $place_licensed = true;
                        break;
                    }
                }
            }
            $place_license_list[$idx] = $place_licensed;
        }
        $Smarty->assign('place_license_list', $place_license_list);
        //var_dump($has_license);
        // var_dump($place_license_list);
        // var_dump($place_list);
        //exit();

        } else {
        // RELEASE: DB 未接続の間は地方好走確率のみ同定（将来 tool_type + tool_id で取得）
        $tool_product = [
            'tool_genre' => $tool_type,
            'content_tpl' => ($tool_type === 'eval_local') ? 'local' : '',
            'price_type' => 'freebie',
            'kaisai_code' => $tool_id,
            'is_new' => false,
        ];
    }

    if (empty($tool_product['content_tpl']) || $tool_product['content_tpl'] !== 'local') {
        // 未対応のコンテンツ形式は一覧へ（他形式は別途実装）
        header('Location: /tools/tools_top');
        exit();
    }

    $Smarty->assign('tool_product', $tool_product);
    //var_dump($tool_product);


    $local_venue_idx = isset($current_venue_idx) ? (int)$current_venue_idx : 0;
    $local_race_bango = isset($current_race_number) ? (int)$current_race_number : 1;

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

    // member_type / is_login は SmartyClass が assign 済み
    $user_point = 0;
    if (!empty($Smarty->Member->uid)) {
        $user_point = $Smarty->Member->premium_point + $Smarty->Member->gift_point;
    }

    if (!isset($has_license)) {
        $has_license = false;
    }
    $member_type = $Smarty->Member->member_type ?? Member::MEMBER_TYPE_GUEST;
    $local_can_view = $has_license;
    if (!$local_can_view && !empty($Smarty->Member->uid)) {
        if ($tool_product['price_type'] === 'freebie') {
            $local_can_view = true;
        } elseif ($tool_product['price_type'] === 'subfree' && $member_type === Member::MEMBER_TYPE_SUBSC) {
            $local_can_view = true;
        }
    }

    $Smarty->assign([
        'tool_type' => $tool_type,
        'tool_id' => $tool_id,
        'tool_product' => $tool_product,
        'content_tpl' => $tool_product['content_tpl'],
        'price_type' => $tool_product['price_type'],
        'local_venue_idx' => $local_venue_idx,
        'local_race_bango' => $local_race_bango,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
        'user_point' => $user_point,
        'local_can_view' => $local_can_view,
    ]);

    $title = "商品詳細";
    $title_url = $home_url . "tools/tools_detail";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("tools/tools_detail.tpl");

})();