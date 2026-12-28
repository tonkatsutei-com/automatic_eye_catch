<?php
/*
Plugin Name: Automatic Eye Catch
Plugin URI: https://manual.tonkatsutei.com/aec/
Description: アイキャッチを自動的に設定します。ユーザーズマニュアル: https://manual.tonkatsutei.com/aec/
Author: ton活亭
Version: 0.5.6
Author URI: https://twitter.com/tonkatsutei
Text Domain: automatic_eye_catch

変更履歴は CHANGELOG.md を参照。更新はコミットして GitHub へプッシュする。
*/

declare(strict_types=1);

namespace tonkatsutei\automatic_eye_catch\main;

if (!defined('ABSPATH')) exit;

//ini_set("display_errors", 'On');
//error_reporting(E_ALL ^ E_DEPRECATED);

// 自動更新
require_once('plugin-update-checker-5.0/plugin-update-checker.php');

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$myUpdateChecker = PucFactory::buildUpdateChecker(
	'https://github.com/tonkatsutei-com/automatic_eye_catch/',
	__FILE__,
	'AEC'
);
$myUpdateChecker->setBranch('master');

// 本体読込
require_once('include/base.php');
