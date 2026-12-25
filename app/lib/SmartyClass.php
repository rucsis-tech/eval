<?php

// -------------------------------------------------------------
// HTMLテンプレート表示用の SMARTY に セッション管理を追加したクラス
// -------------------------------------------------------------

use classes\auth\AuthClass;
use classes\auth\AuthMailClass;
use classes\SessionClass;
use Smarty\Smarty;

class SmartyClass extends Smarty {

    public array $const = [];
    public array $JSON = [];
    public string $method = '';
    public Member|null $Member = null;
    public SubscriptionEx|null $Subscription = null;
    public bool $isLogin = false;
    private static array $watches = [];

    /**
     * @throws Exception
     */
    function __construct($session_enable = true) {

        parent::__construct();

        // アクセス制限チェック
        App::restrictServerAccess();
        if (App::isLocal()) Limiter::tick();

        $this->method = $_SERVER["REQUEST_METHOD"] ?? '';

        // WEBセッション処理とユーザー認証
        if ($session_enable) {

            // セッションログイン処理
            SessionClass::checkWebSession();
            try {
                $User = User::logined();
            } catch(AppException $e) {
                // 認証エラー
                $this->location('/error', $e->getMessage());
            }

            $this->Member = Member::getMember($User->uid);
            $this->Member->providor = $User->provider ?? '';
            if ($this->Member->uid) {
                // Member - EMAIL確認
                if (empty($this->Member->email) && $User->provider == AuthMailClass::$provider) {
                    $this->Member->save(['email' => $User->auth_email ?? '']);
                }
                // 最終アクセス更新
                $accessed_time = strtotime($this->Member->accessed_at);
                $privacy_policy_update = strtotime(App::PRIVACY_POLICY_UPDATE);
                if (time() > $privacy_policy_update && $accessed_time < $privacy_policy_update) {
                    // privacy_policy_update の必要がありPOPUP表示、accessed_at を更新しない
                    $this->assign('privacy_policy_update', $privacy_policy_update);
                } else if ($accessed_time < time() - 60 * 10) {
                    // 毎回じゃなくていいので更新
                    Member::conditionAt($this->Member->uid, member::CONDITION_ACCESSED_AT);
                }
                // last_login 更新
                if (\classes\SessionClass::$STATE) {
                    User::sql("UPDATE member_condition SET ua_id=? , last_login_at = NOW() WHERE uid= ?", [AppLog::getUAID(), $User->uid]);
                }
                // サブスク確認
                $this->Subscription = SubscriptionEx::currentQuery($this->Member->uid, SubscriptionEx::KIND_CENTER)->first();
                $this->Member->subscription_id = $this->Subscription->id ?? ($this->Member->subscription_id == -1 ? -1 : 0);
            }

            // 会員種別
            if ($this->Member->uid) $this->Member->member_type = ($this->Subscription) ? Member::MEMBER_TYPE_SUBSC : Member::MEMBER_TYPE_FREE;
            $this->assign("member_type", $this->Member->member_type);

            $this->assign("Member", $this->Member);
            $this->assign("is_login", !empty($this->Member->uid));

            // UID記録
            App::setCookieUID(User::logined()->uid);
        }

        $this->template_dir = [APP_ROOT . 'templates/'];
        $this->compile_dir = TMP_DIR . 'smarty/';
        if (!file_exists($this->compile_dir)) {
            mkdir($this->compile_dir, 0777, true);
        }
        SmartyExtensions::setExtensions($this);

        $this->assign('Smarty', $this);
        $this->assign('title', config('APP_NAME'));


    }


    /**
     * 遷移
     * @param $url
     * @return void
     */

    #[NoReturn]
    public function location($url, $message = null) {
        if ($message) setcookie("app_message", $message, time() + 86000, '/');
        header("Location: " . $url);
        exit();
    }

    /**
     * 指定メソッドの場合実行する
     * @param $method
     * @param $function
     * @return ?bool
     * @throws Exception
     */
    public function method($method, $function): ?bool {
        try {
            if (strtolower($this->method) == strtolower($method)) {
                return $function($this);
            }
            return false;
        } catch (Exception $e) {
            AppLog::except($e);
            throw $e;
        }
    }

    public function actionGET($function) {
        $this->method('GET', $function);
    }

    public function actionPOST($function) {
        $this->method('POST', $function);
    }

    /**
     * @param $function
     * @return mixed
     */
    public function action($function): mixed {
        return $function($this);
    }

    /**
     * API処理
     * @param $template_file
     * @return void
     */
    public function api($function) {
        header("Content-Type: application/json; charset=utf-8");
        // POST-JSONパラメータ受信処理
        try {
            $this->JSON = json_decode(file_get_contents('php://input'), true);
        } catch (Exception $e) {
            $this->JSON = [];
        }

        return $function($this);
    }

    public function display($template = null, $cache_id = null, $compile_id = null) {
        if (!empty(self::$watches)) {
            self::watch('display');
            $this->assign('debug_watches', self::$watches);
        }

        parent::display($template, $cache_id, $compile_id);
    }

    static public function watch($name) {
        $now = intval((microtime(true) - SYSTEM_START_MICRO_TIME) * 1000);
        if (count(self::$watches) > 0) {
            $pre = count(self::$watches) - 1;
            self::$watches[$pre]['ms'] = $now - self::$watches[$pre]['time'];
        }
        self::$watches[] = ['name' => $name, 'time' => $now, 'ms' => 0];

        return self::$watches;

    }


    /**
     * 認証完了後のリダイレクト
     * @return void
     */
    public function redirectAuth(): void {
        if (SessionClass::$STATE_TYPE == AuthClass::STATE_ENTRY) {
            $this->location('/auth/finish');
        }

        $redirect = !empty($_COOKIE['auth_redirect']) ? $_COOKIE['auth_redirect'] : BASE_URL;
        setcookie('auth_redirect', '', time() - 86400, '/');
        $this->location($redirect);
    }

}
