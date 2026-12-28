<?php

declare(strict_types=1);

namespace tonkatsutei\automatic_eye_catch\no_image;

use tonkatsutei\automatic_eye_catch\base\_options;

if (!defined('ABSPATH')) exit;
class _no_image
{
	// No Image の添付を見分ける目印（postmeta）
	const META_KEY = '_automatic_eye_catch_no_image';

	// 登録処理を直列化する MySQL の名前付きロック
	const LOCK_NAME = 'automatic_eye_catch_no_image';

	// ロック取得の待ち時間（秒）
	const LOCK_TIMEOUT = 5;

	// 他リクエストの登録完了を待つときの再試行回数・間隔（マイクロ秒）
	const WAIT_RETRY = 5;
	const WAIT_INTERVAL_US = 200000;

	/**
	 * No Image をアイキャッチに設定します。
	 * 3. メディアに登録済みの No Image があればそれを設定します。
	 * 4. 無ければメディアへ登録してから設定します。
	 */
	public static function set_no_image(int $post_id): void
	{
		$img_id = self::get_or_register_id();

		// 登録できなかった時は何もしない（次のリクエストで再試行される）
		if ($img_id === 0) {
			return;
		}

		// no imageをアイキャッチに設定
		set_post_thumbnail($post_id, $img_id);
	}

	/**
	 * 3. 登録済みの No Image の添付 ID を返します。無ければ 4. として登録します。
	 */
	public static function get_or_register_id(): int
	{
		// 3. メディアに登録済みの No Image があれば再利用する
		$img_id = self::find_registered_id();
		if ($img_id !== 0) {
			return $img_id;
		}

		// 4. 無ければ登録する（重複登録を防ぐためロックで直列化する）
		return self::register();
	}

	/**
	 * メディアに登録済みの No Image の添付 ID を探します（無ければ 0）。
	 * 探索順: ① オプションに保存した ID → ② 目印（postmeta）→ ③ 旧版のファイル名
	 */
	public static function find_registered_id(): int
	{
		// 1. オプションに保存した ID が有効な添付ならそれを使う
		$img_id = (int)_options::get('no_image_id');
		if (self::is_attachment($img_id)) {
			self::remember($img_id);
			return $img_id;
		}

		// 2. 目印（postmeta）から検索する
		$ids = self::find_ids_by_meta(self::META_KEY, '1', '=');
		foreach ($ids as $id) {
			if (self::is_attachment($id)) {
				self::remember($id);
				return $id;
			}
		}

		// 3. 旧版で登録した添付（ファイル名が no_image で始まる PNG）から検索する
		$ids = self::find_ids_by_meta('_wp_attached_file', 'no_image', 'LIKE');
		foreach ($ids as $id) {
			if (!self::is_attachment($id)) {
				continue;
			}
			$file = (string)get_post_meta($id, '_wp_attached_file', true);
			if (self::is_no_image_file($file)) {
				self::remember($id);
				return $id;
			}
		}

		return 0;
	}

	/**
	 * 添付 ID を目印（postmeta）とオプションへ記録します。
	 * 次回以降は 1 の経路で確実に再利用できるようにします。
	 */
	private static function remember(int $img_id): void
	{
		if (get_post_meta($img_id, self::META_KEY, true) !== '1') {
			update_post_meta($img_id, self::META_KEY, '1');
		}
		if ((int)_options::get('no_image_id') !== $img_id) {
			_options::update('no_image_id', (string)$img_id);
		}
	}

	/**
	 * 添付（attachment）として使える ID かどうかを判定します。
	 * get_post(0) はグローバル $post を返すため、0 以下は必ず無効とします。
	 */
	public static function is_attachment(int $img_id): bool
	{
		if ($img_id <= 0) {
			return false;
		}

		$post = get_post($img_id);
		if (!($post instanceof \WP_Post)) {
			return false;
		}
		if ($post->post_type !== 'attachment') {
			return false;
		}

		// ゴミ箱の添付は使わない
		if ($post->post_status === 'trash') {
			return false;
		}

		return true;
	}

	/**
	 * 添付ファイルが No Image のものかどうかを判定します（旧版の登録を拾うため）。
	 */
	private static function is_no_image_file(string $attached_file): bool
	{
		$base = basename($attached_file);
		if (strpos($base, 'no_image') !== 0) {
			return false;
		}
		return strtolower((string)pathinfo($base, PATHINFO_EXTENSION)) === 'png';
	}

	/**
	 * postmeta の値から添付 ID を検索します（古いもの順）。
	 *
	 * @return int[]
	 */
	private static function find_ids_by_meta(string $key, string $value, string $compare): array
	{
		$ids = get_posts([
			'post_type'        => 'attachment',
			'post_status'      => ['inherit', 'publish', 'private'],
			'fields'           => 'ids',
			'posts_per_page'   => 20,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_query'       => [
				[
					'key'     => $key,
					'value'   => $value,
					'compare' => $compare,
				],
			],
		]);

		return array_map('intval', (array)$ids);
	}

	/**
	 * No Image をメディアへ登録します。
	 * 同時実行による重複登録を防ぐため、MySQL の名前付きロックで直列化します。
	 * ロックを取得できなかった場合は登録済みの添付を待って探し、無ければ 0 を返します
	 * （0 を返しても、次のリクエストで再試行されます）。
	 */
	private static function register(): int
	{
		$locked = self::lock();

		if ($locked === false) {
			// 他のリクエストが登録処理中
			return self::wait_for_registered_id();
		}

		try {
			// ロック待ちの間に他のリクエストが登録している場合があるため再確認する
			$img_id = self::find_registered_id();
			if ($img_id !== 0) {
				return $img_id;
			}

			return self::create_attachment();
		} finally {
			if ($locked === true) {
				self::unlock();
			}
		}
	}

	/**
	 * 名前付きロックを取得します。
	 *
	 * @return bool|null true: 取得できた / false: 他のリクエストが保持 / null: 判定不能（ロックせず続行）
	 */
	private static function lock(): ?bool
	{
		global $wpdb;
		$res = $wpdb->get_var(
			$wpdb->prepare('SELECT GET_LOCK(%s, %d)', self::LOCK_NAME, self::LOCK_TIMEOUT)
		);
		if ($res === '1') {
			return true;
		}
		if ($res === '0') {
			return false;
		}
		return null;
	}

	/**
	 * 名前付きロックを解放します。
	 */
	private static function unlock(): void
	{
		global $wpdb;
		$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', self::LOCK_NAME));
	}

	/**
	 * 他のリクエストによる登録の完了を待ち、登録済みの添付 ID を返します。
	 */
	private static function wait_for_registered_id(): int
	{
		for ($i = 0; $i < self::WAIT_RETRY; $i++) {
			usleep(self::WAIT_INTERVAL_US);
			$img_id = self::find_registered_id();
			if ($img_id !== 0) {
				return $img_id;
			}
		}
		return 0;
	}

	/**
	 * 同梱の No Image（PNG）を書き出してメディアへ登録します。
	 * 失敗した場合は一時ファイルを片付けて 0 を返します（オプションへは書き込みません）。
	 */
	private static function create_attachment(): int
	{
		if (!function_exists('media_handle_upload')) {
			require_once(ABSPATH . 'wp-admin/includes/image.php');
			require_once(ABSPATH . 'wp-admin/includes/file.php');
			require_once(ABSPATH . 'wp-admin/includes/media.php');
		}

		$upload_dir = wp_upload_dir();
		if (!empty($upload_dir['error'])) {
			return 0;
		}

		// 保存
		$file_name = 'no_image_' . md5(uniqid((string)wp_rand(), true)) . '.png';
		$temp_path = trailingslashit($upload_dir['path']) . $file_name;
		$img_data  = base64_decode(self::$no_image);
		if ($img_data === false || file_put_contents($temp_path, $img_data) === false) {
			return 0;
		}

		// メディアに登録
		$f = [
			'name'     => $file_name,
			'tmp_name' => $temp_path,
		];
		$img_id = media_handle_sideload($f);

		// 登録に失敗した時は後片付けをして 0 を返す
		if (is_wp_error($img_id) || (int)$img_id === 0) {
			if (file_exists($temp_path)) {
				@unlink($temp_path);
			}
			return 0;
		}

		$img_id = (int)$img_id;

		// 目印とオプションを保存する（次回以降はこの添付を再利用する）
		self::remember($img_id);

		return $img_id;
	}

	// NO IMAGE
	public static $no_image = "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";
}
