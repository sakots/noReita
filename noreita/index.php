<?php
//--------------------------------------------------
//  おえかきけいじばん「noReita」
//  by sakots & OekakiBBS reDev.Team  https://oekakibbs.moe/
//--------------------------------------------------

// スクリプトのバージョン
const REITA_VER = 'v4.15.6 lot.261230.0';

require_once __DIR__ . '/app_bootstrap.inc.php';
$en = app_bootstrap(__DIR__);
$startup_translation = BoardTranslation::forRequest();
require_once __DIR__ . '/application_context.inc.php';
require_once __DIR__ . '/post_controller.inc.php';
require_once __DIR__ . '/paint_controller.inc.php';

// functions.phpのバージョンを確認
if(!defined('FUNCTIONS_VER') || FUNCTIONS_VER < 20261229) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'functions.php']));
}

// 公開画面へのPHPエラー詳細表示を止め、非公開ログへ記録する。
if (!defined('ERROR_HANDLER_INC_VER') || ERROR_HANDLER_INC_VER < 20261229) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'error_handler.inc.php']));
}

// request_security.inc
check_file(__DIR__.'/request_security.inc.php', $startup_translation);
require_once(__DIR__.'/request_security.inc.php');
if(!defined('REQUEST_SECURITY_INC_VER') || REQUEST_SECURITY_INC_VER < 20261004) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'request_security.inc.php']));
}

// request_info.inc
check_file(__DIR__.'/request_info.inc.php', $startup_translation);
require_once(__DIR__.'/request_info.inc.php');
if(!defined('REQUEST_INFO_INC_VER') || REQUEST_INFO_INC_VER < 20260816) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'request_info.inc.php']));
}

// database.inc
check_file(__DIR__.'/database.inc.php', $startup_translation);
require_once(__DIR__.'/database.inc.php');
if(!defined('DATABASE_INC_VER') || DATABASE_INC_VER < 20261009) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'database.inc.php']));
}

// initialization.inc
check_file(__DIR__.'/initialization.inc.php', $startup_translation);
require_once(__DIR__.'/initialization.inc.php');
if(!defined('INITIALIZATION_INC_VER') || INITIALIZATION_INC_VER < 20260817) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'initialization.inc.php']));
}

// image.inc
check_file(__DIR__.'/image.inc.php', $startup_translation);
require_once(__DIR__.'/image.inc.php');
if(!defined('IMAGE_INC_VER') || IMAGE_INC_VER < 20261008) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'image.inc.php']));
}

// post.inc
check_file(__DIR__.'/post.inc.php', $startup_translation);
require_once(__DIR__.'/post.inc.php');
if(!defined('POST_INC_VER') || POST_INC_VER < 20261010) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'post.inc.php']));
}

// share.inc
check_file(__DIR__.'/share.inc.php', $startup_translation);
require_once(__DIR__.'/share.inc.php');
if(!defined('SHARE_INC_VER') || SHARE_INC_VER < 20261229) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'share.inc.php']));
}

// misskey_security.inc
check_file(__DIR__.'/misskey_security.inc.php', $startup_translation);
require_once(__DIR__.'/misskey_security.inc.php');
if(!defined('MISSKEY_SECURITY_VER') || MISSKEY_SECURITY_VER < 20261004) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'misskey_security.inc.php']));
}

// misskey_note.inc
check_file(__DIR__.'/misskey_note.inc.php', $startup_translation);
require_once(__DIR__.'/misskey_note.inc.php');
if(!defined('MISSKEY_NOTE_VER') || MISSKEY_NOTE_VER < 20261229) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'misskey_note.inc.php']));
}

// connect_misskey_api.php
check_file(__DIR__.'/connect_misskey_api.php', $startup_translation);
require_once(__DIR__.'/connect_misskey_api.php');
if(!defined('CONNECT_MISSKEY_API_VER') || CONNECT_MISSKEY_API_VER < 20261229) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'connect_misskey_api.php']));
}

// save.inc
check_file(__DIR__.'/save.inc.php', $startup_translation);
require_once(__DIR__.'/save.inc.php');
if(!defined('SAVE_INC_VER') || SAVE_INC_VER < 20261229) {
  die($startup_translation->message('error.setup.outdated', ['file' => 'save.inc.php']));
}

// thumbnail.inc
check_file(__DIR__.'/thumbnail.inc.php', $startup_translation);
require_once(__DIR__.'/thumbnail.inc.php');
if(!defined('THUMBNAIL_VER') || THUMBNAIL_VER < 20261008) {
  render_bootstrap_error($en ? 'Please update thumbnail.inc.php to the latest version.' : 'thumbnail.inc.phpを最新版に更新してください。', 500);
}

// external_image.inc
check_file(__DIR__.'/external_image.inc.php', $startup_translation);
require_once(__DIR__.'/external_image.inc.php');
if(!defined('EXTERNAL_IMAGE_INC_VER') || EXTERNAL_IMAGE_INC_VER < 20260820) {
  render_bootstrap_error($en ? 'Please update external_image.inc.php to the latest version.' : 'external_image.inc.phpを最新版に更新してください。', 500);
}

// テーマ
require_once __DIR__ . '/theme_manifest.inc.php';
$theme_runtime = null;
try {
  $theme_runtime = ThemeRuntime::load(__DIR__ . '/theme', Config::string('paths.theme'));
} catch (Throwable $e) {
  render_bootstrap_error($en ? 'Theme configuration failed.' : 'テーマ設定の読み込みに失敗しました。', 500, $e);
}
if (!is_array($theme_runtime)) exit;
$theme_directory = $theme_runtime['active_directory'];

// 管理パスが初期値(replace-with-a-long-random-admin-password)の場合は動作させない
if (Config::string("admin.password") === 'replace-with-a-long-random-admin-password') {
  die($startup_translation->message('error.setup.admin_password'));
}

// Composer dependencies (BladeOne / Twig)
$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
  die($startup_translation->message('error.setup.composer'));
}
require_once $autoload;
require_once __DIR__ . '/template_engine.inc.php';

$views = $theme_runtime['view_directories']; // 子テーマから親テーマの順にテンプレートを探索
$cache = __DIR__ . '/cache'; // キャッシュフォルダ

// テンプレートキャッシュに必要な場所だけを書き込み可能にする。
if (!is_dir($cache) && !@mkdir($cache, Config::int('permissions.private_directory'), true) && !is_dir($cache)) {
  die($startup_translation->message('error.setup.cache_create'));
}
if (!is_readable($cache) || !is_writable($cache)) {
  die($startup_translation->message('error.setup.cache_access'));
}

$theme_template_engine = $theme_runtime['engine'];
if (!is_string($theme_template_engine) || !in_array($theme_template_engine, ['blade', 'twig'], true)) {
  die($startup_translation->message('error.setup.template_engine'));
}
$template_engine = TemplateEngineFactory::create($theme_template_engine, $views, $cache);

$dat = array(); // テンプレートに格納する変数

// var_dump($_POST);

$self = Config::string('site.script_name');

$dat['path'] = Config::string('paths.images');

$dat['neo_dir'] = Config::string('paths.neo');
$dat['chicken_dir'] = Config::string('paths.chickenpaint');
$dat['klecks_dir'] = Config::string('paths.klecks');
$dat['tegaki_dir'] = Config::string('paths.tegaki');
$dat['axnos_dir'] = Config::string('paths.axnos');

$dat['ver'] = REITA_VER;
$dat['base'] = Config::string('site.base_url');
$dat['shared_js_path'] = '/' . ltrim((string)parse_url($dat['base'], PHP_URL_PATH), '/') . 'assets/js/';
$dat['board_title'] = Config::string('site.title');
$dat['home'] = Config::string('site.home_url');
$dat['self'] = Config::string('site.script_name');
$dat['head_scripts'] = Config::array('site.head_scripts');
$dat['message'] = '';
$dat['pdef_w'] = Config::int('limits.paint_default_width');
$dat['pdef_h'] = Config::int('limits.paint_default_height');
$dat['pmax_w'] = Config::int('limits.paint_max_width');
$dat['pmax_h'] = Config::int('limits.paint_max_height');

$dat['max_name'] = Config::int('limits.name_length');
$dat['max_email'] = Config::int('limits.email_length');
$dat['max_sub'] = Config::int('limits.subject_length');
$dat['max_url'] = Config::int('limits.url_length');
$dat['max_com'] = Config::int('limits.comment_length');

$dat['theme_dir'] = $theme_runtime['base_id'];
$dat['theme_active_dir'] = $theme_runtime['id'];
$dat['theme_name'] = $theme_runtime['name'];
$dat['tver'] = $theme_runtime['simple']
  ? (string)$theme_runtime['base_metadata']['version'] . '-' . $theme_runtime['version']
  : $theme_runtime['version'];
$active_theme_script = $theme_runtime['active_directory'] . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'react-board.js';
$active_theme_script_digest = is_file($active_theme_script) ? @hash_file('sha256', $active_theme_script) : false;
$dat['theme_active_asset_version'] = $theme_runtime['version']
  . (is_string($active_theme_script_digest) ? '-' . substr($active_theme_script_digest, 0, 12) : '');
$dat['theme_custom_stylesheets'] = array_map(
  static fn(array $theme): string => 'theme/' . rawurlencode($theme['id']) . '/theme.css?v=' . rawurlencode($theme['version']),
  $theme_runtime['stylesheet_themes']
);

$dat['switch_sns'] = Config::bool('features.share_details');

$dat['use_chicken'] = Config::bool('features.chickenpaint');
$dat['use_klecks'] = Config::bool('features.klecks');
$dat['use_tegaki'] = Config::bool('features.tegaki');
$dat['use_axnos'] = Config::bool('features.axnos');
$dat['use_shipainter_neo'] = Config::bool('features.shipainter_neo');

$dat['select_palettes'] = Config::bool('features.select_palettes');
$dat['pallets_dat'] = Config::array("drawing.palettes");

$dat['display_id'] = Config::bool('features.display_id');
$dat['updatemark'] = UPDATE_MARK;
$dat['use_resub'] = Config::bool('features.reply_subject');

$dat['useanime'] = Config::bool('features.animation');
$dat['defanime'] = Config::bool('features.animation_default');
$dat['use_continue'] = Config::bool('features.continue_drawing');
$dat['newpost_nopassword'] = !Config::bool('features.continue_password');

$dat['use_name'] = Config::bool('features.require_name');
$dat['use_com'] = Config::bool('features.require_comment');
$dat['use_sub'] = Config::bool('features.require_subject');

$dat['addinfo'] = Config::array("board.additional_info");

$dat['display_painttime'] = Config::bool('features.display_paint_time');
$dat['search_criteria'] = [
  'query' => '', 'target' => 'author', 'match' => 'partial', 'post_type' => 'all',
  'image' => 'any', 'nsfw' => 'any', 'sort' => 'newest',
];

$dat['share_button'] = Config::bool('features.share_button');

$dat['use_hashtag'] = Config::bool('features.hashtag');

$dat['sodane'] = SODANE;
// 「そうだね」は設定にかかわらずCSRFトークン付きPOSTで更新する。
$dat['sodane_token'] = RequestSecurity::csrfToken();

$dat['use_oekaki_reply'] = Config::bool('features.oekaki_reply');
$dat['use_image_upload'] = Config::bool('features.image_upload');
$dat['use_animation_upload'] = Config::bool('features.image_upload') && Config::bool('features.animation');
$dat['animation_upload_accept'] = Config::bool('features.tegaki') ? '.pch,.tgkr' : '.pch';
$dat['animation_upload_format_label'] = Config::bool('features.tegaki') ? 'PCH / TGKR' : 'PCH';
$dat['animation_upload_max_kb'] = Config::int('limits.paint_work_kb');
$dat['animation_upload_max_bytes'] = Config::int('limits.paint_work_kb') * 1024;
$animation_upload_modified = @filemtime(__DIR__ . '/animation-upload.js');
$dat['animation_upload_version'] = $animation_upload_modified === false
  ? REITA_VER
  : (string)$animation_upload_modified;
$trip_preview_modified = @filemtime(__DIR__ . '/trip-preview.js');
$dat['trip_preview_version'] = $trip_preview_modified === false
  ? REITA_VER
  : (string)$trip_preview_modified;
$post_preview_modified = @filemtime(__DIR__ . '/post-preview.js');
$dat['post_preview_version'] = $post_preview_modified === false
  ? REITA_VER
  : (string)$post_preview_modified;
$dat['diary_mode'] = Config::bool('features.diary_mode');
$dat['can_create_thread'] = diary_post_allowed(false);
$dat['can_post_reply'] = diary_post_allowed(true);
$dat['upload_max_kb'] = Config::int('limits.upload_kb');
$dat['upload_max_width'] = Config::int('limits.image_width');
$dat['upload_max_height'] = Config::int('limits.image_height');
$dat['upload_resize_width'] = Config::int('limits.upload_resize_width');
$dat['upload_resize_height'] = Config::int('limits.upload_resize_height');
$dat['upload_accept'] = ImageService::uploadAccept();
$dat['upload_format_label'] = ImageService::uploadFormatLabel();
$dat['neo_github_api'] = Config::bool('features.neo_github_api');
// JSONのビット演算フラグをBladeOneのパイプ構文として解釈させないよう、表示用データを先に作る。
$dat['neo_dir_json'] = json_encode($dat['neo_dir'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$dat['neo_github_api_json'] = json_encode($dat['neo_github_api'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$dat['theme_name'] = $theme_runtime['name'];

//ペイント画面の$pwdの暗号化
const CRYPT_METHOD = 'aes-128-cbc';
define('CRYPT_IV', 'T3pkYxNyjN7Wz3pu'); //半角英数16文字

//テーマがXHTMLか設定されてないなら
defined('TH_XHTML') or define('TH_XHTML', 0);

$dat['use_nsfw'] = Config::bool('features.nsfw');

//データベース接続PDO
define('DB_FILE', __DIR__ . '/' . Config::string('database.name') . '.db');
define('DB_PDO', 'sqlite:' . DB_FILE);

//misskey
$dat['use_misskey_note'] = Config::bool('features.misskey_note');

//初期設定
init();

del_temp();

ExternalImageService::cleanupThumbnails(__DIR__ . '/thumbnail/', Config::int('limits.external_thumbnail_days'));

//var_dump($_COOKIE);

$pwd_cookie = filter_input(INPUT_COOKIE, 'pwd_cookie');
$dat['name_cookie'] = (string)t(filter_input_data('COOKIE', 'name_c'));
$dat['email_cookie'] = (string)t(filter_input_data('COOKIE', 'email_c'));
$dat['url_cookie'] = (string)t(filter_input_data('COOKIE', 'url_c'));
$dat['pwd_cookie'] = (string)t(filter_input_data('COOKIE', 'pwd_cookie'));
$dat['palette_cookie'] = (string)t(filter_input_data('COOKIE', 'palette_c'));
$usercode = filter_input(INPUT_COOKIE, 'usercode'); //nullならuser-codeを発行

//$_SERVERから変数を取得
//var_dump($_SERVER);

$req_method = isset($_SERVER["REQUEST_METHOD"]) ? $_SERVER["REQUEST_METHOD"] : "";
//INPUT_SERVER が動作しないサーバがあるので$_SERVERを使う。

$https_only = (bool)($_SERVER['HTTPS'] ?? '');
//user-codeの発行
$usercode = t(filter_input_data('COOKIE', 'usercode')); //user-codeを取得

RequestSecurity::startSession();
$dat['admin_authenticated'] = AdminAuth::isAuthenticated(
  Config::string('admin.password'), Config::int('admin.session_lifetime')
);
$session_usercode = $_SESSION['usercode'] ?? "";
$session_usercode = t($session_usercode);

$usercode = $usercode ? $usercode : $session_usercode;
if(!$usercode){ //user-codeがなければ発行
  $userip = RequestInfo::clientIp();
  $usercode = hash('sha256', $userip.random_bytes(16));
}
setcookie("usercode", $usercode, time()+(86400*365),"","",$https_only,true); //1年間
$_SESSION['usercode'] = $usercode;

/*-----------mode-------------*/

// Read-only admin routes that the language picker may return to; true means a post ID is required.
const BOARD_ADMIN_LOCALE_RETURN = [
  'admin' => false,
  'admin_in' => false,
  'admin_config' => false,
  'admin_errorlog' => false,
  'admin_auditlog' => false,
  'admin_temporary_images' => false,
  'admin_post' => true,
  'admin_edit' => true,
];

$mode = (string)filter_input_data('POST','mode');
$mode = $mode ?: (string)filter_input_data('GET','mode');

// 共有用URLの ?resno=123 形式を受け付ける。
// 従来の ?mode=res&res=123 形式も res() で引き続き受け付ける。
$shared_resno = filter_input_data('GET', 'resno', FILTER_VALIDATE_INT);
if ($mode === '' && $shared_resno !== false && $shared_resno !== null) {
  $mode = 'res';
}

$dat['theme_settings'] = [];
$dat['theme_settings_json'] = '{}';
try {
  $theme_settings = theme_settings_provider($theme_directory);
  if ($theme_settings !== null) {
    $template_data = $theme_settings->templateData($mode === 'admin' && $dat['admin_authenticated']);
    if (!is_array($template_data)) throw new RuntimeException('Theme settings template data is invalid.');
    $dat = array_merge($dat, $template_data);
  }
} catch (Throwable $e) {
  render_bootstrap_error($en ? 'Theme settings initialization failed.' : 'テーマ設定の初期化に失敗しました。', 500, $e);
}

$bundled_theme = in_array($theme_runtime['base_id'], ['eda', 'monoreita'], true);
$admin_route = array_key_exists($mode, BOARD_ADMIN_LOCALE_RETURN)
  || in_array($mode, ['admin_login', 'admin_logout', 'admin_delete', 'admin_manage',
    'admin_theme_settings', 'admin_config_save', 'admin_temporary_images_manage'], true)
  || ($mode === 'editexec' && filter_input(INPUT_POST, 'admin_edit', FILTER_VALIDATE_BOOLEAN));
$translation = null;
if ($bundled_theme && ($admin_route || in_array($mode, [
    'select_locale', '', 'res', 'piccom', 'pictmp', 'regist', 'reply', 'paint', 'anime', 'animation_upload', 'sodane',
    'catalog', 'search', 'continue', 'contpaint', 'picrep', 'picrep_form', 'edit', 'editexec', 'del',
    'set_share_server', 'post_share_server', 'before_misskey_note', 'misskey_note_edit_form',
    'create_misskey_note_sessiondata', 'create_misskey_authrequesturl', 'misskey_success',
  ], true))) {
  $translation = $startup_translation;
  if (!in_array($mode, ['paint', 'contpaint'], true)) {
    header('Cache-Control: private, no-store');
    header('Content-Language: ' . $translation->locale);
  }
  $dat['ui_locale'] = $translation->locale;
  $dat['ui_locales'] = BoardLocale::LABELS;
  $dat['ui_locale_token'] = RequestSecurity::csrfToken();
}
if ($bundled_theme) {
  $view_language = $translation ?? new BoardTranslation('ja');
  $dat['ui'] = $view_language->ui();
  foreach ($dat['pallets_dat'] as &$palette_choice) $palette_choice[0] = $view_language->paletteName($palette_choice[0]);
  unset($palette_choice);
  if ($admin_route) {
    $dat['ui'] += $view_language->admin();
    if (BOARD_ADMIN_LOCALE_RETURN[$mode] ?? false) {
      $dat['ui_admin_post'] = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }
    $dat['ui_admin_return'] = array_key_exists($mode, BOARD_ADMIN_LOCALE_RETURN)
      ? $mode : ($mode === 'admin_login' ? 'admin_in' : 'admin');
  }
}
$application_context = new ApplicationContext(
  $en, $template_engine, $dat, $usercode, $req_method, $theme_directory, $translation
);

// Ajaxリクエストかどうかをチェック
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// モード

// 正規化済みのmodeを既存のHTTP処理関数へ振り分ける。
// 状態を変更する各処理でCSRF・認可を確認するため、この分岐には共通の検査を置かない。
switch ($mode) {
  case 'select_locale':
    select_board_locale($application_context); return;
  case 'regist': // スレ立て
    regist($application_context); return;
  case 'reply':
    regist($application_context); return;
  case 'res':
    res($application_context);
    return;
  case 'sodane': // そうだね
    return sodane($application_context);
  case 'paint':
    if (!diary_post_allowed((string)filter_input(INPUT_POST, 'resto') !== '')) {
      render_error($application_context, board_message($application_context, 'error.admin_only_post'), 403);
    }
    paint_form($application_context, '', filter_input_data('POST','modid',FILTER_VALIDATE_INT)); return;
  case 'piccom':
    paint_com($application_context, ''); return;
  case 'pictmp':
    if (!diary_post_allowed(false)) {
      render_error($application_context, board_message($application_context, 'error.admin_only_thread'), 403);
    }
    paint_com($application_context, 'tmp'); return;
  case 'anime':
    open_pch($application_context); return;
  case 'continue':
    in_continue($application_context); return;
  case 'contpaint':
    $type = filter_input(INPUT_POST, 'type');
    PaintController::continuePainting($application_context, (string)$type, filter_input_data('POST','modid',FILTER_VALIDATE_INT)); return;
  case 'picrep':
    picreplace($application_context); return;
  case 'picrep_form':
    PostController::replacementForm($application_context); return;
  case 'catalog': // カタログ表示
    catalog($application_context);
    return;
  case 'search': // 検索
    search($application_context);
    return;
  case 'edit':
    editform($application_context); return;
  case 'editexec':
    editexec($application_context); return;
  case 'del':
    delmode($application_context); return;
  case 'saveimage': // 画像保存
    if (filter_input(INPUT_GET, 'tool') === 'sneo' && !$dat['use_shipainter_neo']) {
      http_response_code(403);
      header('Content-Type: text/plain; charset=UTF-8');
      echo "error\nShiPainter NEO is not enabled.";
      return;
    }
    return save_image();
  case 'animation_upload': // 動画ファイルをPNGと組にして一時保存
    animation_upload($application_context); return;
  case 'trip_preview':
    trip_preview($application_context); return;
  case 'admin_in': // 管理モードin
    return admin_in($application_context);
  case 'admin_login':
    admin_login($application_context); return;
  case 'admin_logout':
    admin_logout($application_context); return;
  case 'admin_delete':
    return admin_delete($application_context);
  case 'admin_manage':
    admin_manage($application_context); return;
  case 'admin_theme_settings':
    admin_theme_settings($application_context); return;
  case 'admin_config':
    admin_config($application_context); return;
  case 'admin_config_save':
    admin_config_save($application_context); return;
  case 'admin_errorlog':
    admin_errorlog($application_context); return;
  case 'admin_auditlog':
    admin_auditlog($application_context); return;
  case 'admin_temporary_images':
    admin_temporary_images($application_context); return;
  case 'admin_temporary_images_manage':
    admin_temporary_images_manage($application_context); return;
  case 'temporary_image':
    temporary_image($application_context); return;
  case 'admin_post':
    admin_post($application_context); return;
  case 'admin_edit':
    admin_edit($application_context); return;
  case 'admin': // 管理モード
    admin($application_context); return;
  case 'set_share_server':
    return show_share_server_form($application_context);
  case 'post_share_server':
    return submit_share_server($application_context);
  case 'before_misskey_note':
    return misskey_note::before_misskey_note($application_context);
  case 'misskey_note_edit_form':
    return misskey_note::misskey_note_edit_form($application_context);
  case 'create_misskey_note_sessiondata':
    return misskey_note::create_misskey_note_sessiondata($application_context);
  case 'create_misskey_authrequesturl':
    return misskey_note::create_misskey_authrequesturl($application_context);
  case 'misskey_success':
    return misskey_note::misskey_success($application_context);
  default: // 通常表示モード
    def($application_context);
    return;
}

function select_board_locale(ApplicationContext $context): void {
  if ($context->translation === null) {
    http_response_code(404);
    return;
  }
  if ($context->requestMethod !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    return;
  }

  try {
    RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation);
  } catch (RequestSecurityException $error) {
    render_error($context, $error->getMessage(), $error->getCode(), $error);
    return;
  }

  $locale = filter_input(INPUT_POST, 'locale');
  if (BoardLocale::supports($locale)) {
    setcookie(BoardLocale::COOKIE, $locale, [
      'expires' => time() + 365 * 86400,
      'secure' => !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off',
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
  }

  $thread = filter_input(INPUT_POST, 'return_thread', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  $page = filter_input(INPUT_POST, 'return_page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  $form = filter_input(INPUT_POST, 'return_form');
  $admin = filter_input(INPUT_POST, 'return_admin');
  if (is_string($admin) && array_key_exists($admin, BOARD_ADMIN_LOCALE_RETURN)) {
    $requires_post = BOARD_ADMIN_LOCALE_RETURN[$admin];
    $query = '?mode=' . ($requires_post && !$thread ? 'admin' : $admin);
    if ($requires_post && $thread) $query .= '&id=' . $thread;
  } elseif ($form === '1' || $form === 'pictmp') {
    $query = $form === 'pictmp' ? '?mode=pictmp' : '?mode=piccom';
    if ($thread) $query .= '&resto=' . $thread;
  } elseif ($thread) {
    $query = '?resno=' . $thread;
  } else {
    $query = $page > 1 ? '?page=' . $page : '';
  }
  header('Location: ' . Config::string('site.script_name') . $query, true, 303);
}

/**
 * Generate a preview with the same PHP implementation used when posting.
 * The browser sends the field value in a POST body, so a trip key is not placed in a URL.
 *
 * @param ApplicationContext $context
 */
function trip_preview(ApplicationContext $context): void {
  header('Content-Type: application/json; charset=UTF-8');
  header('X-Content-Type-Options: nosniff');
  header('Cache-Control: no-store, private');

  if ($context->requestMethod !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method not allowed.']);
    return;
  }

  try {
    // 設定で投稿時のCSRFを無効にしていても、計算APIでは必ず検証する。
    RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->english);
  } catch (RequestSecurityException $e) {
    http_response_code($e->getCode() ?: 403);
    echo json_encode(['error' => 'Invalid request.']);
    return;
  }

  $value = filter_input_data('POST', 'value');
  if (!is_string($value) || mb_strlen($value, 'UTF-8') > max(
    Config::int('limits.name_length'), Config::int('limits.email_length')
  )) {
    http_response_code(422);
    echo json_encode(['error' => 'Invalid input.']);
    return;
  }

  try {
    $limiter = new TripPreviewRateLimiter(__DIR__ . '/session', Config::string('admin.password'));
    $retry_after = $limiter->consume(RequestInfo::clientIp());
  } catch (Throwable $e) {
    ApplicationErrorHandler::reportHttpError(503, 'Trip preview limit storage failed.', $e);
    http_response_code(503);
    echo json_encode(['error' => 'Preview unavailable.']);
    return;
  }
  if ($retry_after > 0) {
    http_response_code(429);
    header('Retry-After: ' . $retry_after);
    echo json_encode(['error' => 'Too many preview requests.']);
    return;
  }

  // Keep conversion in generate_trip(): it handles legacy crypt(), modern trips, and Shift_JIS.
  echo json_encode(['preview' => generate_trip($value)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/*-----------Main-------------*/

function init(): void {
  // ApplicationContext is created after startup has prepared the request user code.
  $en = ApplicationBootstrap::english();
  $initializer = ApplicationInitializer::fromConfig(__DIR__, DB_PDO, DB_FILE);
  $initializer->sendSecurityHeaders();
  try {
    $initializer->prepareDirectories();
    $database = $initializer->migrateDatabase();
    $initializer->secureDatabaseFile();
    $recovery = (new PostService(
      new BoardRepository($database), __DIR__ . '/' . Config::string('paths.images'), Config::int('limits.paint_default_width'), Config::int('permissions.public_file'),
      __DIR__ . '/backup/delete-staging', __DIR__ . '/backup/delete-quarantine',
      Config::int('maintenance.delete_quarantine_days')
    ))->recoverInterruptedDeletions();
    if (array_sum($recovery) > 0) {
      ApplicationErrorHandler::reportMessage(
        'Deletion recovery result: ' . json_encode($recovery, JSON_UNESCAPED_SLASHES),
        'deletion-recovery'
      );
    }
  } catch (Throwable $e) {
    render_bootstrap_error($en ? 'Application initialization failed.' : 'アプリケーションの初期化に失敗しました。', 500, $e);
    return;
  }
}

function show_share_server_form(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  $dat['servers'] = ShareService::servers(Config::array('social.servers'), board_message($context, 'misskey_direct'));
  $dat['encoded_t'] = (string)filter_input_data('GET', 'encoded_t');
  $dat['encoded_u'] = (string)filter_input_data('GET', 'encoded_u');
  $dat['sns_server_radio_cookie'] = (string)filter_input_data('COOKIE', 'sns_server_radio_cookie');
  $dat['sns_server_direct_input_cookie'] = (string)filter_input_data('COOKIE', 'sns_server_direct_input_cookie');
  $dat['admin_pass'] = null;
  $dat['token'] = RequestSecurity::csrfToken();
  echo $template_engine->render(SET_SHARE_SERVER, $dat);
}

function submit_share_server(ApplicationContext $context): void {
  $en = $context->english;

  if (Config::bool('features.csrf')) {
    try {
      RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation ?? $en);
    } catch (RequestSecurityException $e) {
      render_error($context, $e->getMessage(), $e->getCode() ?: 403);
    }
  }
  $selected_server = (string)filter_input_data('POST', 'sns_server_radio');
  $direct_server = (string)filter_input_data('POST', 'sns_server_direct_input');
  try {
    $share_url = ShareService::buildShareUrl(
      $selected_server,
      $direct_server,
      (string)filter_input_data('POST', 'encoded_t'),
      (string)filter_input_data('POST', 'encoded_u')
    );
  } catch (InvalidArgumentException $e) {
    render_error($context, board_message($context, 'error.share_destination'));
    return;
  }

  $https_only = (bool)($_SERVER['HTTPS'] ?? '');
  $server_cookie = $selected_server === 'direct' ? 'direct' : rtrim($selected_server, '/');
  $direct_cookie = filter_var($direct_server, FILTER_VALIDATE_URL) ? rtrim($direct_server, '/') : '';
  setcookie('sns_server_radio_cookie', $server_cookie, time() + 86400 * 30, '', '', $https_only, true);
  setcookie('sns_server_direct_input_cookie', $direct_cookie, time() + 86400 * 30, '', '', $https_only, true);
  redirect($share_url);
}


// 投稿があればデータベースへ保存する
/* 記事書き込み スレ立てとリプライ */
function regist(ApplicationContext $context): void {
  $en = $context->english;
  $usercode = $context->usercode;
  $req_method = $context->requestMethod;
  $dat =& $context->data;

  $dat['en'] = $en;

  // CSRFトークンをチェック
  if (Config::bool('features.csrf')) {
    try {
      RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation ?? $en);
    } catch (RequestSecurityException $e) {
      render_error($context, $e->getMessage(), $e->getCode() ?: 403);
    }
  }

  // 入力は一度だけ取り出し、一時画像やDBに触れる前に検証する。
  $input = PostValidator::inputFromHttp();
  if (!diary_post_allowed($input['resto'] !== '')) {
    render_error($context, board_message($context, 'error.admin_only_post'), 403);
    return;
  }
  $sub = $input['sub'];
  $name = $input['name'];
  $mail = $input['mail'];
  $url = $input['url'];
  $com = $input['com'];
  $image_alt = $input['image_alt'];
  $picfile = $input['picfile'];
  $pwd = $input['pwd'];
  $pal = $input['pal'];
  $nsfw_flag = $input['nsfw_flag'];
  $uploaded_file = $_FILES['image_upload'] ?? null;
  $has_uploaded_file = $uploaded_file !== null
    && (!is_array($uploaded_file) || ($uploaded_file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
  // 続きから描いた画像を残したまま、意図して通常アップロードへ切り替える場合だけ受け付ける。
  $replace_pending_image = (string)filter_input_data('POST', 'replace_pending_image') === '1';
  $replaced_pending_picfile = '';
  $raw_animation_file = $_FILES['animation_upload'] ?? null;
  $has_unconverted_animation = $raw_animation_file !== null
    && (!is_array($raw_animation_file)
      || ($raw_animation_file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
  if ($has_uploaded_file && $has_unconverted_animation) {
    render_error($context, board_message($context, 'error.post_choose_image_or_animation'), 400);
    return;
  }
  if ($has_unconverted_animation) {
    render_error($context, board_message($context, 'error.post_animation_unchecked'), 422);
    return;
  }
  $pending_picfile = $_SESSION['pending_picfile'] ?? '';
  if (is_string($pending_picfile) && $pending_picfile !== '') {
    $pending_metadata = ImageService::parseTemporaryMetadata(
      rtrim(Config::string('paths.temporary'), '/\\') . DIRECTORY_SEPARATOR
      . pathinfo($pending_picfile, PATHINFO_FILENAME) . '.dat'
    );
    $pending_image_exists = ImageService::isSafePostedImageFilename($pending_picfile)
      && is_file(Config::string('paths.temporary') . $pending_picfile)
      && is_array($pending_metadata)
      && hash_equals((string)$pending_metadata['filename'], $pending_picfile);
    if (!$pending_image_exists) {
      unset($_SESSION['pending_picfile']);
      ApplicationErrorHandler::reportMessage('Discarded an unavailable pending drawing image.', 'pending-image-reset');
    } elseif ($has_uploaded_file && $replace_pending_image) {
      // アップロードの検証・投稿が完了するまでは一時画像とセッションを維持する。
      // 失敗時にも、描いた画像から投稿をやり直せるようにするため。
      $replaced_pending_picfile = $pending_picfile;
      $input['picfile'] = '';
      $picfile = '';
    } else {
      if ($has_uploaded_file) {
        render_error($context, board_message($context, 'error.post_confirm_replacement'), 400);
        return;
      }
      $requested_picfile = (string)$picfile;
      if (!hash_equals($pending_picfile, $requested_picfile)) {
        // 直前の絵を既定にしつつ、同じ利用者の投稿途中画像が複数ある時だけ
        // 選択欄から別の画像を選べるようにする。任意のファイル名は受け付けない。
        $selected_temporary_image = null;
        foreach (ImageService::listTemporaryImages(Config::string('paths.temporary')) as $temporary_image) {
          if (hash_equals((string)$temporary_image['user_code'], (string)$usercode)
            && hash_equals((string)$temporary_image['filename'], $requested_picfile)) {
            $selected_temporary_image = $temporary_image;
            break;
          }
        }
        if (is_array($selected_temporary_image)) {
          $input['picfile'] = $requested_picfile;
          $picfile = $requested_picfile;
          ApplicationErrorHandler::reportMessage('Selected a different pending drawing image.', 'pending-image-selection');
        } else {
          ApplicationErrorHandler::reportMessage('Normalized a pending drawing image selection.', 'pending-image-selection');
          $input['picfile'] = $pending_picfile;
          $picfile = $pending_picfile;
        }
      } else {
        // 画面の古いキャッシュやPOST値の改変に影響されず、直前に描いた画像を投稿する。
        $input['picfile'] = $pending_picfile;
        $picfile = $pending_picfile;
      }
    }
  }

  // クッキー保存用
  $original_name = $name;

  //ホスト取得
  $host = gethostbyaddr(RequestInfo::clientIp());
  try {
    $is_administrator = AdminAuth::isAuthenticated(
      Config::string('admin.password'), Config::int('admin.session_lifetime')
    );
    $rules = PostValidator::configuredRules(
      $en, $req_method, $host, Config::array("spam.bad_hosts"), $is_administrator,
      (bool)Config::bool('features.require_comment')
    );
    PostValidator::validate($input, $rules, $context->translation);
  } catch (PostValidationException $e) {
    render_error($context, $e->getMessage(), $e->getCode() ?: 400);
    return;
  }
  if ($has_uploaded_file && !Config::bool('features.image_upload')) {
    render_error($context, board_message($context, 'error.post_image_upload_disabled'), 403);
    return;
  }
  if ($has_uploaded_file && $picfile) {
    render_error($context, board_message($context, 'error.post_choose_image'), 400);
    return;
  }
  //セキュリティ関連ここまで

  $uploaded_image = null;
  try {
    $repository = new BoardRepository();
    if (isset($_POST["send"])) {
      $service = new PostService($repository, Config::string('paths.images'));
      if ($has_uploaded_file) {
        if (!is_array($uploaded_file)) {
          throw ImageUploadException::rejection('error.image_upload_invalid', 400);
        }
        $uploaded_image = ImageService::storeUploadedImage(
          $uploaded_file, Config::string('paths.images'), Config::int('limits.upload_kb'),
          Config::int('limits.image_width'), Config::int('limits.image_height'),
          Config::int('limits.upload_resize_width'), Config::int('limits.upload_resize_height'),
          Config::bool('features.upload_webp'),
          Config::int('limits.paint_default_width'), Config::bool('features.nsfw') && $nsfw_flag === '1',
          Config::int('permissions.public_file')
        );
        $input['picfile'] = $uploaded_image['picfile'];
        $picfile = $uploaded_image['picfile'];
      }
      try {
        $prepared_post = $service->prepareNewPost($input, $host, [
          'default_name' => Config::string('board.default_name'), 'default_comment' => Config::string('board.default_comment'), 'default_subject' => Config::string('board.default_subject'),
          'admin_name' => Config::string("admin.name"), 'admin_cap' => Config::string('admin.cap'),
          'is_admin' => $is_administrator,
        ]);
      } catch (DuplicatePostException $e) {
        if (is_array($uploaded_image)) ImageService::deleteRelatedFiles(Config::string('paths.images'), $uploaded_image['picfile']);
        render_error($context, board_message($context, 'error.post_duplicate'), 409);
        return;
      }

      $image_result = [
        'img_w' => 0, 'img_h' => 0, 'pchfile' => '', 'psec' => 0, 'utime' => '',
        'tool' => '', 'thumbnail' => '', 'nsfw' => false, 'ctype' => null,
      ];
      if (is_array($uploaded_image)) {
        $image_result = $uploaded_image;
      } elseif ($picfile) {
        $ctype = PostInput::ctypeFromHttp();
        $image_result = ImageService::finalizeNewPost(
          Config::string('paths.temporary'), Config::string('paths.images'), (string)$picfile, $usercode, $ctype, (bool)Config::bool('features.display_paint_time'), Config::int('limits.paint_default_width'),
          Config::bool('features.nsfw') && $nsfw_flag === '1', Config::int('permissions.public_file'),
          static function (array $image_data) use ($service, $prepared_post, $ctype): void {
            $image_data['ctype'] = $ctype;
            $service->createPreparedPost($prepared_post, $image_data);
          }
        );
      }
      if (is_array($uploaded_image) || !$picfile) {
        $service->createPreparedPost($prepared_post, $image_result);
      }
      unset($_SESSION['pending_picfile']);
      if ($replaced_pending_picfile !== '') {
        ImageService::deleteTemporaryImages(Config::string('paths.temporary'), [$replaced_pending_picfile]);
      }

      $c_pass = $pwd;
      //-- クッキー保存 --
      //クッキー項目："クッキー名 クッキー値"
      $https_only = (bool)($_SERVER['HTTPS'] ?? '');

      $cookies = [["name_c",$original_name],["email_c",$mail] , ["url_c", $url], ["pwd_cookie", $c_pass] ,[ "palette_c" , $pal]];
      foreach ($cookies as $cookie) {
        list($c_name, $c_cookie) = $cookie;
        $c_name = (string)$c_name;
        $c_cookie = (string)$c_cookie;
        setcookie($c_name, $c_cookie, time() + (Config::int('board.cookie_days') * 24 * 3600),"","",$https_only,true);
      }

      $dat['message'] = board_message($context, 'post_success');
    }
  } catch (PostNotFoundException $e) {
    if (is_array($uploaded_image)) ImageService::deleteRelatedFiles(Config::string('paths.images'), $uploaded_image['picfile']);
    render_error($context, board_message($context, 'error.post_parent_missing'), 404);
    return;
  } catch (PostReplyExpiredException $e) {
    if (is_array($uploaded_image)) ImageService::deleteRelatedFiles(Config::string('paths.images'), $uploaded_image['picfile']);
    render_error($context, board_message($context, 'error.post_reply_expired'), 403);
    return;
  } catch (ImageUploadException $e) {
    if (is_array($uploaded_image)) ImageService::deleteRelatedFiles(Config::string('paths.images'), $uploaded_image['picfile']);
    $upload_error = match (true) {
      $context->translation !== null => $e->localizedMessage($context->translation),
      $en => $e->getMessage(),
      default => board_message($context, $e->getCode() === 415 ? 'error.image_server_unsupported' : 'error.post_image_rejected'),
    };
    render_error($context, $upload_error, $e->getCode() ?: 400, $e);
  } catch (Throwable $e) {
    if (is_array($uploaded_image)) ImageService::deleteRelatedFiles(Config::string('paths.images'), $uploaded_image['picfile']);
    render_error($context, $en ? 'Posting failed.' : '投稿処理に失敗しました。', 500, $e);
  }
  unset($name, $mail, $sub, $com, $image_alt, $url, $pwd, $picfile);
  //header('Location:'.Config::string('site.script_name'));
  //ログ行数オーバー処理
  //スレ数カウント
  $th_cnt = 0;
  try {
    $repository = new BoardRepository();
    $th_cnt = $repository->countThreads();
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
    return;
  }
  if ($th_cnt > Config::int('board.max_threads')) {
    logdel($context);
  }

  //そろそろ消えるスレッドのフラグを設定
  $th_id = (int)round(Config::int('board.max_threads') * Config::int('board.log_warning_percent') / 100); //閾値 … 新しい方からこの件数以降がもうすぐ消える
  try {
    // 自動削除後の件数で再計算し、警告対象が0件の場合も古いフラグを解除する。
    $th_cnt = $repository->countThreads();
    $repository->markOldThreads(max(0, $th_cnt - $th_id));
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }

  // そろそろ消えるスレッドの情報をテンプレートに渡す
  $dat['log_limit'] = Config::int('board.log_warning_percent');
  $dat['th_cnt'] = $th_cnt;
  $dat['th_id'] = $th_id;
  $dat['will_delete_count'] = max(0, $th_cnt - $th_id);

  ok($context, board_message($context, 'post_success_switch'));
}

function format_public_comment(string $comment, string $collapsed_newlines = "\n\n"): string {
  $comment = htmlspecialchars($comment, ENT_QUOTES | ENT_HTML5);
  if (Config::bool('features.autolink')) $comment = auto_link($comment);
  if (Config::bool('features.external_image_thumbnail')) {
    $comment = external_image_service()->addThumbnailLinks($comment);
  }
  if (Config::bool('features.external_link_preview')) {
    $comment = external_link_preview_service()->addCards($comment);
  }
  if (Config::bool('features.hashtag')) $comment = hashtag_link($comment);
  $comment = preg_replace('/(\n|\r|\r\n|\n\r){3,}/us', $collapsed_newlines, $comment);
  return quote(tobr($comment));
}

function prepare_posting_view(ApplicationContext $context): void {
  $dat =& $context->data;
  $view = $context->translation ?? new BoardTranslation('ja');
  $width = $dat['upload_resize_width'];
  $height = $dat['upload_resize_height'];
  $resize_key = $width > 0 ? ($height > 0 ? 'resize_both' : 'resize_width')
    : ($height > 0 ? 'resize_height' : 'resize_original');
  $dat['upload_resize_label'] = $view->message($resize_key, ['width' => $width, 'height' => $height]);
  $dat['upload_output_format'] = Config::bool('features.upload_webp') && function_exists('imagewebp')
    ? 'WebP' : $view->message('format_original');
}

//通常表示モード
function def(ApplicationContext $context): void {
  $dat =& $context->data;
  $template_engine = $context->templates;
  $en = $context->english;

  //ログ行数オーバー処理
  //スレ数カウント
  $th_cnt = 0;
  try {
    $repository = new BoardRepository();
    $th_cnt = $repository->countThreads();
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
    return;
  }
  if ($th_cnt > Config::int('board.max_threads')) {
    logdel($context);
  }

  // Reactの一覧は公開APIから取得する。子テーマがトップを上書きした場合は通常どおり準備する。
  if ($template_engine instanceof BladeTemplateEngine) {
    $react_top = realpath(__DIR__ . '/theme/react/monoreita_main.blade.php');
    if ($react_top !== false && realpath($template_engine->templateFile(MAINFILE)) === $react_top) {
      echo $template_engine->render(MAINFILE, $dat);
      return;
    }
  }

  $page_def = Config::int('board.page_size');
  $start = 0;

  //古いスレのレスボタンを表示しない
  $elapsed_time = Config::int('board.elapsed_reply_days') * 86400; //デフォルトの1年だと31536000
  $nowtime = time(); //いまのunixタイムスタンプを取得
  //あとはテーマ側で計算する
  $dat['nowtime'] = $nowtime;
  $dat['elapsed_time'] = $elapsed_time;

  //ページング
  try {
    $count = $repository->countThreads(true);
    $page_value = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $pagination = catalog_paging($count, $page_def, $page_value === false || $page_value === null ? 1 : $page_value);
    $start = $pagination['start'];
    $dat['max_page'] = $pagination['max_page'];
    $dat['nowpage'] = $pagination['page'];
    $dat['paging'] = $pagination['paging'];
    $dat['back'] = $pagination['back'];
    $dat['next'] = $pagination['next'];

  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }

  //読み込み
  try {
    $posts = $repository->listThreads($start, $page_def);
    $replies_shown = Config::int('board.replies_shown');
    $reply_previews = $repository->listReplyPreviews(array_column($posts, 'tid'), $replies_shown);

    foreach ($posts as $i => $bbsline) {
      $bbsline['thumb'] = $bbsline['thumbnail'] ?? '';
      $bbsline['thumb_avif'] = '';
      $preview = $reply_previews[(int)$bbsline['tid']] ?? ['total' => 0, 'replies' => []];
      $reply_count = $preview['total'];
      $bbsline['res_num'] = $reply_count;
      $bbsline['res_d_su'] = max(0, $reply_count - $replies_shown);
      $bbsline['rflag'] = $bbsline['res_d_su'] > 0;

      // 作業ファイルや動画のない親記事には再生リンクを出さない。
      $_pchext = pathinfo($bbsline['pchfile'], PATHINFO_EXTENSION);
      if ($_pchext === 'chi' || $_pchext === '' || ($bbsline['ctype'] ?? '') === 'img') {
        $bbsline['pchfile'] = '';
      }
      foreach ($preview['replies'] as $j => $res) {
        $res['thumb'] = $res['thumbnail'] ?? '';
        $res['thumb_avif'] = '';
        $res['resno'] = $bbsline['res_d_su'] + $j + 1;
        // http、https以外のURLの場合表示しない
        if (!filter_var($res['a_url'], FILTER_VALIDATE_URL) || !preg_match('|^https?://.*$|', $res['a_url'])) {
          $res['a_url'] = "";
        }
        $res['com'] = format_public_comment($res['com']);
        //日付をUNIX時間に変換して設定どおりにフォーマット
        $res['created'] = date(Config::string('board.date_format'), strtotime($res['created']));
        $res['modified'] = date(Config::string('board.date_format'), strtotime($res['modified']));
        if ($dat['display_painttime'] && $context->translation !== null && $res['psec'] > 0) {
          $res['utime'] = calcPtime((int)$res['psec'], $context->translation);
        }
        $bbsline['res'][] = $res;
      }
      // http、https以外のURLの場合表示しない
      if (!filter_var($bbsline['a_url'], FILTER_VALIDATE_URL) || !preg_match('|^https?://.*$|', $bbsline['a_url'])) {
        $bbsline['a_url'] = "";
      }
      $bbsline['com'] = format_public_comment($bbsline['com']);
      $bbsline['past'] = (int)$bbsline['created_timestamp'];
      $bbsline['created'] = date(Config::string('board.date_format'), strtotime($bbsline['created']));
      $bbsline['modified'] = date(Config::string('board.date_format'), strtotime($bbsline['modified']));
      if ($dat['display_painttime'] && $context->translation !== null && $bbsline['psec'] > 0) {
        $bbsline['utime'] = calcPtime((int)$bbsline['psec'], $context->translation);
      }

      $bbsline['encoded_t'] = urlencode('['.$bbsline['tid'].']'.$bbsline['sub'].($bbsline['a_name'] ? ' by '.$bbsline['a_name'] : '').' - '.Config::string('site.title'));
      $bbsline['encoded_u'] = urlencode(Config::string('site.base_url').'?resno='.$bbsline['tid']);

      // そろそろ消えるスレッドのフラグを設定
      $bbsline['will_delete'] = ($bbsline['shd'] === '1');

      $dat['oya'][$i] = $bbsline;
    }

    $dat['dsp_res'] = $replies_shown;
    $dat['path'] = Config::string('paths.images');

    echo $template_engine->render(MAINFILE, $dat);
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }
}

//カタログモード
function catalog(ApplicationContext $context): void {
  $dat =& $context->data;
  $template_engine = $context->templates;
  $en = $context->english;
  $page_def = Config::int('board.catalog_size');

  $start = 0;

  //ページング
  try {
    $repository = new BoardRepository();
    $th_cnt = $repository->countVisibleImages();
    $page_value = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $pagination = catalog_paging($th_cnt, $page_def, $page_value === false || $page_value === null ? 1 : $page_value);
    $start = $pagination['start'];
    $dat['max_page'] = $pagination['max_page'];
    $dat['nowpage'] = $pagination['page'];
    $dat['paging'] = $pagination['paging'];
    $dat['back'] = $pagination['back'];
    $dat['next'] = $pagination['next'];
    $dat['catalog_paging_query'] = 'mode=catalog';
    $dat['catalog_paging_enabled'] = true;

  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
    return;
  }
  //読み込み

  try {
    $posts = $repository->listCatalog($start, $page_def);

    $oya = array();

    $i = 0;
    while ($i < Config::int('board.catalog_size')) {
      $bbsline = $posts[$i] ?? false;
      if (empty($bbsline)) {
        break;
      } //スレがなくなったら抜ける
      $bbsline['thumb'] = $bbsline['thumbnail'] ?? '';
      $bbsline['com'] = nl2br(htmlspecialchars($bbsline['com'], ENT_QUOTES | ENT_HTML5), false);
      $oya[] = $bbsline;
      $i++;
    }

    $dat['oya'] = $oya;
    $dat['path'] = Config::string('paths.images');

    //$smarty->debugging = true;
    $dat['catalogmode'] = 'catalog';
    echo $template_engine->render(CATALOGFILE, $dat);
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }
}

/** @return array{page:int,max_page:int,start:int,paging:array<int,array{p:int}>,back:int,next:int} */
function catalog_paging(int $total, int $per_page, int $requested_page): array {
  if ($per_page < 1) throw new InvalidArgumentException('Invalid catalog page size.');
  $max_page = max(1, (int)ceil($total / $per_page));
  $page = min(max($requested_page, 1), $max_page);
  $paging = [];
  for ($p = 1; $p <= $max_page; $p++) {
    $paging[$p] = compact('p');
  }
  return [
    'page' => $page, 'max_page' => $max_page, 'start' => $per_page * ($page - 1),
    'paging' => $paging, 'back' => $page - 1, 'next' => $page + 1,
  ];
}

/** @return array<string,string> */
function public_search_criteria(): array {
  $query = (string)filter_input(INPUT_GET, 'search');
  $target = filter_input(INPUT_GET, 'target');
  $legacy_tag = filter_input(INPUT_GET, 'tag');
  $legacy_similar = filter_input(INPUT_GET, 'similar');
  if (!is_string($target) || $target === '') {
    return PublicPostSearch::normalize([
      'query' => $query,
      'target' => $legacy_tag === 'tag' ? 'comment' : 'author',
      'match' => $legacy_tag === 'tag' || $legacy_similar === 'similar' ? 'partial' : 'exact',
      // Legacy author search showed image posts only.
      'image' => $legacy_tag === 'tag' ? 'any' : 'with',
    ]);
  }
  return PublicPostSearch::normalize([
    'query' => $query, 'target' => $target, 'match' => filter_input(INPUT_GET, 'match'),
    'post_type' => filter_input(INPUT_GET, 'post_type'), 'image' => filter_input(INPUT_GET, 'image'),
    'nsfw' => filter_input(INPUT_GET, 'nsfw'), 'sort' => filter_input(INPUT_GET, 'sort'),
  ]);
}

//検索モード
function search(ApplicationContext $context): void {
  $dat =& $context->data;
  $template_engine = $context->templates;
  $en = $context->english;

  try {
    $criteria = public_search_criteria();
    $repository = new BoardRepository();
    $page_value = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $total = $repository->countPublicSearch($criteria);
    $page_size = Config::int('board.catalog_size');
    $pagination = catalog_paging($total, $page_size, $page_value === false || $page_value === null ? 1 : $page_value);
    $posts = $repository->searchVisiblePosts($criteria, $pagination['start'], $page_size);

    $oya = array();
    $ko = array();

    $i = 0;
    foreach ($posts as $bbsline) {
      $bbsline['thumb'] = $bbsline['thumbnail'] ?? '';
      $bbsline['com'] = nl2br(htmlspecialchars($bbsline['com'], ENT_QUOTES | ENT_HTML5), false);
      if ($bbsline['thread'] == 1) {
        $oya[] = $bbsline;
      } else {
        $ko[] = $bbsline;
      }
      $i++;
    }

    $dat['oya'] = $oya;
    $dat['ko'] = $ko;
    $dat['path'] = Config::string('paths.images');
    $dat['catalogmode'] = 'search';
    $dat['search_term'] = $criteria['query'];
    $dat['search_label'] = $dat['ui'][PublicPostSearch::labelKey($criteria)] ?? '';
    $dat['s_result'] = $total;
    $dat['search_criteria'] = $criteria;
    $dat['catalog_paging_query'] = 'mode=search&' . PublicPostSearch::queryString($criteria);
    $dat['catalog_paging_enabled'] = true;
    $dat['max_page'] = $pagination['max_page'];
    $dat['nowpage'] = $pagination['page'];
    $dat['paging'] = $pagination['paging'];
    $dat['back'] = $pagination['back'];
    $dat['next'] = $pagination['next'];
    echo $template_engine->render(CATALOGFILE, $dat);
  } catch (InvalidArgumentException $e) {
    render_error($context, board_message($context, 'error.search_invalid'), 400, $e);
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }
}

//そうだね
function sodane(ApplicationContext $context): void {
  $resto = filter_input(INPUT_POST, 'resto', FILTER_VALIDATE_INT);

  // Ajaxリクエストかどうかをチェック
  $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

  try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
      header('Allow: POST');
      throw new RequestSecurityException($context->translation?->message('error.post_only_post') ?? 'Only POST is supported.', 405);
    }
    RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation ?? $context->english);
    if (!is_int($resto) || $resto < 1) {
      throw new RequestSecurityException($context->translation?->message('error.post_number_invalid') ?? 'Invalid post number.', 400);
    }
    $new_sodane = (new BoardRepository())->incrementSodane((int)$resto);
    if ($new_sodane === null) {
      throw new RequestSecurityException(board_message($context, 'error.post_not_found'), 404);
    }

    if ($is_ajax) {
      // Ajaxリクエストの場合はJSONレスポンス
      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'sodane' => $new_sodane,
        'message' => ($context->translation ?? new BoardTranslation('ja'))->message('sodane_success')
      ]);
      return;
    }

  } catch (RequestSecurityException $e) {
    if ($is_ajax) {
      http_response_code($e->getCode() ?: 403);
      header('Content-Type: application/json; charset=UTF-8');
      echo json_encode(['success' => false, 'error' => $e->getMessage()]);
      return;
    }
    render_error($context, $e->getMessage(), $e->getCode() ?: 403);
  } catch (PDOException $e) {
    if ($is_ajax) {
      $error_id = ApplicationErrorHandler::reportThrowable($e);
      http_response_code(500);
      header('Content-Type: application/json');
      echo json_encode([
        'success' => false,
        'error' => board_internal_error($error_id, $context->translation, Config::string('site.language') === 'English')
      ]);
      return;
    } else {
      render_error($context, $context->english ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
    }
  }

  // 通常のリクエストの場合は従来通りリダイレクト
  header('Location:' . Config::string('site.script_name'));
  def($context);
}

//レス画面
function res(ApplicationContext $context): void {
  prepare_posting_view($context);
  $dat =& $context->data;
  $template_engine = $context->templates;
  $en = $context->english;
  $dat['og_url'] = '';
  $dat['og_title'] = '';
  $dat['og_description'] = '';
  $dat['og_image'] = '';
  $dat['og_image_alt'] = '';
  $dat['og_twitter_card'] = 'summary';
  $resno = filter_input_data('GET', 'res', FILTER_VALIDATE_INT);
  if ($resno === false || $resno === null) {
    $resno = filter_input_data('GET', 'resno', FILTER_VALIDATE_INT);
  }
  $uuid = trim((string)filter_input(INPUT_GET, 'uuid'));

  //csrfトークンをセット
  // ライブプレビューは設定にかかわらずCSRFトークンを必要とする。
  $dat['token'] = RequestSecurity::csrfToken();

  //古いスレのレスフォームを表示しない
  $elapsed_time = Config::int('board.elapsed_reply_days') * 86400; //デフォルトの1年だと31536000
  $nowtime = time(); //いまのunixタイムスタンプを取得
  //あとはテーマ側で計算する
  $dat['elapsed_time'] = $elapsed_time;
  $dat['nowtime'] = $nowtime;

  try {
    $repository = new BoardRepository();

    if ($uuid !== '') {
      $resno = $repository->findThreadIdByUuid($uuid) ?? $resno;
    }
    $dat['resno'] = $resno;

    $thread = $repository->findPublicPost((int)$resno);
    // 返信番号の直接指定でも、親が非表示の記事を本文・OGPへ渡さない。
    if ($thread === false) {
      render_error($context, board_message($context, 'error.post_not_found'), 404);
    }
    $posts = $thread ? [$thread] : [];

    $oya = array();
    $ko = array();
    foreach ($posts as $bbsline) {
      $og_description = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$bbsline['com'])));
      $bbsline['thumb'] = $bbsline['thumbnail'] ?? '';
      $bbsline['thumb_avif'] = '';
      //スレッドの記事を取得
      $posts_i = $repository->findReplies((int)$resno);
      $r_res_name = array();
      foreach ($posts_i as $res) {
        $res['thumb'] = $res['thumbnail'] ?? '';
        $res['thumb_avif'] = '';
        $res['com'] = format_public_comment($res['com']);
        $res['created'] = date(Config::string('board.date_format'), strtotime($res['created']));
        $res['modified'] = date(Config::string('board.date_format'), strtotime($res['modified']));
        if ($dat['display_painttime'] && $context->translation !== null && $res['psec'] > 0) {
          $res['utime'] = calcPtime((int)$res['psec'], $context->translation);
        }
        //投稿者名取得
        if (!in_array($res['a_name'], $r_res_name)) { //重複除外
          $r_res_name[] = $res['a_name']; //投稿者名を配列に入れる
        }
        // http、https以外のURLの場合表示しない
        if (!filter_var($res['a_url'], FILTER_VALIDATE_URL) || !preg_match('|^https?://.*$|', $res['a_url'])) {
          $res['a_url'] = "";
        }
        $ko[] = $res;
      }
      // 詳細の親記事だけ、連続する改行を1つに縮める。
      $bbsline['com'] = format_public_comment($bbsline['com'], "\n");
      //日付をUNIX時間に
      $bbsline['past'] = (int)$bbsline['created_timestamp'];
      $bbsline['created'] = date(Config::string('board.date_format'), strtotime($bbsline['created']));
      $bbsline['modified'] = date(Config::string('board.date_format'), strtotime($bbsline['modified']));
      if ($dat['display_painttime'] && $context->translation !== null && $bbsline['psec'] > 0) {
        $bbsline['utime'] = calcPtime((int)$bbsline['psec'], $context->translation);
      }
      if (!in_array($bbsline['a_name'], $r_res_name)) {
        $r_res_name[] = $bbsline['a_name'];
      }
      // http、https以外のURLの場合表示しない
      if (!filter_var($bbsline['a_url'], FILTER_VALIDATE_URL) || !preg_match('|^https?://.*$|', $bbsline['a_url'])) {
        $bbsline['a_url'] = "";
      }
      //名前付きレス用
      $dat['resname_json'] = json_encode(
        implode(($dat['ui']['author_suffix'] ?? A_NAME_SAN) . ' ', $r_res_name),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
      );

      $bbsline['encoded_t'] = urlencode('['.$bbsline['tid'].']'.$bbsline['sub'].($bbsline['a_name'] ? ' by '.$bbsline['a_name'] : '').' - '.Config::string('site.title'));
      $bbsline['encoded_u'] = urlencode(Config::string('site.base_url').'?resno='.$bbsline['tid']);

      // SNSクローラー向けのOGP。NSFW投稿はぼかし済みサムネイルだけを公開する。
      // サムネイル未登録時は画像メタタグを省略し、原寸画像へフォールバックしない。
      $og_image_name = (bool)$bbsline['nsfw']
        ? (string)$bbsline['thumb']
        : (string)$bbsline['picfile'];
      if ($og_image_name !== '') {
        $dat['og_image'] = Config::string('site.base_url') . Config::string('paths.images')
          . rawurlencode(basename($og_image_name));
        $dat['og_image_alt'] = (string)($bbsline['image_alt'] !== '' ? $bbsline['image_alt'] : $bbsline['sub']);
        $dat['og_twitter_card'] = 'summary_large_image';
      }
      $dat['og_title'] = '[' . $bbsline['tid'] . '] ' . $bbsline['sub']
        . ($bbsline['a_name'] !== '' ? ' by ' . $bbsline['a_name'] : '')
        . ' - ' . Config::string('site.title');
      $dat['og_url'] = Config::string('site.base_url') . Config::string('site.script_name')
        . '?resno=' . $bbsline['tid'];
      $dat['og_description'] = $og_description;

      $oya[] = $bbsline;

      $dat['oya'] = $oya;
      $dat['ko'] = $ko;
    }
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }

  $dat['path'] = Config::string('paths.images');

  echo $template_engine->render(RESFILE, $dat);
}

//お絵描き画面
function paint_form(ApplicationContext $context, string $continuation_type, ?int $reply_to): void {
  $template_engine = $context->templates;
  $dat =& $context->data;
  $usercode = $context->usercode;
  $ctype = null;
  $pch = '';
  $type = '';

  $imgfile = filter_input(INPUT_POST, 'img');

  //ツール
  if (isset($_POST["tools"])) {
    $tool = filter_input(INPUT_POST, 'tools');
  } else {
    $tool = "neo";
  }
  if ($tool === 'sneo' && !$dat['use_shipainter_neo']) {
    render_error($context, board_message($context, 'error.shipainter_disabled'), 403);
    return;
  }
  $dat['tool'] = $tool;

  $picw = filter_input(INPUT_POST, 'picw', FILTER_VALIDATE_INT);
  $pich = filter_input(INPUT_POST, 'pich', FILTER_VALIDATE_INT);

  if ($continuation_type !== '' && (!$picw || !$pich)) {
    $imgfile = filter_input(INPUT_POST, 'img'); // 先にimgfileを取得
    if ($imgfile && is_file(Config::string('paths.images') . $imgfile)) {
      list($picw, $pich) = getimagesize(Config::string('paths.images') . $imgfile); //キャンバスサイズ
    }
  }

  $anime = isset($_POST["anime"]) ? true : false;
  $dat['anime'] = $anime;

  if ($picw < 300) $picw = 300;
  if ($pich < 300) $pich = 300;
  if ($picw > Config::int('limits.paint_max_width')) $picw = Config::int('limits.paint_max_width');
  if ($pich > Config::int('limits.paint_max_height')) $pich = Config::int('limits.paint_max_height');

  $dat['picw'] = $picw;
  $dat['pich'] = $pich;

  //NEOのときの幅と高さ
  $ww = $picw + 150;
  $hh = $pich + 172;

  if ($hh < 560) {
    $hh = 560;
  } //共通の最低高
  $dat['w'] = $ww;
  $dat['h'] = $hh;

  $dat['undo'] = Config::int('limits.undo');
  $dat['undo_in_mg'] = Config::int('limits.undo_group');

  $dat['useanime'] = Config::bool('features.animation');

  $dat['path'] = Config::string('paths.images');

  $dat['stime'] = time();

  //続きから
  if ($continuation_type !== '') {
    $ctype = $tool === 'sneo' ? 'img' : filter_input(INPUT_POST, 'ctype');
    $type = $continuation_type;

    // 動画ファイルの存在をチェックしてctypeを自動設定
    if ($ctype === null || $ctype === '') {
      $pch = filter_input(INPUT_POST, 'pch');
      if ($pch) {
        $pch_filename = pathinfo($pch, PATHINFO_FILENAME);
        if (is_file(Config::string('paths.images') . $pch_filename . '.pch') || is_file(Config::string('paths.images') . $pch_filename . '.spch') || is_file(Config::string('paths.images') . $pch_filename . '.chi')) {
          $ctype = 'pch'; // 動画ファイルが存在する場合
        } else {
          $ctype = 'img'; // 動画ファイルが存在しない場合
        }
      } else {
        $ctype = 'img'; // pchが指定されていない場合
      }
    }

    RequestSecurity::startSession();

    // 続きから描く場合は一時画像を除外するフラグを設定
    $dat['exclude_temp_images'] = true;

    $dat['ctype'] = $ctype;
    if (is_file(Config::string('paths.images') . $pch . '.pch')) {
      $dat['useneo'] = true;
    } elseif (is_file(Config::string('paths.images') . $pch . '.spch')) {
      $dat['useneo'] = false;
      $dat['use_shi_painter'] = true;
    }
    if ((Config::string('security.continue_click_count') || Config::string('security.continue_timer')) && Config::string('security.failure_url')) {
      $dat['security'] = true;
      $dat['security_click'] = Config::string('security.continue_click_count');
      $dat['security_timer'] = Config::string('security.continue_timer');
    }
  } else {
    if ((Config::string('security.click_count') || Config::string('security.timer')) && Config::string('security.failure_url')) {
      $dat['security'] = true;
      $dat['security_click'] = Config::string('security.click_count');
      $dat['security_timer'] = Config::string('security.timer');
    }
    $dat['newpaint'] = true;
  }
  $dat['security_url'] = Config::string('security.failure_url');

  if ($tool !== 'sneo') {
    //パレット設定
    $lines = [];
    $initial_palette = 'Palettes[0] = "#000000\n#FFFFFF\n#B47575\n#888888\n#FA9696\n#C096C0\n#FFB6FF\n#8080FF\n#25C7C9\n#E7E58D\n#E7962D\n#99CB7B\n#FCECE2\n#F9DDCF";';
    foreach (Config::array('drawing.palettes') as $p_value) {
      if ($p_value[1] == filter_input(INPUT_POST, 'palettes')) {
        setcookie('palettec', $p_value[1], time() + (86400 * Config::int('board.cookie_days')));
        if (is_array($p_value)) {
          $lines = file($p_value[1]);
        } else {
          $lines = file($p_value);
        }
        break;
      }
    }

    $palette_language = $context->translation ?? new BoardTranslation('ja');
    $DynP = [];
    $arr_pal = [];
    foreach ($lines as $i => $line) {
      $line = charconvert(str_replace(["\r", "\n", "\t"], '', $line));
      list($pid, $pname, $pal[0], $pal[2], $pal[4], $pal[6], $pal[8], $pal[10], $pal[1], $pal[3], $pal[5], $pal[7], $pal[9], $pal[11], $pal[12], $pal[13]) = explode(',', $line);
      $DynP[] = '<option>' . $palette_language->paletteName(trim($pname)) . '</option>';
      ksort($pal);
      $arr_pal[] = 'Palettes[' . ($i + 1) . '] = "#' . implode('\n#', $pal) . '";';
    }
    $palette_messages = array_filter(
      $palette_language->ui(),
      static fn(string $key): bool => (bool)preg_match('/^palette_(name|delete|matrix|current)_/', $key),
      ARRAY_FILTER_USE_KEY
    );
    // dynamicPalette.jsの確認メッセージも、画面と同じ言語にする。
    $dat['palettes'] = 'window.paletteMessages = ' . json_encode($palette_messages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';'
      . $initial_palette . implode('', $arr_pal);
    $dat['paint_help'] = $palette_language->paintHelp();
    $dat['palsize'] = count($DynP) + 1;
    $dat['dynp'] = implode('', $DynP);
  }

  if ($ctype == 'pch' || $ctype == 'spch') {
    $pchfile = filter_input(INPUT_POST, 'pch');
    $dat['pchfile'] = Config::string('paths.images') . $pchfile;
  } elseif ($ctype == 'img' || $ctype == 'psd') {
    $dat['animeform'] = false;
    $dat['anime'] = false;
    $dat['useanime'] = false; // 動画機能を無効化
    $imgfile = basename((string)filter_input(INPUT_POST, 'img'));
    $image_dir = Config::string('paths.images');
    $dat['imgfile'] = $image_dir . $imgfile;
    if ($tool === 'klecks' && $ctype === 'psd' && ImageService::isSafePostedImageFilename($imgfile)) {
      $base_name = pathinfo($imgfile, PATHINFO_FILENAME);
      $psd_name = $base_name . '.psd';
      $stored_psd = $image_dir . $psd_name;
      $legacy_psd = Config::string('paths.temporary') . $psd_name;
      // v4.2.4以前にテンポラリへ残ったPSDも、続き描き時に永続保存へ移行する。
      if (!is_file($stored_psd) && is_file($legacy_psd) && rename($legacy_psd, $stored_psd)) {
        chmod($stored_psd, Config::int('permissions.public_file'));
      }
      if (is_file($stored_psd)) $dat['psdfile'] = $stored_psd;
    }
    // 画像から続きを描く場合はpchfileを設定しない
    $dat['pchfile'] = null;
  } else {
    // 新規投稿の場合はpchfileを設定しない（動画ファイルは後で生成される）
    $dat['pchfile'] = null;
  }
  $usercode .= '&tool=' . $tool . '&stime=' . time(); //拡張ヘッダにツールと描画開始時間をセット

  // ctypeが設定されている場合はusercodeに含める。
  // ShiPainter NEOは画像から始めた手順にも最初の絵が入るので、動画の無い投稿（img）として扱わない。
  if ($ctype !== null && $tool !== 'sneo') {
    $usercode .= '&ctype=' . $ctype;
  }

  //差し換え時の認識コード追加
  if ($type === 'rep') {
    $no = filter_input(INPUT_POST, 'no', FILTER_VALIDATE_INT);
    RequestSecurity::startSession();
    // 認証済みの投稿番号はセッションに保持する。パスワードをURLやクライアントへ渡さない。
    $authorization = $_SESSION['image_replacement_authorization'] ?? null;
    if (!is_array($authorization) || (int)($authorization['post_id'] ?? 0) !== (int)$no) {
      render_error($context, board_message($context, 'error.replacement_expired'), 403);
      return;
    }
    $repcode = bin2hex(random_bytes(16));
    // GETでの保存後遷移は確認画面へ送り、実際の差し替えはCSRF付きPOSTで行う。
    $_SESSION['image_replacement_authorization']['replacement_code'] = $repcode;
    $_SESSION['image_replacement_authorization']['user_code'] = $context->usercode;
    $dat['token'] = RequestSecurity::csrfToken();
    $datmode = 'picrep_form&no=' . $no . '&repcode=' . $repcode;
    // 非同期ツールがpicrepへPOSTする投稿番号。GET由来の未初期化値ではなく、
    // 続き描きフォームで検証済みのPOST値をテンプレートへ渡す。
    $dat['no'] = $no;
    $usercode .= '&repcode=' . $repcode;
    $dat['rep'] = true;
    $dat['repcode'] = $repcode;
  }
  $dat['usercode'] = $usercode; //usercodeにいろいろくっついたものをまとめて出力

  // デバッグ用：usercodeの内容を確認
  // error_log("paintform関数 - usercode: " . $usercode);

  // usercodeをセッション変数に保存
  RequestSecurity::startSession();
  $_SESSION['usercode'] = $usercode;

  //出口
  if ($type === 'rep') {
    //差し替え
    $dat['mode'] = $datmode;
  } else {
    //新規投稿
    $dat['mode'] = 'piccom';
  }
  if ($tool === 'sneo') {
    $dat['shipainter_neo_dir'] = Config::string('paths.shipainter_neo');
    $exit = $dat['self'] . '?mode=' . $dat['mode'] . '&stime=' . $dat['stime'];
    if ($reply_to !== null) $exit .= '&resto=' . $reply_to;
    $dat['shipainter_neo_params'] = [
      'image_width' => $picw,
      'image_height' => $pich,
      'undo' => $dat['undo'],
      'undo_in_mg' => $dat['undo_in_mg'],
      'neo_send_with_formdata' => 'true',
      'neo_validate_exact_ok_text_in_response' => 'true',
      'url_save' => $dat['self'] . '?mode=saveimage&tool=sneo',
      'url_exit' => $exit,
      'send_header' => 'usercode=' . $usercode . ($reply_to !== null ? '&resto=' . $reply_to : ''),
    ];
    // 上限を超えたレイヤーはサーバーが拒否するため、描画アプリ側で送る前に確認させる。
    $dat['shipainter_neo_params'] += [
      'thumbnail_type' => 'animation',
      'neo_record_steps' => $anime && Config::bool('features.animation') ? 'true' : 'false',
      'neo_max_pch' => (string)(Config::int('limits.paint_work_kb') / 1024),
    ];
    if (isset($dat['ui_locale'])) $dat['shipainter_neo_params']['neo_language'] = $dat['ui_locale'];
    if (isset($dat['security'])) {
      $dat['shipainter_neo_params'] += [
        'neo_emulate_security_error' => 'true',
        'security_click' => $dat['security_click'],
        'security_timer' => $dat['security_timer'],
        'security_url' => $dat['security_url'],
      ];
    }
    if (isset($dat['imgfile'])) {
      $dat['shipainter_neo_params']['image_canvas'] = $dat['imgfile'];
      $layer_file = Config::string('paths.images') . pathinfo($dat['imgfile'], PATHINFO_FILENAME) . '.npch';
      // 動画のある絵で「画像から」を選んだときだけ、レイヤーと手順を引き継がない。
      $from_image_only = filter_input(INPUT_POST, 'ctype') === 'img' && (string)filter_input(INPUT_POST, 'pch') !== '';
      if (is_file($layer_file) && !$from_image_only) {
        $dat['shipainter_neo_params']['pch_file'] = $layer_file;
      }
    }
  }
  $paint_template = in_array($tool, ['chicken', 'klecks', 'tegaki', 'axnos'], true) ? PAINTFILE_BE : PAINTFILE;
  echo $template_engine->render($paint_template, $dat);
}

//アニメ再生

function open_pch(ApplicationContext $context, string $sp = ""): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  $pch = (string)filter_input(INPUT_GET, 'pch');
  try {
    $playback = ImageService::animationPlaybackData(Config::string('paths.images'), $pch, (int)($sp ?: Config::int('drawing.animation_speed')));
  } catch (Throwable $e) {
    ApplicationErrorHandler::reportThrowable($e, 'animation-open-error');
    render_error($context, board_message($context, 'error.animation_open_failed'), 404);
    return;
  }
  $template = $playback['template_type'] === 'tegaki' ? ANIMEFILE_TEGAKI : ANIMEFILE;
  unset($playback['template_type']);
  $dat = array_merge($dat, $playback);
  $dat['shipainter_neo_dir'] = Config::string('paths.shipainter_neo');

  echo $template_engine->render($template, $dat);
}

//お絵かき投稿
function paint_com(ApplicationContext $context, string $tmpmode): void {
  prepare_posting_view($context);
  $template_engine = $context->templates;
  $dat =& $context->data;
  $usercode = $context->usercode;

  $stime = filter_input(INPUT_GET, 'stime', FILTER_VALIDATE_INT);
  $resto = filter_input(INPUT_POST, 'resto', FILTER_VALIDATE_INT);
  if (!isset($resto) || $resto === null) {
    $resto = filter_input(INPUT_GET, 'resto', FILTER_VALIDATE_INT);
  }

  $dat['parent'] = $_SERVER['REQUEST_TIME'];
  $dat['usercode'] = $usercode;
  $dat['resto'] = $resto;

  //----------

  //csrfトークンをセット
  // ライブプレビューは設定にかかわらずCSRFトークンを必要とする。
  $dat['token'] = RequestSecurity::csrfToken();

  //投稿途中一覧 or 画像新規投稿 or 画像差し替え
  if ($tmpmode == "tmp") {
    $dat['picmode'] = 'is_temp';
  } elseif ($tmpmode == "rep") {
    $dat['picmode'] = 'pict_rep';
  } else {
    $dat['picmode'] = 'pict_up';
  }

  //----------

  //var_dump($_POST);
  $userip = RequestInfo::clientIp();
  $tmp = [];
  foreach (ImageService::listTemporaryImages(Config::string('paths.temporary')) as $temporary_image) {
    if (hash_equals((string)$temporary_image['user_code'], (string)$usercode)) {
      if (!empty($dat['exclude_temp_images'])) continue;
      $tmp[] = $temporary_image;
    }
  }

  $post_mode = true;
  $regist = true;
  $ipcheck = true;
  if (count($tmp) == 0) {
    $no_tmp = true;
    $pictmp = 1;
  } else {
    $pictmp = 2;
    $temp = array();
    foreach ($tmp as $temporary_image) {
      $image_path = Config::string('paths.temporary') . $temporary_image['filename'];
      $src = temporary_image_url((string)$temporary_image['filename']);
      $src_name = $temporary_image['filename'];
      $modified = filemtime($image_path);
      $date = gmdate("Y/m/d H:i", ($modified === false ? time() : $modified) + 9 * 60 * 60);
      $tool = $temporary_image['tool'];
      $psec = $temporary_image['paint_seconds'];
      $utime = $psec > 0 && $context->translation !== null
        ? calcPtime($psec, $context->translation) : $temporary_image['paint_time'];
      $temp[] = compact('src', 'src_name', 'date', 'tool', 'utime', 'psec');
    }
    $dat['temp'] = $temp;
    $pending_picfile = $_SESSION['pending_picfile'] ?? '';
    if (is_string($pending_picfile) && $pending_picfile !== '') {
      $pending_image_found = false;
      foreach ($temp as $temporary_image) {
        if (hash_equals((string)$temporary_image['src_name'], $pending_picfile)) {
          $dat['selected_picfile'] = $pending_picfile;
          $pending_image_found = true;
          break;
        }
      }
      if (!$pending_image_found) {
        unset($_SESSION['pending_picfile']);
        ApplicationErrorHandler::reportMessage('Discarded an unavailable pending drawing image.', 'pending-image-reset');
      }
    }
  }

  $tmp2 = array();
  $dat['tmp'] = $tmp2;

  echo $template_engine->render(PICFILE, $dat);
}

function temporary_image_url(string $filename): string {
  return Config::string('site.script_name') . '?mode=temporary_image&file=' . rawurlencode($filename);
}

/** Accept a browser-rendered PNG together with its original NEO/Tegaki replay. */
function animation_upload(ApplicationContext $context): void {
  $en = $context->english;
  $usercode = $context->usercode;

  header('Content-Type: text/plain; charset=UTF-8');
  if (!Config::bool('features.image_upload') || !Config::bool('features.animation')) {
    render_error($context, board_message($context, 'error.animation_disabled'), 403);
    return;
  }
  try {
    if (Config::bool('features.csrf')) {
      RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation ?? $en);
    } else {
      RequestSecurity::assertCurrentSameOriginRequest($context->usercode, $context->translation ?? $en);
    }
    PaintSaveRequestGuard::assertWithinLimits(
      $_SERVER,
      $_POST,
      $_FILES,
      'animation_upload',
      Config::int('limits.paint_image_kb') * 1024,
      Config::int('limits.paint_work_kb') * 1024,
      Config::int('limits.paint_request_kb') * 1024
    );
    $resto_value = filter_input_data('POST', 'resto', FILTER_VALIDATE_INT);
    $resto = is_int($resto_value) && $resto_value > 0 ? $resto_value : 0;
    if (!diary_post_allowed($resto > 0)) {
      throw ImageUploadException::rejection('error.admin_only_post', 403);
    }
    $picture = $_FILES['picture'] ?? null;
    $animation = $_FILES['animation'] ?? null;
    if (!is_array($picture) || !is_array($animation)) {
      throw ImageUploadException::rejection('error.animation_upload_invalid', 400);
    }
    $extension = strtolower(pathinfo((string)($animation['name'] ?? ''), PATHINFO_EXTENSION));
    if ($extension === 'tgkr' && !Config::bool('features.tegaki')) {
      throw ImageUploadException::rejection('error.animation_tegaki_disabled', 403);
    }
    $result = ImageService::storeUploadedAnimation(
      $picture,
      $animation,
      Config::string('paths.temporary'),
      (string)$usercode,
      $resto,
      Config::int('limits.paint_image_kb') * 1024,
      Config::int('limits.paint_work_kb') * 1024,
      Config::int('limits.paint_max_width'),
      Config::int('limits.paint_max_height'),
      Config::int('permissions.public_file'),
      Config::int('permissions.private_file')
    );
    $_SESSION['pending_picfile'] = $result['picfile'];
    echo "ok\n" . $result['picfile'] . "\n" . temporary_image_url($result['preview']);
  } catch (RequestSecurityException|PaintSaveCapacityException|ImageUploadException $e) {
    $translation = $context->translation;
    $message = match (true) {
      $translation !== null && $e instanceof ImageUploadException => $e->localizedMessage($translation),
      $translation !== null && $e instanceof RequestSecurityException => $e->getMessage(),
      ($translation?->locale ?? ($en ? 'en' : 'ja')) === 'en' => $e->getMessage(),
      default => animation_upload_error_message($context, $e),
    };
    render_error($context, $message, $e->getCode() ?: 400, $e);
  } catch (Throwable $e) {
    render_error($context, $en ? 'Animation upload failed.' : '動画ファイルの保存に失敗しました。', 500, $e);
  }
}

function animation_upload_error_message(ApplicationContext $context, Throwable $error): string {
  return board_message($context, match ($error->getCode()) {
    403 => 'error.animation_forbidden',
    413 => 'error.animation_too_large',
    415 => 'error.animation_format',
    422 => 'error.animation_invalid',
    default => 'error.animation_rejected',
  });
}

/** Serve the PNG/JPEG/GIF/WebP/AVIF preview of a pending drawing after authorization. */
function temporary_image(ApplicationContext $context): void {
  $usercode = $context->usercode;

  $filename = (string)filter_input_data('GET', 'file');
  $is_administrator = AdminAuth::isAuthenticated(
    Config::string('admin.password'), Config::int('admin.session_lifetime')
  );
  $image = ImageService::authorizedTemporaryImage(
    Config::string('paths.temporary'), $filename, (string)$usercode, $is_administrator
  );
  if ($image === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store, private');
    exit('Not Found');
  }

  $size = @filesize($image['path']);
  header('Content-Type: ' . $image['mime_type']);
  header('X-Content-Type-Options: nosniff');
  header('Cache-Control: no-store, private');
  header('Content-Disposition: inline; filename="' . rawurlencode($filename) . '"');
  if ($size !== false) header('Content-Length: ' . $size);
  readfile($image['path']);
  exit;
}

//コンティニュー画面in
function in_continue(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;
  $en = $context->english;

  $no = trim((string)filter_input(INPUT_GET, 'no')); // 画像ファイル名なので文字列として取得
  if (!ImageService::isSafePostedImageFilename($no)) {
    render_error($context, board_message($context, 'error.image_not_found'), 404);
    return;
  }

  $oya = [];
  try {
    $repository = new BoardRepository();
    $oya = $repository->findPostsByImage($no);
  } catch (Throwable $e) {
    render_error($context, $en ? 'Failed to find the image.' : '画像の検索に失敗しました。', 500, $e);
    return;
  }
  if (empty($oya) || !is_file(Config::string('paths.images') . $no) || !is_readable(Config::string('paths.images') . $no)) {
    render_error($context, board_message($context, 'error.image_not_found'), 404);
    return;
  }

  $dat['othermode'] = 'incontinue';
  $dat['continue_mode'] = true;

  if (isset($_POST["tools"])) {
    $tool = filter_input(INPUT_POST, 'tools');
  } else {
    $tool = "neo";
  }
  $dat['tool'] = $tool;

  //コンティニュー時は削除キーを常に表示
  $dat['passflag'] = true;
  //新規投稿で削除キー不要の時 true
  if (!Config::bool('features.continue_password')) $dat['newpost_nopassword'] = true;

  try {
    $continue_posts = [];
    foreach ($oya as $bbsline) {
      $bbsline['com'] = nl2br(htmlentities($bbsline['com'], ENT_QUOTES | ENT_HTML5), false);
      $continue_posts[] = $bbsline;
    }
    $dat['oya'] = $continue_posts;
    $hist_ope = pathinfo($no, PATHINFO_FILENAME); //拡張子除去
    $hist_filename = Config::string('paths.images') . $hist_ope;
    $dat['has_psd'] = is_file($hist_filename . '.psd')
      || is_file(Config::string('paths.temporary') . $hist_ope . '.psd');

    // データベースからctypeを取得
    $db_ctype = $continue_posts[0]['ctype'] ?? null;

    if (is_file($hist_filename . '.pch')) {
      //$pchfile = Config::string('paths.images').$pch;
      $dat['tool'] = 'neo'; //拡張子がpchのときはNEO
      $dat['useshi'] = false;
      $dat['useneo'] = true;
      $dat['ctype_pch'] = true;
      $dat['ctype_img'] = false;
    } elseif (is_file($hist_filename . '.spch')) {
      $dat['tool'] = 'shi'; //拡張子がspchのときはしぃぺ
      $dat['useshi'] = true;
      $dat['useneo'] = false;
      $dat['ctype_pch'] = true;
      $dat['ctype_img'] = false;
    } elseif (is_file($hist_filename . '.chi')) {
      $dat['tool'] = 'chicken'; //拡張子がchiのときはlitaChix
      $dat['useshi'] = false;
      $dat['useneo'] = false;
      $dat['ctype_pch'] = true;
      $dat['ctype_img'] = false;
    } elseif ($dat['use_shipainter_neo'] && is_file($hist_filename . '.npch')) {
      $dat['tool'] = 'sneo'; //拡張子がnpchのときはShiPainter NEO
      $dat['useshi'] = false;
      $dat['useneo'] = false;
      $dat['ctype_pch'] = $continue_posts[0]['pchfile'] === $hist_ope . '.npch'; // レイヤーだけで動画の無いこともある
      $dat['ctype_img'] = !$dat['ctype_pch'];
    } else { // どれでもない＝動画が無い時
      //$w=$h=$picw=$pich=$datasize="";
      $dat['useneo'] = true;
      $dat['useshi'] = true;
      $dat['ctype_pch'] = false;
      $dat['ctype_img'] = true;
    }
    // useshi, useneoは互換のためにいちおう残してある

    // imgは動画選択を抑止するが、古いctypeだけで存在しない動画を有効にしない。
    if ($db_ctype === 'img') {
      $dat['ctype_img'] = true;
      $dat['ctype_pch'] = false;
    }

  } catch (Throwable $e) {
    render_error($context, $en ? 'Failed to prepare the continuation screen.' : '続きを描く画面の準備に失敗しました。', 500, $e);
  }

  echo $template_engine->render(OTHERFILE, $dat);
}

//削除くん

function delmode(ApplicationContext $context): void {
  $dat =& $context->data;
  $en = $context->english;

  $delno = filter_input(INPUT_POST, 'delno',FILTER_VALIDATE_INT);

  $p_pwd = filter_input(INPUT_POST, 'pwd');
  $admin_delete = isset($_POST['admindel']);
  if ($admin_delete) {
    try {
      RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation ?? $en);
    } catch (RequestSecurityException $e) {
      render_error($context, $e->getMessage(), $e->getCode() ?: 403);
    }
    if (!AdminAuth::isAuthenticated(Config::string("admin.password"), Config::int('admin.session_lifetime'))) {
      render_error($context, board_message($context, 'error.admin.login_required'), 403);
    }
    $p_pwd = '';
  }

  try {
    $service = new PostService(
      new BoardRepository(), Config::string('paths.images'), Config::int('limits.paint_default_width'), Config::int('permissions.public_file'),
      __DIR__ . '/backup/delete-staging'
    );
    $service->delete((int)$delno, (string)$p_pwd, $admin_delete);
  } catch (PostNotFoundException $e) {
    render_error($context, board_message($context, 'error.admin.post_not_found'), 404);
    return;
  } catch (PostAuthorizationException $e) {
    render_error($context, board_message($context, 'error.admin.edit_authorization'), 403);
    return;
  } catch (Throwable $e) {
    render_error($context, $en ? 'Deletion failed.' : '削除に失敗しました。', 500, $e);
    return;
  }
  //変数クリア
  unset($delno);
  //header('Location:'.Config::string('site.script_name'));
  ok($context, board_message($context, 'delete_success'));
}

//画像差し替え
function picreplace(ApplicationContext $context): void {
  $en = $context->english;
  // 投稿用CSRF設定が無効でも、画像差し替えは必ずPOST・同一オリジン・トークンを検証する。
  try {
    RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->translation ?? $en);
  } catch (RequestSecurityException $e) {
    render_error($context, $e->getMessage(), $e->getCode() ?: 403);
  }
  $no = filter_input(INPUT_POST, 'no', FILTER_VALIDATE_INT);
  $repcode = filter_input(INPUT_POST, 'repcode');
  if (!$no || !$repcode) {
    render_error($context, board_message($context, 'error.replacement_invalid'));
  }
  $authorization = PostController::replacementAuthorization($context, (int)$no, (string)$repcode);
  $encrypted_password = (string)$authorization['password'];
  $pwd_f = openssl_decrypt($encrypted_password, CRYPT_METHOD, Config::string('security.paint_password'), true, CRYPT_IV);
  if ($pwd_f === false) {
    unset($_SESSION['image_replacement_authorization']);
    render_error($context, board_message($context, 'error.replacement_invalid'));
    return;
  }
  $nsfw_flag = filter_input(INPUT_POST, 'nsfw');

  //ホスト取得
  $host = gethostbyaddr(RequestInfo::clientIp());

  foreach (Config::array("spam.bad_hosts") as $value) { //拒絶host
    if (preg_match("/$value$/i", $host)) render_error($context, board_message($context, 'error.post_host_blocked'), 403);
  }

  $temporary_image = ImageService::findTemporaryImageByReplacementCode(Config::string('paths.temporary'), (string)$repcode);
  if ($temporary_image === null) {
    render_error($context, board_message($context, 'error.temporary_not_found'), 404);
  }
  if ($temporary_image['user_code'] === '' || !hash_equals($temporary_image['user_code'], $context->usercode)) {
    render_error($context, board_message($context, 'error.temporary_forbidden'), 403);
  }
  $filename = $temporary_image['base_name'];
  $imgext = $temporary_image['image_extension'];

  $replacement = null;
  // ログ読み込み
  try {
    $repository = new BoardRepository();
    // 描画開始時の認可だけでは保存しない。途中で投稿や親が非表示になっていないか再確認する。
    $msg_d = $repository->findPublicPost((int)$no);
    if ($msg_d === false) {
      render_error($context, board_message($context, 'error.post_not_found'), 404);
      return;
    }
    // 保存時の画像名ではなく、描画を開始した画像名と照合して古い描画による上書きを防ぐ。
    $source_picfile = (string)($authorization['source_picfile'] ?? '');
    if ($source_picfile === '' || !hash_equals($source_picfile, (string)$msg_d['picfile'])) {
      render_error($context, board_message($context, 'error.image_changed_drawing'), 409);
      return;
    }
    //パスワード照合
    // $flag = false;
    if (password_verify($pwd_f, $msg_d["pwd"])) {
      $replacement = ImageService::replacePostedFiles(
        Config::string('paths.temporary'), Config::string('paths.images'), $filename, $imgext,
        (string)$msg_d['picfile'], (string)$msg_d['pchfile'], Config::int('permissions.public_file')
      );
      $new_picfile = $replacement['picfile'];
      $new_pchfile = $replacement['pchfile'];

      // Use the nonnegative elapsed time normalized by the metadata reader.
      $psec = (int)$msg_d['psec'] + (int)$temporary_image['paint_seconds'];
      $utime = calcPtime($psec);

      //id生成
      $id = gen_id($host, $utime ?? time());

      //nsfw
      if (Config::bool('features.nsfw') && $nsfw_flag == 1) {
        $nsfw = true;
      } else {
        $nsfw = false;
      }

      // 続き描きでは新しい画像から必ずサムネイルを作り直す。
      $thumbnail = ImageService::refreshNsfwThumbnail(
        Config::string('paths.images'), $new_picfile, (string)($msg_d['thumbnail'] ?? ''), $nsfw,
        Config::int('limits.paint_default_width'), Config::int('permissions.public_file'), true, false
      );
      if ($thumbnail !== '') {
        $replacement['created_files'][] = rtrim(Config::string('paths.images'), '/\\') . DIRECTORY_SEPARATOR . $thumbnail;
      }
      $old_thumbnail = basename((string)($msg_d['thumbnail'] ?? ''));
      if ($old_thumbnail !== '' && $old_thumbnail !== $thumbnail) {
        $old_thumbnail_path = rtrim(Config::string('paths.images'), '/\\') . DIRECTORY_SEPARATOR . $old_thumbnail;
        if (is_file($old_thumbnail_path)) $replacement['old_files'][] = $old_thumbnail_path;
      }

      $repository->updateImage((int)$no, [
        'host' => $host, 'picfile' => $new_picfile, 'pchfile' => $new_pchfile, 'author_id' => $id,
        'img_w' => $replacement['img_w'], 'img_h' => $replacement['img_h'],
        'tool' => ImageService::toolDisplayName((string)$temporary_image['tool']),
        // 画像だけの投稿を、描いた手順のある絵に差し替えたら再生できるようにする。
        'ctype' => str_ends_with($new_pchfile, '.npch') ? 'new' : null,
        'psec' => $psec, 'utime' => $utime, 'nsfw' => $nsfw, 'thumbnail' => $thumbnail,
        'expected_picfile' => $source_picfile,
      ]);
      ImageService::completePostedReplacement($replacement);
      unset($_SESSION['image_replacement_authorization']);
    } else {
      render_error($context, board_message($context, 'error.admin.edit_authorization'), 403);
    }
  } catch (InvalidArgumentException $e) {
    if (is_array($replacement)) ImageService::rollbackPostedReplacement($replacement);
    render_error($context, board_message($context, 'error.image_type_invalid'), 415, $e);
    return;
  } catch (Throwable $e) {
    if (is_array($replacement)) ImageService::rollbackPostedReplacement($replacement);
    render_error($context, $en ? 'Image replacement failed.' : '画像差し替えに失敗しました。', 500, $e);
  }
  editform($context, (int)$no, (string)$pwd_f);
}

//編集モードくん入口
function editform(ApplicationContext $context, ?int $authorized_post_id = null, ?string $authorized_password = null, bool $authorized_as_admin = false): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  //csrfトークンをセット
  // ライブプレビューは設定にかかわらずCSRFトークンを必要とする。
  $dat['token'] = RequestSecurity::csrfToken();

  //入力されたパスワード
  $post_pwd = $authorized_password ?? filter_input(INPUT_POST, 'pwd');

  $edit_no = $authorized_post_id ?? filter_input(INPUT_POST, 'delno',FILTER_VALIDATE_INT);
  if ($edit_no == "") {
    admin_error($context, 'error.admin.edit_post_number_required', 400);
  }

  //記事呼び出し
  try {
    if ($authorized_as_admin
      && !AdminAuth::isAuthenticated(Config::string('admin.password'), Config::int('admin.session_lifetime'))) {
      admin_error($context, 'error.admin.login_required', 403);
    }
    $service = new PostService(new BoardRepository(), Config::string('paths.images'));
    $authorization = $service->authorize((int)$edit_no, (string)$post_pwd, $authorized_as_admin);
    $msg = $authorization['post'];
    if ($authorization['role'] === 'owner') {
      $dat['message'] = board_message($context, 'edit_mode');
    } else {
      $dat['message'] = admin_message($context, 'error.admin.editing_mode');
    }
    $msg['input_name'] = PostService::nameForEdit(
      (string)$msg['a_name'], (string)($dat['name_cookie'] ?? ''), $authorization['role'] === 'owner'
    );
    $msg['input_mail'] = PostService::mailForEdit(
      (string)$msg['mail'], (string)($dat['email_cookie'] ?? ''), $authorization['role'] === 'owner'
    );
    // 続き描きや所有者編集で認証済みの投稿パスワードを使う。
    // 別投稿で保存されたCookieのパスワードでは、画像だけ更新され本文編集が失敗し得る。
    $msg['input_password'] = $authorization['role'] === 'owner'
      ? (string)$post_pwd
      : '';
    $msg['admin_edit'] = $authorization['role'] === 'admin';
    $msg['edit_image_state'] = PostService::imageStateForEdit($msg);
    $dat['oya'] = [$msg];

    $dat['othermode'] = 'edit'; //編集モード
    echo $template_engine->render(OTHERFILE, $dat);
  } catch (PostNotFoundException $e) {
    admin_error($context, 'error.admin.post_not_found', 404);
  } catch (PostAuthorizationException $e) {
    admin_error($context, 'error.admin.edit_authorization', 403);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.edit_open_failed', 500, $e);
  }
}

//編集モードくん本体
function editexec(ApplicationContext $context): void {
  $req_method = $context->requestMethod;
  $dat =& $context->data;
  $en = $context->english;

  // 編集は公開内容を変更するため、投稿時と同じリクエスト保護を必須にする。
  if (Config::bool('features.csrf')) {
    try {
      RequestSecurity::assertCurrentCsrfRequest($context->usercode, $en);
    } catch (RequestSecurityException $e) {
      admin_validation_error($context, $e, 403);
    }
  }

  $input = PostValidator::inputFromHttp();
  $resedit = $input['resedit'];
  $e_no = $input['e_no'];
  $sub = $input['sub'];
  $name = $input['name'];
  $mail = $input['mail'];
  $url = $input['url'];
  $com = $input['com'];
  $image_alt = $input['image_alt'];
  $picfile = (string)$input['picfile'];
  $pwd = $input['pwd'];
  $sodane = $input['sodane'];
  $edit_as_admin = filter_input_data('POST', 'admin_edit') === '1';
  if ($edit_as_admin
    && !AdminAuth::isAuthenticated(Config::string('admin.password'), Config::int('admin.session_lifetime'))) {
    admin_error($context, 'error.admin.login_required', 403);
  }

  //ホスト取得
  $host = gethostbyaddr(RequestInfo::clientIp());
  try {
    $rules = PostValidator::configuredRules(
      $en, $req_method, $host, Config::array("spam.bad_hosts"), $edit_as_admin, true
    );
    PostValidator::validate($input, $rules);
  } catch (PostValidationException $e) {
    admin_validation_error($context, $e, 400);
    return;
  }
  //↑セキュリティ関連ここまで

  try {
    $service = new PostService(new BoardRepository(), Config::string('paths.images'), Config::int('limits.paint_default_width'), Config::int('permissions.public_file'));
    $edit_values = [
      'name' => $name, 'mail' => $mail, 'sub' => $sub, 'com' => $com, 'image_alt' => $image_alt, 'url' => $url,
      'host' => $host, 'sodane' => $sodane,
      'edit_image_state' => filter_input(INPUT_POST, 'edit_image_state'),
    ];
    if (Config::bool('features.nsfw')) {
      $edit_values['edit_nsfw'] = $input['nsfw_flag'] === '1';
    }
    $edit_role = $service->edit((int)$e_no, $pwd, $edit_values, $edit_as_admin);
    if ($edit_role === 'admin') {
      ApplicationErrorHandler::reportAdminAudit('post-edit', ['posts' => 1]);
    }
    if ($edit_role === 'owner') {
      $https_only = (bool)($_SERVER['HTTPS'] ?? '');
      setcookie(
        'name_c', $name, time() + (Config::int('board.cookie_days') * 24 * 3600),
        '', '', $https_only, true
      );
      setcookie(
        'email_c', $mail, time() + (Config::int('board.cookie_days') * 24 * 3600),
        '', '', $https_only, true
      );
    }
    $dat['message'] = admin_message($context, 'error.admin.edit_completed');
  } catch (PostContentConflictException $e) {
    admin_error($context, 'error.admin.edit_conflict', 409);
    return;
  } catch (PostNotFoundException $e) {
    admin_error($context, 'error.admin.post_not_found', 404);
    return;
  } catch (PostAuthorizationException $e) {
    admin_error($context, 'error.admin.edit_authorization', 403);
    return;
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.edit_failed', 500, $e);
    return;
  }
  unset($name, $mail, $sub, $com, $image_alt, $url, $pwd, $picfile);
  //header('Location:'.Config::string('site.script_name'));
  ok($context, admin_message($context, 'error.admin.edit_success'));
}

/** @param array<string,string|int> $values */
function admin_message(ApplicationContext $context, string $key, array $values = []): string {
  return ($context->translation ?? new BoardTranslation($context->english ? 'en' : 'ja'))->message($key, $values);
}

function admin_error(ApplicationContext $context, string $key, int $status, ?Throwable $cause = null): void {
  $legacy_locale = $context->english ? 'en' : 'ja';
  $translation = $context->translation;
  $legacy = $translation?->locale === $legacy_locale ? $translation : new BoardTranslation($legacy_locale);
  $diagnostic = $legacy->message($key);
  // Keep diagnostic records independent of the viewer's language.
  $message = $translation === null || $translation === $legacy ? $diagnostic : $translation->message($key);
  render_error($context, $message, $status, $cause, $diagnostic);
}

function admin_validation_error(
  ApplicationContext $context, RequestSecurityException|PostValidationException $error, int $default_status
): void {
  $diagnostic = $error->getMessage();
  $message = $error->translationKey !== null
    ? $context->translation?->message($error->translationKey) ?? $diagnostic
    : $diagnostic;
  render_error($context, $message, $error->getCode() ?: $default_status, diagnostic: $diagnostic);
}

function admin_flash_message(ApplicationContext $context, string $slot): string {
  $message = $_SESSION[$slot] ?? '';
  unset($_SESSION[$slot]);
  if (is_string($message)) return $message;
  return admin_message($context, $message[0], $message[1] ?? []);
}

//管理モードin
function admin_in(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;
  admin_no_store();
  if (AdminAuth::isAuthenticated(Config::string("admin.password"), Config::int('admin.session_lifetime'))) {
    redirect(Config::string('site.script_name') . '?mode=admin');
  }
  $dat['othermode'] = 'admin_in';
  $dat['token'] = RequestSecurity::csrfToken();

  echo $template_engine->render(OTHERFILE, $dat);
}

function admin_login(ApplicationContext $context): void {
  admin_no_store();
  admin_require_csrf($context);
  $client_ip = RequestInfo::clientIp();
  $client_ip = $client_ip !== '' ? $client_ip : 'unknown';
  $limiter = new AdminLoginRateLimiter(
    __DIR__ . '/session',
    Config::string("admin.password"),
    Config::int('admin.login.max_failures'),
    Config::int('admin.login.window'),
    Config::int('admin.login.lockout'),
    Config::int('permissions.private_file')
  );
  $retry_after = 0;
  try {
    // 成否にかかわらず、ログイン試行時に期限切れ記録を少しずつ掃除する。
    if (random_int(1, 100) === 1) $limiter->cleanupExpired();
    $retry_after = $limiter->retryAfter($client_ip);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.login_protection_failed', 500, $e);
  }
  if ($retry_after > 0) {
    header('Retry-After: ' . $retry_after);
    admin_error($context, 'error.admin.login_rate_limited', 429);
  }
  $password = (string)filter_input_data('POST', 'adminpass');
  if (!AdminAuth::login($password, Config::string("admin.password"))) {
    $retry_after = 0;
    try {
      $retry_after = $limiter->recordFailure($client_ip);
    } catch (Throwable $e) {
      admin_error($context, 'error.admin.login_protection_failed', 500, $e);
    }
    if ($retry_after > 0) {
      header('Retry-After: ' . $retry_after);
      admin_error($context, 'error.admin.login_rate_limited', 429);
    }
    admin_error($context, 'error.admin.login_password_incorrect', 403);
  }
  try {
    $limiter->clear($client_ip);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.login_protection_failed', 500, $e);
  }
  ApplicationErrorHandler::reportAdminAudit('login');
  redirect(Config::string('site.script_name') . '?mode=admin');
}

function admin_logout(ApplicationContext $context): void {
  admin_no_store();
  admin_require_csrf($context);
  ApplicationErrorHandler::reportAdminAudit('logout');
  AdminAuth::logout();
  redirect(Config::string('site.script_name') . '?mode=admin_in');
}

function admin_delete(ApplicationContext $context): void {
  admin_manage($context, 'delete');
}

function admin_manage(ApplicationContext $context, ?string $forced_operation = null): void {
  admin_no_store();
  admin_require_csrf($context);
  require_admin_session($context);

  $selected = filter_input_data('POST', 'delno');
  if (!is_array($selected)) $selected = [];
  $operation = $forced_operation ?? (string)filter_input_data('POST', 'operation');
  if (!in_array($operation, ['hide', 'show', 'delete'], true)) {
    admin_error($context, 'error.admin.operation_invalid', 400);
  }
  try {
    $service = new PostService(
      new BoardRepository(), Config::string('paths.images'), Config::int('limits.paint_default_width'), Config::int('permissions.public_file'),
      __DIR__ . '/backup/delete-staging'
    );
    if ($operation === 'delete') {
      $count = $service->deleteManyAsAdmin($selected);
      unset($_SESSION['admin_image_usage']);
      ApplicationErrorHandler::reportAdminAudit('post-delete', ['posts' => $count]);
      $message = 'error.admin.posts_deleted';
    } else {
      $hidden = $operation === 'hide';
      $count = $service->setVisibilityManyAsAdmin($selected, $hidden);
      ApplicationErrorHandler::reportAdminAudit($hidden ? 'post-hide' : 'post-show', ['posts' => $count]);
      $message = $hidden ? 'error.admin.posts_hidden' : 'error.admin.posts_shown';
    }
    $_SESSION['admin_message'] = [$message, ['count' => $count]];
  } catch (InvalidArgumentException $e) {
    admin_error($context, 'error.admin.select_posts', 400);
  } catch (PostNotFoundException $e) {
    admin_error($context, 'error.admin.selected_posts_not_found', 404);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.posts_update_failed', 500, $e);
  }
  redirect(Config::string('site.script_name') . '?mode=admin');
}

/** @return object|null Theme providers implement templateData() (optionally accepting an admin-page flag), save(array), and reset(). */
function theme_settings_provider(string $theme_directory): ?object {
  if (!defined('THEME_SETTINGS_CLASS')) return null;
  $class = constant('THEME_SETTINGS_CLASS');
  if (!is_string($class) || $class === '' || !class_exists($class)) {
    throw new RuntimeException('Theme settings provider is unavailable.');
  }
  $provider = new $class(
    $theme_directory, Config::int('database.busy_timeout'), Config::int('permissions.private_file')
  );
  foreach (['templateData', 'save', 'reset'] as $method) {
    if (!method_exists($provider, $method)) {
      throw new RuntimeException('Theme settings provider has an invalid interface.');
    }
  }
  return $provider;
}

function admin_config(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  require_admin_session($context);
  try {
    $dat['config_php'] = ConfigEditor::editablePhp();
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.config_unavailable', 500, $e);
    return;
  }
  $dat['othermode'] = 'admin_config';
  $dat['token'] = RequestSecurity::csrfToken();
  $dat['config_message'] = admin_flash_message($context, 'config_message');
  echo $template_engine->render(OTHERFILE, $dat);
}

function admin_config_save(ApplicationContext $context): void {
  admin_no_store();
  admin_require_csrf($context);
  require_admin_session($context);
  $source = $_POST['configuration'] ?? null;
  if (!is_string($source)) {
    admin_error($context, 'error.admin.config_required', 400);
  }
  try {
    ConfigEditor::save(__DIR__, $source);
    ApplicationErrorHandler::reportAdminAudit('configuration-save');
    $_SESSION['config_message'] = ['error.admin.config_saved'];
  } catch (InvalidArgumentException|ConfigException $e) {
    $legacy = new BoardTranslation($context->english ? 'en' : 'ja');
    $diagnostic = $legacy->message('error.admin.config_invalid', ['detail' => $e->getMessage()]);
    $message = $diagnostic;
    if ($context->translation !== null) {
      $detail = match (true) {
        $e instanceof ConfigSyntaxException => $context->translation->message($e->translationKey),
        $e instanceof ConfigException && $e->translationKey !== null =>
          $context->translation->message($e->translationKey, $e->translationValues),
        default => '',
      };
      $message = $detail === ''
        ? $context->translation->message('error.admin.config_invalid_general')
        : $context->translation->message('error.admin.config_invalid', ['detail' => $detail]);
    }
    render_error($context, $message, 400, diagnostic: $diagnostic);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.config_save_failed', 500, $e);
  }
  redirect(Config::string('site.script_name') . '?mode=admin_config');
}

function admin_theme_settings(ApplicationContext $context): void {
  admin_no_store();
  admin_require_csrf($context);
  require_admin_session($context);
  try {
    $settings = theme_settings_provider($context->themeDirectory);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.theme_unavailable', 500, $e);
    return;
  }
  if ($settings === null) {
    admin_error($context, 'error.admin.theme_colors_unavailable', 404);
    return;
  }

  $operation = (string)filter_input_data('POST', 'operation');
  if (!in_array($operation, ['save', 'reset'], true)) {
    admin_error($context, 'error.admin.theme_operation_invalid', 400);
  }
  try {
    if ($operation === 'reset') {
      $settings->reset();
      ApplicationErrorHandler::reportAdminAudit('theme-settings-reset');
      $_SESSION['theme_settings_message'] = ['error.admin.theme_reset'];
    } else {
      $values = $_POST['theme_settings'] ?? null;
      if (!is_array($values)) throw new InvalidArgumentException('Invalid theme settings.');
      $settings->save($values);
      ApplicationErrorHandler::reportAdminAudit('theme-settings-save');
      $_SESSION['theme_settings_message'] = ['error.admin.theme_saved'];
    }
  } catch (InvalidArgumentException $e) {
    admin_error($context, 'error.admin.theme_values_invalid', 400);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.theme_save_failed', 500, $e);
  }
  redirect(Config::string('site.script_name') . '?mode=admin');
}

function admin_no_store(): void {
  if (!headers_sent()) {
    header('Cache-Control: no-store, private');
    header('Pragma: no-cache');
  }
}

function admin_post_id(ApplicationContext $context): int {
  $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  if ($id === false || $id === null) {
    admin_error($context, 'error.post_number_invalid', 400);
  }
  return (int)$id;
}

function require_admin_session(ApplicationContext $context): void {
  admin_no_store();
  if (!AdminAuth::isAuthenticated(Config::string("admin.password"), Config::int('admin.session_lifetime'))) {
    admin_error($context, 'error.admin.login_required', 403);
  }
}

function admin_require_csrf(ApplicationContext $context): void {
  try {
    RequestSecurity::assertCurrentCsrfRequest($context->usercode, $context->english);
  } catch (RequestSecurityException $e) {
    admin_validation_error($context, $e, 403);
  }
}

// 管理者向けエラーログ閲覧
function admin_errorlog(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  require_admin_session($context);
  $dates = ErrorLogReader::availableDates(__DIR__ . '/errorlog');
  $date_input = (string)(filter_input_data('GET', 'log_date') ?? '');
  if ($date_input !== '' && !in_array($date_input, $dates, true)) {
    admin_error($context, 'error.admin.errorlog_date_not_found', 404);
  }
  $date = $date_input !== '' ? $date_input : ($dates[0] ?? '');
  $type = (string)(filter_input_data('GET', 'log_type') ?? 'all');
  $status_group = (string)(filter_input_data('GET', 'log_status') ?? 'all');
  if (!in_array($status_group, ['all', '4xx', '5xx'], true)
    || ($type !== 'all' && preg_match('/\A[a-z][a-z0-9-]{0,63}\z/D', $type) !== 1)) {
    admin_error($context, 'error.admin.errorlog_filter_invalid', 400);
  }

  try {
    $result = $date === ''
      ? ['records' => [], 'total' => 0, 'types' => []]
      : ErrorLogReader::read(__DIR__ . '/errorlog', $date, $type, $status_group);
    $dat['admin_errorlog_dates'] = $dates;
    $dat['admin_errorlog_date'] = $date;
    $dat['admin_errorlog_type'] = $type;
    $dat['admin_errorlog_status'] = $status_group;
    $dat['admin_errorlog_types'] = $result['types'];
    $dat['admin_errorlog_records'] = $result['records'];
    $dat['admin_errorlog_total'] = $result['total'];
    $dat['admin_errorlog_limit'] = 100;
    $dat['admin_log_is_audit'] = false;
    $dat['admin_log_mode'] = 'admin_errorlog';
    $dat['token'] = RequestSecurity::csrfToken();
    echo $template_engine->render(ADMINERRORLOGFILE, $dat);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.errorlog_load_failed', 500, $e);
  }
}

// 管理者向け監査ログ閲覧
function admin_auditlog(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  require_admin_session($context);
  $dates = AuditLogReader::availableDates(__DIR__ . '/auditlog');
  $date_input = (string)(filter_input_data('GET', 'log_date') ?? '');
  if ($date_input !== '' && !in_array($date_input, $dates, true)) {
    admin_error($context, 'error.admin.auditlog_date_not_found', 404);
  }
  $date = $date_input !== '' ? $date_input : ($dates[0] ?? '');

  try {
    $result = $date === ''
      ? ['records' => [], 'total' => 0, 'types' => []]
      : AuditLogReader::read(__DIR__ . '/auditlog', $date);
    $dat['admin_errorlog_dates'] = $dates;
    $dat['admin_errorlog_date'] = $date;
    $dat['admin_errorlog_type'] = 'all';
    $dat['admin_errorlog_status'] = 'all';
    $dat['admin_errorlog_types'] = $result['types'];
    $dat['admin_errorlog_records'] = $result['records'];
    $dat['admin_errorlog_total'] = $result['total'];
    $dat['admin_errorlog_limit'] = 100;
    $dat['admin_log_is_audit'] = true;
    $dat['admin_log_mode'] = 'admin_auditlog';
    $dat['token'] = RequestSecurity::csrfToken();
    echo $template_engine->render(ADMINERRORLOGFILE, $dat);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.auditlog_load_failed', 500, $e);
  }
}

// 管理者向け一時画像管理
function admin_temporary_images(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  require_admin_session($context);
  $page_input = filter_input_data('GET', 'page');
  $page = 1;
  if ($page_input !== null && $page_input !== '') {
    $validated_page = filter_var($page_input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($validated_page === false) {
      admin_error($context, 'error.admin.temporary_page_invalid', 400);
    }
    $page = (int)$validated_page;
  }
  try {
    $temp_dir = Config::string('paths.temporary');
    $temporary_images = ImageService::temporaryImageEntries($temp_dir, Config::int('limits.temporary_days'));
    $total = count($temporary_images);
    $per_page = Config::int('admin.temporary_images_per_page');
    $total_pages = max(1, (int)ceil($total / $per_page));
    if ($page > $total_pages) {
      admin_error($context, 'error.admin.temporary_page_not_found', 404);
    }
    $offset = ($page - 1) * $per_page;
    $temporary_images = array_slice($temporary_images, $offset, $per_page);
    foreach ($temporary_images as &$temporary_image) {
      $filename = (string)$temporary_image['filename'];
      $temporary_image += ImageService::temporaryImageStorage($temp_dir, $filename);
      $temporary_image['url'] = temporary_image_url($filename);
      $temporary_image['modified'] = date(Config::string('board.date_format'), (int)$temporary_image['modified_at']);
      $temporary_image['size'] = ImageService::formatBytes((int)$temporary_image['related_bytes']);
      if ($context->translation !== null && $temporary_image['paint_seconds'] > 0) {
        $temporary_image['paint_time'] = calcPtime($temporary_image['paint_seconds'], $context->translation);
      }
    }
    unset($temporary_image);
    $dat['admin_temporary_images'] = $temporary_images;
    $dat['admin_temporary_images_total'] = $total;
    $dat['admin_temporary_images_per_page'] = $per_page;
    $dat['admin_temporary_images_page'] = $page;
    $dat['admin_temporary_images_total_pages'] = $total_pages;
    $dat['admin_temporary_images_range_start'] = $total === 0 ? 0 : $offset + 1;
    $dat['admin_temporary_images_range_end'] = $offset + count($temporary_images);
    $dat['admin_temporary_images_message'] = admin_flash_message($context, 'admin_temporary_images_message');
    $dat['temporary_days'] = Config::int('limits.temporary_days');
    $dat['token'] = RequestSecurity::csrfToken();
    echo $template_engine->render(ADMINTEMPORARYFILE, $dat);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.temporary_load_failed', 500, $e);
  }
}

function admin_temporary_images_manage(ApplicationContext $context): void {
  admin_no_store();
  admin_require_csrf($context);
  require_admin_session($context);
  $operation = (string)filter_input_data('POST', 'operation');
  try {
    if ($operation === 'delete_selected') {
      $selected = filter_input_data('POST', 'temporary_image');
      if (!is_array($selected) || $selected === []) {
        throw new InvalidArgumentException('No temporary image was selected.');
      }
      $result = ImageService::deleteTemporaryImages(Config::string('paths.temporary'), $selected);
      ApplicationErrorHandler::reportAdminAudit('temporary-images-delete', [
        'files' => $result['files'], 'images' => $result['images'], 'skipped' => $result['skipped'],
      ]);
      $_SESSION['admin_temporary_images_message'] = [
        'error.admin.temporary_deleted', ['images' => $result['images'], 'files' => $result['files']],
      ];
    } elseif ($operation === 'cleanup_expired') {
      $files = ImageService::cleanupTemporaryFiles(
        Config::string('paths.temporary'), Config::int('limits.temporary_days')
      );
      ApplicationErrorHandler::reportAdminAudit('temporary-images-cleanup', ['files' => $files]);
      $_SESSION['admin_temporary_images_message'] = ['error.admin.temporary_cleaned', ['files' => $files]];
    } else {
      throw new InvalidArgumentException('Invalid temporary image operation.');
    }
  } catch (InvalidArgumentException $e) {
    admin_error($context, 'error.admin.temporary_operation_invalid', 400);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.temporary_manage_failed', 500, $e);
  }
  redirect(Config::string('site.script_name') . '?mode=admin_temporary_images');
}

function diary_post_allowed(bool $is_reply): bool {
  return DiaryPostPolicy::allows(
    Config::bool('features.diary_mode'),
    Config::bool('features.diary_allow_public_replies'),
    AdminAuth::isAuthenticated(Config::string('admin.password'), Config::int('admin.session_lifetime')),
    $is_reply
  );
}

function admin_post(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  require_admin_session($context);
  $id = admin_post_id($context);

  try {
    $repository = new BoardRepository();
    $post = $repository->findPost($id);
    if (!$post) {
      admin_error($context, 'error.admin.post_not_found', 404);
    }
    if ($context->translation !== null && $post['psec'] > 0) {
      $post['utime'] = calcPtime((int)$post['psec'], $context->translation);
    }

    $parent = false;
    $replies = [];
    if ((int)$post['thread'] === 1) {
      $replies = $repository->findRepliesForAdmin($id);
    } elseif ((int)$post['parent'] > 0) {
      $parent = $repository->findPost((int)$post['parent']);
    }

    $picfile = basename((string)$post['picfile']);
    $thumbnail = basename((string)$post['thumbnail']);
    $pchfile = basename((string)$post['pchfile']);
    $post['com_html'] = nl2br(h((string)$post['com']), false);
    $dat['admin_post'] = $post;
    $dat['admin_parent'] = $parent;
    $dat['admin_replies'] = $replies;
    $dat['admin_pic_url'] = $picfile !== '' && $picfile === (string)$post['picfile']
      && is_file(Config::string('paths.images') . $picfile) ? Config::string('paths.images') . $picfile : '';
    $dat['admin_thumbnail_url'] = $thumbnail !== '' && $thumbnail === (string)$post['thumbnail']
      && is_file(Config::string('paths.images') . $thumbnail) ? Config::string('paths.images') . $thumbnail : '';
    $dat['admin_pch_playback_url'] = $pchfile !== '' && $pchfile === (string)$post['pchfile']
      && is_file(Config::string('paths.images') . $pchfile)
      ? Config::string('site.script_name') . '?mode=anime&pch=' . rawurlencode($pchfile)
      : '';
    $dat['token'] = RequestSecurity::csrfToken();
    echo $template_engine->render(ADMINPOSTFILE, $dat);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.post_load_failed', 500, $e);
  }
}

function admin_edit(ApplicationContext $context): void {
  require_admin_session($context);
  editform($context, admin_post_id($context), '', true);
}

//管理モード
function admin(ApplicationContext $context): void {
  $template_engine = $context->templates;
  $dat =& $context->data;

  require_admin_session($context);
  $dat['path'] = Config::string('paths.images');
  $dat['token'] = RequestSecurity::csrfToken();
  $dat['message'] = admin_flash_message($context, 'admin_message');
  $dat['theme_settings_message'] = admin_flash_message($context, 'theme_settings_message');

  $filters = [];
  try {
    $filters = AdminPostFilter::normalize([
      'id' => filter_input_data('GET', 'id'),
      'q' => filter_input_data('GET', 'q'),
      'name' => filter_input_data('GET', 'name'),
      'host' => filter_input_data('GET', 'host'),
      'date_from' => filter_input_data('GET', 'date_from'),
      'date_to' => filter_input_data('GET', 'date_to'),
      'type' => filter_input_data('GET', 'type') ?: 'all',
      'image' => filter_input_data('GET', 'image') ?: 'all',
      'nsfw' => filter_input_data('GET', 'nsfw') ?: 'all',
      'visibility' => filter_input_data('GET', 'visibility') ?: 'all',
      'isAdministrator' => filter_input_data('GET', 'isAdministrator') ?: 'all',
    ]);
  } catch (InvalidArgumentException $e) {
    admin_error($context, 'error.admin.search_invalid', 400);
  }
  $dat['admin_filters'] = $filters;
  $filter_query = AdminPostFilter::query($filters);
  $dat['admin_filter_query'] = $filter_query === '' ? '' : '&' . $filter_query;
  $dat['admin_filter_active'] = AdminPostFilter::isActive($filters);

  $page_input = filter_input_data('GET', 'page');
  $page = 1;
  if ($page_input !== null && $page_input !== '') {
    $validated_page = filter_var($page_input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($validated_page === false) {
      admin_error($context, 'error.admin.page_invalid', 400);
    }
    $page = (int)$validated_page;
  }
  $per_page = max(1, min(100, (int)Config::int('admin.threads_per_page')));

  try {
    $repository = new BoardRepository();
    $dashboard_stats = $repository->adminDashboardStats();
    $cached_usage = $_SESSION['admin_image_usage'] ?? null;
    if (!is_array($cached_usage) || !isset($cached_usage['measured_at'], $cached_usage['files'], $cached_usage['bytes'])
      || (int)$cached_usage['measured_at'] < time() - 300) {
      $usage = ImageService::directoryUsage(Config::string('paths.images'));
      $cached_usage = $usage + ['measured_at' => time()];
      $_SESSION['admin_image_usage'] = $cached_usage;
    }
    $dashboard_stats['image_files'] = max(0, (int)$cached_usage['files']);
    $dashboard_stats['image_bytes'] = max(0, (int)$cached_usage['bytes']);
    $dashboard_stats['image_size'] = ImageService::formatBytes($dashboard_stats['image_bytes']);
    $dat['admin_stats'] = $dashboard_stats;
    $total_posts = $repository->countAdminPosts($filters);
    $total_threads = $repository->countAdminThreads($filters);
    $total_pages = max(1, (int)ceil($total_threads / $per_page));
    if ($page > $total_pages) {
      admin_error($context, 'error.admin.page_not_found', 404);
    }
    $offset = ($page - 1) * $per_page;

    $oya = array();
    foreach ($repository->listAdminThreads($offset, $per_page, $filters) as $bbsline) {
      if (empty($bbsline)) break;
      $bbsline['com'] = htmlentities($bbsline['com'], ENT_QUOTES | ENT_HTML5);
      $oya[] = $bbsline;
    }
    $dat['oya'] = $oya;

    $ko = array();
    $parent_ids = array_column($oya, 'tid');
    foreach ($repository->listAdminReplies($parent_ids, $filters) as $res) {
      $res['com'] = htmlentities($res['com'], ENT_QUOTES | ENT_HTML5);
      $ko[(int)$res['parent']][] = $res;
    }
    $dat['ko'] = $ko;
    $dat['admin_page'] = $page;
    $dat['admin_total_pages'] = $total_pages;
    $dat['admin_total_posts'] = $total_posts;
    $dat['admin_total_threads'] = $total_threads;
    $dat['admin_range_start'] = $total_threads === 0 ? 0 : $offset + 1;
    $dat['admin_range_end'] = $offset + count($oya);
    $dat['admin_page_posts'] = count($oya) + array_sum(array_map('count', $ko));
    echo $template_engine->render(ADMINFILE, $dat);
  } catch (Throwable $e) {
    admin_error($context, 'error.admin.page_load_failed', 500, $e);
  }
}

// コンティニュー認証 (画像)
function usrchk(ApplicationContext $context): void {
  $en = $context->english;

  $no = filter_input(INPUT_POST, 'no', FILTER_VALIDATE_INT);
  $pwd_f = (string)filter_input(INPUT_POST, 'pwd');
  $flag = FALSE;
  try {
    $msg = (new BoardRepository())->findPost((int)$no);
    if ($msg === false) {
      render_error($context, board_message($context, 'error.post_not_found'), 404);
      return;
    }
    if ($pwd_f === '') {
      render_error($context, board_message($context, 'error.password_required'), 400);
      return;
    }
    if (password_verify($pwd_f, $msg['pwd'])) {
      $flag = true;
      if (filter_input_data('POST', 'type') === 'rep') {
        // 公開状態の検証後に別セッションが画像を変えた場合も、その画像へ認可を付け替えない。
        if (!hash_equals((string)$msg['picfile'], (string)filter_input(INPUT_POST, 'img'))) {
          render_error($context, board_message($context, 'error.image_changed_before'), 409);
          return;
        }
        RequestSecurity::startSession();
        $encrypted_password = openssl_encrypt(
          (string)$pwd_f, CRYPT_METHOD, Config::string('security.paint_password'), true, CRYPT_IV
        );
        if ($encrypted_password === false) {
          render_error($context, $en ? 'Could not prepare image replacement authorization.' : '画像差し替えの認証を準備できませんでした。', 500);
          return;
        }
        $_SESSION['image_replacement_authorization'] = [
          'post_id' => (int)$no,
          'source_picfile' => (string)$msg['picfile'],
          'password' => $encrypted_password,
          'expires_at' => time() + Config::int('security.session_file_lifetime'),
        ];
      }
    } else {
      $flag = false;
    }
  } catch (PDOException $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }
  if (!$flag) {
    render_error($context, board_message($context, 'error.password_incorrect'), 403);
  }
}

//OK画面
function ok(ApplicationContext $context, string $mes): void {
  $template_engine = $context->templates;
  $dat =& $context->data;
  $dat['okmes'] = $mes;
  $dat['othermode'] = 'ok';
  $async_flag = (bool)filter_input(INPUT_POST,'asyncflag',FILTER_VALIDATE_BOOLEAN);
  $http_x_requested_with = (bool)(isset($_SERVER['HTTP_X_REQUESTED_WITH']));
  if($http_x_requested_with || $async_flag){
    die("OK!\n$mes");
  }
  echo $template_engine->render(OTHERFILE, $dat);
}

//Asyncリクエストの時は処理を中断
function check_AsyncRequest($picfile=''): void {
  //ヘッダーが確認できなかった時の保険
  $asyncflag = (bool)filter_input(INPUT_POST,'asyncflag',FILTER_VALIDATE_BOOLEAN);
  $http_x_requested_with = (bool)(isset($_SERVER['HTTP_X_REQUESTED_WITH']));
  if($http_x_requested_with || $asyncflag){
    safe_unlink($picfile);
    exit;
  }
}

/* テンポラリ内のゴミ除去 */
function del_temp(): void {
  ImageService::cleanupTemporaryFiles(Config::string('paths.temporary'), Config::int('limits.temporary_days'));
}

//画像保存
function save_image(): void {
  $tool = filter_input(INPUT_GET,"tool");
  $image_save = new image_save(
    0,
    Config::int('limits.paint_max_width'),
    Config::int('limits.paint_max_height')
  );
  header('Content-type: text/plain');
  switch($tool){
    case "neo":
    case "sneo":
      $image_save->save_paintbbs($tool);
      break;
    case "chi":
      $image_save->save_chickenpaint();
      break;
    case "klecks":
      $image_save->save_klecks();
      break;
    case "tegaki":
      $image_save->save_klecks();
      break;
    case "axnos":
      $image_save->save_klecks();
      break;
  }
}

//ログの行数が最大値を超えていたら削除
function logdel(ApplicationContext $context): void {
  $en = $context->english;
  //オーバーした行の画像とスレ番号を取得
  try {
    $repository = new BoardRepository();
    $msg = $repository->oldestThread();
    if (!$msg) return;

    $service = new PostService(
      $repository,
      Config::string('paths.images'),
      Config::int('limits.paint_default_width'),
      Config::int('permissions.public_file'),
      __DIR__ . '/backup/delete-staging'
    );
    $service->deleteManyAsAdmin([(int)$msg['tid']]);
  } catch (Throwable $e) {
    render_error($context, $en ? 'Database operation failed.' : 'データベース処理に失敗しました。', 500, $e);
  }
}

function board_message(ApplicationContext $context, string $key): string {
  return ($context->translation ?? new BoardTranslation($context->english ? 'en' : 'ja'))->message($key);
}

function render_error(
  ApplicationContext $context, string $mes, int $status = 400, ?Throwable $cause = null, ?string $diagnostic = null
): void {
  $template_engine = $context->templates;
  $dat =& $context->data;
  if ($context->translation !== null && !headers_sent()) {
    header('Cache-Control: private, no-store');
    header('Content-Language: ' . $context->translation->locale);
  }
  if ($status < 400 || $status > 599) $status = 500;
  // 4xxも含め、利用者へエラー画面を返すすべての異常を記録する。
  $error_id = ApplicationErrorHandler::reportHttpError($status, strip_tags($diagnostic ?? $mes), $cause);
  if ($status >= 500) {
    $mes = ApplicationErrorHandler::debugEnabled()
      ? ApplicationErrorHandler::debugHtml($error_id, $mes, $cause)
      : h(ApplicationErrorHandler::publicMessage(
        $error_id, $context->translation ?? new BoardTranslation($context->english ? 'en' : 'ja')
      ));
  }
  http_response_code($status);
  $dat['othermode'] = 'err';
  $async_flag = (bool)filter_input(INPUT_POST,'asyncflag',FILTER_VALIDATE_BOOLEAN);
  $http_x_requested_with = (bool)(isset($_SERVER['HTTP_X_REQUESTED_WITH']));
  if($http_x_requested_with || $async_flag){
    die("error\n$mes");
  }
  if ($status < 500 && $context->translation !== null) $mes = h($mes);
  if (!isset($template_engine)) die($mes);
  $dat['errmes'] = $mes;
  echo $template_engine->render(OTHERFILE, $dat);
  exit;
}

function render_bootstrap_error(string $mes, int $status = 400, ?Throwable $cause = null): void {
  if ($status < 400 || $status > 599) $status = 500;
  $error_id = ApplicationErrorHandler::reportHttpError($status, strip_tags($mes), $cause);
  if ($status >= 500) {
    if (ApplicationErrorHandler::debugEnabled()) {
      $mes = ApplicationErrorHandler::debugMessage($error_id, $mes, $cause);
    } else {
      $translation = BoardTranslation::forRequest();
      $mes = ApplicationErrorHandler::publicMessage($error_id, $translation);
      header('Content-Language: ' . $translation->locale);
    }
  }
  http_response_code($status);
  header('Content-Type: text/plain; charset=UTF-8');
  header('Cache-Control: no-store, private');
  exit($mes);
}
