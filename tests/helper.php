<?php

// PEAR.php の場所は環境で異なる（lampman: /usr/share/pear、公式PHPイメージ: /usr/local/lib/php）ため、
// 既存の include_path を消さずに候補を末尾へ追加する
set_include_path(get_include_path().PATH_SEPARATOR.'/usr/share/pear'.PATH_SEPARATOR.'/usr/local/lib/php');
require_once __DIR__.'/Mail_mimeDecode-1.5.6/Mail/mimeDecode.php';

/**
 * maildev の Web API のベースURLを返す
 * lampy では maildev が別コンテナで動いているため、サービス名 maildev でアクセスする。
 * 環境変数 MAILDEV_HOST / MAILDEV_PORT で上書き可能。
 */
function maildev_api_base()
{
    $host = getenv('MAILDEV_HOST');
    if(!$host) $host = 'maildev';
    $port = getenv('MAILDEV_PORT');
    if(!$port) $port = '1080';
    return 'http://'.$host.':'.$port;
}

/**
 * maildev の API に GET リクエストを送り、レスポンスボディを返す（失敗時は false）
 */
function maildev_http_get($url)
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    if($body===false) return false;
    if(isset($http_response_header[0]) && !preg_match('#^HTTP/\S+ 200#', $http_response_header[0])) return false;
    return $body;
}

/**
 * ヘッダーに付けた判別キーをもとに maildev からメールを探し出し中身を返す
 * メールの特定には API の JSON を使うが、中身は生の eml を取得して mimeDecode でパースする。
 * （maildev 側のパース結果は ISO-2022-JP-MS の文字化けや改行コードの LF 化があるため使わない）
 * @return object|false パース結果。見つからなければ false
 */
function mail_get_contents($maildev_key, $encoding='ISO-2022-JP-MS')
{
    // 配信されるまで最大3秒ほどリトライする
    $deadline = microtime(true) + 3.0;
    while(true) {
        $structure = maildev_find_mail($maildev_key, $encoding);
        if($structure!==false) return $structure;
        if(microtime(true)>=$deadline) return false;
        usleep(200*1000);
    }
}

/**
 * maildev の API から判別キーに一致するメールを1件探し、パース結果を返す
 */
function maildev_find_mail($maildev_key, $encoding)
{
    // MailDev 3.0 で REST API は /api 配下に移った (2.x の /email は 404 になる)
    $json = maildev_http_get(maildev_api_base().'/api/email');
    if($json===false) return false;
    $emails = json_decode($json, true);
    if(!is_array($emails)) return false;

    foreach($emails as $email) {
        if(!isset($email['id']) || !isset($email['headers']) || !is_array($email['headers'])) continue;

        // 判別キーの照合
        $found_key = null;
        foreach($email['headers'] as $name => $value) {
            if(strtolower($name)==='x-maildev-key') {
                $found_key = is_array($value) ? reset($value) : $value;
                break;
            }
        }
        if($found_key!==$maildev_key) continue;

        // 生の eml を取得して mimeDecode でパースする
        $eml = maildev_http_get(maildev_api_base().'/api/email/'.$email['id'].'/source');
        if($eml===false) return false;
        $decoder = new \Mail_mimeDecode($eml);
        $structure = $decoder->decode([
            'include_bodies' => true,
            'decode_bodies'  => true,
            'decode_headers' => true,
        ]);
        foreach(['to', 'from', 'cc', 'bcc', 'reply-to', 'subject'] as $h) {
            if(!@$structure->headers[$h]) continue;
            if(strtolower(mb_internal_encoding())!==strtolower($encoding)) {
                $structure->headers[$h] = mb_convert_encoding(mb_decode_mimeheader($structure->headers[$h]), mb_internal_encoding(), $encoding);
            }
        }
        if(strtolower(mb_internal_encoding())!==strtolower($encoding)) {
            if(@$structure->parts) {
                $structure->parts[0]->body = mb_convert_encoding($structure->parts[0]->body, mb_internal_encoding(), $encoding);
            } else {
                $structure->body = mb_convert_encoding($structure->body, mb_internal_encoding(), $encoding);
            }
        }
        return $structure;
    }
    return false;
}

/**
 * msecで寝る
 */
function msleep($msec)
{
    usleep($msec*1000);
}
