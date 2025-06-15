# Documentation technique

## 📌 Objectif 

Le projet consiste à lire des fichiers contenant des lignes de factures, avec des extensions et formats potentiellement différents. 
L’enjeu est de réfléchir à une implémentation scalable et maintenable.

## 🔎 Liens utiles
- [Stratégie de parsing (Strategy)](strategy/overview.md)
- [Ajout d'une stratégie (Strategy)](strategy/add-strategy.md)
- [Factory de parsing](factory/overview.md)
- [Wiring de la Factory](factory/service-config.md)


## 📝 Arborescence

Construction de chaque doc **par responsabilité technique**, avec :

| Dossier     | But |
|-------------|-----|
| `factory/`  | Documente la logique d’injection dynamique et son rôle d’aiguillage |
| `strategy/` | Explique le pattern Strategy et son usage dans le parsing |
| `index.md`  | Sommaire pour retrouver facilement l’info |

## ✅ Tâches réalisées

Dans le cadre de cette révision de code régit par un entretien d'embaûche j'ai misé chronologiquement sur les points suivants :

- Ajout des stratégies
- Ajout d'une factory d'aiguillage de stratégie depuis les stratégies iterable
- Ajout d'un DTO dans le cadre d'ajout futur en BDD
- Documentation du projet (véritable enjeu de partage de connaissances, montée en compétence, optimisation de la continuité par des tiers)

Tentative d'application des principes SOLID et du design pattern de la Strategy aiguiller par une Factory.

## 🕙🚧 Tâches manquantes (timing)

- Ajout de test des stratégies (ajout d'un répertoire Strategy)
- Ajout de test de réussites/échecs d'aiguillage de la factory (ajout d'un répertoire Factory)
- Ajout de test pour le DTO
- Mise à jour du test de la command
- Ajout de la documentation sur la command et le dto

J'ai bien conscience de l'enjeu de ces tests dans la garantie du test coverage et de l'indice de confiance quant aux changements apportés.
@TODO : Mettre à jour la doc sur l'ajout d'une nouvelle stratégie pour créer un nouveau test de stratégie et faciliter l'intégration continue.

## 📈 Axes d'améliorations

- Application d'une analyse MERISE de l'entité présente (la date n'est pas utilisé, éviter la duplication ?)
- Amélioration du DTO (l'objectif étant qu'il devienne le pivot de la conversion des différents formats), c'est-à-dire valider, nettoyer la donnée avant toute injection par l'entité.
- Utiliser un Decorator pour logs des données persistée par `InvoicePersister`.
- Monitoring ? (sujet toujours en recherche personnellement)
- Ajouter CS Fixer et PHPStan 
- Est-ce pertinent de parler de CI/CD dans ce contexte de test ? 
- Echanger avec des collègues ?

## 🔎 Curiosité sur vos retours

- Est-ce que Novalend utilise ce genre de stratagème pour sa synchronisation avec les API ?
- Est-ce que la documentation technique construite par responsabilité technique paraît pertinent ?
- Avez-vous des avis quant à mes recherches de système de monitoring (Sentry, Datadog) ? 





