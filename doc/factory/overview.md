# InvoiceParserFactory

Cette factory choisit dynamiquement la stratégie de parsing en fonction du format (`csv`, `json`, etc.).

## Principe

- Elle reçoit toutes les classes implémentant `InvoiceParserStrategyInterface`
- Symfony injecte ces classes via un **tag de service** `app.invoice_parser`
- La méthode `create($format)` choisit la bonne stratégie avec `supports()`

Cela permet d’éviter des `if/switch/match` manuels, et facilite l’ajout de nouveaux parseurs.