<?php
//会員登録（入力）

use classes\auth\MyAuthMailClass;

(function () {


    $Smarty = new SmartyClass();
    // 認証方法選択

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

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
        'focus_header_type' => 'auth',  // header_focus.tpl: auth（P11/P12・右「× 閉じる」）| exit（P13/P19・右✕）| static（S** 静的ページ・左‹戻る）
        // 'close_url' => '/path',      // 任意: 閉じる／戻るの遷移先URL。未指定時は common.js で履歴戻り /
    ]);

    $title = "会員登録（入力）";
    $title_url = $home_url . "auth/entry";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);

    $redirect_url = $_REQUEST['redirect_url'] ?? BASE_URL;
    $Smarty->assign('redirect_url', $redirect_url);


    $Smarty->actionGET(function ($Smarty) {

        // 選択及びメールアドレスボックス表示

        $Smarty->assign('client_id', $_GET['client_id'] ?? ''); // 連携判別
        $Smarty->assign('state', $_GET['state'] ?? ''); // 連携判別
        $Smarty->display("auth/entry.tpl");

    });


    $Smarty->actionPOST(function ($Smarty) {

        // メールアドレス受け取り、送信

        try {
            // アドレスチェック
            $email = $_POST["email"] ?? null;
            $state = $_POST["state"] ?? '';
            $checked = MailRucsisClass::checkAddress($email);
            if ($checked !== true) throw new Exception($checked);

            // 送信
            $MyAuthMail = new MyAuthMailClass(App::mail());
            $MyAuthMail->entryVerifyCodeMail($email, ['state' => $state]);

            $q = http_build_query(['email' => $email]);
            $Smarty->location("/auth/register?{$q}");

        } catch (AppException $e) {

            prex($e->getMessage());

            $Smarty->assign('message', $e->getMessage());
            $Smarty->display('auth/entry.tpl');

        }

    });

})();
