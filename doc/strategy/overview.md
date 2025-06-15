# Strategy Pattern – Vue d’ensemble

## Pourquoi ce pattern ?

Le pattern Strategy est utilisé pour séparer la logique de parsing selon le format de fichier :
- JSON
- CSV
- pour l'avenir (extensible à YAML, XML…)

Chaque format est encapsulé dans une classe dédiée, qui implémente une interface commune :
```php
interface InvoiceParserStrategyInterface {
    public function parse(mixed $content): array;
    public function supports(string $format): bool;
}
