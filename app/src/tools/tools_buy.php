<?php
// 地方好走確率 — ポイント購入（確認画面から POST → 商品詳細へリダイレクト）

$Smarty = new SmartyClass();
$Smarty->actionPOST(function ($Smarty) {

    $uid = $Smarty->Member->uid ?? '';

    $tool_type = isset($_POST['tool_type']) ? (string)$_POST['tool_type'] : '';
    $tool_id = isset($_POST['tool_id']) ? (string)$_POST['tool_id'] : '';
    $buy_scope = isset($_POST['buy_scope']) ? (string)$_POST['buy_scope'] : '';
    $venue = isset($_POST['venue']) ? (int)$_POST['venue'] : 0;
    $race_number = isset($_POST['r']) ? (int)$_POST['r'] : 1;
    $rc = isset($_POST['rc']) ? (string)$_POST['rc'] : '';

    $return_params = [
        'tool_type' => $tool_type,
        'tool_id' => $tool_id,
        'venue' => $venue,
        'r' => $race_number,
    ];
    if ($rc !== '') {
        $return_params['rc'] = $rc;
    }
    $return_query = http_build_query($return_params);

    $return_url = '/tools/tools_detail?' . $return_query;

    if ($tool_type === '' || $tool_id === '' || $buy_scope === '') {
        $Smarty->location('/tools/tools_top');
    }

    if (empty($uid)) {
        $Smarty->location('/auth/login?redirect_url=' . rawurlencode($return_url));
    }

    $Day = Model::table('race_day')->first('day', $tool_id);
    if (empty($Day)) {
        $Smarty->location($return_url);
    }
    $local_list = $Day->work('local_list', []);
    if ($buy_scope === 'ALL') {
        if (!isset($local_list['ALL'])) {
            $Smarty->location($return_url);
        }
        $kaisai = 'ALL';
    } elseif (preg_match('/^\d{2}$/', $buy_scope) && isset($local_list[$buy_scope])) {
        $kaisai = $buy_scope;
    } else {
        $Smarty->location($return_url);
    }

    try {
        ToolLocal::buy($uid, $tool_id, $kaisai);
    } catch (Exception $e) {
        if (str_contains($e->getMessage(), 'ポイントが足りません')) {
            $Smarty->location('/settle/settle_point');
        }
        $Smarty->location($return_url);
    }

    $Smarty->location($return_url);

});