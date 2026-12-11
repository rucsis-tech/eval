<?php

class Image extends Model {

    protected static string $tableName = 'image';
    const CATEGORY_NONE = 'none';
    const CATEGORY_WP_POSTS = 'wp_posts';
    const CATEGORY_WP_EYECATCH = 'wp_eyecatch';
    const CATEGORY_AUTHOR = 'author';
    const CATEGORY_AUTHOR_HEADER = 'author_header';
    const CATEGORY_TOPIC = 'topic';
    const CATEGORY_TOPIC_THUMBNAIL = 'topic_thumb';
    const CATEGORY_RECOMMEND = 'recommend';
    const CATEGORY_ICON = 'icon';
    const CLOUDFRONT = 'https://d1yfn3shv1fajd.cloudfront.net/';

    /**
     * 画像をS3へ保存しimage レコードを得る
     * @param $category
     * @param $rid
     * @param $path
     * @param string $origin
     * @param bool $override
     * @return Image|null
     * @throws Exception
     */

    static
    public function transcript($category, $rid, $path, $origin = '', $override = true) {
        $ext = strtolower(pathinfo($origin, PATHINFO_EXTENSION));
        if (empty($ext)) strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = $ext;
        if ($ext == 'jpg') $type = 'jpeg';
        if ($ext == 'jpeg') $ext = 'jpg';

        $origin = $origin ?: $path;
        $data = ['category' => $category, 'rid' => $rid, 'origin' => $origin, 'updated_at' => self::date()];
        $ExistsQuery = self::where('category', $category);
        if ($rid) {
            $ExistsQuery->where('rid', $rid);
        } else {
            $ExistsQuery->where('origin', $origin);
        }
        $Exists = $ExistsQuery->first();
        if ($Exists && $override) {
            // 既存上書き
            $id = $Exists->id;
            list($s3_path, $hash) = explode('?', $Exists->src);
        } else {
            // 新規挿入
            $id = self::insert($data);
            $filename = substr(md5($id), 0, 3) . uniqid() . '.' . $ext;
            $s3_path = $category . '/' . sprintf("%03d", intval($id / 1000)) . '/' . $filename;
        }
        // HASH更新
        self::where('id', $id)->update(['src' => self::getUpdateSrc($s3_path)]);

        //S3書き込み
        $picture = file_get_contents($path);
        $ContentType = "image/{$type}";
        AWSS3::putS3($s3_path, $picture, $ContentType);

        return self::first($id);
    }

    static private function getUpdateSrc($src) {
        if (str_contains($src, '?')) {
            $src = explode('?', $src)[0];
        }
        return $src . '?' . uniqid();
    }


    // --------------------------------------------------------------------------------------------------------------------------------
    // --------------------------------------------------------------------------------------------------------------------------------

    public function datalize() {
        $this->url = AWSS3::getS3URL($this->src);
    }

    public function deleteImage() {
        $path = explode('?', $this->src)[0];
        AWSS3::deleteS3($path);
        $this->save(['category' => self::CATEGORY_NONE]);
    }

}