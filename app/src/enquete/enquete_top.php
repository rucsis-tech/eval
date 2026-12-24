<?php
//アンケート一覧

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    header("Location: /");
    exit();


    $now = date("Y-m-d H:i:s");

    $week_text = ['(日)','(月)','(火)','(水)','(木)','(金)', '(土)'];

    //アンケート情報取得
    $EnqueteList = [];
    $EnqueteList = Enquete::getDefaultQuery()
      ->where('status','IN', ['open','closing'])
      ->all();

    //var_dump($EnqueteList);

    if ( !empty($EnqueteList) ) {

            foreach ($EnqueteList as $enc) {
                $enc->datalize();
            }

            for($i=0; $i<count($EnqueteList); $i++) {
                if ( $EnqueteList[$i]->status != "ready" &&  $EnqueteList[$i]->status != "end") {
                    $week_start = date('w', strtotime($EnqueteList[$i]->start_at) );
                    $EnqueteList[$i]->start_text = date('Y/m/d', strtotime($EnqueteList[$i]->start_at) ). $week_text[$week_start]. date('H:i', strtotime($EnqueteList[$i]->start_at) );
                    $week_end = date('w', strtotime($EnqueteList[$i]->end_at) );
                    $EnqueteList[$i]->end_text = date('Y/m/d', strtotime($EnqueteList[$i]->end_at) ). $week_text[$week_end]. date('H:i', strtotime($EnqueteList[$i]->end_at) );
                    if ( strtotime($EnqueteList[$i]->end_at) < strtotime( $now ) ) {
                        $EnqueteList[$i]->qq_end = 1;
                    }else{
                        $EnqueteList[$i]->qq_end = 0;
                    }
                    if ( strtotime($EnqueteList[$i]->start_at) < strtotime( $now ) ) {
                        $EnqueteList[$i]->qq_start = 1;
                    }else{
                        $EnqueteList[$i]->qq_start = 0;
                    }
                }
            }

            
            $start_at = array_column($EnqueteList, 'start_at');
            array_multisort($start_at, SORT_DESC, $EnqueteList);
            
            //var_dump($EnqueteList);
    }

    $Smarty->assign('EnqueteList', $EnqueteList);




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
        'is_login' => true,
        'member_type' => 'free',
        'user_point' => 7777,
        'today_hit_count' => 14,
        'mypage_active' => false,
    ]);

    $title = "アンケート一覧";
    $title_url = $home_url . "enquete/enquete_top";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("enquete/enquete_top.tpl");

})();