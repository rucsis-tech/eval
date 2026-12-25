<?php

use classes\DBQueryClass;
use trait\KaimeTrait;

class ToolLocal extends Model {

    use KaimeTrait;

    static $CANCEL_ENABLE = false;    // キャンセル馬の扱い
    static $DEFAULT_ALL_POINT = 200;
    static $DEFAULT_POINT = 100;

    protected static string $tableName = 'tool_local_uma';
    public static string $TargetYYYYMMDD = '';


    /**
     * 開催場所別閲覧権限の購入
     * @param $uid
     * @param $race_code
     * @return string
     * @throws Exception
     */
    public
    static function buy($uid, $day, $kaisai = '') {

        $Day = self::table('race_day')->first('day', $day);
        if (empty($Day)) throw new Exception("{$day}が存在しません");
        $local_list = $Day->work('local_list', []);
        if (empty($kaisai) || $kaisai == 'ALL') {
            $need_points = $local_list['ALL'] ?? 100;
            $log_id = Point::spend($uid, $need_points, Point::CATEGORY_TOOL_LOCAL_DAY, $Day->id, $kaisai, $Day->created_at);
            return $log_id;
        } else {
            $need_points = $local_list[$kaisai] ?? 100;
            $log_id = Point::spend($uid, $need_points, Point::CATEGORY_TOOL_LOCAL_KAISAI, $Day->id, $kaisai, $Day->created_at);
            return $log_id;
        }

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
            ->where('local', '1')
            ->leftJoin('race_info', 'race_info.race_code=tool_local_uma.race_code')
            ->orderBy('race_info.race_code');

        if ($day) {
            $YYYYMMDD = self::toYYYYMMDD($day);
            $query = $query->where('race_info.race_code', 'LIKE', "{$YYYYMMDD}%");
        }

        if ($place) $query->where('race_info.place', $place);

        if ($uid) {
            $KAISAI_CATEGORY = Point::CATEGORY_TOOL_LOCAL_KAISAI;
            $ALL_CATEGORY = Point::CATEGORY_TOOL_LOCAL_DAY;
            $since = self::date(strtotime($day) - 86400 * 10);
            $pointLogTable = App::logDB('point_log');
            $query->select(["POINT_ALL.created_at AS licensed_all_at", "POINT_KAISAI.created_at AS licensed_kaisai_at"])
                ->leftJoin('race_day', 'race_day.day = race_info.day')
                ->leftjoin('point_origin AS ORIGIN_KAISAI', "ORIGIN_KAISAI.category='{$KAISAI_CATEGORY}' AND ORIGIN_KAISAI.rid=race_day.id AND ORIGIN_KAISAI.identifier=race_info.place")
                ->leftjoin("{$pointLogTable} AS POINT_KAISAI", "POINT_KAISAI.origin_id=ORIGIN_KAISAI.id AND POINT_KAISAI.uid='{$uid}' AND POINT_KAISAI.created_at>'{$since}'")
                ->leftjoin('point_origin AS ORIGIN_ALL', "ORIGIN_ALL.category='{$ALL_CATEGORY}' AND ORIGIN_ALL.rid=race_day.id")
                ->leftjoin("{$pointLogTable} AS POINT_ALL", "POINT_ALL.origin_id=ORIGIN_ALL.id AND POINT_ALL.uid='{$uid}' AND POINT_ALL.created_at>'{$since}'");
        }

        return $query;
    }


    /**
     * @return DBQueryClass
     * @throws Exception
     */
    public static function defaultQuery(): DBQueryClass {

        // 馬レース一覧
        $query = self::select(['tool_local_uma.*']);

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

    // ---------------------------------------------------------------------------------------------------------
    // ---------------------------------------------------------------------------------------------------------

    /**
     * レースごとの情報
     * @param $csv
     * @param $write
     * @return array
     * @throws Exception
     */

    static public function convToRace($csv, $write): array {
        $list = [];
        // CSVデータの展開
        $data = self::extract($csv, ['race_code', 'hasso_jikoku', 'grade', 'conditions', 'kyosomei', 'track_kyori', 'tosu']);
        foreach ($data as $info) {
            $codes = KeibaEx::extract($info['race_code']);
            if ($write) {
                $info['start_at'] = self::date(strtotime($codes['day'] . " " . $info['hasso_jikoku']));
                // DBカキコミ
                $Exists = self::table('race_info')
                    ->where('race_code', $info['race_code'])
                    ->first();
                if ($Exists) {
                    // 上書き
                    foreach ($info as $key => $value) $Exists->json('info', $key, $value);
                    $Exists->save(['info' => $Exists->info], 'race_info');
                } else {
                    // 新規
                    $value = $info['kyosomei'];
                    unset($info['kyosomei']);
                    $info = ['kyosomei' => $value] + $info;
                    $new = [
                        'race_code' => $info['race_code'],
                        'local' => 1,
                        'day' => $codes['day'],
                        'place' => $codes['keibajo'],
                        'info' => json_encode($info, JSON_UNESCAPED_UNICODE),
                        'work' => '',
                    ];
                    self::insert($new, 'race_info');
                }
            }
            $list[] = $info;
        }

        return ['list' => $list];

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
                $Exists = self::cast(self::where('race_code', $datum['race_code'])->where('umaban', $datum['umaban'])->first());
                if ($Exists) {
                    // 上書き
                    $Exists->save($cols);
                } else {
                    // 新規
                    self::insert($cols);
                }

            }
            $list[] = $datum;
        }

        return ['list' => $list];
    }


    /**
     * 馬情報記録
     * @param $csv
     * @param $write
     * @return array
     * @throws Exception
     */

    static public function convToUma($csv, $write): array {
        $list = [];
        // CSVデータの展開
        $data = self::extract($csv, ['race_code', 'wakuban', 'umaban', 'bamei', 'seibetsu_barei', 'kinryo', 'jockey', 'trainer', 'chakujun', 'status']);
        foreach ($data as $datum) {
            if ($write) {
                $race_code = $datum['race_code'];
                $wakuban = $datum['wakuban'];
                $umaban = $datum['umaban'];
                $status = $datum['status'];
                unset($datum['race_code']);
                unset($datum['wakuban']);
                unset($datum['umaban']);

                // レコード取得
                $Exist = self::where('race_code', $race_code)
                    ->where('umaban', $umaban)
                    ->first();
                if ($Exist) {
                    // 上書き
                    $Exist->work($datum);
                    $Exist->save(['work' => $Exist->work, 'status' => $status]);
                } else {
                    // 新規のレコード作成
                    self::insert([
                        'race_code' => $race_code,
                        'wakuban' => $wakuban,
                        'umaban' => $umaban,
                        'status' => $status,
                        'work' => json_encode($datum, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }

            $list[] = $datum;
        }

        return ['list' => $list];

    }

    public function datalizeRace() {
        $this->race_name = $this->json('info', 'kyosomei');
    }

    public function datalize() {
        $this->chakujun = $this->work('chakujun');
        $this->name = $this->work('bamei');
    }

}