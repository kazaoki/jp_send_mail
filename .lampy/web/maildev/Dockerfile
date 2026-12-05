FROM alpine:latest

WORKDIR /root

RUN apk add --update nodejs npm python3 make g++ git && rm -rf /var/cache/apk/*
RUN npm install -g node-gyp maildev@2.1.0 iconv --foreground-scripts && \
    npm prune && \
    npm cache clean --force && \
    rm -rf /tmp/*

ENTRYPOINT ["maildev"]
