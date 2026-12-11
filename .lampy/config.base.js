
/**
 * ベース設定
 */

export default {

  services: {

    // // MySQL(2)
    // mysql_pre: {
    //   image: 'mysql:5.6',
    //   hosts: [
    //     'pre.mysql.lampy',
    //     'pre.lampy.db',
    //   ],
    //   ports: [
    //     '3307:3306',
    //   ],
    //   // enable_localhost: true, // php から localhost で接続可能に（1つの MySQL サービスにしか設定できない）
    //   // locked: true,
    //   // query_log:      false,
    //   // query_cache:    false,
    //   accounts: [
    //     {
    //       name: 'hogehoge',
    //       user: 'user',
    //       pass: 'pass',
    //       dump: 'dump.sql.gz', // 拡張子は ~.sql または ~.sql.gz
    //     },
    //     // {
    //     //   name: 'hugehuge',
    //     //   user: 'user_b',
    //     //   pass: 'pass_b',
    //     //   dump: 'dump_b.sql.gz', // 拡張子は ~.sql または ~.sql.gz
    //     // },
    //   ],
    // },

    // // PostgreSQL
    // postgres: {
    //   image: 'postgres:latest',
    //   hosts: [
    //     'pg.lampy',
    //     'lampy-postgres.db',
    //   ],
    //   ports: [
    //     '5432:5432',
    //   ],
    //   enable_localhost: true, // php から localhost で接続可能に（1つの PostgreSQL サービスにしか設定できない）
    //   // locked: true,
    //   // query_log:      false,
    //   // query_cache:    false,
    //   accounts: [
    //     {
    //       name: 'sample',
    //       user: 'user',
    //       pass: 'pass',
    //       dump: 'dump.sql.gz', // 拡張子は ~.sql または ~.sql.gz
    //       locked: true,
    //     },
    //     // {
    //     //   name: 'sample_b',
    //     //   user: 'user_b',
    //     //   pass: 'pass_b',
    //     //   dump: 'dump_b.sql', // 拡張子は ~.sql または ~.sql.gz
    //     // },
    //   ],
    // },

    // // PostgreSQL(2)
    // postgres_pre: {
    //   image: 'postgres:12',
    //   hosts: [
    //     'pg2.lampy',
    //     'lampy-postgres2.db',
    //   ],
    //   ports: [
    //     '5433:5432',
    //   ],
    //   // enable_localhost: true, // php から localhost で接続可能に（1つの PostgreSQL サービスにしか設定できない）
    //   // locked: true,
    //   // query_log:      false,
    //   // query_cache:    false,
    //   accounts: [
    //     {
    //       name: 'sample',
    //       user: 'user',
    //       pass: 'pass',
    //       dump: 'dump.sql', // 拡張子は ~.sql または ~.sql.gz
    //     },
    //     // {
    //     //   name: 'sample_b',
    //     //   user: 'user_b',
    //     //   pass: 'pass_b',
    //     //   dump: 'dump_b.sql', // 拡張子は ~.sql または ~.sql.gz
    //     // },
    //   ],
    // },

    // maildev
    maildev: {
      image: 'kazaoki/maildev:2.1.0',
      build: 'containers/maildev/Dockerfile', // ↑ imageが存在しない場合または `lp build` にて強制ビルド可能
    },

    // adminer
    adminer: {
      image: 'kazaoki/adminer:6.3.1',
      build: 'containers/adminer/Dockerfile', // ↑ imageが存在しない場合または `lp build` にて強制ビルド可能
    },

  },

  custom_commands: {

    // PHPのXdebugを有効に切り替える
    'xon': {
      type: 'cmd_container',
      help: 'PHP Xdebug ON',
      args: ['php', 'sh', '/lampy/containers/php/xon.sh'],
    },

    // PHPのXdebugを無効に切り替える
    'xoff': {
      type: 'cmd_container',
      help: 'PHP Xdebug OFF',
      args: ['php', 'sh', '/lampy/containers/php/xoff.sh'],
    },

    // PHPのエラー表示を有効に切り替える
    'eon': {
      type: 'cmd_container',
      help: 'PHP error display ON',
      args: ['php', 'sh', '/lampy/containers/php/eon.sh'],
    },

    // PHPのエラー表示を無効に切り替える
    'eoff': {
      type: 'cmd_container',
      help: 'PHP error display OFF',
      args: ['php', 'sh', '/lampy/containers/php/eoff.sh'],
    },

    // CGIファイルすべてのパーミッションを0755にする（コンテナ内）
    'permit_cgi': {
      type: 'cmd_container',
      help: 'All *.cgi files permition change to 0755',
      args: ['httpd', 'find', '/WORKING', '-name', '*.cgi', '-exec', 'chmod', '0755', '{}', '\;'],
    },

    // ２つのコミットハッシュ値を指定すると差分のファイル名を列挙する
    'diff': {
      type: 'code',
      help: 'Show file names of differences between two commit hashes.',
      arguments: "<hash1:string> <hash2:string>",
      action: (options, args, Lampy)=>{
        const command = new Deno.Command('git', {args: ['--no-pager', 'diff', '--stat', '--name-only', args[0], args[1]]});
        const proc = command.spawn();
        proc.output();
      },
    },

    // 外部からローカルにアクセスできるトンネルを貼る（cloudflared コマンド必須）
    'tunnel': {
      type: 'cmd_host',
      help: 'Create a tunnel that allows local access from outside. (require cloudflared command)',
      args: ['cloudflared', 'tunnel', '--url', 'localhost'],
    },

    // gitの強制クリアコマンド
    'clear': {
      type: 'code',
      help: 'Force clear command for git.',
      // arguments: "<hash1:string> <hash2:string>",
      action: async (options, args, Lampy)=>{
        const userInput = prompt('未ステージファイルも含めて現行のコミット状態に戻しますか？ (y/N): ');
        if (userInput?.toLowerCase() !== 'y') {
          console.log('キャンセルしました。');
          return;
        }
        // 1つ目のコマンド: git clean
        const cleanCommand = new Deno.Command('git', { args: ['clean', '-d', '-f'] });
        const cleanProc = cleanCommand.spawn();
        await cleanProc.output();
        // 2つ目のコマンド: git reset
        const resetCommand = new Deno.Command('git', { args: ['reset', '--hard'] });
        const resetProc = resetCommand.spawn();
        await resetProc.output();
      },
    },

    // `lp -i` -> `lp v` でも実行するように
    'v': {
      type: 'lp',
      help: null,
      args: ['-i'],
    },

    /**
     * 以下サンプル
     * ---------------------------------------------------------------------------------------------
     */
    // 'test_message': {
    //   type: 'message',
    //   help: 'for test',
    //   args: ['TEST MESSAGE !!!!\ntest1\ntest2', 'success', [1,2]],
    // },
    // 'test_toast': {
    //   type: 'toast',
    //   help: 'for test',
    //   args: ['TEST TOAST !!!!\ntest1\ntest2'],
    // },
    // 'test_open': {
    //   type: 'open',
    //   help: 'for test',
    //   args: ['https://google.com',{app: ['chrome']}], // Chromeで開く
    //   // args: ['https://google.com',{app: ['chrome', '--auto-open-devtools-for-tabs']}], // 新規Window時に開発者モードで開く
    // },
    // 'test_cmd_container': {
    //   type: 'cmd_container',
    //   help: 'for test',
    //   args: ['httpd', 'ls', '-la', '/'],
    //   // args: ['httpd', 'top'],
    // },
    // 'test_cmd_host': {
    //   type: 'cmd_host',
    //   help: 'for test',
    //   args: 'windows'===Deno.build.os ? ['date'] : [],
    // },
    // 'test_lp': {
    //   type: 'lp',
    //   help: 'for test',
    //   args: ['logs', 'php', 'httpd'],
    // },
    // 'test_sw': {
    //   type: 'lp',
    //   help: 'for test',
    //   args: ['sweep', '-f'],
    // },
    // 'test_code': {
    //   type: 'code',
    //   help: 'for test',
    //   arguments: "[list...:string]",
    //   options: [
    //     ["-c, --with-config", "設定値も表示"],
    //     ["-v, --with-version", "Denoのバージョンも表示"],
    //   ],
    //   action: (options, args, Lampy)=>{
    //     console.log('Lampy version: '+Lampy.version);
    //     if(options?.withConfig) console.log(Lampy.config);
    //     if(options?.withVersion) console.log('Deno version: '+Deno.version.deno);
    //     console.table({args: args});
    //     return false;
    //   },
    // },
    // 'test_multi': {
    //   type: 'multi',
    //   help: 'for test',
    //   args: ['test_message','test_toast', 'test_lp'], // 入力を受け付けるのは最後に指定したもののみ
    // },
  },
};
