<?php

use PHPUnit\Framework\TestCase;

// 初期設定
error_reporting(E_ALL);
ini_set('error_log', '/var/log/php/error.log');
mb_language('Japanese');
mb_internal_encoding('utf-8');

// ローダー
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/helper.php';

// SMTPの接続先は maildev 自身（maildev は SMTP サーバーとして受け取る）。
// lampy では maildev が別コンテナで動いているため、サービス名 maildev で接続する。
// 環境変数 JP_SMTP_TEST_HOST / JP_SMTP_TEST_PORT で上書き可能。
define('JP_SMTP_TEST_HOST', getenv('JP_SMTP_TEST_HOST') ?: 'maildev');
define('JP_SMTP_TEST_PORT', (int)(getenv('JP_SMTP_TEST_PORT') ?: 1025));

// AUTH/TLS テスト用サーバー (Mailpit) の接続先。
// .lampy/docker-compose.override.yml の smtptest / smtptest-tls サービス。
// smtptest は STARTTLS 任意 + AUTH 必須、smtptest-tls は implicit TLS 必須 + AUTH 必須。
// 資格情報は override 側の MP_SMTP_AUTH と合わせること。
define('JP_SMTPTEST_HOST', getenv('JP_SMTPTEST_HOST') ?: 'smtptest');
define('JP_SMTPTEST_TLS_HOST', getenv('JP_SMTPTEST_TLS_HOST') ?: 'smtptest-tls');
define('JP_SMTPTEST_PORT', (int)(getenv('JP_SMTPTEST_PORT') ?: 1025));
define('JP_SMTPTEST_USER', 'testuser');
define('JP_SMTPTEST_PASS', 'testpass');

class SmtpTest extends TestCase
{
    /**
     * SMTPで通常送信した場合のテスト
     */
    public function testSmtpNormal()
    {
        // メール送信
        $maildev_key = md5(uniqid(rand(),1));
        $result = jp_send_mail([
            'to'      => 'to@example.com',
            'from'    => 'from@example.com',
            'subject' => 'SUBJECT SAMPLE',
            'body'    => 'BODY SAMPLE',
            'headers' => ['X-MailDev-Key'=>$maildev_key],
            'smtp'    => ['host'=>JP_SMTP_TEST_HOST, 'port'=>JP_SMTP_TEST_PORT],
        ]);
        $this->assertTrue($result);

        // 配信されるまでちょっと待つ。
        msleep(300);

        // 実際に配信されたメールの中身チェック
        $mailed = mail_get_contents($maildev_key);
        $this->assertNotFalse($mailed);
        $this->assertEquals($mailed->headers['to'], 'to@example.com');
        $this->assertEquals($mailed->headers['from'], 'from@example.com');
        $this->assertEquals($mailed->headers['subject'], 'SUBJECT SAMPLE');
        $this->assertStringContainsString('BODY SAMPLE', $mailed->body);
    }

    /**
     * SMTP送信時、Bccヘッダーが送信データに含まれないことのテスト
     * （Bcc の宛先へはエンベロープでのみ届き、ヘッダーには現れない）
     */
    public function testSmtpBccNotInHeaders()
    {
        // メール送信
        $maildev_key = md5(uniqid(rand(),1));
        $result = jp_send_mail([
            'to'      => 'to@example.com',
            'from'    => 'from@example.com',
            'cc'      => 'cc@example.com',
            'bcc'     => 'bcc@example.com',
            'subject' => 'SUBJECT SAMPLE',
            'body'    => 'BODY SAMPLE',
            'headers' => ['X-MailDev-Key'=>$maildev_key],
            'smtp'    => ['host'=>JP_SMTP_TEST_HOST, 'port'=>JP_SMTP_TEST_PORT],
        ]);
        $this->assertTrue($result);

        // 配信されるまでちょっと待つ。
        msleep(300);

        // 実際に配信されたメールの中身チェック
        $mailed = mail_get_contents($maildev_key);
        $this->assertNotFalse($mailed);
        $this->assertEquals($mailed->headers['cc'], 'cc@example.com');
        $this->assertEmpty(@$mailed->headers['bcc']);
    }

    /**
     * 接続できないSMTPサーバーを指定したら false が返るテスト
     */
    public function testSmtpUnreachable()
    {
        $result = jp_send_mail([
            'to'      => 'to@example.com',
            'from'    => 'from@example.com',
            'subject' => 'SUBJECT SAMPLE',
            'body'    => 'BODY SAMPLE',
            'smtp'    => ['host'=>'127.0.0.1', 'port'=>59999, 'timeout'=>3],
        ]);
        $this->assertFalse($result);
    }

    /**
     * AUTH/TLS テスト用の送信オプション組み立て
     */
    private function smtpTestArgs($smtp)
    {
        return [
            'to'      => 'to@example.com',
            'from'    => 'from@example.com',
            'subject' => 'SUBJECT SAMPLE',
            'body'    => 'BODY SAMPLE',
            'smtp'    => $smtp + ['timeout'=>5],
        ];
    }

    /**
     * AUTH 必須サーバーへ平文 + 正しい資格情報で送れるテスト
     */
    public function testSmtpAuthPlain()
    {
        $result = jp_send_mail($this->smtpTestArgs([
            'host' => JP_SMTPTEST_HOST, 'port' => JP_SMTPTEST_PORT,
            'user' => JP_SMTPTEST_USER, 'pass' => JP_SMTPTEST_PASS,
        ]));
        $this->assertTrue($result);
    }

    /**
     * AUTH 必須サーバーへ資格情報なしで送ると false が返るテスト
     */
    public function testSmtpAuthNoCredentials()
    {
        $result = jp_send_mail($this->smtpTestArgs([
            'host' => JP_SMTPTEST_HOST, 'port' => JP_SMTPTEST_PORT,
        ]));
        $this->assertFalse($result);
    }

    /**
     * AUTH 必須サーバーへ間違ったパスワードで送ると false が返るテスト
     */
    public function testSmtpAuthWrongPassword()
    {
        $result = jp_send_mail($this->smtpTestArgs([
            'host' => JP_SMTPTEST_HOST, 'port' => JP_SMTPTEST_PORT,
            'user' => JP_SMTPTEST_USER, 'pass' => 'wrongpass',
        ]));
        $this->assertFalse($result);
    }

    /**
     * STARTTLS + AUTH で送れるテスト (自己署名証明書のため verify は切る)
     */
    public function testSmtpStartTls()
    {
        $result = jp_send_mail($this->smtpTestArgs([
            'host' => JP_SMTPTEST_HOST, 'port' => JP_SMTPTEST_PORT,
            'secure' => 'tls', 'verify' => false,
            'user' => JP_SMTPTEST_USER, 'pass' => JP_SMTPTEST_PASS,
        ]));
        $this->assertTrue($result);
    }

    /**
     * 自己署名証明書のサーバーへ verify 有効で送ると false が返るテスト
     * (証明書検証が効いていることの確認。検証の警告が PHPUnit の例外に化けないよう @ を付ける)
     */
    public function testSmtpStartTlsVerifySelfSigned()
    {
        $result = @jp_send_mail($this->smtpTestArgs([
            'host' => JP_SMTPTEST_HOST, 'port' => JP_SMTPTEST_PORT,
            'secure' => 'tls', 'verify' => true,
            'user' => JP_SMTPTEST_USER, 'pass' => JP_SMTPTEST_PASS,
        ]));
        $this->assertFalse($result);
    }

    /**
     * implicit TLS (接続直後から TLS) + AUTH で送れるテスト
     */
    public function testSmtpImplicitTls()
    {
        $result = jp_send_mail($this->smtpTestArgs([
            'host' => JP_SMTPTEST_TLS_HOST, 'port' => JP_SMTPTEST_PORT,
            'secure' => 'ssl', 'verify' => false,
            'user' => JP_SMTPTEST_USER, 'pass' => JP_SMTPTEST_PASS,
        ]));
        $this->assertTrue($result);
    }
}

