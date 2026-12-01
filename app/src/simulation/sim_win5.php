<?php
//WIN5的中確率算出

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //引数として開催日コードを取得
    if( empty($_GET['code']) ){
        //開催日コードが無い場合にデフォルトの開催日コードを採用する
        $kaisai_days_base = Race::getKaisaiDays();
        $kaisai_list_base = Race::getKaisaiList($kaisai_days_base[0]);
        $kaisai_day = $kaisai_days_base[0];
    }else{
        $kaisai_day = $_GET['code'];
        $kaisai_list_base = Race::getKaisaiList($kaisai_day);
    }
    //var_dump($kaisai_list_base);

    //win5のあるレースを抽出
    $win5_list = [];
    foreach ( $kaisai_list_base as $item ) {
        foreach ( $item->races as $race ) {
            //var_dump($race->info);
            if ($race->info["win5"] == 1) {
                $win5_list[] = $race;
            }
        }
    }
    //var_dump($win5_list);
    $Smarty->assign('win5_list', $win5_list);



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
        'gnav_active' => 'sim',
        'member_type' => 'guest',
        'is_login' => false,
        'user_point' => 7777,
        'today_hit_count' => 14,
        'mypage_active' => false,
    ]);

    $title = "WIN5的中確率算出";
    $title_url = $home_url . "simulation/sim_win5";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("simulation/sim_win5.tpl");

})();