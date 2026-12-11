<?php

// 競馬情報取得の繋ぎ

class KeibaEx {

    const UMA_API_URL = "https://api.winsight.jp/keiba/api/json/";

    /**
     * レースコードを分解
     * @param $race_code
     * @return array
     */
    static public function extract($race_code) {
        if (empty($race_code)) $race_code = '';
        return [
            'nen' => substr($race_code, 0, 4),
            'tsuki' => substr($race_code, 4, 2),
            'hi' => substr($race_code, 6, 2),
            'keibajo' => substr($race_code, 8, 2),
            'kai' => substr($race_code, 10, 2),
            'nichime' => substr($race_code, 12, 2),
            'race_bango' => substr($race_code, 14, 2),

            'YYYYMMDD' => substr($race_code, 0, 8),
            'day' => substr($race_code, 0, 4) . '-' . substr($race_code, 4, 2) . '-' . substr($race_code, 6, 2),
            'kaisai_code' => substr($race_code, 0, 14),
            'race_code' => $race_code,
        ];

    }


    /**
     * 開催日程
     * @param $date
     * @return mixed
     * https://api2.winsight.jp/keiba/api/json/kaisai/kaisai.php?ym=[開催月：YYYYMM] ※def:アクセス当月
     */

    static
    public function getKaisaiList($YYYYMM = null) {
        if (empty($YYYYMM)) $YYYYMM = date('Ym');

        $YYYYMM = str_replace('-', '', $YYYYMM);
        $data = file_get_contents(self::UMA_API_URL . 'kaisai/kaisai.php' . '?ym=' . $YYYYMM);
        //$data = '{"dates":{"-9":{"date":20250222,"keibajo":["20250222050107","20250222080107","20250222100109"]},"-8":{"date":20250223,"keibajo":["20250223050108","20250223080108","20250223100110"]},"-7":{"date":20250301,"keibajo":["20250301060201","20250301090101","20250301100111"]},"-6":{"date":20250302,"keibajo":["20250302060202","20250302090102","20250302100112"]},"-5":{"date":20250308,"keibajo":["20250308060203","20250308090103"]},"-4":{"date":20250309,"keibajo":["20250309060204","20250309090104"]},"-3":{"date":20250315,"keibajo":["20250315060205","20250315070201","20250315090105"]},"-2":{"date":20250316,"keibajo":["20250316060206","20250316070202","20250316090106"]},"-1":{"date":20250322,"keibajo":["20250322060207","20250322070203","20250322090107"]},"0":{"date":20250323,"keibajo":["20250323060208","20250323070204","20250323090108"]},"1":{"date":20250330,"keibajo":["20250330070206"]}},"keibajo":{"20250323060208":{"kaisaimei":"3\/23\uff08\u65e5\uff092\u56de\u4e2d\u5c718\u65e5\u76ee","kaisai_nen":"2025","kaisai_tsuki":3,"kaisai_hi":23,"kaisai_yobi":"\u65e5","kaisai_yobi_code":0,"kaisai_kai":2,"kaisai_nichime":8,"keibajo":"\u4e2d\u5c71","keibajo_code":"06","tenko":"\u6674","tenko_code":"1","baba_shiba":"\u826f","baba_shiba_code":1,"baba_dirt":"\u826f","baba_dirt_code":1,"race":{"1":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":1,"race_code":"2025032306020801","hasso_jikoku":"10:05","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u30c0","kyori":1800,"course":"\u53f3"},"2":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":2,"race_code":"2025032306020802","hasso_jikoku":"10:35","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u30c0","kyori":1200,"course":"\u53f3"},"3":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":3,"race_code":"2025032306020803","hasso_jikoku":"11:05","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":14,"track":"\u30c0","kyori":1800,"course":"\u53f3"},"4":{"kyosomei":"\u969c\u5bb34\u6b73\u4ee5\u4e0a\u672a\u52dd\u5229","grade":"","race_bango":4,"race_code":"2025032306020804","hasso_jikoku":"11:35","commit":"6","kyoso_shubetsu":"\u969c\u5bb3\uff14\u6b73\u4e0a","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"\u969c\u5bb34\u6b73\u4ee5\u4e0a\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":14,"track":"\u30c0","kyori":2880,"course":""},"5":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":5,"race_code":"2025032306020805","hasso_jikoku":"12:25","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u829d","kyori":1600,"course":"\u53f3 \u5916A"},"6":{"kyosomei":"3\u6b731\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":6,"race_code":"2025032306020806","hasso_jikoku":"12:55","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"3\u6b731\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":12,"track":"\u829d","kyori":2000,"course":"\u53f3A"},"7":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":7,"race_code":"2025032306020807","hasso_jikoku":"13:25","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u829d","kyori":2500,"course":"\u53f3A"},"8":{"kyosomei":"3\u6b731\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":8,"race_code":"2025032306020808","hasso_jikoku":"13:55","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"3\u6b731\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":15,"track":"\u30c0","kyori":1200,"course":"\u53f3"},"9":{"kyosomei":"\u938c\u30b1\u8c37\u7279\u5225","grade":"","race_bango":9,"race_code":"2025032306020809","hasso_jikoku":"14:25","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"2\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":11,"track":"\u829d","kyori":1600,"course":"\u53f3 \u5916A"},"10":{"kyosomei":"\u30b9\u30d4\u30ab\u30b9\u30c6\u30fc\u30af\u30b9","grade":"","race_bango":10,"race_code":"2025032306020810","hasso_jikoku":"15:01","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"3\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a3\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u829d","kyori":1800,"course":"\u53f3A"},"11":{"kyosomei":"\u5343\u8449\u30b9\u30c6\u30fc\u30af\u30b9","grade":"","race_bango":11,"race_code":"2025032306020811","hasso_jikoku":"15:45","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"\u30aa\u30fc\u30d7\u30f3","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a\u30aa\u30fc\u30d7\u30f3","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u30cf\u30f3\u30c7","tosu":16,"track":"\u30c0","kyori":1200,"course":"\u53f3"},"12":{"kyosomei":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":12,"race_code":"2025032306020812","hasso_jikoku":"16:25","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"2\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"\u725d","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u30c0","kyori":1800,"course":"\u53f3"}}},"20250323070204":{"kaisaimei":"3\/23\uff08\u65e5\uff092\u56de\u4e2d\u4eac4\u65e5\u76ee","kaisai_nen":"2025","kaisai_tsuki":3,"kaisai_hi":23,"kaisai_yobi":"\u65e5","kaisai_yobi_code":0,"kaisai_kai":2,"kaisai_nichime":4,"keibajo":"\u4e2d\u4eac","keibajo_code":"07","tenko":"\u6674","tenko_code":"1","baba_shiba":"\u826f","baba_shiba_code":1,"baba_dirt":"\u826f","baba_dirt_code":1,"race":{"1":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":1,"race_code":"2025032307020401","hasso_jikoku":"09:45","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"\u725d","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u30c0","kyori":1200,"course":"\u5de6"},"2":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":2,"race_code":"2025032307020402","hasso_jikoku":"10:15","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":13,"track":"\u30c0","kyori":1800,"course":"\u5de6"},"3":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":3,"race_code":"2025032307020403","hasso_jikoku":"10:45","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u30c0","kyori":1400,"course":"\u5de6"},"4":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":4,"race_code":"2025032307020404","hasso_jikoku":"11:15","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":18,"track":"\u829d","kyori":1400,"course":"\u5de6A"},"5":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":5,"race_code":"2025032307020405","hasso_jikoku":"12:05","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":18,"track":"\u829d","kyori":2000,"course":"\u5de6A"},"6":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":6,"race_code":"2025032307020406","hasso_jikoku":"12:35","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"\u725d","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u30c0","kyori":1400,"course":"\u5de6"},"7":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":7,"race_code":"2025032307020407","hasso_jikoku":"13:05","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u30c0","kyori":1800,"course":"\u5de6"},"8":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":8,"race_code":"2025032307020408","hasso_jikoku":"13:35","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u30c0","kyori":1400,"course":"\u5de6"},"9":{"kyosomei":"\u30d5\u30ed\u30fc\u30e9\u30eb\u30a6\u30a9\u30fc\u30af\u8cde","grade":"","race_bango":9,"race_code":"2025032307020409","hasso_jikoku":"14:05","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"3\u6b731\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":10,"track":"\u829d","kyori":1600,"course":"\u5de6A"},"10":{"kyosomei":"\u5f25\u5bcc\u7279\u5225","grade":"","race_bango":10,"race_code":"2025032307020410","hasso_jikoku":"14:40","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"2\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u30cf\u30f3\u30c7","tosu":16,"track":"\u30c0","kyori":1900,"course":"\u5de6"},"11":{"kyosomei":"\u611b\u77e5\u676f","grade":"\uff27\u2162","race_bango":11,"race_code":"2025032307020411","hasso_jikoku":"15:15","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"\u30aa\u30fc\u30d7\u30f3","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a\u30aa\u30fc\u30d7\u30f3","kyoso_kigo_seibetsu":"\u725d","juryo_shubetsu":"\u5225\u5b9a","tosu":18,"track":"\u829d","kyori":1400,"course":"\u5de6A"},"12":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":12,"race_code":"2025032307020412","hasso_jikoku":"16:01","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":18,"track":"\u829d","kyori":1200,"course":"\u5de6A"}}},"20250323090108":{"kaisaimei":"3\/23\uff08\u65e5\uff091\u56de\u962a\u795e8\u65e5\u76ee","kaisai_nen":"2025","kaisai_tsuki":3,"kaisai_hi":23,"kaisai_yobi":"\u65e5","kaisai_yobi_code":0,"kaisai_kai":1,"kaisai_nichime":8,"keibajo":"\u962a\u795e","keibajo_code":"09","tenko":"\u6674","tenko_code":"1","baba_shiba":"\u826f","baba_shiba_code":1,"baba_dirt":"\u826f","baba_dirt_code":1,"race":{"1":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":1,"race_code":"2025032309010801","hasso_jikoku":"09:55","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"\u725d","juryo_shubetsu":"\u99ac\u9f62","tosu":11,"track":"\u30c0","kyori":1800,"course":"\u53f3"},"2":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":2,"race_code":"2025032309010802","hasso_jikoku":"10:25","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u30c0","kyori":1200,"course":"\u53f3"},"3":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":3,"race_code":"2025032309010803","hasso_jikoku":"10:55","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":12,"track":"\u30c0","kyori":1800,"course":"\u53f3"},"4":{"kyosomei":"3\u6b73\u672a\u52dd\u5229","grade":"","race_bango":4,"race_code":"2025032309010804","hasso_jikoku":"11:25","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"\u672a\u52dd\u5229","kyoso_shubetsu_joken":"3\u6b73\u672a\u52dd\u5229","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":17,"track":"\u829d","kyori":1600,"course":"\u53f3 \u5916A"},"5":{"kyosomei":"3\u6b731\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":5,"race_code":"2025032309010805","hasso_jikoku":"12:15","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"3\u6b731\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":13,"track":"\u829d","kyori":1200,"course":"\u53f3A"},"6":{"kyosomei":"3\u6b731\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":6,"race_code":"2025032309010806","hasso_jikoku":"12:45","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff13\u6b73","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"3\u6b731\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u99ac\u9f62","tosu":16,"track":"\u30c0","kyori":1800,"course":"\u53f3"},"7":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":7,"race_code":"2025032309010807","hasso_jikoku":"13:15","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":9,"track":"\u829d","kyori":2400,"course":"\u53f3 \u5916A"},"8":{"kyosomei":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":8,"race_code":"2025032309010808","hasso_jikoku":"13:45","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"1\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a1\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":14,"track":"\u30c0","kyori":1800,"course":"\u53f3"},"9":{"kyosomei":"\u8b83\u5c90\u7279\u5225","grade":"","race_bango":9,"race_code":"2025032309010809","hasso_jikoku":"14:15","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"2\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":13,"track":"\u829d","kyori":1400,"course":"\u53f3A"},"10":{"kyosomei":"\u9cf4\u9580\u30b9\u30c6\u30fc\u30af\u30b9","grade":"","race_bango":10,"race_code":"2025032309010810","hasso_jikoku":"14:50","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"3\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a3\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u30c0","kyori":1400,"course":"\u53f3"},"11":{"kyosomei":"\u962a\u795e\u5927\u8cde\u5178","grade":"\uff27\u2161","race_bango":11,"race_code":"2025032309010811","hasso_jikoku":"15:30","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"\u30aa\u30fc\u30d7\u30f3","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a\u30aa\u30fc\u30d7\u30f3","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5225\u5b9a","tosu":11,"track":"\u829d","kyori":3000,"course":"\u53f3A"},"12":{"kyosomei":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","grade":"","race_bango":12,"race_code":"2025032309010812","hasso_jikoku":"16:10","commit":"6","kyoso_shubetsu":"\u30b5\u30e9\u7cfb\uff14\u6b73\u4e0a","kyoso_jyoken":"2\u52dd\u30af\u30e9\u30b9","kyoso_shubetsu_joken":"4\u6b73\u4ee5\u4e0a2\u52dd\u30af\u30e9\u30b9","kyoso_kigo_seibetsu":"","juryo_shubetsu":"\u5b9a\u91cf","tosu":16,"track":"\u30c0","kyori":1400,"course":"\u53f3"}}}}}';
        return json_decode($data, true);

    }


    /**
     * 開催日レース一覧
     * @param $date
     * @return mixed
     * https://api2.winsight.jp/keiba/api/json/race/racelist.php?date=[開催日：YYYYMMDD] ※def:アクセス当日
     * @throws Exception
     */
    static
    public function getRaceList($YYYYMMDD) {
        $YYYYMMDD = str_replace('-', '', $YYYYMMDD);
        $kaisaiList = [];
        $RaceList = [];
        $data = gzip_get_contents(self::UMA_API_URL . 'race/racelist.php' . '?date=' . $YYYYMMDD);
        $data = json_decode($data, true);

        if (isset($data['keibajo'])) {
            foreach ($data['keibajo'] as $kaisai_code => $keibajo) {
                // レース情報
                $codes = self::extract($kaisai_code);
                if ($codes['YYYYMMDD'] === $YYYYMMDD) {
                    foreach ($keibajo['race'] as $race) {
                        $race_code = $race['race_code'];
                        $RaceList[$race_code] = $race;
                        $raceData = [
                            'race_code' => $race_code,
                            'day' => $codes['day'],
                            'place' => $codes['keibajo'],
                        ];
                        Race::writeRace($raceData, $race);
                    }
                    unset($keibajo['race']);

                    // 開催情報
                    $kaisaiList[$kaisai_code] = $keibajo;
                    $KaisaiData = [
                        'kaisai_code' => $kaisai_code,
                        'day' => $codes['day'],
                        'place' => $codes['keibajo'],
                    ];
                    Race::writeKaisai($KaisaiData, $keibajo);
                }
            }
        }

        return $RaceList;

    }

    /**
     * 馬柱
     * @param $race_code
     * @return mixed
     *
     * https://api2.winsight.jp/keiba/api/json/uma/umabashira.php?date=[開催日：YYYYMMDD]&jyo=[場所コード]&bango=[レース番号]
     * @throws Exception
     */
    static function getUmabashira($race_code) {
        $codes = self::extract($race_code);
        $data = gzip_get_contents(self::UMA_API_URL . "uma/umabashira.php?date={$codes['nen']}{$codes['tsuki']}{$codes['hi']}&jyo={$codes['keibajo']}&bango={$codes['race_bango']}");
        $data = json_decode($data, true);

        $race_result = $data['race'];
        $race_code = $race_result['race_code'];

        // 各馬情報保存
        $result = [];
        $uma_list = $data['uma'];
        $exists = [];
        $odds = [];
        foreach ($uma_list as $uma) {
            $umaban = $uma['umaban'];
            $registration = $uma['ketto_toroku_bango'];
            Race::writeUma($race_code, $umaban, $registration, $uma);

            $result[$umaban] = $uma;
            $exists[] = $registration;

            // オッズリスト作成
            if (isset($uma['odds'])) {
                $odds[$uma['umaban']] = floatval($uma['odds']);
                //echo "{$uma['umaban']}:{$uma['odds']}\n";
            }
        }

        // レース結果等書き込み
        $Race = Race::from('race_info')->where('race_code', $race_code)->first();
        if ($Race) {
            $Race->save(['result' => json_encode($race_result, JSON_UNESCAPED_UNICODE)], 'race_info');
            $start_time = strtotime($Race->day . " " . $Race->json('info', 'hasso_jikoku'));
            // オッズの記録 発走30分前まで記録
            if (time() < $start_time - 60 * 30) {
                $Race->work(['last_odds' => $odds]);
                $Race->saveWork('race_info');
            }
        }

        // いない馬を無効化
        $UmaList = Race::from('race_uma')->where('race_code', $race_code)->all();
        foreach ($UmaList as $Uma) {
            if (!in_array($Uma->registration, $exists)) {
                $Uma->save(['umaban' => -1], 'race_uma');
            }
        }

        return $result;
    }

}