FROM alpine:latest

WORKDIR /root

RUN apk add --update nodejs npm python3 make g++ git && rm -rf /var/cache/apk/*
RUN npm install node-gyp maildev@3 iconv -g --unsafe-perm && \
    npm prune && \
    npm cache clean --force && \
    rm -rf /tmp/*

ENTRYPOINT ["maildev"]
