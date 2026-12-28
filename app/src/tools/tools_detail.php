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
            $place_list[] = array (
                "place_code" => $value,
                "place_name" => $place_name,
                "is_night" => false
            );
        }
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
            'price_type' => 'freebie',  // モック段階は全場無料・表示制限なし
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
                        "kaisai_code" => substr($item->race_code, 0, 10),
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


        if (isset($_GET['rc'])) {
            $current_race_code = $_GET['rc'];
        }else{
            $current_race_code = key($local_race_data_rc_betsu);
        }
        $Smarty->assign('current_race_code', $current_race_code);

        $current_kaisai_code = substr($current_race_code, 0, 10);
        $Smarty->assign('current_kaisai_code', $current_kaisai_code);

        $current_place_code = substr($current_race_code, 8, 2);
        $Smarty->assign('current_place_code', $current_place_code);

        $current_race_number = intval(substr($current_race_code, 14, 2));
        $Smarty->assign('current_race_number', $current_race_number);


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
        $Smarty->assign('local_uma_datas', $local_uma_datas);
        //var_dump($local_uma_datas);
        //exit();

        //has_licenseチェック
        $has_license = true;//デバッグ確認用（通常は初期値としてfalse）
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

        //無料で公開する場合は、ここで強制的に
        //$has_license = true;
        $Smarty->assign('has_license', $has_license);
        //var_dump($has_license);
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


    /**
     * 地方タブ用 URL パラメータ（実装では毎回フルリロード）
     * - venue: 開催場インデックス（モックは 0=大井 …）
     * - r: レース番号（1 始まり）。場を切り替えても同じ R を優先（TOP の resolveTabRaceRc と同趣旨）
     *
     * モックの開催場・レース件数は JS 側 LOCAL[] と一致させる（本番は DB の races）
     */
    $mock_venue_count = 4;
    $mock_race_counts = [12, 11, 11, 10]; // 各大井・船橋・高知・佐賀の R 数

    $venue_idx = isset($_GET['venue']) ? (int)$_GET['venue'] : 0;
    $venue_idx = max(0, min($venue_idx, $mock_venue_count - 1));

    $race_bango_req = isset($_GET['r']) ? (int)$_GET['r'] : 1;
    if ($race_bango_req < 1) {
        $race_bango_req = 1;
    }

    // 同 R が無い場合は当該場の最終 R（TOP と同様に「有効な代替」へ寄せる簡易版）
    $resolve_local_race_bango = static function (int $venue_i, int $want_r, array $race_counts): int {
        $max_r = $race_counts[$venue_i] ?? 1;
        if ($want_r <= $max_r) {
            return $want_r;
        }
        return $max_r;
    };
    $race_bango = $resolve_local_race_bango($venue_idx, $race_bango_req, $mock_race_counts);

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
        $user_point = (int)($Smarty->Member->point ?? 0);
    }

    $Smarty->assign([
        'tool_type' => $tool_type,
        'tool_id' => $tool_id,
        'tool_product' => $tool_product,
        'content_tpl' => $tool_product['content_tpl'],
        'price_type' => $tool_product['price_type'],
        'local_venue_idx' => $venue_idx,
        'local_race_bango' => $race_bango,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
        'user_point' => $user_point,
    ]);

    $title = "商品詳細";
    $title_url = $home_url . "tools/tools_detail";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("tools/tools_detail.tpl");

})();