<?php

namespace classes\auth;

use Exception;

class AuthXClass extends AuthClass {

    public static string $provider = 'X';


    /**
     * 連携ログイン用URLの取得
     * @param $redirect_url
     * @return string
     * @throws Exception
     */

    static
    public function getLoginURL($redirect_url, $state = ''): string {

        if (empty($state)) $state = self::getLoginState();
        // 2. PKCE用のcode_verifierを生成 (43〜128文字の英数字・記号)
        $codeVerifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        setcookie('o2cv', $codeVerifier, time() + 86400);

        // 3. code_verifierをSHA-256でハッシュ化し、Base64URLエンコードしてcode_challengeを作成
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        // 4. 認可URLの組み立て
        $params = [
            'response_type' => 'code',
            'client_id' => config('X_CLIENT_ID'),
            'redirect_uri' => BASE_URL . config('X_CALLBACK_REDIRECT'),
            'scope' => 'tweet.read users.read offline.access',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];

        $authUrl = 'https://twitter.com/i/oauth2/authorize?' . http_build_query($params);

        if (isset($_GET['redirect_url'])) setcookie('redirect_step', $redirect_url, time() + 86400);

        return $authUrl;
    }



    /* エラー時
    error_description：エラーメッセージ 例：The resource owner denied the request.
    state:リクエスト時のstateの値
    error：エラー内容 例：access_denied

    成功時（初回）
    ["code"]=> string(20) "YKOWZlDTpz8iEAPaePEk"	// アクセストークン取得コード
    ["state"]=> string(6) "123456"
    */

    /**
     * @param $code string // アクセストークンの取得に使用される認可コード。有効期間は10分です。また、認可コードは1回のみ利用可能です。
     * @return array
     * @throws \Exception
     */

    public function token(string $code): array {
        $tokenUrl = 'https://api.x.com/2/oauth2/token';
        $codeVerifier = $_COOKIE['o2cv'] ?? '';
        setcookie('o2cv', '', time() - 3600);

        $postData = [
            'code' => $code,
            'grant_type' => 'authorization_code',
            'client_id' => config('X_CLIENT_ID'),
            'redirect_uri' => BASE_URL . config('X_CALLBACK_REDIRECT'),
            'code_verifier' => $codeVerifier,
        ];

        // Confidential Clientの場合はBasic認証ヘッダが必要
        $basicAuth = base64_encode(config('X_CLIENT_ID') . ':' . config('X_CLIENT_SECRET'));

        $ch = curl_init($tokenUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . $basicAuth,
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        try {
            $json = json_decode($response, true);
        } catch (Exception $e) {
            $json = [];
        }
        return $json;
    }

    /*成功時
    ["access_token"]=> string(236) "eyJhbGciOiJIUzI1NiJ9.2zEKv7VemzkH_VdT2HXwhKfjMdpv9J8b2ytNSKzhBmKSUXUpf0bHdV_d4H0SYshZ49e2NQ2vKJ7y7NqZ59yMKnJ9zIa_BxPGFy1xFYfKJVlI85eXgIgqhC8DPUNDQrsMDYHgY3DQx1LJDqYSifn-YMXjG67S4AFIbEKrM5iaaNM.a3qIey_bGdknsvcrL0I2WfxW3WgyNaivUELgCpuAmuQ"
    ["token_type"]=> string(6) "Bearer"
    ["refresh_token"]=> string(20) "taAoAdTmul8rlRHmLgWD"
    ["expires_in"]=> int(2592000)
    ["scope"]=> string(7) "profile"
    */

    public function profile($accessToken): array {

        $userUrl = 'https://api.x.com/2/users/me?user.fields=profile_image_url,description';

        try {
            $ch = curl_init($userUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken,],
            ]);

            $userResponse = curl_exec($ch);
            $userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $userData = json_decode($userResponse, true);
            $data = $userData['data'];
            $response['guid'] = self::makeGUID($data['id']);
            $response['displayName'] = $data['name'];
            $response['pictureUrl'] = $data['profile_image_url'];

        } catch (Exception $e) {
            $response = ['error' => $e->getMessage()];
        }
        return $response;
    }

    public function refresh($refresh_token): array {
        $tokenUrl = 'https://api.x.com/2/oauth2/token';
        // アクセストークン取得
        $postData = [
            'refresh_token' => $refresh_token,
            'grant_type'    => 'refresh_token',
            'client_id' => config('X_CLIENT_ID'),
        ];
        // Confidential Client (Web App等) の場合はBasic認証ヘッダが必要
        $basicAuth = base64_encode(config('X_CLIENT_ID') . ':' . config('X_CLIENT_SECRET'));

        $ch = curl_init($tokenUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($postData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . $basicAuth,
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        try {
            $json = json_decode($response, true);
        } catch (Exception $e) {
            $json = [];
        }

        return $json;
    }


}