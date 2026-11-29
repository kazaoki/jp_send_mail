# SMTP AUTH/TLS テスト用サーバー (Mailpit) のイメージ
#
# 自己署名の TLS 証明書をビルド時に生成して Mailpit 本体に同梱する。
# テスト専用の使い捨て証明書なので、秘密鍵をリポジトリに置かないための方式。
FROM alpine:3 AS cert
RUN apk add --no-cache openssl \
 && openssl req -x509 -newkey rsa:2048 -nodes -days 3650 \
      -subj "/CN=smtptest" \
      -addext "subjectAltName=DNS:smtptest,DNS:smtptest-tls" \
      -keyout /key.pem -out /cert.pem

FROM axllent/mailpit:latest
COPY --from=cert /cert.pem /cert.pem
COPY --from=cert /key.pem /key.pem
