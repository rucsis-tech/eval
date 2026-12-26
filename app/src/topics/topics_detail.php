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

    //初期リリース用コンテンツ
    $TopicsInfos = array(
        'id' => 2,
        'category' => 'ニュース',
        'title' => '✨｜プレ体験会｜Evalサブスク会員限定｜新サービス『Eval Mode』プレ体験会を実施中',
        'start_at' => '2026-12-25 18:00',
        'end_at' => '2027-01-01',
        'content' => '全出走馬の好走確率、リアルタイム期待値、ほかの券種の的中確率まで。正式公開前のEval Modeを、Evalサブスク会員の皆さまにひと足早くお試しいただけます。',
        'hero_image' => '/images/topics/id2_header.png',
        'hero_image_alt' => 'Eval Mode プレ体験会',
        'hero_image_description' => '全出走馬の好走確率、リアルタイム期待値、ほかの券種の的中確率まで。正式公開前のEval Modeを、Evalサブスク会員の皆さまにひと足早くお試しいただけます。',
        'content' => '
            <p>新サービス「Eval Mode」の正式公開に先立ち、"Evalサブスク会員の皆さま"を対象に、プレ体験会を実施しています。期間中は、Eval Modeの主な機能をひと足早くお試しいただけます。</p>
            <h2>Eval Modeとは</h2>
            <p>Eval Modeは、全出走馬の好走確率と期待値を可視化する、Evalの新しいサービスです。
            「どの馬が、どのくらいの確率で好走するのか」を数字で確認でき、オッズの動きに合わせて変わる期待値も、リアルタイムでチェックできます。
            さらにシミュレーションを使えば、馬連や3連複など、気になる買い目の的中確率まで確かめられます。ご自身の予想の土台としてお使いください。
            </p>
            <h2>プレ体験会で試せること</h2>
            <p>1. 全出走馬の好走確率 各レースの全出走馬について、勝利確率と複勝確率を算出し、一覧で表示します。
            確率はレースの前日に公開し、発走の約30分前に最終の値へ更新されます。</p>
            <img src="/images/topics/id2_content1.png" alt="全出走馬の好走確率" width="100%">
            <p>2. リアルタイム期待値 好走確率とオッズから、単勝の期待値をリアルタイムで表示します。
            期待値が100%を超える馬には「妙味」のマークが付き、人気と確率のズレがひと目で分かります。</p>
            <img src="/images/topics/id2_content2.png" alt="リアルタイム期待値" width="100%">
            <p>3. 的中確率シミュレーション 出馬表の「シミュレーション」を押すと、馬連・馬単・ワイド・3連複・3連単といった、ほかの券種の的中確率も確認できます。
            買い方（流し・ボックス・フォーメーション）を選ぶと、買い目ごとの的中確率を表示します。</p>
            <img src="/images/topics/id2_content3.png" alt="的中確率シミュレーション" width="100%">
            <br>
            <h2>開催概要</h2>
            <p>- 対象：Evalサブスク会員の方</p>
            <h2>ご意見をお聞かせください</h2>
            <p>プレ体験会は、正式公開に向けて使い勝手を確かめるための期間です。お気づきの点やご要望がありましたら、お問い合わせフォームからお寄せください。</p>
            <p class="a-note">
            ※ プレ体験会のため、機能・表示・数値は予告なく変更になる場合があります。<br>
            ※ 好走確率・期待値は予想の参考情報であり、的中や利益を保証するものではありません。馬券の購入は、20歳以上の方がご自身の判断と責任で行ってください。<br>
            </p>
            ',
    );
    
    //$TopicsInfos = [];

    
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