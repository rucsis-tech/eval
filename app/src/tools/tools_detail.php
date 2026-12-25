<?php
// 商品詳細（攻略ツール）

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    // 一覧・TOP からは tool_type / tool_id で遷移（本番は DB で商品を特定）
    $tool_type = isset($_GET['tool_type']) ? (string)$_GET['tool_type'] : '';
    $tool_id = isset($_GET['tool_id']) ? (string)$_GET['tool_id'] : '';

    if ($tool_type === '' || $tool_id === '') {
        header('Location: /');
        exit();
    }

    // 攻略ツール商品（非 RELEASE ではダミー。RELEASE は今後 API／DB 化）
    $now_date = date('Y-m-d H:i:s');
    $tool_product = null;

    if ($ENV !== 'RELEASE') {
        $tool_product = [
            'tool_genre' => 'eval_local',
            'tool_icon' => 'horse_racing',
            'tool_title' => '地方競馬 好走確率',
            'tool_title_en' => 'LOCAL RACING',
            'tool_text' => '開催全場・全レースの勝利確率と複勝確率（前日公開値・補正なし）',
            'kaisai_code' => '20261220',
            'kaisai_info' => '',
            'need_point' => 300,
            'extra' => 'point_only',
            'extra_text' => '会員無料',
            'is_new' => false,
            'is_open' => false,
            'ambassador_name' => 'Eval公式',
            'start_at' => '2026-12-19 20:00:00',
            'content_tpl' => 'local', // ①地方 好走確率
            'price_type' => 'freebie',  // モック段階は全場無料・表示制限なし
        ];
        $tool_product['tool_title'] .= '（' . date('m/d', strtotime($tool_product['kaisai_code'])) . '）';
        if (strtotime($now_date) > strtotime($tool_product['start_at'])) {
            $tool_product['is_open'] = true;
        }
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