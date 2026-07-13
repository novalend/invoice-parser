# 01 — Architecture *feature-first*

## Raison

L'ancienne structure était « par couche technique » (`Service/`, `Command/`,
`Entity/`, `Repository/`) avec toute la logique concentrée dans une seule
classe `App\Service\InvoiceParser`. Résultat : mélange des responsabilités
(lecture de fichier + décodage + SQL dans la même méthode), difficile à tester,
difficile à étendre à un nouveau format.

## But

Regrouper le code par **domaine métier** plutôt que par type technique. Tout ce
qui concerne les factures vit sous `src/Invoice/`, avec une frontière claire
entre lecture (parsers), écriture (persistance) et modèle.

## Nouvelle structure

```
src/Invoice/
├── Command/
│   └── ParseInvoicesCommand.php     # point d'entrée CLI (app:parse)
├── Entity/
│   └── Invoice.php                  # entité Doctrine (table invoice)
├── Repository/
│   └── InvoiceRepository.php
├── Import/
│   ├── InvoiceImporter.php          # orchestrateur : choisit le parser, écrit
│   ├── InvoiceWriter.php            # persistance par lots (insert/update)
│   ├── WriteMode.php                # enum insert | update
│   └── Parser/
│       ├── InvoiceFileParser.php    # interface (contrat de parser)
│       ├── CsvInvoiceParser.php     # format CSV (tab-separated)
│       └── JsonInvoiceParser.php    # format JSON (clés FR)
└── Model/
    ├── InvoiceData.php              # value object (une ligne parsée)
    └── Money.php                    # conversion montant ↔ cents
```

## Explication des choix

- **Séparation lecture / écriture.** Un parser ne connaît pas la base ; le
  writer ne connaît pas les fichiers. Le seul lien est le value object
  `InvoiceData`, découplé du format source *et* de l'entité Doctrine.
- **Extensibilité par contrat.** Ajouter un format (XML, XLSX…) = créer une
  classe qui implémente `InvoiceFileParser`. Aucune modification de
  l'`InvoiceImporter` : les parsers sont auto-taggés (`app.invoice_file_parser`
  dans `config/services.yaml`) et collectés via `#[AutowireIterator]`.
  L'importer délègue au premier parser dont `supports()` renvoie `true`.
- **Value objects sans effets de bord.** `InvoiceData` et `Money` n'ont pas de
  dépendance au framework ni à la base → testables en isolation, réutilisables.
- **Config alignée.** `config/services.yaml` exclut du conteneur ce qui n'est
  pas un service (entités, value objects, enum `WriteMode`) ;
  `config/packages/doctrine.yaml` mappe désormais `App\Invoice\Entity`.

## Pourquoi *feature-first* plutôt que DDD / CQRS

Le *feature-first* a été préféré à une approche **DDD tactique** (agrégats,
services de domaine, ports & adapters, couche application distincte) ou
**CQRS** (séparation commandes/requêtes, bus de messages, éventuellement event
sourcing) parce que ces derniers auraient été **surdimensionnés** pour le
périmètre réel du projet.

- **Complexité métier faible.** Le domaine se résume à « lire des factures et
  les écrire en base ». Il n'y a ni règles métier riches, ni invariants
  complexes à protéger, ni langage ubiquitaire à modéliser — le terrain qui
  justifie le DDD tactique. Introduire agrégats et couches d'abstraction
  n'apporterait ici que de l'indirection.
- **Pas d'asymétrie lecture/écriture.** CQRS se justifie quand les modèles de
  lecture et d'écriture divergent fortement (charges différentes, projections,
  cohérence à terme). L'application n'expose qu'un flux d'écriture par lots ;
  séparer un « côté requête » n'aurait aucun objet à servir.
- **Coût / bénéfice.** Bus, handlers, DTO de commande, mapping agrégat ↔
  persistance : autant de code d'infrastructure à maintenir pour un gain nul à
  cette échelle. Le *feature-first* offre déjà l'essentiel recherché — code
  regroupé par domaine, responsabilités séparées, testabilité, extensibilité
  par contrat — pour un coût minime.
- **Évolutivité préservée.** Le découpage reste compatible avec une montée en
  gamme : si la logique métier des factures se complexifiait, `src/Invoice/`
  pourrait accueillir sans réécriture des sous-couches `Domain/` et
  `Application/`, voire un bus de commandes. On adopte le pattern **quand** le
  besoin apparaît, pas par anticipation.

En résumé : architecture proportionnée au problème. On garde la lisibilité et
les frontières nettes d'un découpage par domaine, sans la charge cognitive et
le code d'infrastructure du DDD complet ou du CQRS.
