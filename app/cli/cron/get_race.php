<?php
require_once __DIR__ . "/../../../bootstrap.php";

// 5分毎
// レース情報を定期的に取得する
// 結果が出ていれば的中判定を行う

$Console = new Console($argv);
$Console->action(function (Console $Console) {
    echo KeibaEx::UMA_API_URL . "\n";


    if (count($Console->argv) == 1) {
        // 3前日から2週後まで取得
        $days = [];
        for ($d = -3; $d < +14; $d++) {
            $day = date("Y-m-d", strtotime("$d day"));
            $days[$day] = $day;
        }
        $target_runtime = (App::isLocal()) ? 10 : 180;
        $target_day = date("Y-m-d");
    } else {

        // 特定日付指定で実施
        $target_day = $Console->argv[1];
        $days = [$target_day];
        $target_runtime = 3;

    }
    // 実行目標時間
    $Console->runtime_limit = $target_runtime + 30;


    // 対象日のレース情報を拾う
    $target_races = [];
    foreach ($days as $day) {
        // その日のレース一覧
        $races = KeibaEX::getRaceList($day);
        echo "DAY:$day " . count($races) . " race\n";
        usleep(500000);//0.5sec
        foreach ($races as $race_code => $race) {
            //$info = KeibaEx::extract($race_code);
            //$race_day_time = strtotime($info['day']);
            $target_races[$race_code] = $race;
        }
    }

    echo "target_races:" . count($target_races) . "\n";
    if (count($target_races) === 0) {
        echo "NO RACE EXIT\n";
        return;
    }

    // 各レース処理
    $hasso_time = time();
    $race_milli = intval(($target_runtime * 1000) / count($target_races));
    $target_milli = 0;

    foreach ($target_races as $race_code => $race) {
        echo "race:$race_code\n";
        // レース詳細・馬柱・結果取得
        $uma_list = KeibaEx::getUmabashira($race_code);
        // レース結果
        $RaceInfo = Race::cast(Race::from('race_info')->where('race_code', $race_code)->first());
        $place = Race::PLACES[$RaceInfo->place];
        $race_bango = $RaceInfo->json('info', 'race_bango');

        // BaseData用オッズ書き込み
        $hasso_time = strtotime($RaceInfo->day . " " . $RaceInfo->json('info', 'hasso_jikoku'));
        // オッズの記録 発走30分前まで記録
        if (time() < $hasso_time - 60 * 30) {
            $BaseList = BaseData::defaultUmaQuery($race_code)->all();
            foreach ($BaseList as $Base) {
                $umaban = $Base->umaban;
                $odds = $uma_list[$umaban]['odds'] ?? 0;
                $fuku_odds_min = $uma_list[$umaban]['fuku_odds_min'] ?? 0;
                $fuku_odds_max = $uma_list[$umaban]['fuku_odds_max'] ?? 0;
                if ($Base->work('odds') != $odds || $Base->work('fuku_odds_min') != $fuku_odds_min || $Base->work('fuku_odds_max') != $fuku_odds_max) {
                    $Base->work(['odds' => $odds, 'fuku_odds_min' => $fuku_odds_min, 'fuku_odds_max' => $fuku_odds_max,]);
                    $Base->saveWork();
                }
                $Base->datalize();
            }
        }


        if ($RaceInfo->result) {

            // ----------------------------------------------------------------------
            // basedata 【的中判定】

            // ２．ピックアップされた「上位６頭」分の馬番を、 「馬連」「馬単」「三連複」 「3連単」の４つの券種で「ボックス」での買い目として記録します。
            // ３．レースの結果が出るたびに、この買い目を使って「的中判定」を行い、的中があった場合は「的中実績」として記録していきます

            // また、Evalでは買い目と買い方パターンが限定されているので、以下の４種類の記録となる
            // 馬連ボックス {"selectList01":[6,7,8,9,10,11],"selectList02":[],"selectList03":[],"pattern_id":8,"race_code":""} 15点
            // 馬単ボックス {"selectList01":[6,7,8,9,10,11],"selectList02":[],"selectList03":[],"pattern_id":13,"race_code":""} 30点
            // 3連複ボックス {"selectList01":[6,7,8,9,10,11],"selectList02":[],"selectList03":[],"pattern_id":22,"race_code":""} 20点
            // 3連単ボックス {"selectList01":[6,7,8,9,10,11],"selectList02":[],"selectList03":[],"pattern_id":31,"race_code":""} 120点


            $kaime_list = $RaceInfo->judgeAll();

            foreach ($kaime_list as $kaime) {
                if (!empty($kaime['title'])) {
                    $News = Info::where('title', $kaime['title'])->first();
                    if (!$News) {
                        $rate = $kaime['payoff'] / 100;
                        $yen = ($kaime['payoff'] > 10000 ? intval($kaime['payoff'] / 10000) . '万' : '') . ($kaime['payoff'] % 10000);
                        $text = "Eval、{$place}{$race_bango}R {$kaime['ticket']}{$rate}倍<b>【{$yen}円】</b>的中！";
                        Info::insert([
                            'type' => Info::TYPE_NEWS,
                            'title' => trim($kaime['title']),
                            'start_at' => Race::date(),
                            'end_at' => '2100-01-01',
                            'priority' => 1,
                            'work' => json_encode(['content' => $text], JSON_UNESCAPED_UNICODE),
                            'closed' => 0,
                        ]);
                    }
                }
            }
        }

        $milli = (time() - $hasso_time) * 1000;
        $target_milli += $race_milli;
        if ($target_milli > $milli) {
            echo ($target_milli - $milli) . " milli sec wait\r";
            milli_sleep($target_milli - $milli);
        }

        echo "\n\n";
    }


});