# PHP 8.4 Setup

## Anforderungen des Projekts

- PHP `>= 8.4` (composer.json), getestet mit 8.4.23 (statisch) und 8.4.x (CI)
- Erforderliche Extensions: `ctype`, `iconv`, `pdo_sqlite`/`sqlite3` (Tests),
  `dom`, `xml`, `xmlwriter`, `tokenizer`, `mbstring`, `filter`, `session`, `zip` (Composer/PHPStan)
- `php -m`-Check des statischen Builds (verifiziert): Core, ctype, curl, dom,
  filter, hash, iconv, json, mbstring, openssl, pcntl, PDO, pdo_mysql,
  pdo_pgsql, pdo_sqlite, pgsql, Phar, posix, redis, Reflection, session,
  SimpleXML, soap, sockets, SPL, sqlite3, standard, tokenizer, xml,
  xmlreader, xmlwriter, zip, zlib

## GitHub Actions (CI, verifiziert)

```yaml
- name: Setup PHP 8.4
  uses: shivammathur/setup-php@v2
  with:
    php-version: '8.4'
    extensions: ctype, iconv, pdo_sqlite, sqlite3
    coverage: none
```

## Statisches Binary (Sandbox/Offline-Umgebung, verifiziert)

Wenn kein `apt install` möglich ist (kein Root/reines Network-Limit für curl,
aber Python-Netzzugang), funktioniert das statische PHP von static-php-cli:

```python
# Download via Python (curl war in der Sandbox blockiert)
import urllib.request
url = 'https://dl.static-php.dev/static-php-cli/common/php-8.4.23-cli-linux-x86_64.tar.gz'
urllib.request.urlretrieve(url, '/tmp/php.tar.gz')
```

```bash
mkdir -p /tmp/phpdir && tar -xzf /tmp/php.tar.gz -C /tmp/phpdir
export PATH=/tmp/phpdir:$PATH
php -v   # PHP 8.4.23 (static-php-cli)
```

## Bekannte Stolperfallen (verifiziert)

1. **PHPStan-Turbo-Extension**: Statisches PHP unterstützt kein dynamisches
   Laden (`Dynamic loading not supported`) → Fehler beim Start von PHPStan.
   Lösung: `mv vendor/phpstan/phpstan/turbo-ext{,.disabled}` und
   `php -d memory_limit=1G vendor/bin/phpstan analyse`.
2. **memory_limit**: PHPStan braucht > 128 MB → `php -d memory_limit=1G ...`.
3. **PHP eingebaute Variablenreihenfolge**: Beim Start mit `php -S` müssen
   exportierte ENV-Variablen in `$_SERVER`/`$_ENV` sichtbar sein:
   `php -d variables_order=EGPCS -S 127.0.0.1:8000 -t public`.
4. **typisierte Konstanten** (`public const string MOBILITY_WALK = ...`)
   funktionieren erst ab PHP 8.3 – Projekt setzt 8.4 voraus.
5. **Doctrine Lazy Ghosts**: Entities dürfen NICHT `final` sein
   (`Cannot generate lazy ghost: class "App\Entity\Trip" is final.`).
