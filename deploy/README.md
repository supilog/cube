# deploy/

このディレクトリは、本番へのリリースに使う設定です。
リリースのスクリプト本体は supilog-shared リポジトリ（`~/git/supilog-shared/deploy/`）にあります。

| ファイル | 使われ方 |
|---|---|
| `deploy.conf` | `supilog-shared/deploy/deploy` が読む。ドメイン・動作確認の URL・ビルド時の追加作業など |
| `README.md` | このファイル |

## リリースの仕方

1. main に commit して push する（リリースされるのは origin/main の内容）
2. supilog-shared から実行する

```sh
cd ~/git/supilog-shared
./deploy/deploy <このリポジトリのディレクトリ名> --dry-run   # 何をするかだけ表示
./deploy/deploy <このリポジトリのディレクトリ名>             # リリース
./deploy/deploy <このリポジトリのディレクトリ名> --rollback  # 1つ前に戻す
```

手元で `docker-compose.prod.yml` のイメージをビルドして本番に送るので、本番ではビルドしません。
`deploy.conf` に書ける項目は `supilog-shared/deploy/README.md` を参照してください。
