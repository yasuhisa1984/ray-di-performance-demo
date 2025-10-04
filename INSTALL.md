# インストールガイド

## 問題: Raspberry Pi OSでPHPパッケージが利用できない

現在の環境では`php-common`パッケージが欠落しており、標準のaptでPHPをインストールできません。

## 解決策

### オプション1: 別のマシンで実行（推奨）

Ubuntu/Debian（x86_64）環境で実行：

```bash
sudo apt update
sudo apt install -y php php-cli php-mbstring php-xml composer
composer install
php demo.php
```

### オプション2: Dockerを使用

Dockerが利用可能な環境で：

```bash
docker build -t ray-di-demo .
docker run --rm ray-di-demo
```

### オプション3: PHP 8.1+がインストール済みの環境

既にPHPがインストールされている場合：

```bash
# Composerのインストール
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# 依存関係のインストールと実行
composer install
php demo.php
```

### オプション4: phpenvを使用（時間がかかる）

```bash
# phpenvのセットアップ
git clone https://github.com/phpenv/phpenv.git ~/.phpenv
echo 'export PATH="$HOME/.phpenv/bin:$PATH"' >> ~/.bashrc
echo 'eval "$(phpenv init -)"' >> ~/.bashrc
source ~/.bashrc

# PHP 8.2のビルドとインストール（30分〜1時間）
phpenv install 8.2.20
phpenv global 8.2.20
```

## コードレビュー

PHP環境がなくても、以下のファイルを読むことでRay.DiとAOPの仕組みを理解できます：

1. `src/Interceptor/PerformanceInterceptor.php` - インターセプターの実装
2. `src/Module/AppModule.php` - DIとAOPの設定
3. `src/Service/UserService.php` - DIの使用例
4. `demo.php` - 実行フロー

## 動作イメージ

実際に実行すると以下のような出力が得られます：

```
🔧 DIコンテナを初期化中...

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📍 デモ1: 単一ユーザーのプロファイル取得
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

⏱️  App\Service\DatabaseService::fetchUser() - 127.45ms | 💾 +2.34 KB | 📥 1 args
⏱️  App\Service\ApiService::fetchRecommendations() - 342.12ms | 💾 +1.56 KB | 📥 1 args
⏱️  App\Service\UserService::getUserProfile() - 489.79ms | 💾 +3.90 KB | 📥 1 args

✅ 取得完了: User_123
   推奨商品: 3件
```
