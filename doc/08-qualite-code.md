# 08 — Qualité de code

## Raison

Les tests prouvent le comportement, mais rien ne garantissait jusqu'ici la
**cohérence du style**, l'**absence de bugs de typage** ni l'usage des
**idiomes récents** de PHP 8.4. Ces vérifications restaient manuelles, donc
irrégulières et invisibles en revue.

## But

Trois outils complémentaires, tous configurés pour `src/` et `tests/`, exécutables
localement et en CI :

| Outil | Rôle | Config |
|-------|------|--------|
| **PHPStan** (+ extensions Symfony / Doctrine / PHPUnit) | Analyse statique : bugs de typage, code mort, appels invalides | `phpstan.dist.neon` |
| **PHP-CS-Fixer** | Style de code automatique (`@Symfony` + `@PHP84Migration`) | `.php-cs-fixer.dist.php` |
| **Rector** | Refactorings automatisés : modernisation PHP 8.4, qualité, typage | `rector.php` |

## Choix de configuration

- **PHPStan niveau 8** (l'avant-dernier). Le code source passe sans exception ni
  baseline : aucun `@phpstan-ignore` n'est toléré. Les extensions comprennent le
  conteneur Symfony (`containerXmlPath`).
- **PHP-CS-Fixer** applique le style Symfony et la migration PHP 8.4. On garde
  volontairement les symboles globaux en FQCN (`\Throwable`, `\RuntimeException`)
  — pas d'`use` pour les classes globales — pour rester aligné avec le code
  existant. Rector est configuré (`importNames: false`) pour ne pas entrer en
  conflit sur ce point.
- **Rector** cible PHP 8.4 + sets `deadCode`, `codeQuality`, `typeDeclarations`,
  `privatization`, `earlyReturn`. C'est ce qui a introduit les constantes typées
  (`private const array …`), les classes `readonly`, etc.

## Utilisation

Via composer (local) :

```bash
composer lint          # cs-check + phpstan (lecture seule)
composer phpstan
composer cs-check       # signale sans modifier
composer cs-fix         # applique le style
composer rector-check   # aperçu sans modifier
composer rector-fix     # applique les refactorings
```

Via Makefile (dans le conteneur) :

```bash
make lint    # cs + phpstan
make phpstan
make cs / make cs-fix
make rector / make rector-fix
```

## Convention `.dist`

Les fichiers sont versionnés en `.dist` (`phpstan.dist.neon`,
`.php-cs-fixer.dist.php`). Un développeur peut poser une surcharge locale non
versionnée (`phpstan.neon`, `.php-cs-fixer.php`) — celles-ci sont ignorées par
git (voir `.gitignore`).

## Piste CI

Ces trois commandes plus PHPUnit forment une *gate* naturelle. Un workflow CI
lancerait : `composer cs-check`, `composer phpstan`, `vendor/bin/phpunit`. La
variante `cs-fix`/`rector-fix` reste réservée à l'usage local (elle modifie les
fichiers).
