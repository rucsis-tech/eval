<?php

class Info extends Model {
    protected static string $tableName = 'info';

    const TYPE_NEWS = 'news';   // 速報
    const TYPE_INFO = 'info';
    const TYPE_TOPIC = 'topic';
    const TYPE_MODAL = 'modal';   // モーダル

    const TOPIC_CATEGORIES = ['WIN5攻略', '危険な人気馬', 'ラップ分析', '馬具情報', 'コラム', 'ニュース'];

    const MODAL_STYLES = ['v-tie', 'v-sub', 'v-pt', 'v-reg', 'v-sys'];
    const MODAL_CATEGORIES = ['キャンペーン', 'システム告知'];
    const MODAL_PATTERNS = ['1回', '毎セッション', '1日1回',];

    const MODAL_STATUS = [
        'stNoLogin' => '非ログイン',
        'stLogin' => 'ログイン(無料会員)',
        'stPremium' => 'プレミアム(全機能フル)会員',
        'stLite' => 'ライト(プレミアム以外)会員',
    ];
    const MODAL_PAGES = [
        'pgAll' => '全ページ',
        'pgTop' => 'TOP',
        'pgTopics' => 'トピックス',
        'pgTools' => '攻略ツール',
        'pgAchieve' => '的中実績',
        'pgRanking' => 'ランキング',
        'pgMypage' => 'マイページ',
    ];

    public function datalize(): self {
        if ($this->type == self::TYPE_NEWS) $this->datalizeNews();
        if ($this->type == self::TYPE_INFO) $this->datalizeInfo();
        if ($this->type == self::TYPE_TOPIC) $this->datalizeTopics();
        if ($this->type == self::TYPE_MODAL) $this->datalizeModal();
        $this->closed = !$this->publish;
        return $this;
    }

    public function store($post) {
        $this->priority = $post['priority'];
        $this->publish = $post['publish'] ? 1 : 0;
        $this->title = trim($post['title']);
        $this->start_at = empty($post['start_at']) ? null : $post['start_at'];
        $this->end_at = empty($post['end_at']) ? null : $post['end_at'];

        if ($this->type == self::TYPE_NEWS) $this->storeNews($post);
        if ($this->type == self::TYPE_INFO) $this->storeInfo($post);
        if ($this->type == self::TYPE_TOPIC) $this->storeTopics($post);
        if ($this->type == self::TYPE_MODAL) $this->storeModal($post);

        $this->save();
    }
    //---------------------------------------------------------------------
    //---------------------------------------------------------------------

    private function datalizeNews() {
        $this->link_url = $this->work('link_url');
        $this->content = $this->work('content', '');
    }

    private function storeNews($post) {
        $this->work([
            'link_url' => trim($post['link_url']),
            'content' => trim($post['content']),
        ]);
    }

    //---------------------------------------------------------------------
    // お知らせ　INFO
    //---------------------------------------------------------------------

    private function datalizeInfo() {
        $this->content = $this->work('content');

        // new 判定
        $this->new = (strtotime(!empty($this->start_at) ? $this->start_at : '2025-01-01') > strtotime("-22 hour")) ? 1 : 0;
    }

    private function storeInfo($post) {
        $this->work([
            'content' => trim($post['content']),
        ]);
    }

    /**
     * カイメ速報の追加
     * @param $place
     * @param $race_bango
     * @param $kaime_list
     * @return void
     * @throws Exception
     */
    public static function addKaimeNews($place, $race_bango, $kaime_list): void {
        foreach ($kaime_list as $kaime) {
            if (!empty($kaime['title'])) {
                $News = Info::where('title', $kaime['title'])->first();
                if (!$News) {
                    $rate = $kaime['payoff'] / 100;
                    $yen = ($kaime['payoff'] > 10000 ? intval($kaime['payoff'] / 10000) . '万' : '') . ($kaime['payoff'] % 10000);
                    $text = "Eval、{$place}{$race_bango}R {$kaime['ticket']}{$rate}倍<b>【{$yen}円】</b>的中！";
                    Info::insert([
                        'type' => Info::TYPE_NEWS,
                        'title' => trim($kaime['title']),
                        'start_at' => Race::date(),
                        'end_at' => '2100-01-01',
                        'priority' => 1,
                        'work' => json_encode(['content' => $text], JSON_UNESCAPED_UNICODE),
                        'publish' => 1,
                    ]);
                }
            }
        }
    }

    //---------------------------------------------------------------------
    // トピックスTOPICS
    //---------------------------------------------------------------------

    private function datalizeTopics(): void {
        $this->content = $this->work('content');
    }

    private function storeTopics($post): void {
        if (isset($post['image_id'])) $this->image_id = trim($post['image_id']);
        $this->category = trim($post['category']);
        $this->work([
            'content' => trim($post['content']),
        ]);
    }

    //---------------------------------------------------------------------
    // モーダル Modal
    //---------------------------------------------------------------------

    private function datalizeModal(): void {
        $this->content = $this->work('content');
        $this->label = $this->work('label');
        $this->pattern = $this->work('pattern');
        $this->days = $this->work('days');
        $this->caption = $this->work('caption');
        $this->link_url = $this->work('link_url');
        $this->style = $this->work('style');

        $this->status = $this->work('status', []);
        $this->pages = $this->work('pages', []);

    }

    private function storeModal($post): void {
        $this->category = trim($post['category']);
        $this->work([
            'content' => trim($post['content']),
            'label' => trim($post['label']),
            'pattern' => trim($post['pattern']),
            'days' => trim($post['days']),
            'caption' => trim($post['caption']),
            'link_url' => trim($post['link_url']),
            'style' => trim($post['style']),
            'status' => $post['status'] ?? [],
            'pages' => $post['pages'] ?? [],
        ]);
    }

}