<?php
//商品詳細

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    $tool_type = "";
    $tool_id = "";
    if( isset($_GET['tool_type']) ){
        $tool_type = $_GET['tool_type'];
    }
    if( isset($_GET['tool_id']) ){
        $tool_id = $_GET['tool_id'];
    }

    if ( empty($tool_type) || empty($tool_id)  ) {
        header("Location: /");
        exit();
    }


    //攻略ツールの一覧を取得
    $now_date = date("Y-m-d H:i:s");
    $now_ymd = date("Ymd");
    //$now_ymd = "20261220";デバッグ用
    //tools_listを今後は取得予定（ひとまずダミー）
    //最終的には「tool_type」と「tool_id」で抽出する
    $tools_list = [];

    if ($ENV != "RELEASE") {

        $tools_list = array (
            "tool_genre" => "eval_local",
            "tool_icon" => "horse_racing",
            "tool_title" => "地方競馬 好走確率",
            "tool_title_en" => "LOCAL RACING",
            "tool_text" => "開催全場・全レースの勝利確率と複勝確率（前日公開値・補正なし）",
            "kaisai_code" => "20261220",
            "kaisai_info" => "", //あとから挿入
            "need_point" => 300,
            "extra" => "point_only",
            "extra_text" => "会員無料",
            "is_new" => false,
            "is_open" => false,
            "ambassador_name" => "Eval公式",
            "start_at" => "2026-12-19 20:00:00",
        );

        //タイトル表示を調整
        $tools_list["tool_title"] .= "（" . date("m/d", strtotime($tools_list["kaisai_code"])) . "）";
        if ( strtotime($now_date) > strtotime($tools_list["start_at"]) ) {
            $tools_list["is_open"] = true;
        }


    }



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

    // ※商品ID
    $id = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
    // ※表示確認用
    if ($id === '') {
        $id = 't303';
    }

    $Smarty->assign([
        'tool_id' => $id,
        //'gnav_active' => 'tools',
        //'member_type' => 'free',
        //'is_login' => true,
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "商品詳細";
    $title_url = $home_url . "tools/tools_detail";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("tools/tools_detail.tpl");

})();