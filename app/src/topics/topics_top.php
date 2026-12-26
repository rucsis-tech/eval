<?php
//トピックス一覧

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //速報リストの取得
    $now_date = date('Y-m-d');
    $NewsInfos_base = Info::where('type', 'news')
        ->where('publish', 1)
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($NewsInfos_base as $NewsInfo_base) {
            $NewsInfo_base->datalize();
    }
    //var_dump($NewsInfos_base);

    //速報内容を日付（start_at）で仕訳
    $NewsInfos_dates = [];
    $tz = new DateTimeZone('Asia/Tokyo');

    foreach ($NewsInfos_base as $value) {
        $dt = new DateTimeImmutable($value->start_at, $tz);
        $NewsInfos_dates[] = $dt->format('Y-m-d');
    }

    $NewsInfos_dates = array_values(array_unique($NewsInfos_dates));
    rsort($NewsInfos_dates);
    //var_dump($NewsInfos_dates);
    
    $week = ['日', '月', '火', '水', '木', '金', '土'];
    $NewsInfos = [];
    for ($i=0; $i<count($NewsInfos_dates); $i++) {
        $date_tmp = new DateTime($NewsInfos_dates[$i]);
        $w_tmp = $date_tmp->format('w');
        $display_date = $date_tmp->format('n/j') . '(' . $week[$w_tmp] . ')';
        $NewsInfos[$NewsInfos_dates[$i]]["display_date"] = $display_date;
    
        for ($j=0; $j<count($NewsInfos_base); $j++) {
            if ( $NewsInfos_dates[$i] == substr($NewsInfos_base[$j]->start_at, 0, 10 ) ){
                $NewsInfos[$NewsInfos_dates[$i]]["info"][] = $NewsInfos_base[$j];
            }
        }
    }

    $Smarty->assign('NewsInfos', $NewsInfos);
    //var_dump($NewsInfos);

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


    //トピックスリストの取得
    $TopicsInfos_base = Info::where('type', 'topic')
        ->where('publish', 1)
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($TopicsInfos_base as $TopicsInfo_base) {
        $TopicsInfo_base->datalize();
    }

    //初期リリース用コンテンツ
    //$TopicsInfos_base = [];
    $TopicsInfos_base = array(
        array(
            'id' => 2,
            'category' => 'ニュース',
            'title' => '✨｜プレ体験会｜Evalサブスク会員限定｜新サービス『Eval Mode』プレ体験会を実施中',
            'start_at' => '2026-12-25 18:00',
            'end_at' => '2027-01-01',
            'hero_image' => '/images/topics/id2_header.png',
            'hero_image_alt' => 'Eval Mode プレ体験会',
        ),    
    );
    $Smarty->assign('TopicsInfos', $TopicsInfos_base);
    //var_dump($TopicsInfos_base);



    //お知らせの取得
    $Infos_base = Info::where('type', 'info')
        ->where('publish', 1)
        ->orderBy('start_at', 'DESC')
        ->all();

    foreach ($Infos_base as $InfosInfo_base) {
        $InfosInfo_base->datalize();
    }
    $Smarty->assign('Infos', $Infos_base);
    //var_dump($Infos_base);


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

    // トピックスタブ　仮でデフォルトtopicsにしておく
    $tab = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'topics';
    if (!in_array($tab, ['topics', 'flash', 'info'], true)) {
        $tab = 'topics';
    }

    $Smarty->assign([
        'topics_tab' => $tab,
        //'is_login' => true,
        //'member_type' => 'free',
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "トピックス一覧";
    $title_url = $home_url . "topics/topics_top";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("topics/topics_top.tpl");

})();