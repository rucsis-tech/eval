<?php

$Smarty = new SmartyCMSClass();

// --------------------------------------------------
// 新規　
if (isset($_POST['insert'])) {
    $Smarty->auth('ContentAdd', 'recommend');
    $id = Info::insert([
        'type' => Info::TYPE_MODAL,
        'title' => '新規',
        'publish'=>1,
    ]);
    $Smarty->location('/cms/modal/edit?id=' . $id);
}
// --------------------------------------------------
// 削除
if (isset($_REQUEST['closed'])) {
    $Smarty->auth('ContentDel', 'recommend');
    $Item = Info::first($_REQUEST['closed']);
    $Item->save(['publish' => 0]);
}

// --------------------------------------------------
// 一覧表示
$Smarty->auth('ContentList', 'recommend');
$List = Info::where('type', Info::TYPE_MODAL)
    ->orderBy('start_at', 'DESC')
    ->leftJoin('image', 'image.id=image_id')
    ->select(['info.*', 'image.src AS image_path'])
    ->all();
foreach ($List as $Item) {
    Info::cast($Item)->datalize();
}

$Smarty->assign('MODAL_STATUS', Info::MODAL_STATUS);
$Smarty->assign('MODAL_PAGES', Info::MODAL_PAGES);

$Smarty->assign('List', $List);
$Smarty->displayCMS("modal/index.tpl");