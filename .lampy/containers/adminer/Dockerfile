FROM adminer:6.3.1

USER root

# 1. apk add で tzdata を入れることで /usr/share/zoneinfo が作られます
# 2. 設定が終わったら不要な tzdata は削除してイメージを軽量化します
RUN apk add --no-cache socat tzdata \
    && cp /usr/share/zoneinfo/Asia/Tokyo /etc/localtime \
    && echo "Asia/Tokyo" > /etc/timezone \
    && apk del tzdata

USER adminer
