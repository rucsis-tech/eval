<?php
//トピックス詳細

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);


    $id = 0;
    if( isset($_GET['id']) ){
        $id = $_GET['id'];
    }

    //該当するトピックスの取得
    $TopicsInfos = Info::where('type', 'topic')
        ->where('id', $id)
        ->where('publish', 1)
        ->all();

    foreach ($TopicsInfos as $TopicsInfo) {
        $TopicsInfo->datalize();
    }

    $TopicsInfos = [];
    $Smarty->assign('TopicsInfos', $TopicsInfos);
    //var_dump($TopicsInfos);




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
        'article_id' => $id,
        //'is_login' => true,
        //'member_type' => 'free',
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "トピックス詳細";
    $title_url = $home_url . "topics/topics_detail";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("topics/topics_detail.tpl");

})();