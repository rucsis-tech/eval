<?php

// 任意ユーザーの追加その他

use classes\auth\AuthMailClass;
use classes\auth\MyAuthClass;

$Smarty = new SmartyClass();
$Smarty->action(function (SmartyClass $Smarty) {

    if (!App::isLocal()) throw new Exception('LOCAL以外では実行できません');

    $commands = $_GET;

    User::begin();

    // ----------------------------------------------------------------
    // 管理者追加

    $email = trim($commands['e'] ?? '');
    if (empty($email)) throw new Exception('emailを指定してください(e=*)');

    $Base = MyAuthClass::first('email', $email);
    if (!empty($Base)) throw new Exception("ユーザー({$email})はすでに存在します");

    if (empty($commands['p'])) throw new Exception('パスワードを指定してください(p=*)');

    $pw = trim($commands['p']);
    $Admin = Admin::create($email, $pw);

    echo $email . ' - ' . $pw . '<br>';

    // ----------------------------------------------------------------
    // 全権限追加

    $Base = MyAuthClass::first('email', $email);
    $Base->setPassword($pw);

    $guid = AuthMailClass::makeGUID($Base->gid);
    echo "guid:$guid\n";
    $Admin = Admin::getByGUID($guid);
    if ($Admin) {
        $Admin->addAllAuth();
    } else {
        throw new Exception("見つかりません:$guid");
    }


    User::commit();


});








