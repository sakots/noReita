<?php
//Petit Note 2021-2025 (c)satopian MIT License
//https://paintbbs.sakura.ne.jp/
//https://oekakibbs.moe/

//Misskey APIに接続
//noReita用に改造by sakots

require_once __DIR__ . '/bootstrap.php';
ApplicationBootstrap::boot(__DIR__);
require_once(__DIR__.'/request_security.inc.php');
require_once(__DIR__.'/misskey_security.inc.php');

// index.phpを経由しないMisskeyコールバックの直接実行時だけDB接続を初期化する。
// index.phpから読み込まれた場合は、すでに読み込み済みのDatabaseと後続のDB定数定義を使用する。
if (!class_exists('Database', false)) {
  defined('DB_FILE') or define('DB_FILE', __DIR__ . '/' . Config::string('database.name') . '.db');
  defined('DB_PDO') or define('DB_PDO', 'sqlite:' . DB_FILE);
  require_once(__DIR__.'/database.inc.php');
}

const CONNECT_MISSKEY_API_VER = 20261229;

require_once __DIR__ . '/misskey_post_authorization.inc.php';
require_once __DIR__ . '/image.inc.php';

final class MisskeyApiContext {
  public function __construct(
    public readonly BoardTranslation $translation,
    public readonly string $baseUrl,
  ) {}
}

function misskey_api_error(
  BoardTranslation $translation,
  ?string $key,
  int $status,
  string $diagnostic,
  ?Throwable $cause = null
): void {
  ApplicationErrorHandler::respondPlainError(
    $status,
    // 5xxは共通の内部エラー文とIDだけを返すため、個別の文を持たない。
    $key === null ? '' : $translation->message($key),
    'Error: ',
    'Misskey API: ' . $diagnostic,
    $cause
  );
}

// 認証チェック
class connect_misskey_api{
  private const MAX_NOTE_TEXT_LENGTH = 3000;

  /** @param CurlHandle|resource|false $curl */
  private static function applySecurity($curl, string $base_url, int $timeout = 15): bool {
    if ($curl === false) return false;
    $options = MisskeyServerSecurity::curlOptions($base_url, $timeout);
    return is_array($options) && curl_setopt_array($curl, $options);
  }

  private static function responseErrorDetail(mixed $response): string {
    if (!is_array($response)) return 'Unknown API error';
    $message = $response['error']['message'] ?? null;
    if (!is_scalar($message)) return 'Unknown API error';
    $message = trim((string)$message);
    return $message !== '' ? mb_substr($message, 0, 1000) : 'Unknown API error';
  }

  private static function get_thread_no(int $no): int {
    try {
      $db = Database::connect();
      $stmt = $db->prepare("SELECT tid, parent, thread FROM board_log WHERE tid = :no LIMIT 1");
      $stmt->execute([':no' => $no]);
      $post = $stmt->fetch(PDO::FETCH_ASSOC);
      if (!$post) {
        return $no;
      }
      return ((int)$post['thread'] === 1) ? (int)$post['tid'] : (int)$post['parent'];
    } catch (PDOException $e) {
      ApplicationErrorHandler::reportHttpError(500, 'Misskey API: thread lookup failed.', $e);
      return $no;
    }
  }

  public static function mi_auth_check(MisskeyApiContext $context): void {
    $baseUrl = $context->baseUrl;
    $sns_api_session_id = $_SESSION['sns_api_session_id'];
    $checkUrl = $baseUrl . "/api/miauth/{$sns_api_session_id}/check";

    $checkCurl = curl_init();
    if (!self::applySecurity($checkCurl, $baseUrl)) {
      misskey_api_error(
        $context->translation, 'error.misskey.server_invalid',
        400,
        'Miauth check rejected an invalid or unsafe server.'
      );
    }
    curl_setopt($checkCurl, CURLOPT_URL, $checkUrl);
    curl_setopt($checkCurl, CURLOPT_POST, true);
    curl_setopt($checkCurl, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($checkCurl, CURLOPT_POSTFIELDS, json_encode([]));//空のData
    curl_setopt($checkCurl, CURLOPT_RETURNTRANSFER, true);

    $checkResponse = curl_exec($checkCurl);
    $checkStatusCode = (int)curl_getinfo($checkCurl, CURLINFO_HTTP_CODE);
    $checkCurlError = curl_error($checkCurl);
    curl_close($checkCurl);

    if ($checkResponse === false) {
      misskey_api_error(
        $context->translation, null,
        502,
        'Miauth check transport failed: ' . $checkCurlError
      );
    }
    if (!in_array($checkStatusCode, [200, 204], true)) {
      misskey_api_error(
        $context->translation, null,
        502,
        'Miauth check returned HTTP ' . $checkStatusCode . '.'
      );
    }

    $responseData = json_decode($checkResponse, true);
    if(!is_array($responseData) || !isset($responseData['token']) || !is_string($responseData['token'])){
      misskey_api_error(
        $context->translation, null,
        502,
        'Miauth response did not contain a valid token.'
      );
    }
    $accessToken = $responseData['token'];
    $_SESSION['accessToken'] = $accessToken;
    self::create_misskey_note($context);
  }

  /**
   * 外部認証の前後と実際の送信直前に、同じ投稿・画像・認可を確認する。
   * @return array<string,mixed>
   */
  public static function validatePostingSession(MisskeyApiContext $context): array {
    $values = $_SESSION['sns_api_val'] ?? null;
    if (!is_array($values) || !array_is_list($values) || count($values) !== 8) {
      misskey_api_error(
        $context->translation, 'error.misskey.session_invalid',
        400, 'Misskey posting session data had an invalid structure.'
      );
    }
    foreach ($values as $value) {
      if (!is_scalar($value) && $value !== null) {
        misskey_api_error(
          $context->translation, 'error.misskey.session_invalid',
          400, 'Misskey posting session data contained a non-scalar value.'
        );
      }
    }
    $post = MisskeyPostAuthorization::authorizedPost((int)$values[5], (string)($_SESSION['usercode'] ?? ''));
    if ($post === null || !hash_equals((string)$post['picfile'], (string)$values[1])
      || !ImageService::isSafePostedImageFilename((string)$post['picfile'])) {
      MisskeyPostAuthorization::forget();
      misskey_api_error(
        $context->translation, 'error.misskey.authorization_required',
        403, 'Misskey posting authorization was missing or the post had changed.'
      );
    }
    return $post;
  }

  /** multipartの真偽値は、Misskeyが解釈できる文字列で送る。 */
  public static function uploadFields(string $access_token, string $image_path, bool $sensitive, string $description): array {
    return [
      'i' => $access_token,
      'file' => new CURLFile($image_path),
      // 既存の同一画像を再利用せず、過去の共有の説明・NSFW設定を変更しない。
      'force' => 'true',
      'isSensitive' => $sensitive ? 'true' : 'false',
      'comment' => $description,
    ];
  }

  /** 画像説明はHTMLではなく、Misskeyの画像情報として元の文字列を渡す。 */
  public static function updateFields(string $access_token, string $file_id, bool $sensitive, string $description): array {
    return [
      'i' => $access_token,
      'fileId' => $file_id,
      'isSensitive' => $sensitive,
      'comment' => $description,
    ];
  }

  /** 描画情報・リンクを含む最終本文を、画像アップロード前に組み立てて検証する。 */
  public static function prepareNoteText(MisskeyApiContext $context, string $comment, string $tool, string $painttime, string $article_url): string {
    if (!mb_check_encoding($comment . $tool . $painttime . $article_url, 'UTF-8')) {
      misskey_api_error(
        $context->translation, 'error.misskey.text_encoding',
        400, 'Misskey note text contained invalid UTF-8 before uploading.'
      );
    }
    $comment = str_replace(["\r\n", "\r"], "\n", $comment);
    $comment = $comment !== '' ? $comment . "\n" : '';
    $comment = preg_replace('/(\s*\n){2,}/u', "\n", $comment);
    $text = ($tool !== '' ? 'Tool:' . $tool . "\n" : '')
      . ($painttime !== '' ? 'Paint time:' . $painttime . "\n" : '') . $comment . $article_url;
    if (mb_strlen($text, 'UTF-8') > self::MAX_NOTE_TEXT_LENGTH) {
      misskey_api_error(
        $context->translation, 'error.misskey.text_long',
        400, 'Misskey note text exceeded the length limit before uploading.'
      );
    }
    return $text;
  }

  /** 空の本文は送らず、画像だけのノートもMisskeyの入力検証を通す。 */
  public static function noteFields(string $access_token, string $file_id, string $text, ?string $cw): array {
    $fields = ['i' => $access_token, 'cw' => $cw, 'fileIds' => [$file_id]];
    if (trim($text) !== '') $fields['text'] = $text;
    return $fields;
  }

  /** @return array{0: string|false, 1: int, 2: string} */
  public static function submitNoteRequest(CurlHandle $curl, MisskeyApiContext $context): array {
    try {
      self::validatePostingSession($context);
      // 応答消失や実行中断でも再送しないよう、送信前に認可と待ちデータの破棄を永続化する。
      MisskeyPostAuthorization::forget();
      unset($_SESSION['userdel']);
      if (!session_write_close()) {
        misskey_api_error(
          $context->translation, null,
          500,
          'Misskey posting session could not be persisted before note creation.'
        );
      }
      $response = curl_exec($curl);
      return [$response, (int)curl_getinfo($curl, CURLINFO_HTTP_CODE), curl_error($curl)];
    } finally {
      curl_close($curl);
    }
  }

  public static function create_misskey_note(MisskeyApiContext $context): void {
    $baseUrl = $context->baseUrl;

    $accessToken = $_SESSION['accessToken'] ?? '';
    if(!is_string($accessToken) || $accessToken === ''){
      misskey_api_error(
        $context->translation, 'error.misskey.auth_failed',
        401,
        'Misskey access token was missing from the session.'
      );
    }

    $post = self::validatePostingSession($context);
    list($com,$src_image,$tool,$painttime,$hide_thumbnail,$no,$article_url_link,$cw) = $_SESSION['sns_api_val'];
    $src_image = (string)$post['picfile'];
    $hide_thumbnail = (bool)$post['nsfw'] || (bool)$hide_thumbnail;
    $src_image_filename = pathinfo($src_image, PATHINFO_FILENAME);
    $thread_no = self::get_thread_no((int)$no);
    $fixed_link = Config::string('site.base_url').'?mode=res&res='.$thread_no.'#'.$src_image_filename;
    $fixed_link = filter_var($fixed_link, FILTER_VALIDATE_URL) ? $fixed_link : '';
    $status = self::prepareNoteText($context, (string)$com, (string)$tool, (string)$painttime,
      $article_url_link ? $fixed_link : '');

    // 画像のアップロード
    $imagePath = __DIR__.'/'.Config::string('paths.images').$src_image;

    if(!is_file($imagePath)){
      misskey_api_error(
        $context->translation, 'error.image_not_found',
        404,
        'Misskey upload source image was missing.'
      );
    };

    $uploadUrl = $baseUrl . "/api/drive/files/create";
    $uploadFields = self::uploadFields($accessToken, $imagePath, $hide_thumbnail, (string)$post['image_alt']);
    $uploadCurl = curl_init();
    if (!self::applySecurity($uploadCurl, $baseUrl, 30)) {
      misskey_api_error(
        $context->translation, 'error.misskey.server_invalid',
        400,
        'Misskey drive upload rejected an invalid or unsafe server.'
      );
    }
    curl_setopt($uploadCurl, CURLOPT_URL, $uploadUrl);
    curl_setopt($uploadCurl, CURLOPT_POST, true);
    curl_setopt($uploadCurl, CURLOPT_POSTFIELDS, $uploadFields);
    curl_setopt($uploadCurl, CURLOPT_RETURNTRANSFER, true);

    self::validatePostingSession($context);
    $uploadResponse = curl_exec($uploadCurl);
    $uploadStatusCode = curl_getinfo($uploadCurl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($uploadCurl);
    curl_close($uploadCurl);

    if ($uploadResponse === false) {
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey drive upload transport failed: ' . $curlError
      );
    }

    $responseData = json_decode($uploadResponse, true);

    if ($uploadStatusCode !== 200 && $uploadStatusCode !== 204) {
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey drive upload returned HTTP ' . $uploadStatusCode . ': ' . self::responseErrorDetail($responseData)
      );
    }

    $fileId = is_array($responseData) && is_string($responseData['id'] ?? null)
      ? $responseData['id'] : '';

    if(!$fileId){
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey drive upload response did not contain a file ID.'
      );
    }

    $updateUrl = $baseUrl . "/api/drive/files/update";
    $updateHeaders = array(
      'Content-Type: application/json'
    );
    $updateData = self::updateFields($accessToken, $fileId, $hide_thumbnail, (string)$post['image_alt']);

    $updateCurl = curl_init();
    if (!self::applySecurity($updateCurl, $baseUrl)) {
      misskey_api_error(
        $context->translation, 'error.misskey.server_invalid',
        400,
        'Misskey drive update rejected an invalid or unsafe server.'
      );
    }
    curl_setopt($updateCurl, CURLOPT_URL, $updateUrl);
    curl_setopt($updateCurl, CURLOPT_POST, true);
    curl_setopt($updateCurl, CURLOPT_HTTPHEADER, $updateHeaders);
    curl_setopt($updateCurl, CURLOPT_POSTFIELDS, json_encode($updateData));
    curl_setopt($updateCurl, CURLOPT_RETURNTRANSFER, true);
    self::validatePostingSession($context);
    $updateResponse = curl_exec($updateCurl);
    $updateStatusCode = curl_getinfo($updateCurl, CURLINFO_HTTP_CODE);
    $updateCurlError = curl_error($updateCurl);
    curl_close($updateCurl);

    if ($updateResponse === false) {
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey drive update transport failed: ' . $updateCurlError
      );
    }
    if ($updateStatusCode !== 200 && $updateStatusCode !== 204) {
      $updateResponseData = json_decode($updateResponse, true);
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey drive update returned HTTP ' . $updateStatusCode . ': ' . self::responseErrorDetail($updateResponseData)
      );
    }

    $postUrl = $baseUrl . "/api/notes/create";
    $postHeaders = array(
      'Content-Type: application/json'
    );
    $postData = self::noteFields($accessToken, $fileId, $status, $cw);

    $postCurl = curl_init();
    if (!self::applySecurity($postCurl, $baseUrl)) {
      misskey_api_error(
        $context->translation, 'error.misskey.server_invalid',
        400,
        'Misskey note creation rejected an invalid or unsafe server.'
      );
    }
    curl_setopt($postCurl, CURLOPT_URL, $postUrl);
    curl_setopt($postCurl, CURLOPT_POST, true);
    curl_setopt($postCurl, CURLOPT_HTTPHEADER, $postHeaders);
    curl_setopt($postCurl, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($postCurl, CURLOPT_RETURNTRANSFER, true);
    [$postResponse, $postStatusCode, $postCurlError] = self::submitNoteRequest($postCurl, $context);
    // 応答を確認できなければ結果は不明なので、成功画面へ進めない。

    if ($postResponse === false) {
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey note creation transport failed: ' . $postCurlError
      );
    }

    if ($postStatusCode !== 200 && $postStatusCode !== 204) {
      $postResponseData = json_decode($postResponse, true);
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey note creation returned HTTP ' . $postStatusCode . ': ' . self::responseErrorDetail($postResponseData)
      );
    }

    $postResult = json_decode($postResponse, true);
    if (!empty($postResult['createdNote']["fileIds"])) {

      redirect(Config::string('site.base_url').'?mode=misskey_success&no='.$thread_no);
    }
    else {
      misskey_api_error(
        $context->translation, null,
        502,
        'Misskey note creation response did not contain createdNote file IDs.'
      );
    }
  }
}

function connect_misskey_api_dispatch(): void {
  RequestSecurity::startSession();
  $context = new MisskeyApiContext(BoardTranslation::forRequest(), '');
  if (!Config::bool('features.misskey_note')) {
    misskey_api_error(
      $context->translation, 'error.misskey.disabled',
      404,
      'Misskey callback was requested while the feature was disabled.'
    );
  }

  // 外部認証から戻る間に管理者認証が失効していれば、送信待ちデータも破棄する。
  AdminAuth::isAuthenticated(Config::string('admin.password'), Config::int('admin.session_lifetime'));
  if((!isset($_SESSION['sns_api_session_id'])) || (!isset($_SESSION['sns_api_val']))) {
    misskey_api_error(
      $context->translation, 'error.misskey.session_missing',
      400,
      'Misskey callback session was missing.'
    );
  };

  connect_misskey_api::validatePostingSession($context);
  $skip_auth_check = (bool)filter_input_data('GET','skip_auth_check',FILTER_VALIDATE_BOOLEAN);
  // 通常のMiAuthはsession、保存済みトークンの再利用はs_idで同じ認証フローを照合する。
  $callback_session_id = filter_input_data('GET', $skip_auth_check ? 's_id' : 'session');
  $expected_session_id = $_SESSION['sns_api_session_id'];
  if (!is_string($callback_session_id) || !is_string($expected_session_id)
    || $expected_session_id === '' || !hash_equals($expected_session_id, $callback_session_id)) {
    misskey_api_error(
      $context->translation, 'error.csrf_method',
      403,
      'Misskey callback state did not match the session.'
    );
  }
  $baseUrl = MisskeyServerSecurity::normalizeBaseUrl(
    (string)($_SESSION['misskey_server_radio'] ?? '')
  );
  if($baseUrl === false){
    misskey_api_error(
      $context->translation, 'error.misskey.server_invalid',
      400,
      'Misskey callback session contained an invalid server URL.'
    );
  }
  $_SESSION['misskey_server_radio'] = $baseUrl;
  $context = new MisskeyApiContext($context->translation, $baseUrl);

  if($skip_auth_check){
    connect_misskey_api::create_misskey_note($context);
    return;
  }

  connect_misskey_api::mi_auth_check($context);
}

if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
  connect_misskey_api_dispatch();
}
