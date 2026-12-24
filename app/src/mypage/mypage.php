<?php
//マイページ

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);
    //var_dump($Smarty->Member);

    if (empty($Smarty->Member->uid)) {
        $Smarty->location('/auth/login');
    }

    //SNS連携状態
    $user_auths = User::logined()->getAuths();
    $auth = User::logined()->provider;
    $is_Mail = 0;
    $is_LINE = 0;
    $is_Google = 0;
    $is_X = 0;
    foreach ($user_auths as $user_auth) {
        if ($user_auth->provider == \classes\auth\AuthMailClass::$provider) $is_Mail = 1;
        if ($user_auth->provider == \classes\auth\AuthLineClass::$provider) $is_LINE = 1;
        if ($user_auth->provider == \classes\auth\AuthGoogleClass::$provider) $is_Google = 1;
        if ($user_auth->provider == \classes\auth\AuthXClass::$provider) $is_X = 1;
    }

    $Smarty->assign('auth', $auth);
    $Smarty->assign('is_Mail', $is_Mail);
    $Smarty->assign('is_LINE', $is_LINE);
    $Smarty->assign('is_Google', $is_Google);
    $Smarty->assign('is_X', $is_X);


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
        //'is_login' => true,                         // false: ヘッダー「ログイン」／true: 「マイページ」
        'mypage_active' => true,                    // true: ヘッダー .icon-mypage に is-active
        //'member_type' => 'free',                    // guest | free | subsc（モックの会員状態トグルは JS 側）
        //'user_point' => 7777,
        'today_hit_count' => $hit_count,
    ]);

    $Smarty->assign([
        'nCampaign' => $Smarty->Member->json('distribute_work', 'nCampaign'),
        'nRace' => $Smarty->Member->json('distribute_work', 'nRace'),
        'nPoint' => $Smarty->Member->json('distribute_work', 'nPoint'),
    ]);    
    
    $title = "マイページ";
    $title_url = $home_url . "mypage/mypage";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("mypage/mypage.tpl");

})();