<?php
//WIN5的中確率算出

require_once __DIR__ . '/win5_common.php';

(function () {

    $Smarty = new SmartyClass();

    $ENV = config('APP_ENV');
    $Smarty->assign('ENV', $ENV);

    //引数として開催日コードを取得
    if( empty($_GET['code']) ){
        //開催日コードが無い場合にデフォルトの開催日コードを採用する
        $kaisai_days_base = Race::getKaisaiDays();
        $kaisai_day = $kaisai_days_base[0] ?? '';
        $kaisai_list_base = $kaisai_day !== '' ? Race::getKaisaiList($kaisai_day) : [];
    }else{
        $kaisai_day = trim((string) $_GET['code']);
        if (strlen($kaisai_day) === 8 && ctype_digit($kaisai_day)) {
            $kaisai_day = substr($kaisai_day, 0, 4) . '-'
                . substr($kaisai_day, 4, 2) . '-'
                . substr($kaisai_day, 6, 2);
        }
        $kaisai_list_base = Race::getKaisaiList($kaisai_day);
    }
    //var_dump($kaisai_list_base);

    $baba_labels = ['情報なし', '良', '稍重', '重', '不良'];

    //win5のあるレースを抽出
    $win5_list = [];
    $win5_races = [];
    // win5_list は一覧用、win5_races は画面描画（race_joho・出走馬）
    foreach ( $kaisai_list_base as $kaisai_item ) {
        $kaisai_info = is_array($kaisai_item->info ?? null) ? $kaisai_item->info : [];
        foreach ( $kaisai_item->races as $race ) {
            //var_dump($race->info);
            $ri = is_array($race->info ?? null) ? $race->info : [];
            if (($ri['win5'] ?? 0) != 1) {
                continue;
            }

            $win5_list[] = $race;

            $race_code = (string) ($race->race_code ?? '');
            $current_jyo = strlen($race_code) >= 10 ? substr($race_code, 8, 2) : '';

            $jyo_name = trim($ri['keibajo'] ?? $kaisai_info['keibajo'] ?? (Race::PLACES[$current_jyo] ?? ''));
            $race_bango = (int) ($ri['race_bango'] ?? 0);
            if ($race_bango === 0 && strlen($race_code) >= 2) {
                $race_bango = (int) substr($race_code, -2);
            }
            $track = (string) ($ri['track'] ?? '');
            $kyori = (int) ($ri['kyori'] ?? 0);
            $course_label = $track . ($kyori > 0 ? $kyori . 'm' : '');

            $baba_code = (int) ($ri['baba_code'] ?? 0);
            if ($baba_code === 0) {
                $baba_text = trim((string) ($ri['baba'] ?? ''));
                if ($baba_text !== '') {
                    $flip = array_flip($baba_labels);
                    $baba_code = $flip[$baba_text] ?? 0;
                }
            }
            if ($baba_code === 0) {
                if ($track === '芝' && isset($kaisai_info['baba_shiba_code'])) {
                    $baba_code = (int) $kaisai_info['baba_shiba_code'];
                } elseif (str_contains($track, 'ダ') && isset($kaisai_info['baba_dirt_code'])) {
                    $baba_code = (int) $kaisai_info['baba_dirt_code'];
                } elseif ($track === '芝' && !empty($kaisai_info['baba_shiba'])) {
                    $flip = array_flip($baba_labels);
                    $baba_code = $flip[trim($kaisai_info['baba_shiba'])] ?? 0;
                } elseif (str_contains($track, 'ダ') && !empty($kaisai_info['baba_dirt'])) {
                    $flip = array_flip($baba_labels);
                    $baba_code = $flip[trim($kaisai_info['baba_dirt'])] ?? 0;
                }
            }
            $going = $baba_labels[$baba_code] ?? $baba_labels[0];

            $hasso_raw = (string) ($ri['hasso_jikoku'] ?? '');
            $hasso = simulation_hasso_display($hasso_raw);
            $hasso_sort_key = simulation_hasso_sort_key($hasso_raw);

            $race_joho = [
                'jyo_name' => $jyo_name,
                'race_bango' => $race_bango,
                'kyosomei' => trim((string) ($ri['kyosomei'] ?? '')),
                'course_label' => $course_label,
                'going' => $going,
                'hasso' => $hasso,
            ];

            $uma_list = $race_code !== '' ? Race::getUmaList($race_code) : [];
            if (!is_array($uma_list)) {
                $uma_list = [];
            }
            if ($race_code !== '') {
                simulation_win5_merge_basedata_a($uma_list, $race_code);
            }

            $stepper_race = $jyo_name !== ''
                ? $jyo_name . $race_bango . 'R'
                : (string) $race_bango . 'R';

            $win5_races[] = [
                'race_code' => $race_code,
                'race_bango' => $race_bango,
                'hasso_sort_key' => $hasso_sort_key,
                'race_joho' => $race_joho,
                'uma_list' => $uma_list,
                'stepper_race' => $stepper_race,
            ];
        }
    }

    usort($win5_list, 'simulation_win5_compare_race_objects');
    usort($win5_races, 'simulation_win5_compare_races_row');

    $win5_all_results_open = simulation_win5_all_races_result_open($win5_list);
    $win5_is_subsc = (($Smarty->Member->member_type ?? Member::MEMBER_TYPE_GUEST) === Member::MEMBER_TYPE_SUBSC);
    $win5_can_view_horse_probs = $win5_is_subsc || $win5_all_results_open;
    $win5_hit_probs_by_race = [];
    if ($win5_can_view_horse_probs) {
        foreach ($win5_races as $wr) {
            $win5_hit_probs_by_race[] = simulation_win5_build_hit_probs_by_umaban($wr['uma_list'] ?? []);
        }
    }

    //var_dump($win5_list);
    $Smarty->assign('win5_list', $win5_list);
    $Smarty->assign('win5_can_view_horse_probs', $win5_can_view_horse_probs);
    $Smarty->assign('win5_all_results_open', $win5_all_results_open);
    $Smarty->assign('win5_races', $win5_races);
    $Smarty->assign('win5_race_count', count($win5_races));

    $win5_stepper_meta = array_map(static function ($wr) {
        return ['name' => $wr['stepper_race']];
    }, $win5_races);
    $Smarty->assign(
        'win5_stepper_meta_json',
        json_encode($win5_stepper_meta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
    );

    $win5_deadline_hasso = '';
    if (!empty($win5_list)) {
        $first_ri = is_array($win5_list[0]->info ?? null) ? $win5_list[0]->info : [];
        $win5_deadline_hasso = simulation_win5_sale_deadline_display($first_ri['hasso_jikoku'] ?? '');
    }
    $Smarty->assign('win5_deadline_hasso', $win5_deadline_hasso);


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
        'gnav_active' => 'sim',
        'today_hit_count' => $hit_count,
        'mypage_active' => false,
    ]);

    $title = "WIN5的中確率算出";
    $title_url = $home_url . "simulation/sim_win5";
    $Smarty->assign('title', $title);
    $Smarty->assign('title_url', $title_url);
    $Smarty->display("simulation/sim_win5.tpl");

})();