# 09 — Travailler avec l'IA (Claude Code)

## Raison

Ce projet est pensé pour être développé **en binôme avec Claude Code**. Deux
mécanismes rendent l'assistance fiable et reproductible plutôt qu'improvisée :

1. **`CLAUDE.md`** (racine) — le contexte chargé automatiquement à chaque
   session : architecture, commandes, pièges. Claude le lit avant d'agir.
2. **Les *skills*** (`.claude/skills/`) — des procédures versionnées que Claude
   déclenche selon la demande, pour que le code généré respecte toujours les
   conventions du projet.

## Les skills disponibles

| Skill | Quand il se déclenche | Ce qu'il fait |
|-------|-----------------------|---------------|
| `symfony-conventions` | Avant d'écrire du code dans `src/` | Rappelle le prototype à suivre : architecture *feature-first*, VO immuables, writer DBAL par lots (pas d'ORM en écriture), montants en cents, `strict_types`, FQCN globaux |
| `add-invoice-parser` | « ajoute un parser XML », « supporter tel format » | Crée la classe parser + son test selon le contrat `InvoiceFileParser` |

Un skill est un dossier `.claude/skills/<nom>/SKILL.md`. Le `description` du
frontmatter dit à Claude **quand** l'utiliser ; le corps dit **comment**.

## Comment s'en servir

### 1. Laisser Claude déclencher un skill (implicite)

Décris le besoin en langage naturel ; Claude reconnaît le skill via sa
description et l'applique.

```
> Ajoute un parser pour le format XML (data/invoices.xml),
  balises nom / montant / devise / date.
```

Claude déclenche `add-invoice-parser`, crée
`src/Invoice/Import/Parser/XmlInvoiceParser.php` + son test, puis lance
`composer lint` et les tests unitaires.

### 2. Invoquer un skill explicitement

Tape `/` suivi du nom du skill :

```
> /add-invoice-parser format YAML, extension .yaml
```

### 3. S'appuyer sur le contexte de `CLAUDE.md`

Pas besoin de tout ré-expliquer. Les faits du projet sont déjà connus :

```
> Ajoute une commande app:export qui écrit les factures en JSON.
```

Claude applique `symfony-conventions` (commande *thin*, service `final
readonly`, `SymfonyStyle`, test) sans qu'on rappelle les règles.

## Exemples de prompts efficaces

| But | Prompt |
|-----|--------|
| Nouveau parser | `Ajoute un parser XML, mapping nom→name, montant→amount…` |
| Corriger un bug | `Le parser CSV plante sur les lignes vides — corrige et ajoute un test` |
| Refactor sûr | `Lance composer rector-check et applique ce qui est pertinent` |
| Revue avant commit | `Vérifie le diff : composer lint + phpunit, corrige les erreurs` |
| Comprendre | `Explique pourquoi le writer utilise DBAL et pas l'EntityManager` |

## Bonnes pratiques de binôme

- **Petites étapes vérifiables.** Demander une chose à la fois, puis
  `composer lint` + tests avant de continuer.
- **La qualité fait foi.** PHPStan niveau 8 sans baseline : on corrige le typage,
  on n'ajoute pas de `@phpstan-ignore` (voir [doc 08](08-qualite-code.md)).
- **Enrichir les skills.** Si une convention revient souvent, l'ajouter au skill
  concerné plutôt que de la répéter à chaque prompt.
- **Garder `CLAUDE.md` à jour** quand l'architecture évolue : c'est la mémoire
  partagée de toutes les futures sessions.

## Ajouter un nouveau skill

1. Créer `.claude/skills/<nom>/SKILL.md`.
2. Frontmatter minimal :

   ```markdown
   ---
   name: mon-skill
   description: Ce que ça fait + quand l'utiliser (mots-clés déclencheurs).
   ---

   # Étapes / règles / template…
   ```

3. Le corps décrit la procédure (étapes, template de code, vérifications).
   S'inspirer de `add-invoice-parser` comme modèle.
