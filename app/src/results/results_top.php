<?php
//的中実績

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //的中実勢（速報データ）を全取得
    $now_date = date('Y-m-d');
    $NewsInfos_base = Info::where('type', 'news')
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($NewsInfos_base as $NewsInfo_base) {
            $NewsInfo_base->datalize();
    }

    //titleだけをピックアップして配列化
    $hit_data_base = [];
    for ($i=0; $i<count($NewsInfos_base); $i++) {
        $hit_data_base[] = $NewsInfos_base[$i]->title;
    }
    //var_dump($hit_data_base);


    //対象日を整理してリスト化（切り替えタブ用）
    $hit_day_list_base = [];
    for ($i=0; $i<count($hit_data_base); $i++) {
        $hit_day_list_base[] = substr($hit_data_base[$i], 0, 8);
    }
    $hit_day_list_base2 = [];
    $hit_day_list_base2 = array_values( array_unique ($hit_day_list_base) );
    //var_dump($hit_day_list_base2);

    $week = ['日', '月', '火', '水', '木', '金', '土'];
    $hit_day_list = [];
    foreach ($hit_day_list_base2 as $items) {
        $date_tmp = new DateTime($items);
        $w_tmp = $date_tmp->format('w');
        $hit_day_list[] = array (
            "display_date" => $date_tmp->format('n/j') . '(' . $week[$w_tmp] . ')',
            "kaisai_day" => $items,
            );
    }
    //var_dump($hit_day_list);


    //titleをレース名や券種と金額表示に整理してリスト化
    $hit_data_list = [];
    $start_word = "/";
    $end_word = "*";
    $place_name = array(
        '01'=>'札幌','02'=>'函館','03'=>'福島','04'=>'新潟','05'=>'東京',
        '06'=>'中山','07'=>'中京','08'=>'京都','09'=>'阪神','10'=>'小倉',
        );

    for ($i=0; $i<count($hit_data_base); $i++) {

        //レースコードを抽出
        $race_code_tmp = substr($hit_data_base[$i], 0, 16);

        //レース開催場所名を抽出
        foreach ($place_name as $key => $value) {
            if ($key === substr($race_code_tmp, 8, 2)) {
                $race_place_tmp = $value;
                break;
            }
        }

        //レース番号を抽出（数値化しているが、文字列の方が良ければintvalを外す）
        $race_num_tmp = intval(substr($hit_data_base[$i], 14, 2));

        //レース名を抽出
        $race_info_tmp = Race::table('race_info')->where('race_code', $race_code_tmp)->first();
        $race_name_tmp = $race_info_tmp->json('info', 'kyosomei');;

        //発送時刻を抽出
        $race_hasso_tmp = $race_info_tmp->json('info', 'hasso_jikoku');;

        //券種名を抽出
        $start_pos_tmp = mb_strpos($hit_data_base[$i], $start_word);
        if ($start_pos_tmp !== false) {
            $start_tmp = $start_pos_tmp + mb_strlen($start_word);
            $end_pos_tmp = mb_strpos($hit_data_base[$i], $end_word, $start_tmp);

            if ($end_pos_tmp !== false) {
                $hit_kenshu_tmp = mb_substr($hit_data_base[$i], $start_tmp, $end_pos_tmp - $start_tmp);
            }
        }

        //払戻を抽出
        $hit_pay_tmp = intval( substr(strrchr($hit_data_base[$i], $end_word), 1) );

        //最後に配列化
        $hit_date_list[] = array(
            "race_code" => $race_code_tmp,
            "kaisai_day" => substr($race_code_tmp, 0, 8),
            "race_place" => $race_place_tmp,
            "race_num" => $race_num_tmp,
            "race_name" => $race_name_tmp,
            "race_hasso" => $race_hasso_tmp,
            "hit_kenshu" => $hit_kenshu_tmp,
            "hit_pay" => $hit_pay_tmp,
            );
    }
    //var_dump($hit_date_list);


    $Smarty->assign('hit_data_list', $hit_data_list);
    $Smarty->assign('hit_day_list', $hit_day_list);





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
        'gnav_active' => 'hit',
        'member_type' => 'free',  // マイページの確認用に仮指定
        'is_login' => true,  // マイページの確認用に仮指定
        'user_point' => 7777,
        'today_hit_count' => 14,
        'mypage_active' => false,
    ]);

    $title = "的中実績";
    $title_url = $home_url . "results/results_top";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("results/results_top.tpl");

})();