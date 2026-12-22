# CurrApp `v3`

Doel van de app: het team krijgt eigenaarschap over de staat van het onderwijs. Dit ligt niet bij één persoon maar is voor iedereen inzichtelijk en het proces hieromheen is gestroomlijnd.

## Getting started

1. Clone the repository
2. Install JS dependencies: `npm install`
3. Install PHP dependencies: `composer install`
4. Copy `.env.example` to `.env` and fill in the values
5. Don't forget to `php artisan key:generate`
6. Migrate and seed the database: `php artisan migrate --seed`
7. Start this apps front-end compiler: `npm run dev`
8. Start this apps back-end server: `php artisan serve --port=8080` (Port is different due to its relation to smartpoints)
9. Go to `localhost:8080` in your browser

## ERD

Gebaseerd op de migraties in `database/migrations`. De kolommen `created_at` en `updated_at` zijn weggelaten; die hebben alle tabellen behalve `team_user`, `comment_taak` en `feedbackmoment_module_versie`. Laravel-tabellen (`migrations` e.d.) staan er ook niet in.

`FK` betekent dat er een echte foreign-key-constraint in de database zit. Kolommen die wel naar een andere tabel verwijzen maar geen constraint hebben, staan zonder `FK` en met de doeltabel in de omschrijving (bijv. `users.id`).

### Curriculum

Een **blok** is een terugkerende periode binnen een opleiding. Een **uitvoer** is één concrete uitvoering van dat blok in een schooljaar, gevolgd door één of meer cohorten. Per uitvoer krijgt elk vak een **vak in uitvoer**, waarin moduleversies over de weken worden ingepland (`module_vak`). Feedbackmomenten hangen aan een moduleversie in een bepaalde week.

```mermaid
erDiagram
    teams ||--o{ opleidingen : "team_id"
    opleidingen ||--o{ vakken : "opleiding_id"
    opleidingen ||--o{ leerlijnen : "opleiding_id"
    opleidingen ||--o{ blokken : "opleiding_id"
    opleidingen ||--o{ cohorten : "opleiding_id"
    blokken ||--o{ uitvoeren : "blok_id"
    cohorten ||--o{ cohort_uitvoer : "cohort_id"
    uitvoeren ||--o{ cohort_uitvoer : "uitvoer_id"
    vakken ||--o{ vakken_in_uitvoer : "vak_id"
    uitvoeren ||--o{ vakken_in_uitvoer : "uitvoer_id"
    vakken_in_uitvoer |o--o{ vakken_in_uitvoer : "gelinkt_aan_vak_id"
    leerlijnen ||--o{ modules : "leerlijn_id"
    modules ||--o{ module_versies : "module_id"
    vakken_in_uitvoer ||--o{ module_vak : "vak_in_uitvoer_id"
    module_versies ||--o{ module_vak : "module_versie_id"
    module_versies ||--o{ feedbackmoment_module_versie : "module_versie_id"
    feedbackmoments ||--o{ feedbackmoment_module_versie : "feedbackmoment_id"

    teams {
        bigint id PK
        string naam
    }
    opleidingen {
        bigint id PK
        bigint team_id FK
        string eigenaar_id "users.id"
        string naam
        string omschrijving "nullable"
        string crebo "nullable"
        boolean is_actief "default true"
        int blokken_per_jaar
    }
    vakken {
        bigint id PK
        bigint opleiding_id FK
        string naam
        string omschrijving "nullable"
        int volgorde
    }
    leerlijnen {
        bigint id PK
        bigint opleiding_id FK
        string naam
        string color
        string eigenaar_id "nullable, users.id"
    }
    blokken {
        bigint id PK
        bigint opleiding_id FK
        string eigenaar_id "nullable, users.id"
        string naam
        int volgorde
    }
    cohorten {
        bigint id PK
        bigint opleiding_id FK
        string naam
        date datum_start
        date datum_eind
    }
    uitvoeren {
        bigint id PK
        bigint blok_id FK
        date datum_start
        date datum_eind
        int schooljaar
        int blok_in_schooljaar
        int points
        int weeks "default 16"
    }
    cohort_uitvoer {
        bigint id PK
        bigint cohort_id FK
        bigint uitvoer_id FK
    }
    vakken_in_uitvoer {
        bigint id PK
        bigint vak_id FK
        bigint uitvoer_id FK
        int points "default 0"
        bigint gelinkt_aan_vak_id "nullable, vakken_in_uitvoer.id"
        text bpoints "nullable"
    }
    modules {
        bigint id PK
        bigint leerlijn_id FK
        string naam
        string omschrijving "nullable"
        string map_url "nullable"
    }
    module_versies {
        bigint id PK
        bigint module_id FK
        int versie
        string hoofdauteur_id "nullable, users.id"
    }
    module_vak {
        bigint vak_in_uitvoer_id FK
        bigint module_versie_id FK
        int week_start
        int week_eind
    }
    feedbackmoments {
        bigint id PK
        string code UK
        string naam
        int points
        int cesuur
        text checks "nullable"
    }
    feedbackmoment_module_versie {
        bigint feedbackmoment_id FK
        bigint module_versie_id FK
        int week
    }
```

- `vakken_in_uitvoer.gelinkt_aan_vak_id` verwijst naar een andere rij in `vakken_in_uitvoer` (keuzegroep: studenten volgen maar één van de gelinkte vakken, dus het puntentotaal telt maar één keer mee). Er zit geen database-constraint op.
- Modules hebben geen eigen eigenaar meer: `Module::eigenaar_id` komt van de leerlijn. `Blok::eigenaar_id` valt terug op de eigenaar van de opleiding als het leeg is.

### Gebruikers, taken en opmerkingen

`users.id` is een string (de inlogcode, bijv. `ab01`). Geen van de verwijzingen naar `users` heeft een foreign-key-constraint in de database, en `team_user.user_id` ook niet.

```mermaid
erDiagram
    users ||--o{ team_user : "user_id"
    teams ||--o{ team_user : "team_id"
    opleidingen |o--o{ users : "standaard_opleiding"
    users ||--o{ opleidingen : "eigenaar_id"
    users |o--o{ leerlijnen : "eigenaar_id"
    users |o--o{ blokken : "eigenaar_id"
    users |o--o{ module_versies : "hoofdauteur_id"
    users ||--o{ taken : "eigenaar_id"
    users ||--o{ comments : "auteur_id"
    users ||--o{ personal_access_tokens : "tokenable (morph)"
    opleidingen ||--o{ taken : "opleiding_id"
    uitvoeren ||--o{ comments : "uitvoer_id"
    blokken |o--o{ comments : "commentable (morph)"
    module_versies |o--o{ comments : "commentable (morph)"
    comments ||--o{ comment_taak : "comment_id"
    taken ||--o{ comment_taak : "taak_id"

    users {
        string id PK "inlogcode"
        string name
        string email
        string type
        string login "default sdclient"
        string password "nullable"
        boolean admin "default false"
        bigint standaard_opleiding "nullable, opleidingen.id"
        string remember_token "nullable"
    }
    team_user {
        bigint team_id FK
        string user_id "users.id"
    }
    taken {
        bigint id PK
        string eigenaar_id "users.id"
        bigint opleiding_id FK
        string naam
        string omschrijving "nullable"
        int voortgang "default 0"
        boolean afgerond "default false"
    }
    comments {
        bigint id PK
        bigint commentable_id "Blok of ModuleVersie"
        string commentable_type
        bigint uitvoer_id FK
        string auteur_id "users.id"
        text comment
    }
    comment_taak {
        bigint comment_id FK
        bigint taak_id FK
    }
    personal_access_tokens {
        bigint id PK
        string tokenable_type
        string tokenable_id "users.id"
        text name
        string token UK
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable"
    }
```

De kolommen van `teams`, `opleidingen`, `leerlijnen`, `blokken`, `uitvoeren` en `module_versies` staan in het curriculum-diagram hierboven.

## API

`/api/v1/` is de prefix voor alle API-calls.

Voor toegang tot de API is een API token nodig. Deze vraag je op voor jezelf door ingelogd naar deze route te gaan: `/tokens/create`.
Stuur in alle verzoeken de header `Authorization` met waarde `Bearer #|####` (waar `#|####` jouw API token is).

### Feedbackmomenten

#### GET `/api/v1/feedbackmomenten/active-sorted-by-module`

Geeft alle actieve blokken, met vakken, modules, en daarin feedbackmomenten terug.

**Voorbeeld uitvoer:**

```json
[
    {
        "blok": "Blok B",
        "datum_start": "2023-08-01T00:00:00.000000Z",
        "datum_eind": "2024-02-01T00:00:00.000000Z",
        "vakken": [
            {
                "vak": "NAT",
                "volgorde": 3,
                "modules": [
                    {
                        "module": "LHK-I",
                        "leerlijn": "LHK",
                        "week_start": 1,
                        "week_eind": 5,
                        "feedbackmomenten": [
                            {
                                "code": "FDJG",
                                "naam": "Quam et qui.",
                                "week": 12,
                                "points": 10
                            }
                        ]
                    },
                    {
                        "module": "FBE-IV",
                        "leerlijn": "FBE",
                        "week_start": 6,
                        "week_eind": 16,
                        "feedbackmomenten": []
                    }
                ]
            },
            // ...
        ]
    }
]
```
