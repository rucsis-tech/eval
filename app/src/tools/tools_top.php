<?php
//おすすめ攻略ツール

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    $now_date = date("Y-m-d H:i:s");
    $now_ymd = date("Ymd");
    //$now_ymd = "20261220";デバッグ用

    $tool_id = "20261229";

    //該当日（$tool_id）全CSVデータ取得
    $local_race_datas = ToolLocal::defaultRaceQuery($tool_id)->all();
    foreach ($local_race_datas as $item) {
        $item->datalize();
    }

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


    //開催場所ごとの必要ポイント取得
        $race_day = Model::table('race_day')->first('day', $tool_id);
        $need_point_base = json_decode($race_day->work, true);
        $need_point_local = [];
        foreach ($place_list as $key => $value) {
            $need_point_local[$value['place_name']] = $need_point_base['local_list'][$value['place_code']];
        }
        $need_point_local['ALL'] = $need_point_base['local_list']['ALL'];
        $Smarty->assign('need_point_local', $need_point_local);
        //var_dump($need_point_local['ALL']);
        //exit();


    //tools_listを今後は取得予定（ひとまずダミー）
    $tools_list = [];
    if ($ENV != "RELEASE") {
        $tools_list = array (
            array (
                "tool_genre" => "eval_local",
                "tool_icon" => "horse_racing",
                "tool_title" => "地方競馬 好走確率",
                "tool_title_en" => "LOCAL RACING",
                "tool_text" => "開催全場・全レースの勝利確率と複勝確率（前日公開値・補正なし）",
                "kaisai_code" => $tool_id,
                "need_point" => $need_point_local['ALL'],
                "extra" => "point_only",
                "extra_text" => "会員無料",
                "is_new" => true,
                "is_open" => false,
            ),
            /*
            array (
                "tool_genre" => "eval_local",
                "tool_icon" => "night",
                "tool_title" => "地方競馬 好走確率",
                "tool_title_en" => "LOCAL RACING",
                "tool_text" => "開催全場・全レースの勝利確率と複勝確率（前日公開値・補正なし）",
                "kaisai_code" => "20261221",
                "need_point" => 300,
                "extra" => "subsc_free",
                "extra_text" => "会員無料",
                "is_new" => false,
                "is_open" => false,
            ),
            */
        );

        foreach ($tools_list as $key => $item) {
            if ($item["kaisai_code"] == $now_ymd) {
                $tools_list[$key]["is_new"] = true;
                $tools_list[$key]["tool_title"] .= "（本日" . date("m/d", strtotime($item["kaisai_code"])) . "）";
            }else{
                if (date("Ymd", strtotime($item["kaisai_code"])) == date("Ymd", strtotime($now_ymd) + 86400)) {
                    $tools_list[$key]["tool_title"] .= "（明日" . date("m/d", strtotime($item["kaisai_code"])) . "）";
                }else{
                    $tools_list[$key]["tool_title"] .= "（" . date("m/d", strtotime($item["kaisai_code"])) . "）";
                }
            }

            if (strtotime($now_date) > strtotime($item["kaisai_code"]) - 4 * 3600) {
                $tools_list[$key]["is_open"] = true;
            }else{
                if ($ENV != "RELEASE") {
                    $tools_list[$key]["is_open"] = true;
                }
            }
        }
    }

    $Smarty->assign('tools_list', $tools_list);
    //var_dump( $tools_list);


    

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
        'gnav_active' => 'tools',
        //'member_type' => 'guest',
        //'is_login' => false,
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "おすすめ攻略ツール";
    $title_url = $home_url . "tools/tools_top";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("tools/tools_top.tpl");

})();