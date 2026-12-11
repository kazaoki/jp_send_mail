
/**
 * jp_send_mail 開発用 Lampy 設定
 * 元は .lampy-master/config.js 。プロジェクトに合わせて変更した点:
 * - project_name は .lampman/config.js のプロジェクト名を引き継ぎ（lp init の挙動に合わせた）
 * - PHP は 7.4.33（PHP7+ への移行に伴い変更。マスター標準は 8.3.10）
 * - ライブラリ開発用なので MySQL / PostgreSQL / Adminer は使わない
 * - phpunit / composer のカスタムコマンドを追加（旧 lampman の extra コマンド相当）
 * - プロジェクトルート丸ごとの /WORKING マウントは docker-compose.override.yml 側で設定
 */

export default {

  // Prefix for container names
  project_name: 'lampman-jp-send-mail',

  // Other config load (no recursion)
  includes: ['config.base.js'],

  // Services
  services: {

    // httpd
    httpd: {
      image: 'kazaoki/lampy-httpd:latest',
      build: 'containers/httpd/Dockerfile', // ↑ imageが存在しない場合または `lp build` にて強制ビルド可能
      // ライブラリ開発用なのでドキュメントルートは使わない（マウント指定なし）
      mounts: [
        '../html:/var/www/html',
        // '../html:/home/user1/public_html',
      ],
      start_maildev: true,
      start_adminer: false,
    },

    // PHP
    php: {
      version: '7.4.33', // 指定可能な version はここから探す → https://hub.docker.com/_/php/tags?name=-fpm-alpine
      image: 'kazaoki/php:{PHP_VERSION}-fpm-alpine',
      build: 'containers/php/Dockerfile', // ↑ imageが存在しない場合または `lp build` にて強制ビルド可能
      mounts: 'SAME_HTTPD',
      start_display_error: true,
      // start_xdebug: true, // PHP7.1までは Xdebug2、それ以降は Xdebug3
    },

    // MySQL / PostgreSQL は使わない（必要になったら config.base.js のサンプルを有効化）
  },

  // Legacy support for Lampman
  with_lampman_mode: Deno.env.get('LAMPY_MODE'),

  // Environment for docker dompose command
  // envs: {
  // },

  /**
   * カスタムコマンド
   * type: 'message',       ... メッセージ出力
   *       'toast',         ... トースト出力
   *       'open',          ... URLやファイルを開く
   *       'cmd_container', ... コンテナでコマンドを実行
   *       'cmd_host',      ... ホストでコマンドを実行
   *       'lp',            ... lpコマンドを指定して実行する
   *       'code',          ... TS/JSコードの実行
   *       'multi',         ... カスタムコマンドを順に実行
   * help: ヘルプメッセージ(falseで非表示)
   * args: タイプごとの引数
   * ※サンプルは config.base.js を参照
   */
  custom_commands: {
    'open_maildev': {
      type: 'open',
      help: 'Maildevを開く',
      args: [
        'https://localhost:9981',
      ],
    },
    'watch': {
      type: 'lp',
      help: 'PHPのログを監視する',
      args: ['logs', 'php'],
    },

    // PHPUnit テスト（旧 lampman の `lamp phpunit` 相当）
    'phpunit': {
      type: 'cmd_container',
      help: 'PHP Unit実行',
      args: ['php', 'sh', '-c', 'cd /WORKING && php vendor/bin/phpunit -c phpunit.xml --coverage-html tests/coverage-html'],
    },
    'phpunit_nocv': {
      type: 'cmd_container',
      help: 'PHP Unit実行（カバレッジなし）',
      args: ['php', 'sh', '-c', 'cd /WORKING && php vendor/bin/phpunit -c phpunit.xml'],
    },

    // composer
    'composer_install': {
      type: 'cmd_container',
      help: 'composer install',
      args: ['php', 'sh', '-c', 'cd /WORKING && composer install'],
    },
    'composer_update': {
      type: 'cmd_container',
      help: 'composer update',
      args: ['php', 'sh', '-c', 'cd /WORKING && composer update'],
    },
    'composer_dump': {
      type: 'cmd_container',
      help: 'composer dump-autoload',
      args: ['php', 'sh', '-c', 'cd /WORKING && composer dump-autoload'],
    },
  },

  // 起動完了時に実行するカスタムコマンド
  on_upped: [
    'open_maildev',
  ],

}
