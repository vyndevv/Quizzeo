# Réflexion sur le projet

## Diagrammes UML

### 1. Cas d'utilisation

Les acteurs et ce que chaque rôle peut faire sur le site.

```mermaid
flowchart LR
    Visiteur([Visiteur])
    Utilisateur([Utilisateur])
    Ecole([École])
    Entreprise([Entreprise])
    Admin([Administrateur])

    subgraph Commun
        Inscription["S'inscrire avec CAPTCHA"]
        Connexion["Se connecter"]
    end

    subgraph RoleUtilisateur["Utilisateur"]
        Repondre["Répondre à un quiz"]
        MesPart["Voir ses participations"]
        Profil["Modifier son profil"]
    end

    subgraph RoleQuiz["École / Entreprise"]
        Creer["Créer un quiz"]
        Modifier["Modifier un quiz"]
        Gerer["Gérer le statut (brouillon → lancé → terminé)"]
        Resultats["Voir les résultats"]
        Supprimer["Supprimer un quiz terminé"]
    end

    subgraph RoleAdmin["Administrateur"]
        VoirUsers["Voir les utilisateurs et les quiz"]
        ActiverUser["Activer / désactiver un compte"]
        ActiverQuiz["Activer / désactiver un quiz"]
    end

    Visiteur --> Inscription
    Visiteur --> Connexion
    Utilisateur --> Repondre
    Utilisateur --> MesPart
    Utilisateur --> Profil
    Ecole --> Creer
    Ecole --> Modifier
    Ecole --> Gerer
    Ecole --> Resultats
    Ecole --> Supprimer
    Entreprise --> Creer
    Entreprise --> Modifier
    Entreprise --> Gerer
    Entreprise --> Resultats
    Entreprise --> Supprimer
    Admin --> VoirUsers
    Admin --> ActiverUser
    Admin --> ActiverQuiz
```

### 2. Diagramme de classes

Les tables principales de la base et leurs liens. Les attributs secondaires sont omis.

```mermaid
classDiagram
    class utilisateurs {
        id_utilisateur PK
        nom
        prenom
        email
        mot_de_passe_hash
        role
        actif
    }

    class quiz {
        id_quiz PK
        id_createur FK
        titre
        type
        statut
        code_acces
        actif
        sans_code
        tentatives_max
    }

    class questions {
        id_question PK
        id_quiz FK
        enonce
        type
        points
        ordre
    }

    class choix_reponses {
        id_choix PK
        id_question FK
        texte
        est_correct
        ordre
    }

    class participations {
        id_participation PK
        id_utilisateur FK
        id_quiz FK
        numero_tentative
        statut
    }

    class reponses_utilisateurs {
        id_reponse PK
        id_participation FK
        id_question FK
        reponse_libre
        points_obtenus
    }

    class reponses_selectionnees {
        id_reponse FK
        id_choix FK
    }

    utilisateurs "1" --> "0..*" quiz : crée
    quiz "1" --> "1..*" questions : contient
    questions "1" --> "1..*" choix_reponses : propose
    utilisateurs "1" --> "0..*" participations : passe
    quiz "1" --> "0..*" participations : reçoit
    participations "1" --> "1..*" reponses_utilisateurs : donne
    questions "1" --> "0..*" reponses_utilisateurs : porte sur
    reponses_utilisateurs "1" --> "0..*" reponses_selectionnees : choisit
    choix_reponses "1" --> "0..*" reponses_selectionnees : est choisi
```

### 3. Diagramme de séquence : répondre à un quiz

Le participant ouvre le lien, répond, puis voit son résultat.

```mermaid
sequenceDiagram
    actor P as Participant
    participant Site as Page rejoindre.html
    participant API as API PHP
    participant DB as Base MySQL

    P->>Site: Ouvre le lien /quiz/<id>
    Site->>API: join_quiz.php (id du quiz)
    API->>DB: Vérifie le quiz, le statut et les tentatives
    DB-->>API: Quiz autorisé
    API-->>Site: Questions et choix
    Site-->>P: Affiche le questionnaire
    P->>Site: Envoie ses réponses
    Site->>API: submit_quiz.php
    API->>DB: Enregistre la participation et les réponses
    API->>DB: Calcule le score (quiz école) ou compte les réponses (entreprise)
    DB-->>API: Résultat enregistré
    API-->>Site: Score et note /20
    Site-->>P: Page resultat.html
```

> Pour voir les diagrammes : ouvre ce fichier dans VS Code (aperçu Markdown) ou sur
> [mermaid.live](https://mermaid.live). GitHub les affiche aussi automatiquement.

## Choix techniques

Dans notre projet, on a utilisé une stack assez variée et riche en contenu. On est parti sur une stack complète avec une interface, une api et une base de données. Pourquoi on a utilisé du PHP pour l'API ? : l'utilisation de PHP pour l'api semblait être une évidence pour notre projet puisque c'est une notion qui a été vue en cours et plutôt bien maitrisé selon moi. Pourquoi du MySQL et pas des fichiers de stockage ? : Dans notre cas, l'utilisation d'une base de données MySQL était la meilleure option puisqu'elle permet d'être pilotée à distance, et que son utilisation reste assez simple dans le cadre d'un projet étudiant. Elle fonctionne également très bien avec du PHP, donc ces 2 stacks techniques se complètent très bien ensemble. Pourquoi du Vite et pas un simple HTML/CSS/JS ? : C'est certainement le point le plus flou de notre projet mais la réponse est assez simple. L'utilisation d'un site simplement en HTML/CSS... aurait été suffisant mais pas pour l'ambition que l'on a eu pour le projet. L'utilisation de Vite dans notre projet nous a permis d'y intégrer des composants React. Ces composants nous permettent de donner une nouvelle dimension au site en ajoutant des animations et d'autres éléments très agréables. On a donc pu créer un site fonctionnel et professionnel, avec des interfaces agréables et des fonctionnalités en plus.

## Choix visuels

Concernant le choix visuels du site, on a tenté de se rapprocher le plus possible des couleurs du logo. Le problème est que le logo n'est pas super adapté pour un site d'entreprise, on a donc du travailler à partir de cette élément en essayant d'adapter au mieux le projet pour une entreprise. Les visuels sont donc tirés du logo, tout en intégrant des interfaces modernes.

## Points de blocage du projet

Durant ce projet, nous avons pu rencontrer plusieurs blocages que ce soit techniques ou bien même, des cas plus spécifiques. 2 points de blocage peuvent être nottament retenu de notre côté. Le premier point de blocage était celui de la stack choisie qui posait problème. En effet, notre projet tourne sous Vite, cependant, pour effectuer les liaisons avec une base de données, nous avons du utiliser du PHP. Pour connecter les 2, nous avons eu du mal puis nous avons mis en place un proxy dans le serveur Vite qui permet d'envoyer les requêtes directement à notre API. Le second point de blocage qu'on a rencontré était celui de l'identité visuelle du site. Nous avions une base assez solide en terme de design, cependant, on a du complètement adapter notre identité au style du logo qui nous était imposé. On a donc eu de longues discussions sur les couleurs, les polices d'écritures, le thème... Ce qui nous a vraiement bloqué pendant un moment. Concernant le projet en lui-même, on a pas fait face à de gros problèmes. On avait de bonnes sources pour les différents langages (w3schools, kodo, etc...)

## Questions complémentaires pour le client

Apres avoir vu les fonctionnalités présentes dans le site, cela vous a-t'il donné des idées de fonctionnalités supplémentaires à rajouter ?

Trouvez vous qu'on a respecté la direction artistique du logo ?

Est ce que les informations présentes sur le compte administrateur sont assez claires, concises et suffisantes ?