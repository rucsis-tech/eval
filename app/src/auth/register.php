<?php
//会員登録（コード認証）

use classes\auth\AuthClass;
use classes\auth\AuthMailClass;
use classes\auth\MyAuthClass;

(function () {

    $Smarty = new SmartyClass();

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

    // コード送信先メール（未指定時はモック表示用）
    $email = isset($_GET['email']) ? trim((string)$_GET['email']) : '';
    if ($email === '') {
        $email = 'mail@example.com';
    }

    $Smarty->assign([
        'focus_header_type' => 'auth',              // header_focus.tpl: auth（P11/P12・右「× 閉じる」）| exit（P13/P19・右✕）| static（S2 等・左‹戻る）
        'register_email' => $email,                 // コード送信先メール（未指定時はモック表示用）
        // 'close_url' => '/path',                  // 任意: 閉じる／戻るの遷移先URL。未指定時は common.js で履歴戻り
    ]);

    $title = "会員登録（コード認証）";
    $title_url = $home_url . "auth/register";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);


    $Smarty->actionGET(function ($Smarty) {
        $Smarty->display("auth/register.tpl");
    });


    // -----------------------------------------------------------------------------------------------------
    //　認証コード確認実施
    // -----------------------------------------------------------------------------------------------------

    $Smarty->actionPOST(function ($Smarty) {

        try {

            $email = $_POST["email"];
            $verify_code = $_POST["verify_code"];
            $Tmp = MyAuthClass::table('auth_tmp')
                ->where('email', $email)
                ->where('type', 'IN', [MyAuthClass::TYPE_ENTRY, MyAuthClass::TYPE_VERIFY_CODE])
                ->where('created_at', '>', Model::date(-86400 * 3))
                ->first();

            if (empty($Tmp)) throw new AppException('認証コード登録がありません');

            $entry_code = $Tmp->work('verify_code');
            if ($verify_code != $entry_code) throw new AppException('認証コードが違います');

            $redirect_url = BASE_URL;

            if ($Tmp->type == MyAuthClass::TYPE_ENTRY) {
                // 新規登録
                $redirect_url = "/auth/finish";
                Model::begin();
                $work = MyAuthClass::register($email, $Tmp->hash, $email);
                Model::commit();
                $state = $work['state'] ?? '';
                $code = $work['code'] ?? '';
                // 連携なのか
                $StateHash = MyAuthClass::getTmp($state);
                if ($StateHash && $StateHash->type == AuthClass::STATE_LINK) $redirect_url = '/mypage/mypage';

            } else {
                // 既存ログイン MyAuthClass::TYPE_VERIFY_CODE
                $Exists = MyAuthClass::first('email', $email);
                if (empty($Exists)) throw new AppException('未登録メールアドレスです');

                $work = $Tmp->work();
                $code = MyAuthClass::saveTmp(MyAuthClass::TYPE_LOGIN_CODE, $email, []);
                $state = AuthMailClass::getLoginState();

            }

            if (isset($work['redirect_url'])) {
                $redirect_url = empty($work['redirect_url']) ? BASE_URL : $work['redirect_url'];
            }

            $Smarty->location($redirect_url . "?code=$code&state=$state");

        } catch (AppException $e) {

            $Smarty->assign('register_email', $email);
            $Smarty->assign('error', $e->getMessage());
            $Smarty->display("auth/register.tpl");

        }
    });

})();
