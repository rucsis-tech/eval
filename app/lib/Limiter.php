<?php

use JetBrains\PhpStorm\NoReturn;

class Limiter {

    private static $RELEASE_CACHE_DIR = '/opt/eval/cache';
    private static $TMP_LIMITER_DIR = '/opt/eval/cache/limiter';
    private static $TMP_BLOCK_DIR = '/opt/eval/cache/limiter/block';
    private static $TMP_MARK_DIR = '/opt/eval/cache/limiter/mark';
    private static $GOOGLE_IP_FILE = '/opt/eval/cache/limiter/google.txt';

    public static $WEB_CPU_USAGE = 0;
    public static $API_CPU_USAGE = 0;
    //private static $API_USAGE_FILE = '/tmp/api.cpu';
    private static $WEB_USAGE_FILE = '/tmp/ec2.cpu';
    private static $echo = '';

    private static $IPS = [];


    /**
     *
     * @return void
     */

    static public function tick(): void {
        // 特定のキャッシュディレクトリがないと動作しない
        if (!file_exists(self::$RELEASE_CACHE_DIR)) return;

        // テンポラリディレクトリ確認
        if (!file_exists(self::$TMP_LIMITER_DIR)) self::mkchdir(self::$TMP_LIMITER_DIR);
        if (!file_exists(self::$TMP_BLOCK_DIR)) self::mkchdir(self::$TMP_BLOCK_DIR);
        if (!file_exists(self::$TMP_MARK_DIR)) self::mkchdir(self::$TMP_MARK_DIR);

        // アクセスマークの管理とブロックファイル作成
        self::checkMarkAndBlockFile();

        // 古いブロックファイル除去
        self::sweepBlockFile(86400);

        // GoogleIPリスト取得・作成
        if (!file_exists(self::$GOOGLE_IP_FILE) || filemtime(self::$GOOGLE_IP_FILE) < time() - 86400) {
            $gip24 = self::getGoogleIP24();
            file_put_contents(self::$GOOGLE_IP_FILE, $gip24);
        }
    }

    static private function mkchdir($dir) {
        try {
            mkdir($dir, 0777);
            chgrp($dir, 'apache');
            chown($dir, 'ec2-user');
        } catch (Throwable $e) {

        }
    }

    /**
     * 処理開始時措置
     * @return void
     */

    static public function loadStartBlock(): void {
        self::$IPS = self::getIPS();

        // URL精査
        $REQUEST_URI = $_SERVER['REQUEST_URI'] ?? '';
        $QUERY_STRING = $_SERVER['QUERY_STRING'] ?? '';
        if ($QUERY_STRING) $REQUEST_URI = substr($REQUEST_URI, 0, strlen($REQUEST_URI) - strlen($QUERY_STRING) - 1);

        // meta-web indexer のアクセスがあまりに多すぎるので trq2は not found とする trq2失敗の一時処置
        if (str_contains($REQUEST_URI, '?trq2=') && empty($_COOKIE['uid'])) self::notFound();
        // 即ブロック
        if (str_contains($QUERY_STRING, 'SELECT%')) self::blockIllegal(); // SQLインジェクションしかない
        if (str_contains($REQUEST_URI, '/.env')) self::blockIllegal();  // .env　探すとか攻撃しかない

        // パスによる例外処置
        if (str_contains($REQUEST_URI, '/auth/v3')) return;     // auth
        if (str_contains($REQUEST_URI, '/cms/')) return;        // cms
        if (str_contains($REQUEST_URI, '/admin/')) return;      // admin
        if (str_contains($REQUEST_URI, '/api/')) return;        // api

        // ブロック
        foreach (self::$IPS as $IP) if (self::checkBlockFile($IP)) self::tooManyRequests();
        // アクセス頻度の記録
        foreach (self::$IPS as $IP) self::markAccess($IP);

        // CPU使用率の確認
        //if (file_exists(self::$API_USAGE_FILE)) self::$API_CPU_USAGE = intval(trim(file_get_contents(self::$API_USAGE_FILE)));
        //if (file_exists(self::$WEB_USAGE_FILE)) self::$WEB_CPU_USAGE = intval(trim(file_get_contents(self::$WEB_USAGE_FILE)));

    }


    /**
     * 指定識別子でアクセスマークファイルを作成する
     * アクセス過多ならブロック
     * @param $identifier
     * @return void
     */

    static private function markAccess($identifier): void {

        // デプロイサーバ以外では動作しない
        if (!file_exists(self::$RELEASE_CACHE_DIR)) return;

        try {
            // アクセス記録
            $m_dir = self::$TMP_MARK_DIR . '/' . date('YmdHi');
            if (!file_exists($m_dir)) mkdir($m_dir, 0777, true);
            $mark_file = "{$m_dir}/{$identifier}";

            if (!file_exists($mark_file)) {
                touch($mark_file);
                //file_put_contents(self::$TMP_MARK_DIR . "/{$identifier}", print_r(self::getAccessHeaders(), true));
            } else {
                $fp = fopen($mark_file, 'a');
                fwrite($fp, "1");
                fclose($fp);
            }
        } catch (Throwable $exception) {
            return;
        }

    }



    /**
     * 固有アクセス紋を取得
     * @return string
     */
    static private function getAccessHeaderPrint(): string {

        if (!empty($_COOKIE['uid'])) return $_COOKIE['uid'];
        if (!empty($_COOKIE['trq2'])) return $_COOKIE['trq2'];

        $aha = self::getAccessHeaders();
        $ahp = md5(implode('-', $aha));
        header("X-User-AHP: {$ahp}");
        return $ahp;
    }

    /**
     * $_SERVER情報を整理する
     * @return array
     */
    static private function getAccessHeaders(): array {
        $allHeaders = getallheaders();
        //$original_keys = array_keys($allHeaders);
        $headers = [];
        foreach ($allHeaders as $header => $value) $headers[strtolower($header)] = $value;
        // UNIQあるいは信頼できない情報を消去
        $resets = [
            'referer', 'user-agent', 'content-length', 'cookie', 'origin',
            'x-forwarded-for', 'x-forwarded-port', 'x-forwarded-proto', 'x-request-id', 'x-amzn-trace-id',
        ];
        foreach ($resets as $key) if (isset($headers[$key])) $headers[$key] = '';
        //$headers['original-headers'] = implode(',', $original_keys);

        return $headers;
    }

    static private function checkServerPrint($print): int {

        $evil = 0;
        if (empty($print['HTTP_ACCEPT_LANGUAGE'])) {
            $evil += 50;
        } else {
            if (!str_contains($print['HTTP_ACCEPT_LANGUAGE'], 'ja')) $evil += 50;
        }

        if (empty($print['COOKIES'])) {
            $evil += 50;
        } else {
            if ($print['COOKIES'] < 1) $evil += 50;
        }

        return $evil;
    }

    /**
     * @param $identifier
     * @return bool
     */
    private static function checkBlockFile($identifier): bool {
        // アクセス停止指名ファイル確認
        $block_file = self::$TMP_BLOCK_DIR . "/{$identifier}";
        if (file_exists($block_file)) {
            if (filemtime($block_file) > time() - 300) return true;
        };
        return false;
    }


    // -------------------------------------------------------------------------------------------------
    // -------------------------------------------------------------------------------------------------


    /**
     * MARKディレクトリの整理とブロックファイルの生成
     * @return void
     */

    static public function checkMarkAndBlockFile(): void {
        // デプロイサーバ以外では動作しない
        if (!file_exists(self::$RELEASE_CACHE_DIR)) return;

        // 現在ディレクトリ
        $m_dir = self::$TMP_MARK_DIR . '/' . date('YmdHi');
        // 判定対象ディレクトリ取得・確認と削除
        foreach (glob(self::$TMP_MARK_DIR . "/*", GLOB_ONLYDIR) as $dir) {
            if ($m_dir != $dir) {
                // IPファイル精査
                foreach (glob("{$dir}/*") as $mark_file) {
                    // 1分間に30リクエスト超  // 停止ファイル作成
                    if (filesize($mark_file) > 30) self::makeBlockFile(basename($mark_file));
                    try {
                        // 削除
                        unlink($mark_file);
                    } catch (Throwable $exception) {
                        continue;
                    }
                }
                // ディレクトリ削除
                rmdir($dir);
            }
        }


    }

    /**
     * ブロックファイル作成
     * @param $ipfile
     * @return void
     */
    static public function makeBlockFile($identifier): void {
        touch(self::$TMP_BLOCK_DIR . "/{$identifier}");
        self::isCli(date('YmdHi') . " block: {$identifier}");
    }


    /**
     * 古いブロックファイルの削除
     * @return void
     */
    static public function sweepBlockFile($sec = 300): void {
        // 停止ファイル調査
        foreach (glob(self::$TMP_BLOCK_DIR . "/block.*") as $block_file) {
            if (filemtime($block_file) + $sec < time()) {
                try {
                    unlink($block_file);
                } catch (Throwable $exception) {
                    continue;
                }
            }
        }
    }


    /**
     * GoogleのボットアクセスIPか確認
     * @param $ip
     * @return bool
     */

    static function isGoogleIP($ip): bool {
        if (!file_exists(self::$GOOGLE_IP_FILE)) file_put_contents(self::$GOOGLE_IP_FILE, self::getGoogleIP24());

        $gip24 = file_get_contents(self::$GOOGLE_IP_FILE);
        $ipv4 = explode('.', $ip);
        $ip24 = $ipv4[0] . '.' . $ipv4[1] . '.' . $ipv4[2];
        if (str_contains($gip24, $ip24)) return true;
        return false;
    }

    /**
     * GoogleクローラーのIPアドレスを取得・キャッシュ作成
     * @return string
     */
    static function getGoogleIP24(): string {
        $result = [];
        // https://developers.google.com/static/crawling/ipranges/common-crawlers.json
        $json = file_get_contents('https://developers.google.com/static/crawling/ipranges/common-crawlers.json');
        $ips = json_decode($json, true);
        $prefix_list = $ips['prefixes'] ?? [];
        foreach ($prefix_list as $prefix) {
            if (isset($prefix['ipv4Prefix'])) {
                $ipv4Prefix = $prefix['ipv4Prefix'];
                $ipv4 = explode('.', $ipv4Prefix);
                $ip24 = '[' . $ipv4[0] . '.' . $ipv4[1] . '.' . $ipv4[2] . ']';
                $result[$ip24] = 1;
            }
        }
        return implode("\n", array_keys($result));
    }

    static public function getIPS(): array {
        $x_ip = $_SERVER["HTTP_X_FORWARDED_FOR"] ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $list = [];
        if (str_contains($x_ip, ',')) {
            $list = explode(',', $x_ip);
        } else {
            $list = [$x_ip];
        }
        $list[] = self::getAccessHeaderPrint();
        return $list;
    }

    public
    static function isCli($echo = null): bool {
        $isCLI = (php_sapi_name() == 'cli');
        if ($echo) {
            $echo .= "\n";
            if ($isCLI) {
                echo $echo;
            } else {
                self::$echo .= $echo;
            }
        }
        return $isCLI;
    }

    // -------------------------------------------------------------------------------------------------
    // -------------------------------------------------------------------------------------------------

    /**
     * 即ブロック対象
     * @return void
     */
    #[NoReturn]
    static private function blockIllegal(): void {
        foreach (self::$IPS as $IP) {
            self::makeBlockFile($IP);
        }
        self::badRequest();
    }


    /**
     * リクエスト過多で終了
     * @return void
     */
    #[NoReturn]
    static public function tooManyRequests(): void {
        header('HTTP/1.1 429 Too Many Requests');
        echo "429 Too Many Requests";
        exit;
    }

    #[NoReturn]
    static public function notFound(): void {
        header('HTTP/1.1 404 Not Found');
        echo "404 Not Found";
        exit;
    }

    #[NoReturn]
    static public function badRequest(): void {
        header('HTTP/1.1 400 Bad Request');
        echo "400 Bad Request";
        exit;
    }

    #[NoReturn]
    static public function teapot(): void {
        // サーバーは、ティーポットでコーヒーを淹れようとする試みを拒否します。
        header('HTTP/1.1 418 I\'m a teapot');
        echo "418 I'm a teapot";
        exit;
    }
    // -------------------------------------------------------------------------------------------------
    // -------------------------------------------------------------------------------------------------
}
