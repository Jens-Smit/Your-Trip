# Symfony 7.4 LTS Setup

## Projektstruktur (verifiziert)

- Symfony `^7.4` über `extra.symfony.require: "7.4.*"` gepinnt
- Runtime-Boot: `public/index.php` gibt **nur den Kernel** aus dem
  `autoload_runtime.php`-Callback zurück (kein manuelles `$kernel->handle()`):
  ```php
  return function (array $context): Kernel {
      return new Kernel($context['APP_ENV'] ?? 'dev', (bool) ($context['APP_DEBUG'] ?? true));
  };
  ```
  Manuelle `$kernel->handle($requestStack->getCurrentRequest())`-Varianten
  scheitern mit `RuntimeException: Request not available`.
- Attribute statt Annotationen (`#[Route]`, `#[AsMessageHandler]`, `#[Autowire]`)

## Routing (verifiziert – häufigster Fehler)

Controller mit Attriben müssen importiert werden, sonst 404 auf allen Seiten:

```yaml
# config/routes.yaml
controllers:
    resource: ../src/Controller/
    type: attribute
```

## PHPUnit-Integration (verifiziert)

```xml
<!-- phpunit.xml.dist -->
<php>
    <server name="APP_ENV" value="test" force="true"/>
    <server name="KERNEL_CLASS" value="App\Kernel"/>
</php>
```

Ohne `KERNEL_CLASS`: `LogicException: You must set the KERNEL_CLASS environment variable...`

Test-Umgebung (`config/packages/test/`):
- `framework.yaml`: `framework: { test: true, session: { storage_factory_id: session.storage.factory.mock_file } }`
- `messenger.yaml`: `transports: { async: 'sync://' }` → Messenger-Handler laufen
  im Request mit (deterministische Funktionstests)
- `profiler.yaml`: `framework: { profiler: { collect: false } }`
  (Achtung: `web_profiler: { collect: false }` gibt es nicht mehr →
  `Unrecognized option "collect" under "web_profiler"`)

## Monolog (verifiziert)

```yaml
monolog:
    handlers:            # Plural! "handler:" wirft
        main:
            type: stream  # "null_handler" ist KEIN gültiger Typ → "test"
            path: '%kernel.logs_dir%/%kernel.environment%.log'
```

## Security (verifiziert)

- `password_hashers: App\Entity\User: 'auto'`
- form_login mit `enable_csrf: true`, Login-Template übergibt
  `csrf_token('authenticate')`
- `#[CurrentUser] ?User $user` in Controllern; Zugriffe doppelt gesichert:
  `access_control` (Firewall) + `denyAccessUnlessGranted(TripVoter::VIEW, $trip)`

## Messenger (verifiziert)

- Dev/Test: `MESSENGER_TRANSPORT_DSN=sync://` (sofortige Verarbeitung)
- Prod: `doctrine://default`-Transport + Worker; Routing:
  `App\Message\GenerateTripMessage: async`
- Handler idempotent: Existiert ein Trip zur Session bereits, wird übersprungen.

## Composer allow-plugins (verifiziert)

```json
"allow-plugins": {
    "php-http/discovery": true,
    "symfony/flex": true,
    "symfony/runtime": true
}
```

Ohne `symfony/runtime` bricht `composer install` ab.
