<?php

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
 * maildev の API が返すパース済み JSON から、従来の mimeDecode 互換の構造を組み立てて返す。
 * ヘッダー・本文・添付ファイル名はすべてデコード済みの文字列（UTF-8）で返る。
 * 第2引数 $encoding は互換のため残しているが、現在は使用しない。
 * @return object|false パース結果。見つからなければ false
 */
function mail_get_contents($maildev_key, $encoding='ISO-2022-JP-MS')
{
    // 配信されるまで最大3秒ほどリトライする
    $deadline = microtime(true) + 3.0;
    while(true) {
        $structure = maildev_find_mail($maildev_key);
        if($structure!==false) return $structure;
        if(microtime(true)>=$deadline) return false;
        usleep(200*1000);
    }
}

/**
 * maildev の API から判別キーに一致するメールを1件探し、構造を組み立てて返す
 */
function maildev_find_mail($maildev_key)
{
    $json = maildev_http_get(maildev_api_base().'/email');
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

        return maildev_build_structure($email);
    }
    return false;
}

/**
 * maildev のメール JSON から mimeDecode 互換の構造を組み立てる
 */
function maildev_build_structure($email)
{
    $structure = new stdClass();

    // ヘッダー：API のヘッダーマップから文字列のものをそのまま入れる
    $structure->headers = [];
    if(isset($email['headers']) && is_array($email['headers'])) {
        foreach($email['headers'] as $name => $value) {
            if(is_string($value)) {
                $structure->headers[strtolower($name)] = $value;
            } elseif(is_array($value) && isset($value[0]) && is_string($value[0])) {
                $structure->headers[strtolower($name)] = $value[0];
            }
        }
    }
    // アドレス系ヘッダーと件名は API のパース済みフィールドから組み直す
    foreach(['to', 'from', 'cc', 'bcc'] as $h) {
        if(!empty($email[$h])) $structure->headers[$h] = maildev_format_addresses($email[$h]);
    }
    if(!empty($email['replyTo'])) $structure->headers['reply-to'] = maildev_format_addresses($email['replyTo']);
    if(isset($email['subject']) && is_string($email['subject'])) $structure->headers['subject'] = $email['subject'];

    // 本文
    $text = '';
    if(isset($email['text']) && is_string($email['text'])) $text = $email['text'];
    elseif(isset($email['html']) && is_string($email['html'])) $text = $email['html'];
    $structure->body = $text;

    // パート：添付がある場合のみ [本文, 添付1, 添付2, ...] の並びで作る
    $structure->parts = [];
    $attachments = (isset($email['attachments']) && is_array($email['attachments'])) ? $email['attachments'] : [];
    if($attachments) {
        $body_part = new stdClass();
        $body_part->headers = [];
        $body_part->ctype_primary = 'text';
        $body_part->ctype_secondary = 'plain';
        $body_part->ctype_parameters = [];
        $body_part->body = $text;
        $structure->parts[] = $body_part;

        foreach($attachments as $att) {
            $part = new stdClass();
            $part->headers = [];
            $ct = isset($att['contentType']) ? explode('/', $att['contentType'], 2) : ['application', 'octet-stream'];
            $part->ctype_primary = $ct[0];
            $part->ctype_secondary = isset($ct[1]) ? $ct[1] : '';
            $filename = '';
            if(!empty($att['filename'])) $filename = $att['filename'];
            elseif(!empty($att['generatedFileName'])) $filename = $att['generatedFileName'];
            $part->ctype_parameters = ['name' => $filename];
            $part->body = '';
            if($filename!=='' && isset($email['id'])) {
                $bin = maildev_http_get(maildev_api_base().'/email/'.$email['id'].'/attachment/'.rawurlencode($filename));
                if($bin!==false) $part->body = $bin;
            }
            $structure->parts[] = $part;
        }
    }
    return $structure;
}

/**
 * アドレスのリストを "名前 <アドレス>" 形式の文字列に組み立てる
 */
function maildev_format_addresses($list)
{
    if(!is_array($list)) return '';
    if(isset($list['value']) && is_array($list['value'])) $list = $list['value']; // AddressObject 形式の場合
    if(isset($list['address'])) $list = [$list]; // 単体の場合
    $out = [];
    foreach($list as $addr) {
        if(!is_array($addr) || !isset($addr['address'])) continue;
        $name = isset($addr['name']) ? $addr['name'] : '';
        $out[] = ($name!=='' && $name!==null) ? $name.' <'.$addr['address'].'>' : $addr['address'];
    }
    return implode(', ', $out);
}

/**
 * msecで寝る
 */
function msleep($msec)
{
    usleep($msec*1000);
}
