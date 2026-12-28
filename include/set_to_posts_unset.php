<?php

declare(strict_types=1);

namespace tonkatsutei\automatic_eye_catch\set_to_posts_unset;

use tonkatsutei\automatic_eye_catch\eye_catch\_eye_catch;

if (!defined('ABSPATH')) exit;
class _set_to_posts_unset
{
	public static function set_to_posts_unset(): void
	{
		global $wpdb;

		// 公開済みでアイキャッチが未設定の投稿を検索
		// テーブル名は $wpdb のプロパティを使う（プレフィックス変更環境でも動作させる）
		$sql = <<<EOD
			SELECT      p.ID AS id
			FROM        {$wpdb->posts} AS p
			WHERE       p.post_type = 'post'
			AND         p.post_status IN ('publish', 'future')
			AND         NOT EXISTS (
							SELECT  1
							FROM    {$wpdb->postmeta} AS pm
							WHERE   pm.meta_key = '_thumbnail_id'
							AND     pm.post_id  = p.ID )
			ORDER BY    p.post_date DESC
			LIMIT       5
EOD;
		$dsn = $wpdb->get_results($sql);

		foreach ($dsn as $i) {
			$post_id = (int)$i->id;
			$post    = get_post($post_id);
			_eye_catch::set_when_posts($post);
		}
	}
}
