<?php

namespace classes\auth;

use classes\CryptClass;

class AuthClass {

    public static string $provider = '';
    const CRYPT_KEY = 'auth-crypt-13224';

    const STATE_LOGIN = 'state-login'; // 連携ログイン検証用
    const STATE_ENTRY = 'state-entry'; // 連携登録検証用
    const STATE_LINK = 'state-link';   // 連携登録検証用

    static
    public function getAuthAPI($provider): AuthClass {

        switch ($provider) {
            case 'CODE':
                $API = new AuthCodeClass();
                break;
            case 'FACEBOOK':
                $API = new AuthFacebookClass();
                break;
            case 'LINE':
                $API = new AuthLineClass();
                break;
            case 'GOOGLE':
                $API = new AuthGoogleClass();
                break;
            case 'TWITTER':
                $API = new AuthTwitterClass();
                break;
            case 'X':
                $API = new AuthXClass();
                break;
            case 'YAHOO':
                $API = new AuthYahooClass();
                break;
            case 'MAIL':
            default:
                $API = new AuthMailClass();
                break;
        }

        return $API;
    }

    /**
     * @param $redirect_url
     * @param $state
     * @return string
     */

    static
    public function getLoginURL($redirect_url, $state): string {
        return "";
    }


    static
    public function getLoginState($state_type = self::STATE_LOGIN): string {
        $provider = static::$provider;
        $state = MyAuthClass::saveTmp($state_type, $provider, ['provider' => $provider, 'time' => time()]);
        return $state;
    }

    static public function explodeLoginState($state): array {
        $Tmp = MyAuthClass::getTmp($state);
        if (empty($Tmp)) return [];
        return [
            'provider' => $Tmp->work('provider'),
            'state_type' => $Tmp->type,
            'id' => 0,
            'time' => $Tmp->work('time'),
        ];
    }

    static public function makeGUID($id): string {
        return static::$provider . '-' . $id;
    }

    public function token(string $code): array {
        return [];
    }

    public function profile($accessToken): array {
        return [];
    }

    public function refresh($refresh_token): array {
        return [];
    }


}