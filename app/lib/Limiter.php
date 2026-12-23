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

    /**
     *
     * @return void
     */

    static public function tick(): void {
        // 特定のキャッシュディレクトリがないと動作しない
        if (!file_exists(self::$RELEASE_CACHE_DIR)) return;

        // テンポラリディレクトリ確認
        if (!file_exists(self::$TMP_LIMITER_DIR)) mkdir(self::$TMP_LIMITER_DIR, 0777);
        if (!file_exists(self::$TMP_BLOCK_DIR)) mkdir(self::$TMP_BLOCK_DIR, 0777);
        if (!file_exists(self::$TMP_MARK_DIR)) mkdir(self::$TMP_MARK_DIR, 0777);

        // アクセスマークの管理とブロックファイル作成
        self::checkMarkAndBlockFile();

        // 古いブロックファイル除去
        self::sweepBlockFile();

        // GoogleIPリスト取得・作成
        if (!file_exists(self::$GOOGLE_IP_FILE) || filemtime(self::$GOOGLE_IP_FILE) < time() - 86400) {
            $gip24 = self::getGoogleIP24();
            file_put_contents(self::$GOOGLE_IP_FILE, $gip24);
        }
    }

    /**
     * 処理開始時措置
     * @return void
     */

    static public function loadStartBlock() {
        // URL精査
        $REQUEST_URI = $_SERVER['REQUEST_URI'] ?? '';
        $QUERY_STRING = $_SERVER['QUERY_STRING'] ?? '';
        // パスによる例外処置
        // meta-web indexer のアクセスがあまりに多すぎるので trq2は not found とする trq2失敗の一時処置
        if (str_contains($REQUEST_URI, '?trq2=') && empty($_COOKIE['uid'])) self::notFound();
        // 即ブロック
        if (strlen($QUERY_STRING) > 50 && str_contains($QUERY_STRING, 'SELECT%')) self::teapot(); // SQLインジェクションしかない

        if ($QUERY_STRING) $REQUEST_URI = substr($REQUEST_URI, 0, strlen($REQUEST_URI) - strlen($QUERY_STRING) - 1);
        //if (empty($REQUEST_URI) || $REQUEST_URI == '/') return true; // ROOT
        //if (str_contains($REQUEST_URI, '/auth/v3')) return true;     // auth
        //if (str_contains($REQUEST_URI, '/api/')) return true;        // api

        // .env　探すとか攻撃しかない
        if (str_contains($REQUEST_URI, '/.env')) {
            self::makeBlockFile(self::getIP());
            self::teapot();
        }

    }


    static public function balancer() {
        // IPアドレスでチェック
        self::markAccessBlock(Limiter::getIP());

        // CPU使用率の確認
        //if (file_exists(self::$API_USAGE_FILE)) self::$API_CPU_USAGE = intval(trim(file_get_contents(self::$API_USAGE_FILE)));
        if (file_exists(self::$WEB_USAGE_FILE)) self::$WEB_CPU_USAGE = intval(trim(file_get_contents(self::$WEB_USAGE_FILE)));

        if (self::$WEB_CPU_USAGE > 50) {
            $print = self::getAccessPrint();
            self::markAccessBlock($print);
        }

    }

    /**
     * 固有アクセス紋を取得
     * @return string
     */
    static public function getAccessPrint(): string {
        $aia = self::getAccessInfoArray();
        return md5(implode('-', $aia));
    }

    /**
     * $_SERVER情報を整理する
     * @return array
     */
    static public function getAccessInfoArray(): array {
        $server = $_SERVER;
        // ほぼ共通の項目　精査不要なため削除
        $clears = [
            'USER', 'HOME', 'SCRIPT_NAME', 'QUERY_STRING', 'REQUEST_METHOD', 'SERVER_PROTOCOL', 'GATEWAY_INTERFACE', 'REMOTE_PORT',
            'SCRIPT_FILENAME', 'SERVER_ADMIN', 'CONTEXT_DOCUMENT_ROOT', 'CONTEXT_PREFIX', 'REQUEST_SCHEME', 'DOCUMENT_ROOT',
            'REQUEST_URI', 'REMOTE_ADDR', 'SERVER_PORT', 'SERVER_ADDR', 'SERVER_NAME', 'SERVER_SOFTWARE', 'SERVER_SIGNATURE', 'PATH',
            'HTTP_X_AMZN_TRACE_ID', 'HTTP_HOST', 'HTTP_X_FORWARDED_PORT', 'HTTP_X_FORWARDED_PROTO', 'UNIQUE_ID', 'FCGI_ROLE', 'PHP_SELF', 'REQUEST_TIME_FLOAT', 'REQUEST_TIME',

            'MIBDIRS', 'MYSQL_HOME', 'PHP_PEAR_SYSCONF_DIR', 'OPENSSL_CONF', 'PHPRC', 'TMP', 'SystemRoot'
        ];
        $clears = array_merge($clears, array_keys($_ENV));
        foreach ($clears as $key) {
            unset($server[$key]);
            unset($server["REDIRECT_{$key}"]);
        }
        $server['COOKIES'] = count($_COOKIE);
        return $server;
    }

    static public function checkServerPrint($print): int {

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
     * 指定識別子でアクセスマークファイルを作成する
     * アクセス過多ならブロック
     * @param $identifier
     * @return void
     */

    static public function markAccessBlock($identifier): void {

        // デプロイサーバ以外では動作しない
        if (!file_exists(self::$RELEASE_CACHE_DIR)) return;

        try {
            // アクセス停止指名ファイル確認
            $block_file = self::$TMP_BLOCK_DIR . "/{$identifier}";
            if (file_exists($block_file)) {
                if (filemtime($block_file) > time() - 300) self::tooManyRequests();
            };

            // アクセス記録
            $m_dir = self::$TMP_MARK_DIR . '/' . date('YmdHi');
            if (!file_exists($m_dir)) mkdir($m_dir, 0777, true);
            $mark_file = "{$m_dir}/{$identifier}";

            if (!file_exists($mark_file)) {
                touch($mark_file);
            } else {
                $fp = fopen($mark_file, 'a');
                fwrite($fp, "1");
                fclose($fp);
            }
        } catch (Throwable $exception) {
            return;
        }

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
                    // 削除
                    unlink($mark_file);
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
    static public function sweepBlockFile(): void {
        // 停止ファイル調査
        foreach (glob(self::$TMP_BLOCK_DIR . "/block.*") as $block_file) {
            if (filemtime($block_file) + 300 < time()) {
                unlink($block_file);
            }
        }
    }


    /**
     * GoogleのボットアクセスIPか確認
     * @param $ip
     * @return bool
     */

    static function isGoogleIP($ip): bool {
        if (!file_exists(self::$GOOGLE_IP_FILE)) self::init();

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

    static public function getIP(): string {
        return $_SERVER["HTTP_X_FORWARDED_FOR"] ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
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
