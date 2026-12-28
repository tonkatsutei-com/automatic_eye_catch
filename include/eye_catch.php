<?php

declare(strict_types=1);

namespace tonkatsutei\automatic_eye_catch\eye_catch;

if (!defined('ABSPATH')) exit;

use tonkatsutei\automatic_eye_catch\base\_common;
use tonkatsutei\automatic_eye_catch\no_image\_no_image;
use Exception;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class _eye_catch
{
	// 投稿時にアイキャッチを設定する
	public static function set_when_posts(object $post): void
	{
		$post_id = $post->ID;

		// アイキャッチが設定済みの際は抜ける
		$flag = has_post_thumbnail($post_id);
		if ($flag === true) {
			return;
		}

		// 記事のHTML
		$html = $post->post_content;

		// 整形
		$html = str_replace('"', "'", $html);
		$html = str_replace("\r\n", "\n", $html);
		$html = str_replace("\r", "\n", $html);
		$html = str_replace("\n", " ", $html);
		$html = str_replace("  ", " ", $html);

		// 最初のimgタグ
		$re = _common::between('<img', '>', $html);
		if (count($re) === 0) {
			_no_image::set_no_image($post_id);
			return;
		}
		$img_tag = $re[0];

		// 画像のURL
		$re = _common::between("src='", "'", $img_tag);
		if (count($re) === 0) {
			_no_image::set_no_image($post_id);
			return;
		}
		$url = $re[0];

		// ファイル名
		$file_name = basename($url);

		if (!function_exists('media_handle_upload')) {
			require_once(ABSPATH . 'wp-admin/includes/image.php');
			require_once(ABSPATH . 'wp-admin/includes/file.php');
			require_once(ABSPATH . 'wp-admin/includes/media.php');
		}

		// 外部サイトの画像かどうか
		// http/https のスキーム差で誤判定しないよう、スキームを揃えて比較する
		$upload_url  = set_url_scheme(wp_upload_dir()['url'], 'https');
		$compare_url = set_url_scheme($url, 'https');
		if (strpos($compare_url, $upload_url) === false) {
			$is_external = true;
		} else {
			$is_external = false;
		}

		// WPにアップロードされた画像の場合
		if ($is_external === false) {
			// 1. 画像のIDを取得、未登録の場合は0が返ってくる
			$img_id = attachment_url_to_postid($url);

			// 2. 1で取得できなかった時は img_tag の wp-image-* クラスから
			if ($img_id === 0) {
				if (preg_match('/wp-image-(\d+)/', $img_tag, $matches) === 1) {
					$img_id = (int)$matches[1];
				}
			}

			// 3. 2でも取得できなかった時は wp_postmeta から検索
			if ($img_id === 0) {
				global $wpdb;
				$like = '%' . $wpdb->esc_like($file_name) . '%';
				$sql = $wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_value LIKE %s LIMIT 1",
					$like
				);
				$meta_post_id = $wpdb->get_results($sql);
				if (count($meta_post_id) > 0) {
					$img_id = (int)$meta_post_id[0]->post_id;
				}
			}

			// 4. 3でも取得できなかった時は、アップロード済みの未登録ファイルを探索して登録
			if ($img_id === 0) {
				$img_path  = self::find_uploaded_file($file_name);

				// 実体があれば登録
				if ($img_path !== null) {
					$f = [
						'name'     => $file_name,
						'tmp_name' => $img_path,
					];
					$img_id = media_handle_sideload($f);
				}
			}

			// 5. 4で登録失敗した時はNoImageにして抜ける
			if (is_wp_error($img_id)) {
				_no_image::set_no_image($post_id);
				return;
			}
		}

		// 外部サイトの画像の場合はメディアに登録し画像のIDを取得
		if ($is_external) {
			$img_id = self::insert_attachment_from_url($url, $post_id, 30);
		}

		// IDを取得できなかった時はNoImageを指定して抜ける
		if ($img_id === 0 || $img_id === null) {
			_no_image::set_no_image($post_id);
			return;
		}

		//アイキャッチ画像に指定
		$res = set_post_thumbnail($post_id, $img_id);
	}

	/**
	 * アップロードディレクトリ配下から、指定のファイル名の実体を探します。
	 * exec('find') に依存せず、PHP のディレクトリ走査で探索します。
	 *
	 * @param string $file_name 探すファイル名（basename）。
	 * @return string|null 見つかった場合はその絶対パス。見つからない場合は null。
	 */
	private static function find_uploaded_file(string $file_name): ?string
	{
		$uploads_dir = wp_upload_dir()['basedir'];
		if (!is_dir($uploads_dir)) {
			return null;
		}

		try {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($uploads_dir, FilesystemIterator::SKIP_DOTS)
			);
			foreach ($iterator as $file) {
				/** @var SplFileInfo $file */
				if ($file->isFile() && $file->getFilename() === $file_name) {
					return $file->getPathname();
				}
			}
		} catch (Exception $e) {
			// 走査に失敗した場合は未検出として扱う
			return null;
		}

		return null;
	}

	/**
	 * 指定の URL の画像をダウンロードして、メディア ライブラリへ登録します。
	 * https://xakuro.com/blog/wordpress/1253/
	 * @param string $url
	 * @param int $post_id 投稿 ID。
	 * @param int $timeout タイムアウト。デフォルトは 30 秒。
	 * @return int|WP_Error 添付ファイル ID。失敗した場合はnull
	 */
	public static function insert_attachment_from_url(string $url, int $post_id = 0, int $timeout = 30): ?int
	{
		$tmp_file = download_url($url, $timeout);
		if (is_wp_error($tmp_file)) {
			return null;
		}

		$file = array(
			'name' => basename($url),
			'tmp_name' => $tmp_file,
		);
		$attachment_id = media_handle_sideload($file, $post_id);
		if (is_wp_error($attachment_id)) {
			return null;
		}

		return $attachment_id;
	}
}
