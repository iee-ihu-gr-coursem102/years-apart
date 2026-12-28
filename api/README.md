# Years Apart — API (Laravel 13)

Laravel RESTful API, Sanctum SPA auth and (later) the Filament admin panel,
served by FrankenPHP in Classic Mode.

This app has **no `.env` of its own**: configuration comes from the single
root `.env` via Docker Compose (`env_file`). See the [root README](../README.md)
for setup; run all commands through the container, e.g.:

```bash
docker compose exec api php artisan migrate
docker compose exec api composer require vendor/package
```

## Europeana data

All artifacts come from the [Europeana](https://www.europeana.eu) Search API. They are imported once, reviewed in
`/admin` and stored in MySQL; the game never calls Europeana while someone is playing.

### What we asked for

- **Images only**, with an open licence: Public Domain, CC0, CC BY or CC BY-SA.
- **English only:** records without an English title and description are not imported.
  Since this first import, the description must also have at least five words.
- **A known year** and an **image link that works**.
- **Different periods:** each category was searched period by period, because the game compares years.

### What we got

**597 approved artifacts** in 4 categories. We imported 645 on 28 December 2026 and rejected 48 during the review,
mainly because of broken or very slow images, or because the title gave away the year.

| Category | What we asked for | Years | Approved | Main museums |
| :--- | :--- | :--- | ---: | :--- |
| Sculptures | Statues, busts, reliefs, figurines, tombs and monuments | 1500 BCE – 2004 CE | 138 | Catholic University of Leuven, MOMus Thessaloniki, Rijksmuseum |
| Ceramics | Vases, bowls, plates, jugs, cups, porcelain and earthenware | 550 BCE – 2014 CE | 146 | Rijksmuseum, Blekinge Museum, Museum of Ethnography |
| Paintings | Portraits, landscapes, still lifes and religious scenes | 1432 – 1967 CE | 161 | Rijksmuseum, B&M Theocharakis Foundation, Catholic University of Leuven |
| Costumes | Dresses, shirts, coats, hats, shoes and traditional clothing | 1632 – 1970 CE | 152 | Rijksmuseum, Fashion Museum of Antwerp, Promoter Digital Gallery |

Approved artifacts per period:

| Category | BCE | 1–1500 | 1501–1700 | 1701–1800 | 1801–1900 | After 1900 |
| :--- | ---: | ---: | ---: | ---: | ---: | ---: |
| Sculptures | 3 | 31 | 34 | 26 | 19 | 25 |
| Ceramics | 1 | 20 | 34 | 32 | 44 | 15 |
| Paintings | 0 | 15 | 43 | 24 | 44 | 35 |
| Costumes | 0 | 0 | 9 | 28 | 73 | 42 |

There are few BCE artifacts because most of the BCE records we found had image links that no longer work.
