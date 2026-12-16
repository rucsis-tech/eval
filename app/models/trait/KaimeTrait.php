<?php

namespace trait;



trait KaimeTrait {
    const TID_TAN_SHO = 1;  //'単勝',   // case 1'=> 単勝 1着になる馬を当てる馬券
    const TID_FUKU_SHO = 2; //'複勝',   // case 2'=> 複勝 3着までに入る馬を当てる馬券 7頭以下の場合は、2着までが的中
    const TID_WAKU_REN = 3;  //'枠連',   // case 3'=> 枠連 1着と2着になる馬の枠番号の組合せを当てる馬券
    const TID_UMA_REN = 4;  //'馬連',   // case 4'=> 馬連 1着と2着になる馬の馬番号の組合せを当てる馬券
    const TID_UMA_TAN = 5;  //'馬単',   // case 5'=> 馬単 1着と2着になる馬の馬番号を着順通りに当てる馬券
    const TID_WIDE = 6;     //'ワイド',  // case 6'=> ワイド 3着までに入る2頭の組合せを馬番号で当てる馬券
    const TID_3REN_PUKU = 7; //'3連複',   // case 7'=> 3連複 1着から3着に入る3頭の馬を選び、その馬たちが順番に関係なく3着以内に入れば的中
    const TID_3REN_TAN = 8; //'3連単',   // case 8'=> 3連単 1着、2着、3着となる馬の馬番号を着順通りに的中させる

    const VID_NONE = 0;     //'なし',
    const VID_NAGASHI = 1; // '流し',           // 1'=> 特定の馬を軸にして複数の組み合わせ
    const VID_BOX = 2;     //'ボックス',        // 2'=> いくつか選択した馬（枠）番について、その全ての組合せを購入する

    const TICKETS = [
        'なし',
        '単勝',   // case 1'=> 単勝 1着になる馬を当てる馬券
        '複勝',   // case 2'=> 複勝 3着までに入る馬を当てる馬券 7頭以下の場合は、2着までが的中
        '枠連',   // case 3'=> 枠連 1着と2着になる馬の枠番号の組合せを当てる馬券
        '馬連',   // case 4'=> 馬連 1着と2着になる馬の馬番号の組合せを当てる馬券
        '馬単',   // case 5'=> 馬単 1着と2着になる馬の馬番号を着順通りに当てる馬券
        'ワイド',  // case 6'=> ワイド 3着までに入る2頭の組合せを馬番号で当てる馬券
        '3連複',   // case 7'=> 3連複 1着から3着に入る3頭の馬を選び、その馬たちが順番に関係なく3着以内に入れば的中
        '3連単',   // case 8'=> 3連単 1着、2着、3着となる馬の馬番号を着順通りに的中させる
    ];

    // 結果付き合わせ用キー
    const TICKET_KEYS = [
        'none',
        'tansho',   // case 1'=> 単勝 1着になる馬を当てる馬券
        'fukusho',   // case 2'=> 複勝 3着までに入る馬を当てる馬券 7頭以下の場合は、2着までが的中
        'fukusho',   // case 3'=> 枠連 1着と2着になる馬の枠番号の組合せを当てる馬券
        'umaren',   // case 4'=> 馬連 1着と2着になる馬の馬番号の組合せを当てる馬券
        'umatan',   // case 5'=> 馬単 1着と2着になる馬の馬番号を着順通りに当てる馬券
        'wide',      // case 6'=> ワイド 3着までに入る2頭の組合せを馬番号で当てる馬券
        'sanrenpuku',   // case 7'=> 3連複 1着から3着に入る3頭の馬を選び、その馬たちが順番に関係なく3着以内に入れば的中
        'sanrentan',   // case 8'=> 3連単 1着、2着、3着となる馬の馬番号を着順通りに的中させる
    ];

    const VARIATIONS = [
        'なし',
        '流し',           // 1'=> 特定の馬を軸にして複数の組み合わせ
        'ボックス',        // 2'=> いくつか選択した馬（枠）番について、その全ての組合せを購入する
        'フォーメーション', // 3' => 1着馬、2着馬、3着馬（連複の場合は1頭（枠）目、2頭（枠）目、3頭目）を、それぞれ1頭（枠）以上選択して、購入可能な組合せのすべてを購入する
        '軸1着',          // 4'=>
        '軸2着',          // 5'=>
        '軸1頭',          // 6'=>
        '軸2頭',         // 7'=>
        '軸1着',         // 8'=> 3連単　軸1着
        '軸2着',         // 9'=> 3連単　軸2着
        '軸3着',         // 10'=> 3連単　軸3着
        '1・2着流し',     // 11'=> 3連単　1・2着流し
        '1・3着流し',     // 12'=> 3連単　1・3着流し
        '2・3着流し',     // 13'=> 3連単　2・3着流し
        '軸1頭マルチ',    // 14'=> 馬単/3連単　軸1頭マルチ
        '軸2頭マルチ',    // 15'=> 3連単　軸2頭マルチ

    ];


    const PATTERNS = [
        // なし
        ['pattern_id' => 0, 't_id' => 0, 'v_id' => 0, 'min_select' => 0, 'checks' => []],

        // 1'=>単勝
        ['pattern_id' => 1, 't_id' => 1, 'v_id' => 0, 'min_select' => 1, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        // 2'=>複勝
        ['pattern_id' => 2, 't_id' => 2, 'v_id' => 0, 'min_select' => 1, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],


        // 3'=>枠連
        ['pattern_id' => 3, 't_id' => 3, 'v_id' => 0, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 4, 't_id' => 3, 'v_id' => 1, 'min_select' => 2, 'checks' => [['type' => "radio", 'caption' => "軸"], ['type' => "checkbox", 'caption' => "相手"],]],
        ['pattern_id' => 5, 't_id' => 3, 'v_id' => 2, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"], ['type' => "checkbox", 'caption' => "同枠"],]],
        // 4'=>馬連
        ['pattern_id' => 6, 't_id' => 4, 'v_id' => 0, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 7, 't_id' => 4, 'v_id' => 1, 'min_select' => 2, 'checks' => [['type' => "radio", 'caption' => "軸馬"], ['type' => "checkbox", 'caption' => "相手"],]],
        ['pattern_id' => 8, 't_id' => 4, 'v_id' => 2, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 9, 't_id' => 4, 'v_id' => 3, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "1頭目"], ['type' => "checkbox", 'caption' => "2頭目"],]],
        // 5'=>馬単
        ['pattern_id' => 10, 't_id' => 5, 'v_id' => 0, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 11, 't_id' => 5, 'v_id' => 4, 'min_select' => 2, 'checks' => [['type' => "radio", 'caption' => "軸馬1着"], ['type' => "checkbox", 'caption' => "相手"],]],
        ['pattern_id' => 12, 't_id' => 5, 'v_id' => 5, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "相手"], ['type' => "radio", 'caption' => "軸馬2着"],]],
        ['pattern_id' => 13, 't_id' => 5, 'v_id' => 2, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 14, 't_id' => 5, 'v_id' => 3, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "1着"], ['type' => "checkbox", 'caption' => "2着"],]],
        // 6'=>ワイド
        ['pattern_id' => 15, 't_id' => 6, 'v_id' => 0, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 16, 't_id' => 6, 'v_id' => 1, 'min_select' => 2, 'checks' => [['type' => "radio", 'caption' => "軸馬"], ['type' => "checkbox", 'caption' => "相手"],]],
        ['pattern_id' => 17, 't_id' => 6, 'v_id' => 2, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 18, 't_id' => 6, 'v_id' => 3, 'min_select' => 2, 'checks' => [['type' => "checkbox", 'caption' => "1頭目"], ['type' => "checkbox", 'caption' => "2頭目"],]],


        // 3連複
        ['pattern_id' => 19, 't_id' => 7, 'v_id' => 0, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 20, 't_id' => 7, 'v_id' => 6, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬"], ['type' => "checkbox", 'caption' => "相手"],]],
        ['pattern_id' => 21, 't_id' => 7, 'v_id' => 7, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬1頭目"], ['type' => "radio", 'caption' => "軸馬2頭目"], ['type' => "checkbox", 'caption' => "相手",]]],
        ['pattern_id' => 22, 't_id' => 7, 'v_id' => 2, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 23, 't_id' => 7, 'v_id' => 3, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "1頭目"], ['type' => "checkbox", 'caption' => "2頭目"], ['type' => "checkbox", 'caption' => "3頭目",]]],
        // 3連単
        ['pattern_id' => 24, 't_id' => 8, 'v_id' => 0, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 25, 't_id' => 8, 'v_id' => 8, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬1着"], ['type' => "checkbox", 'caption' => "相手"],]],
        ['pattern_id' => 26, 't_id' => 8, 'v_id' => 9, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "相手"], ['type' => "radio", 'caption' => "軸馬2着"],]],
        ['pattern_id' => 27, 't_id' => 8, 'v_id' => 10, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "相手"], ['type' => "radio", 'caption' => "軸馬3着"],]],
        ['pattern_id' => 28, 't_id' => 8, 'v_id' => 11, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬1着"], ['type' => "radio", 'caption' => "軸馬2着"], ['type' => "checkbox", 'caption' => "相手",]]],
        ['pattern_id' => 29, 't_id' => 8, 'v_id' => 12, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬1着"], ['type' => "checkbox", 'caption' => "相手"], ['type' => "radio", 'caption' => "軸馬3着",]]],
        ['pattern_id' => 30, 't_id' => 8, 'v_id' => 13, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "相手"], ['type' => "radio", 'caption' => "軸馬2着"], ['type' => "radio", 'caption' => "軸馬3着",]]],
        ['pattern_id' => 31, 't_id' => 8, 'v_id' => 2, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "選択"],]],
        ['pattern_id' => 32, 't_id' => 8, 'v_id' => 3, 'min_select' => 3, 'checks' => [['type' => "checkbox", 'caption' => "1着"], ['type' => "checkbox", 'caption' => "2着"], ['type' => "checkbox", 'caption' => "3着",]]],

        // 馬単 軸１頭マルチ
        ['pattern_id' => 33, 't_id' => 5, 'v_id' => 14, 'min_select' => 2, 'checks' => [['type' => "radio", 'caption' => "軸馬1頭"], ['type' => "checkbox", 'caption' => "相手"],]],
        // 3連単 軸1頭マルチ
        ['pattern_id' => 34, 't_id' => 8, 'v_id' => 14, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬1頭"], ['type' => "checkbox", 'caption' => "相手"],]],
        // 3連単 軸2頭マルチ
        ['pattern_id' => 35, 't_id' => 8, 'v_id' => 15, 'min_select' => 3, 'checks' => [['type' => "radio", 'caption' => "軸馬1頭"], ['type' => "radio", 'caption' => "軸馬2頭"], ['type' => "checkbox", 'caption' => "相手",]]],

    ];


    static private array $cancel = [];
    static private array $waku = [];

    static public function tenkaiFunc($race_code, $t_id, $v_id, $arrayData01, $arrayData02, $arrayData03) {
        // ----------------------------------------------------------------
        // 出走取消と枠の頭数を取得
        // 買い目の有効点数の判定で、出走取消、競走除外を見る際、cancel値を0以外で判定するのではなく 1 ～ 3
        // $data['cancel']
        // 1	出走取消
        // 2	発走除外
        // 3	競走除外
        // 4	競走中止
        // 5	失格
        // 6	落馬再騎乗
        // 7	降着
        $UmaList = self::table('race_uma')->where('race_code', $race_code)->all();
        self::$waku = [];
        self::$cancel = [];
        foreach ($UmaList as $Uma) {
            $data = $Uma->json('info');
            $umaban = $data['umaban'];
            $wakuban = $data['wakuban'];
            // 出走取消判定
            self::$cancel[$umaban] = ($data['cancel'] == 1 || $data['cancel'] == 2 || $data['cancel'] == 3);
            //  枠の頭数設定
            if (!isset(self::$waku[$wakuban])) self::$waku[$wakuban] = 0;
            if (!self::$cancel[$umaban]) self::$waku[$wakuban]++;
        }


        // ------------------------------------------------------------------
        //　１枚買い
        if (in_array($t_id, [self::TID_TAN_SHO, self::TID_FUKU_SHO])) {
            //case TID_TAN_SHO: //　単勝 1着になる馬を当てる
            //case TID_FUKU_SHO: //　複勝 3着までに入る馬を当てる馬券 7頭以下の場合は、2着までが的中
            $array = [];
            foreach ($arrayData01 as $bango) {
                // 出走取消以外を返す
                if (!self::$cancel[$bango]) $array[] = $bango;
            }
            return $array;
        }

        // ------------------------------------------------------------------
        // ２連
        if (in_array($t_id, [self::TID_WAKU_REN])) {
            //case TID_WAKU_REN: // case 3: 枠連 1着と2着になる馬の枠番号の組合せを当てる馬券
            $optionsWaku = ['array1' => $arrayData01, 'ren' => 2, 't_id' => $t_id, 'v_id' => $v_id];
            if ($v_id === self::VID_NONE) {
                // なし・実質ボックス買い　１列目同士でかけあわせ
                $optionsWaku['array2'] = $arrayData01;
            } else if ($v_id === self::VID_NAGASHI) {
                // 流し２列目とのかけ合わせ
                $optionsWaku['array2'] = $arrayData02;
            } else if ($v_id === self::VID_BOX) {
                // ボックス １列目同士でかけあわせ
                $optionsWaku['array2'] = $arrayData01;
                // 受け取った2列目はゾロ目許可フラグとして機能させる
                $optionsWaku['arrayDouWaku'] = $arrayData02;
            }

            return self::assort($optionsWaku);
        }

        if (in_array($t_id, [self::TID_UMA_REN, self::TID_UMA_TAN, self::TID_WIDE])) {
            //case TID_UMA_REN: // case 4: 馬連 1着と2着になる馬の馬番号の組合せを当てる馬券
            //case TID_UMA_TAN: // case 5: 馬単 1着と2着になる馬の馬番号を着順通りに当てる馬券
            //case TID_WIDE: // case 6: ワイド 3着までに入る2頭の組合せを馬番号で当てる馬券
            $options2 = ['array1' => $arrayData01, 'ren' => 2, 't_id' => $t_id, 'v_id' => $v_id];
            if ($v_id === 2 || $v_id === 0) {
                // ボックス買い　１列目同士でかけあわせ
                $options2['array2'] = $arrayData01;
            } else if ($v_id === 14) {
                // 軸1頭マルチ
                $options2['array1'] = $arrayData01;
                $options2['array2'] = $arrayData02;
                $j1 = self::assort($options2);
                $options2['array1'] = $arrayData02;
                $options2['array2'] = $arrayData01;
                $j2 = self::assort($options2);

                return array_unique(array_merge($j1, $j2));

            } else {
                // その他は２列目とのかけ合わせ
                $options2['array2'] = $arrayData02;
            }
            return self::assort($options2);
        }


        // ------------------------------------------------------------------
        // ３連

        //case TID_3REN_PUKU: //　3連複 1着から3着に入る3頭の馬を選び、その馬たちが順番に関係なく3着以内に入れば的中
        //case TID_3REN_TAN: //　3連単 1着、2着、3着となる馬の馬番号を着順通りに的中させる
        $options3 = ['array1' => $arrayData01, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id];

        if ($v_id === 2 || $v_id === 0) {
            //  ボックス買い　    指定なし　
            //  １列目同士でかけあわせ
            $options3['array2'] = $arrayData01;
            $options3['array3'] = $arrayData01;
        } else if ($v_id === 4 || $v_id === 6 || $v_id === 8) {
            //       軸馬1着流し    軸馬1頭流し     1着流し
            //       １列目を軸に２列目で残りを埋める
            $options3['array2'] = $arrayData02;
            $options3['array3'] = $arrayData02;
        } else if ($v_id === 9) {
            //        2着流し
            //       ２列目(２着指定)を軸に１列目で残りを埋める
            $options3['array2'] = $arrayData02;
            $options3['array3'] = $arrayData01;
        } else if ($v_id === 10) {
            //        3着流し
            //       ２列目(3着指定)を軸に１列目で残りを埋める
            $options3['array2'] = $arrayData01;
            $options3['array3'] = $arrayData02;
        } else if ($v_id === 14) {
            // 3連単 軸1頭マルチ
            $j1 = self::assort(['array1' => $arrayData01, 'array2' => $arrayData02, 'array3' => $arrayData02, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j2 = self::assort(['array1' => $arrayData02, 'array2' => $arrayData01, 'array3' => $arrayData02, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j3 = self::assort(['array1' => $arrayData02, 'array2' => $arrayData02, 'array3' => $arrayData01, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);

            return array_unique(array_merge($j1, $j2, $j3));
        } else if ($v_id === 15) {
            // 3連単 軸2頭マルチ
            $j1 = self::assort(['array1' => $arrayData01, 'array2' => $arrayData02, 'array3' => $arrayData03, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j2 = self::assort(['array1' => $arrayData01, 'array2' => $arrayData03, 'array3' => $arrayData02, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j3 = self::assort(['array1' => $arrayData02, 'array2' => $arrayData01, 'array3' => $arrayData03, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j4 = self::assort(['array1' => $arrayData03, 'array2' => $arrayData01, 'array3' => $arrayData02, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j5 = self::assort(['array1' => $arrayData02, 'array2' => $arrayData03, 'array3' => $arrayData01, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);
            $j6 = self::assort(['array1' => $arrayData03, 'array2' => $arrayData02, 'array3' => $arrayData01, 'ren' => 3, 't_id' => $t_id, 'v_id' => $v_id]);

            return array_unique(array_merge($j1, $j2, $j3, $j4, $j5, $j6));

        } else {
            // その他　１列目２列目３列目の順のかけ合わせ
            $options3['array2'] = $arrayData02;
            $options3['array3'] = $arrayData03;
        }

        return self::assort($options3);
    }


    static private function assort($options) {
        $array1 = $options['array1'] ?? [];
        $array2 = $options['array2'] ?? [];
        $array3 = $options['array3'] ?? [];

        if (count($array1) === 0) $array1[] = 0;
        if (count($array2) === 0) $array2[] = 0;
        if (count($array3) === 0) $array3[] = 0;

        $kaime_set = [];
        for ($i = 0; $i < count($array1); $i++) {
            for ($j = 0; $j < count($array2); $j++) {
                for ($k = 0; $k < count($array3); $k++) {

                    $item = [];
                    if ($array1[$i] > 0) $item[] = $array1[$i];
                    if ($array2[$j] > 0) $item[] = $array2[$j];
                    if ($array3[$k] > 0) $item[] = $array3[$k];

                    // 重複チェック（ゾロ目不可）
                    $uniq = array_unique($item);
                    if (count($item) !== count($uniq)) {
                        // 枠連以外はありえないのでゾロ目NG
                        if ($options['t_id'] !== self::TID_WAKU_REN) continue;
                        // 枠連ではあるが、枠に2頭いない場合はどうあってもNG
                        $waku = $uniq[0];
                        if (self::$waku[$waku] < 2) continue;
                        // ボックスの場合、同枠指定があるかを確認
                        if ($options['v_id'] === self::VID_BOX)
                            if (!in_array($waku, $options['arrayDouWaku'])) continue;
                    }

                    // 連数必要数チェック
                    if (count($item) !== $options['ren']) continue;

                    // 馬単/3連単　以外は着順不同のため　順番固定のためソート
                    if ($options['t_id'] !== self::TID_UMA_TAN && $options['t_id'] !== self::TID_3REN_TAN) {
                        asort($item);
                    }

                    $cancel = false;
                    if ($options['t_id'] === self::TID_WAKU_REN) {
                        // キャンセル枠チェック
                        foreach ($item as $bango) {
                            if (self::$waku[$bango] === 0) $cancel = true;
                        }
                    } else {
                        // キャンセル馬チェック
                        foreach ($item as $bango) {
                            if (self::$cancel[$bango]) $cancel = true;
                        }
                    }
                    if ($cancel) continue;

                    $kaime = implode('-', $item);
                    if (!in_array($kaime, $kaime_set)) $kaime_set[] = $kaime;
                }
            }
        }
        return $kaime_set;

    }

    /**
     * ContentKaime/Windexオブジェクトの場合のカイメ展開
     * @param $pattern_id
     * @param $arrayData01
     * @param $arrayData02
     * @param $arrayData03
     * @return array
     */

    public function tenkai($pattern_id, $arrayData01, $arrayData02, $arrayData03): array {

        $v_id = self::PATTERNS[$pattern_id]['v_id'];
        $t_id = self::PATTERNS[$pattern_id]['t_id'];

        return self::tenkaiFunc($this->race_code, $t_id, $v_id, $arrayData01, $arrayData02, $arrayData03);

    }


    /**
     * 成績判定
     * @param $pattern_id
     * @param $selectList01
     * @param $selectList02
     * @param $selectList03
     * @return array
     * @throws \Exception
     */
    public function judgement($pattern_id, $selectList01 = [], $selectList02 = [], $selectList03 = []): array {
        $status = [];
        $race_code = $this->race_code;
        $ticket_id = self::PATTERNS[$pattern_id]['t_id'];

        // 結果取得
        $Info = self::table('race_info')->where('race_code', $race_code)->first();
        if (empty($Info)) return [];
        $result = $Info->json('result');
        if (empty($result)) return [];

        // ----------------------------------------------------------------
        // 左記の「馬柱API」で取得したデータのパラメータ「commit」のデータが「5」~「7」（※注）であれば「レース確定」状態となり
        //パラメータ「haraimodoshi」の中身を使って的中判定を行う。
        //※注）「9」にレース中止時のステータスがあるので、「5」以上という判定はしないようにする。
        $commit = $result['commit'] ?? 0;
        if ($commit == 9) {
            // レース中止確定
            $status[] = 1;
            return ['total' => 0, 'payoff' => 0, 'result' => json_encode([]), 'cancel' => 1];
        }
        if ($commit < 5 || 7 < $commit) return [];


        // ----------------------------------------------------------------
        // 払い戻し計算
        $haraimodoshi = $result['haraimodoshi'] ?? [];
        $ticket_key = self::TICKET_KEYS[$ticket_id];
        $amount = 100;
        $total = 0;
        $payoff = 0;
        $result = [];
        $title = '';
        $ticket = self::TICKETS[$ticket_id];

        if (isset($haraimodoshi[$ticket_key])) {
            $kaime_set = $this->tenkai($pattern_id, $selectList01, $selectList02, $selectList03);   // 自身のカイメ一覧を展開
            foreach ($kaime_set as $kaime) {
                $total += $amount;
                foreach ($haraimodoshi[$ticket_key] as $win) {
                    if ($kaime == $win['umaban']) {
                        // 的中した
                        $returned = str_replace(',', '', $win['kingaku']);
                        $get = $amount / 100 * $returned;
                        $payoff += $get;
                        $result[(string)$kaime] = $get;
                        $title = "{$race_code}/$ticket*{$payoff}";
                    }
                }
            }
            return ['total' => $total,
                'ticket' => $ticket,
                'payoff' => $payoff,
                'result' => json_encode($result),
                'kaime_count' => count($kaime_set),
                'title' => $title];


        } else {
            // チケットキーが無いとかそんなことある？
            echo "NO KEY haraimodoshi[{$ticket_key}] in {$race_code}(kaime:$this->id) \n";
            return [];
        }

    }
}