# Ajouter une nouvelle stratégie

## Étapes

1. Créer une classe dans `src/Strategy`, ex: `XmlParserStrategy`
2. Utilisation du DTO `InvoiceInpput`
3. Implémenter `InvoiceParserStrategyInterface`
4. Taguer la classe dans `services.yaml` :
```yaml
App\Strategy\XmlParserStrategy:
    tags: ['app.invoice_parser']
