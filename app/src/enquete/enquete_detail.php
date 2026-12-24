<?php
//アンケート詳細（回答）

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    header("Location: /");
    exit();


    //会員情報取得
    //確認用に一旦封鎖
    /*
    $uid = $Smarty->Member->uid; //会員ID
    if ($uid == 0) {
        $Smarty->location('/auth/login?redirect_url=' . urlencode($_SERVER['REQUEST_URI']));
    }
    */
    $uid = "GGGGGG"; //デバッグ確認用

    $id = isset($_REQUEST["id"]) ? $_REQUEST["id"] : 0;

    //回答状況の取得
    $answered = 0;
    $table = App::logDB('enquete');
    $Exists = Enquete::table($table)
        ->where('uid', $uid)
        ->where('enquete_id', $id)
        ->first();
    if ($Exists) {
        $answered = 1;
    };
    $Smarty->assign('answered', $answered);
    //var_dump($answered);


    $Enquete = [];
    $questions = [];
    $get_score = "";
    $Answers = [];

    if ($id != 0) {

            $now = date("Y-m-d H:i:s");
            $week_text = ['(日)','(月)','(火)','(水)','(木)','(金)', '(土)'];

            $Enquete = Enquete::getDefaultQuery()
              ->where('id', $id)
              ->first();

            if (!empty($Enquete)) {

                $Enquete->datalize();

                    if ($Enquete->start_at) {
                        $week_start = date('w', strtotime($Enquete->start_at) );
                        $Enquete->start_text = date('Y/m/d', strtotime($Enquete->start_at) ). $week_text[$week_start]. date('H:i', strtotime($Enquete->start_at) );
                    } else {
                        $Enquete->start_text = '';
                    }
                    $week_end = date('w', strtotime($Enquete->end_at) );
                    $Enquete->end_text = date('Y/m/d', strtotime($Enquete->end_at) ). $week_text[$week_end]. date('H:i', strtotime($Enquete->end_at) );

                    // 回答済み取得
                    $Answers = Enquete::table(App::logDB('enquete'))->where('enquete_id', $id)->where('uid', $uid)->all();
                    $questions = $Enquete->questions;

                if ( strtotime($Enquete->end_at) < strtotime( $now ) ) {
                    $Enquete->qq_end = 1;
                }else{
                    $Enquete->qq_end = 0;
                }

                if ($Enquete->status != "open" || strtotime($Enquete->start_at) > strtotime( $now )) {
                    $Enquete = [];
                    $questions = [];
                }

           }

    }

    $Smarty->assign('Enquete', $Enquete);
    $Smarty->assign('questions', $questions);
    //var_dump($Enquete);
    //var_dump($questions[0]["selects"]);

    //結果表示があった場合の結果取得
    $ResultData = [];
    if (!empty($Enquete)) {
        if ($Enquete->publish == 1) {
            $result_table = App::logDB('enquete');
            $result_data = Enquete::table($result_table)
            ->where('enquete_id', $id)
            ->all();

            $result_all_count = count($result_data);

            //回答集計
            for ($c=0; $c<count($questions[0]["selects"]); $c++) {
                $ResultData[$c]["result_count"] = 0;
                $ResultData[$c]["selects"] = $questions[0]["selects"][$c]["option"];
                for ($i=0; $i<$result_all_count; $i++) {
                    if ( $result_data[$i]->result == $c+1 ) {
                        $ResultData[$c]["result_count"] = $ResultData[$c]["result_count"] + 1;
                    }
                }
            }

            //パーセントで計算
            for ($c=0; $c<count($questions[0]["selects"]); $c++) {
                if ($result_all_count > 0) {
                    $ResultData[$c]["result_percent"] = number_format( $ResultData[$c]["result_count"] / $result_all_count * 100 , 1);
                }else{
                    $ResultData[$c]["result_percent"] = 0;
                }
            }

            //var_dump($ResultData);

        }
    }
    $Smarty->assign('ResultData', $ResultData);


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

    // アンケートID　仮でデフォルト1にしておく
    $id = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
    if ($id === '') {
        $id = '1';
    }

    $Smarty->assign([
        'survey_id' => $id,
        'is_login' => true,
        'member_type' => 'free',
        'user_point' => 7777,
        'today_hit_count' => 14,
        'mypage_active' => false,
    ]);

    $title = "アンケート詳細（回答）";
    $title_url = $home_url . "enquete/enquete_detail";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("enquete/enquete_detail.tpl");

})();