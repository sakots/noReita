<?php

final class PostController {

  // 投稿の認可を描画開始時のコードと所有者に結び付け、他の一時画像への流用を防ぐ。
  public static function replacementAuthorization(ApplicationContext $context, int $no, string $code): array {
    RequestSecurity::startSession();
    $authorization = $_SESSION['image_replacement_authorization'] ?? null;
    if (!is_array($authorization) || $no <= 0 || $code === ''
      || (int)($authorization['post_id'] ?? 0) !== $no
      || (string)($authorization['password'] ?? '') === ''
      || (int)($authorization['expires_at'] ?? 0) < time()
      || !hash_equals((string)($authorization['replacement_code'] ?? ''), $code)
      || !hash_equals((string)($authorization['user_code'] ?? ''), $context->usercode)) {
      render_error($context, board_message($context, 'error.replacement_unauthorized'), 403);
    }
    return $authorization;
  }

  // GETで戻る描画ツールには確認フォームのみを表示し、画像や投稿は変更しない。
  public static function replacementForm(ApplicationContext $context): void {
    $no = (int)filter_input(INPUT_GET, 'no', FILTER_VALIDATE_INT);
    $code = (string)filter_input(INPUT_GET, 'repcode');
    self::replacementAuthorization($context, $no, $code);
    $context->data['othermode'] = 'picreplace';
    $context->data['replacement_no'] = $no;
    $context->data['replacement_code'] = $code;
    $context->data['replacement_label'] = board_message($context, 'replace_image');
    $context->data['stime'] = (int)filter_input(INPUT_GET, 'stime', FILTER_VALIDATE_INT);
    $context->data['token'] = RequestSecurity::csrfToken();
    echo $context->templates->render(OTHERFILE, $context->data);
  }
}
