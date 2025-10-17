# Usamos a imagem oficial do PHP 8.1 com FPM no Alpine para um tamanho menor.
FROM php:8.1-fpm-alpine

# Argumentos para definir o usuário e grupo, evitando problemas de permissão.
ARG UID=1000
ARG GID=1000

# Instala dependências do sistema e extensões PHP necessárias para o Symfony.
RUN apk add --no-cache \
    build-base \
    libzip-dev \
    icu-dev \
    libxml2-dev \
    libsodium-dev \
    oniguruma-dev \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    zip \
    intl \
    opcache \
    soap \
    mbstring \
    xml \
    sodium

# Instala o Composer globalmente.
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Cria um usuário e grupo 'symfony' para rodar a aplicação.
RUN addgroup -g ${GID} symfony && \
    adduser -u ${UID} -G symfony -s /bin/sh -D symfony

# Muda para o usuário recém-criado.
USER symfony

# Define o diretório de trabalho.
WORKDIR /var/www/html

# O CMD padrão da imagem base (php-fpm) será usado.
