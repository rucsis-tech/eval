<?php

use classes\DBQueryClass;

class BaseData extends Model {

    protected static string $tableName = 'basedata_uma';
    public static string $TargetYYYYMMDD = '';

    public const TABLE_DAY = 'race_day';
    public const TABLE_UMA = 'basedata_uma';

    static $DEFAULT_POINT = 100;

    /**
     * レース閲覧権限の購入
     * @param $uid
     * @param $race_code
     * @return string
     * @throws Exception
     */
    public
    static function buy($uid, $race_code) {
        $Race = self::cast(self::defaultRaceQuery()->first('race_info.race_code', $race_code));
        if (empty($Race)) throw new Exception("{$race_code}が存在しません");
        $Race->datalizeRace();
        $log_id = Point::spend($uid, $Race->need_points, Point::CATEGORY_BASEDATA_RACE, $Race->id, $race_code, $Race->created_at);
        return $log_id;
    }

    /**
     * ライセンスの取得状態判定
     * @return bool
     * @throws Exception
     */
    public function licenced() {
        if (!isset($this->local)) throw new Exception('uidを指定したdefaultRaceQueryでレース情報を取得してください');
        return !empty($this->licensed_at);
    }


    /**
     * レース情報クエリ
     * @param $day // YYYY-MM-DD
     * @param $place // 指定なければ null
     * @param $uid // 指定なければ null
     * @return DBQueryClass
     * @throws Exception
     */
    public static function defaultRaceQuery($day = null, $place = null, $uid = null): DBQueryClass {

        // レース一覧
        $query = self::select(['race_info.*'])
            ->where('umaban', '1')
            ->where('local', '0')
            ->leftJoin('race_info', 'race_info.race_code=basedata_uma.race_code')
            ->orderBy('race_info.race_code');

        if ($day) {
            $YYYYMMDD = self::toYYYYMMDD($day);
            $query = $query->where('race_info.race_code', 'LIKE', "{$YYYYMMDD}%");
        }

        if ($place) $query->where('race_info.place', $place);

        if ($uid) {
            $ORIGIN_CATEGORY = Point::CATEGORY_BASEDATA_RACE;
            $since = self::date(strtotime($day) - 86400 * 10);
            $pointLogTable = App::logDB('point_log');
            $query->select(["{$pointLogTable}.created_at AS licensed_at"])
                ->leftjoin('point_origin', "point_origin.category='{$ORIGIN_CATEGORY}' AND point_origin.rid=race_info.id AND point_origin.identifier=race_info.race_code")
                ->leftjoin($pointLogTable, "{$pointLogTable}.origin_id=point_origin.id AND {$pointLogTable}.uid='{$uid}' AND {$pointLogTable}.created_at>'{$since}'");
        }

        return $query;
    }


    /**
     * 馬情報クエリ
     * @return DBQueryClass
     * @throws Exception
     */
    public static function defaultUmaQuery($race_code = null): DBQueryClass {

        // 馬レース一覧
        $query = self::table(self::TABLE_UMA)->select(['basedata_uma.*', 'race_uma.info'])
            ->leftjoin('race_uma', 'race_uma.race_code=basedata_uma.race_code AND race_uma.umaban=basedata_uma.umaban');
        if ($race_code) $query->where('race_uma.race_code', $race_code);

        return $query;
    }


    // ---------------------------------------------------------------------------------------------------------
    // ---------------------------------------------------------------------------------------------------------

    /**
     * CSVの分解
     * @param $csv
     * @param $indexes
     * @return array
     * @throws Exception
     */
    static
    private function extract($csv, $indexes) {
        $list = [];
        $rows = explode("\n", $csv);
        for ($i = 1; $i < count($rows); $i++) {
            $row = trim($rows[$i]);
            if (empty($row)) continue;

            $item = [];
            $cols = explode(",", $row);
            $index = 0;
            if (in_array('*', $indexes)) $index = 1;
            else {
                // 可変長でなければ項目数チェック
                if (count($cols) != count($indexes)) throw new Exception("項目数が合いません(line {$i}: {$row})", 1);
            }

            for ($j = 0; $j < count($cols); $j++) {
                $key = $indexes[$j];
                if ($key === '*') $key = $index++;
                $item[$key] = trim($cols[$j]);
            }
            $list[] = $item;
            // 日付チェック
            if (isset($item['race_code'])) {
                $YYYYMMDD = substr($item['race_code'], 0, 8);
                if (empty(self::$TargetYYYYMMDD)) self::$TargetYYYYMMDD = $YYYYMMDD;
                if ($YYYYMMDD != self::$TargetYYYYMMDD) throw new Exception("対象レースの日付[" . self::$TargetYYYYMMDD . "/{$YYYYMMDD}]が異なります({$i}:{$row})");
            }
        }
        return $list;
    }


    /**
     * UMA情報
     * @param $csv
     * @param $write
     * @return array
     * @throws Exception
     */
    static public function convToRate($csv, $write): array {

        $list = [];
        $write_ids = [];
        // CSVデータの展開
        $data = self::extract($csv, ['race_code', 'wakuban', 'umaban', 'tansho', 'nichaku', 'sanchaku', 'tan_kitai', 'fuku_kitai']);
        foreach ($data as $datum) {
            $works = [
            ];
            $cols = [
                'race_code' => $datum['race_code'],
                'wakuban' => $datum['wakuban'],
                'umaban' => $datum['umaban'],

                'tansho' => $datum['tansho'],
                'nichaku' => $datum['nichaku'],
                'sanchaku' => $datum['sanchaku'],
                'tan_kitai' => $datum['tan_kitai'],
                'fuku_kitai' => $datum['fuku_kitai'],

                'work' => json_encode($works, JSON_UNESCAPED_UNICODE),
            ];

            if ($write) {
                // DBカキコミ
                $Exists = self::cast(self::table(self::TABLE_UMA)->where('race_code', $datum['race_code'])->where('umaban', $datum['umaban'])->first());
                if ($Exists) {
                    // 上書き
                    $Exists->save($cols, self::TABLE_UMA);
                } else {
                    // 新規
                    self::insert($cols, self::TABLE_UMA);
                }

            }
            $list[] = $datum;
        }


        return ['list' => $list];
    }



    // ---------------------------------------------------------------------------------------------------------
    // ---------------------------------------------------------------------------------------------------------

    /**
     * レース情報のdatalize
     * @return void
     */
    public function datalizeRace() {
        $this->need_points = $this->work('need_points', self::$DEFAULT_POINT);
        $this->place_name = Race::PLACES[$this->place];
        $kyosomei = $this->json('info', 'kyosomei');
        $race_bango = $this->json('info', 'race_bango');
        $this->race_name = "{$race_bango}R {$kyosomei}";
    }

    /**
     * 馬情報のdatalize
     * @return void
     * @throws Exception
     */
    public function datalize(): void {
        $this->chakujun = $this->json('info', 'chakujun');
        $this->name = $this->json('info', 'bamei');

        $tosu = $this->json('info', 'tosu');

        // 単勝基準オッズ  int(単勝期待値A/単勝確率A*100+0.5)/10によって算出、オッズ取得後の単勝期待値補正に使用
        $this->tan_base_odds = intval($this->tan_kitai / $this->tansho * 100 + 0.5) / 10;
        // 複勝基準オッズ  、、オッズ取得後の複勝期待値補正に使用
        if ($tosu <= 7) {
            // 7頭以下＝int(複勝期待値A/2着内率A*100+0.5)/10
            $this->fuku_base_odds = intval($this->fuku_kitai / $this->nichaku * 100 + 0.5) / 10;
        } else {
            // 8頭以上＝int(複勝期待値A/3着内率A*100+0.5)/10によって算出
            $this->fuku_base_odds = intval($this->fuku_kitai / $this->sanchaku * 100 + 0.5) / 10;
        }

        // 単勝期待値B
        $this->tan_kitai_b = $this->tan_kitai + $this->getTanHosei();
        // 複勝期待値B
        $this->fuku_kitai_b = $this->fuku_kitai + $this->getFukuHosei();

        // 単勝確率B 単勝期待値B/単勝オッズで算出（tansho と同じ10倍スケール＝表示は ÷10）
        $tan_odds = $this->work('odds', 0);
        $this->tansho_b = $this->tansho;
        if ($tan_odds != 0) $this->tansho_b = $this->tan_kitai_b / $tan_odds * 10;

        // 勝利確率保存
        if ($this->win_rate != $this->tansho_b) {
            $this->win_rate = $this->tansho_b;
            $this->save(['win_rate' => $this->tansho_b]);
        }
    }

    /**
     * @param $odds
     * @param $fuku_odds_min
     * @param $fuku_odds_max
     * @return void
     * @throws Exception
     */
    public function updateOdds($odds, $fuku_odds_min, $fuku_odds_max): void {
        $umaban = $this->umaban;
        if ($this->work('odds') != $odds || $this->work('fuku_odds_min') != $fuku_odds_min || $this->work('fuku_odds_max') != $fuku_odds_max) {
            echo " {$umaban} odds:{$odds} min:{$fuku_odds_min} max:{$fuku_odds_max}\n";
            $this->work(['odds' => $odds, 'fuku_odds_min' => $fuku_odds_min, 'fuku_odds_max' => $fuku_odds_max,]);
            $this->saveWork();
            $this->datalize();
        }
    }

    /**
     * 単勝補正値
     * @return mixed
     */
    public function getTanHosei() {
        $tan_odds = $this->work('odds', 0);
        $tan_kitai_a = $this->tan_kitai;
        $tan_base_odds = $this->tan_base_odds;

        return IIF($tan_kitai_a >= 90,
            IIF($tan_odds / $tan_base_odds < 1.1, 0,
                IIF($tan_odds / $tan_base_odds >= 2.5, 3, 6)
            ),
            IIF($tan_kitai_a >= 70,
                IIF($tan_odds / $tan_base_odds < 1.1, 2,
                    IIF($tan_odds / $tan_base_odds >= 2.5, -4, 2)
                ),
                IIF($tan_odds / $tan_base_odds < 1.1, 10,
                    IIF($tan_odds / $tan_base_odds >= 2.5, -6, 6)
                )));
    }

    /**
     * 複勝補正値
     * @return mixed
     */
    public function getFukuHosei() {

        $fuku_kitai_q = $this->fuku_kitai;
        $fuku_base_odds = $this->fuku_base_odds;
        $fuku_odds_2 = $this->work('fuku_odds_max', 0);

        return IIF($fuku_kitai_q >= 90,
            IIF($fuku_odds_2 / $fuku_base_odds < 1.2, 0,
                IIF($fuku_odds_2 / $fuku_base_odds >= 2.3, 4, 8)
            ),
            IIF($fuku_kitai_q >= 70,
                IIF($fuku_odds_2 / $fuku_base_odds < 1.2, 0,
                    IIF($fuku_odds_2 / $fuku_base_odds >= 2.3, -1, 0)
                ),
                IIF($fuku_odds_2 / $fuku_base_odds < 1.2, 4,
                    IIF($fuku_odds_2 / $fuku_base_odds >= 2.3, -4, 4)
                )));
    }

}