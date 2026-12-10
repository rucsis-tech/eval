<?php

use classes\DBQueryClass;
use trait\KaimeTrait;

class BaseData extends Model {

    use KaimeTrait;
    static $CANCEL_ENABLE = false;    // キャンセル馬の扱い
    static $DEFAULT_POINT = 100;

    protected static string $tableName = 'basedata_uma';
    public static string $TargetYYYYMMDD = '';

    public const TABLE_DAY = 'race_day';
    public const TABLE_UMA = 'basedata_uma';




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
            $ORIGIN_CATEGORY = Point::CATEGORY_WINDEX_RACE;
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
    public static function defaultUmaQuery(): DBQueryClass {

        // 馬レース一覧
        $query = self::table(self::TABLE_UMA)->select(['basedata_uma.*', 'race_uma.info'])
            ->leftjoin('race_uma', 'race_uma.race_code=basedata_uma.race_code AND race_uma.umaban=basedata_uma.umaban');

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
     */
    public function datalize() {
        $this->chakujun = $this->json('info', 'chakujun');
        $this->name = $this->json('info', 'bamei');
    }

}