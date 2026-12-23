<?php
//お問い合わせ送信

(function () {
    $Smarty = new SmartyClass();
    $Member = User::getLoginUser();
    $Mail = new MailRucsisClass();

    $login_url = BASE_URL;


    if ( empty($_REQUEST['email']) || empty($_REQUEST['type']) || empty($_REQUEST['body']) ) {
        $Smarty->location("/inquiry/form");
    }

    $email = strip_tags($_REQUEST['email'] ?? '');
    $type = strip_tags($_REQUEST['type'] ?? '');
    $body = strip_tags($_REQUEST['body'] ?? '');
    $name = ''; // ない

    $data = [
        'email' => $email,
        'from_name' => 'Eval Support',
        'from_address' => 'support@eval-mode.com',
        'login_url' => $login_url,
        'お問い合わせ：ユーザーメール' => $email,
        'お問い合わせ：内容' => $body,
        'お問い合わせ：カテゴリー' => strip_tags($_REQUEST['type'] ?? ''),
        'お問い合わせ：code' => $Member->uid ?? 'NON MEMBER',
    ];

    // 連投チェック
    $logDB = App::logDB();
    $last = Model::from("{$logDB}.access_log")
        ->orderBy('id', 'DESC')
        ->where('kind', 'LIKE', 'inquiry%')
        ->first();
    // 10sec以内連投禁止
    if ($last && strtotime($last->created_at) > time() - 10) {
        if ($last->uniq == AppLog::getUIP()) {
            $Smarty->location("/inquiry/form");
        }
    }


    // SPAM特定除け
    $ip = AppLog::getUIP();
    $words = [];
    $Filters = Model::table('app_conf')->where('category', 'spam')->all();
    foreach ($Filters as $Filter) {
        $words = array_merge($words, explode(',', $Filter->name));
        $words = array_merge($words, explode(',', $Filter->json));
    }
    foreach ($words as $word) {
        if (str_contains($body, $word) || str_contains($name, $word)) {
            AppLog::log($data, 'inquiry-spam-filter');
            header("HTTP/1.1 400 Bad Request");
            echo "<html lang=\"ja\"><h3>400 Bad Request</h3></html>";
            exit;
        }
        if ($ip == $word) {
            AppLog::log($data, 'inquiry-spam-ip');
            header("HTTP/1.1 400 Bad Request");
            echo "<html lang=\"ja\"><h3>400 Bad Request</h3></html>";
            exit;
        }
    }

    // DBへ保存
    AppLog::log($data, 'inquiry');

    // 確認メール送信

    $Mail->sendMail('Inquiry', $data);

    // 運営に通知メール送信
    $data['email'] = config('SUPPORT_MAIL_ADDRESS');
    $res = $Mail->sendMail('InquiryInfo', $data);


    $Smarty->assign('Member', $Member);
    AppLog::location("/inquiry/thanks");

})();