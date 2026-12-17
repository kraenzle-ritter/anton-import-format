# Producer Mapping Guide

This guide tells producers (agate, Anton's Excel-Import, future ingest
tools) how to emit `metadata.json` that conforms to v0.1 of the schema.
It is the practical companion to the schema reference in
[../README.md](../README.md): "what does the validator accept" vs. "what
should I emit".

The canonical example for each producer lives under
`tests/Fixtures/<producer-target>/` — see `agate-target/folder-input.json`
for the agate side.

## Top-level wrapper

| Field       | Required | Notes                                                                                                  |
|-------------|----------|--------------------------------------------------------------------------------------------------------|
| `version`   | yes      | `"0.1"` for the current schema. Validator's `validateWithVersionWarning()` flags mismatches.            |
| `tenant`    | no       | Producer-side pipelines (notably agate) often don't know the target Anton tenant — leave it out or set `null`. Anton's importer overrides this with its own `setting('slug')` regardless. |
| `generator` | yes      | Convention: `<package>@<version>` (e.g. `agate@0.1.0`, `anton-excel-import@0.58.2`). |
| `defaults`  | no       | Producer-wide defaults for `match_by` / `on_not_found`. agate has no sensible default policy → leave out (schema falls back to `match_by: label` / `on_not_found: create`). Anton's Excel-Import may set `defaults.on_not_found` based on the `--create-actors`/`--create-keywords`/`--create-places` flag combination. |
| `entries`   | yes      | Top-level array of records. Order matters for parent resolution when `parent.identifier`/`parent.id` is used; UUID-only refs are order-independent. |

## Per-entry mapping (agate-side)

agate's pre-restructure `CreateMetadataJsonStep` emits flat fields per
entry (`title`, `parent_uuid`, `creation_*`, `scope_and_content`, …).
The new wrapper form expects nested first-class blocks. Mapping:

| agate field today                          | v0.1 target                                                                                |
|--------------------------------------------|--------------------------------------------------------------------------------------------|
| `title: "X"` (plain string)                | `title: {"de": "X"}` — wrap into a multilingual object using agate's default locale (German for the Swiss-archives use-case; configurable per pipeline). |
| `parent_uuid: "abc..."`                    | `parent: {"uuid": "abc..."}` (object form).                                                |
| `parent_uuid: null` (root)                 | omit `parent` key entirely.                                                                |
| `level_of_description: "class"`            | `level_of_description: "class"` — same enum: `collection`, `recordgroup`, `fonds`, `series`, `class`, `file`, `item`. |
| `creation_actors: ["Anna Müller"]`         | `events[0]: {type: "creation", actor: {label: {"de": "Anna Müller"}, type: "person"}}`. Use inline-form because agate has no DB-id; producer-side adapters omit `match_by`/`on_not_found` so the consumer's defaults apply. |
| `creation_place: ["Berlin"]`               | `events[0].place: {label: {"de": "Berlin"}}` — inline-form. |
| `creation_date_start`, `creation_date_end` | `events[0].date_start`, `events[0].date_end` — keep the existing `0000-00-00`-tolerant string convention. |
| `creation_date_start_ca`, `_end_ca`        | `events[0].date_start_ca`, `events[0].date_end_ca`. |
| `creation_event_details: "..."`            | `events[0].details: "..."`. |
| `scope_and_content: "..."`                 | `notes[]: [{type: "scopecontent", locale: "de", text: "..."}]` — Anton's DB stores these as polymorphic notes with a `note_type_id` (Notetype enum value, `scopecontent = 18`). |
| `extent_text: "..."`                       | `notes[]: [{type: "extent_text", locale: "de", text: "..."}]` — Notetype enum value 11. |
| `internal_note: "..."`                     | `notes[]: [{type: "internal_note", locale: "de", text: "..."}]` — Notetype 42. Anton's UI marks these as private. |
| `object_count: 2`, `object_type: "..."`    | keep at top-level — `additionalProperties: true` on the entry lets these pass through; Anton's importer maps them to the AntonObject's `object_count` / `object_type_id` columns. |

## Per-file mapping

The file-level metadata that agate's PRONOM/ExifTool/NARA-risk pipeline
collects maps cleanly into the v0.1 file schema:

| agate field      | v0.1 target                                                                  |
|------------------|------------------------------------------------------------------------------|
| `name`           | `name` (required).                                                           |
| `file_path`      | `file_path`.                                                                  |
| `mime_type`      | `mime_type` (required).                                                       |
| `md5sum`         | `md5sum` (required, must match `^[a-f0-9]{32}$`).                            |
| `size`           | `size_bytes` (rename for clarity; numeric).                                   |
| `pronom_id`      | `pronom_id`.                                                                  |
| `nara_risk: "Low"` | `nara_risk: "low"` — schema enum is lowercase: `low` / `moderate` / `high` / `unknown`. Producer normalizes case. |
| `nara_action`    | passes through via `additionalProperties: true`; Anton has no first-class column for this yet but stores it under `media.custom_properties`. |
| `modified`       | passes through. agate's `File:FileModifyDate` from ExifTool — Anton ignores it for v0.1, may map to a future `modified_at` field. |
| `exiftool: {...}` | `exiftool` as a free-form object (already in schema as `type: object`). |

### Kept versions and access copy (v0.6)

`File` is always the **master**: the file the consumer keeps, checks and derives from. Two optional fields carry further files of the same object:

| Field | Anton target | Content |
|---|---|---|
| `versions[]`, `role: "original"` | `media_versions` (via `OriginalRegistrar`) | a file kept behind the master, e.g. the file agate received before a conversion; then `format_normalization[].details.original` is `kept` |
| `access_copy` (at most one) | slot of the `web` derivative | the delivered access copy; Anton adopts it or derives its own, per tenant setting |

Each entry: `file_path`, `mime_type`, `md5sum` (required); `name`, `size_bytes`, `pronom_id`, `sha512`, `source` (e.g. E-ARK representation `rep2`) optional. For an E-ARK package the representation with the master function becomes `File`, never a version. `original` is the only role; a consumer rejects a role it does not know instead of skipping it.

**Paths.** `file_path` of a version or access copy is relative to the same content folder as the master's: in a BagIt bag `data/content/`, where `source` is traceability only. In an E-ARK package `source` names the representation the file lies in, and `file_path` is relative to its `data/` folder: `representations/<source>/data/<file_path>`, `rep1` when `source` is absent. Anton verifies the file against that representation's METS and refuses a `source` that names no representation of the package (anton#700).

**Write these fields only to a consumer that reads them.** `File` allows additional properties and a different `version` only yields the warning `schema_version_mismatch`, so an importer before v0.6 drops `versions[]` and `access_copy` without a word, and with them a kept master. Anton reports the format version its importer reads in full on `GET /api/import-format` (`{"reads": "0.6", "schema": "…"}`, same token as the SIP import; an Anton without the endpoint answers 404 and reads 0.5). A producer writes v0.6 fields only when `reads` is 0.6 or later, and v0.5 otherwise. Anton refuses a document whose `version` is newer than `reads`.

### External identifiers on authority references (v0.7)

An inline reference to an actor, place or keyword can carry its identifiers in external registers:

```json
"actor": {
  "label": { "de": "Goethe, Johann Wolfgang" },
  "type": "person",
  "resources": [
    { "provider": "gnd", "provider_id": "118540238" },
    { "provider": "wikidata", "provider_id": "Q5879" }
  ]
}
```

Each entry: `provider` and `provider_id` (required, strings), `url` (optional, http or https). `provider_id` is a string even where it looks like a number. Write `url` where the consumer cannot build the link itself; Anton builds it for `gnd` and `wikidata`.

Anton searches by the identifier first, then by `match_by`. A record found by its label that holds a different identifier of the same provider counts as a namesake, and Anton creates a separate record. A record that lacks the identifier gets it added (anton#814).

**Write this field only to a consumer that reads it.** An importer before v0.7 ignores `resources` and matches by the label alone, which can link the wrong namesake. A producer writes it only when `reads` on `GET /api/import-format` is 0.7 or later.

## Per-entry mapping (Excel-Import side)

Anton's `anton:import file.xlsx --dump-metadata-json` emits the same
wrapper form. Mapping is described in the Anton-Repo's
`anton-import-format-validation` OpenSpec change (`tasks.md` task 7,
`MetadataJsonExporter` service): per-locale-suffixed columns
(`title-de`, `title-fr`) collapse into the multilingual object;
per-event-role columns (`event_creator_actor`, `event_recipient_actor`)
become entries in the `events[]` array; etc.

## Defaults and inheritance

Top-level `defaults` is inherited by every authority spec that omits
`match_by` / `on_not_found`:

```json
{
  "defaults": { "match_by": "label", "on_not_found": "create" },
  "entries": [
    {
      "type": "record",
      "uuid": "...",
      "title": {"de": "..."},
      "events": [
        {
          "type": "creation",
          "actor": {
            "label": {"de": "Anna Müller"},
            "type": "person"
            // inherits match_by: "label", on_not_found: "create"
          }
        }
      ]
    }
  ]
}
```

If `defaults` is omitted, the schema-level fallbacks apply:
`match_by = label`, `on_not_found = create`.

## What producers MUST handle

- **Multilingual wrapping**: even if the source data has only one
  locale, the producer wraps it into `{<locale>: "X"}`. The schema
  rejects bare strings.
- **UUID generation**: every entry needs a UUID. agate already
  generates them; Anton's Excel-Import auto-generates when the row
  doesn't carry one (and persists the new UUID back to the row).
- **Locale-code split**: ISO-639-1 (two letters) for content keys
  (`title`, `label`, note `locale`); ISO-639-2 (three letters) for
  entries' `languages[]` array.
- **Authority normalisation**: free-text actor/place names from the
  source ("Anna Müller, Heinrich Schmidt") need to be split into
  individual inline-form entries. Producer is responsible for the
  split heuristic.

### Actors as descriptors (v0.8)

An actor can stand on an entry in two ways. In `events` it has a role, a date and a place. In `actors` it is a descriptor beside `keywords` and `places`, without any of those. Both take the same references.

```json
"actors": [
  { "label": { "de": "Goethe, Johann Wolfgang" }, "type": "person", "resources": [{ "provider": "gnd", "provider_id": "118540238" }] },
  { "id": 7 }
]
```

**Write this field only to a consumer that reads it.** An importer before v0.8 ignores `actors`, and the descriptors are lost. A producer writes it only when `reads` on `GET /api/import-format` is 0.8 or later.

### Links as proposals (v0.9)

Where a link is a guess rather than a fact, it goes in `suggestions`. The consumer keeps it for a person to decide on: nothing is linked and no authority record created before someone confirms, and there is no threshold above which it happens on its own.

```json
"suggestions": [
  {
    "kind": "actor",
    "reference": { "label": { "de": "Goethe, J. W." } },
    "candidates": [{ "id": 42 }],
    "link_as": "event",
    "event": { "type": "creation", "date_start": "1900-01-01" },
    "confidence": "hoch",
    "evidence": "Passage the proposal rests on",
    "source": "Name of the tool"
  }
]
```

`kind` is `actor`, `place` or `keyword`. `link_as` is `descriptor` by default; `event` is for actors and needs `event`. A proposal made once is not made again on the same entry, also if it was discarded.

**Write this field only to a consumer that reads it.** An importer before v0.9 ignores `suggestions`. A producer writes it only when `reads` on `GET /api/import-format` is 0.9 or later.

### Relations between entities (v0.10)

Typed relations between keywords, actors, places and records go in a top-level `relations` list, beside `entries`. Each relation is written as the consumer stores it: under the type's canonical name, from source to target. A narrower term is therefore a `broader` relation from the narrower to the broader one. An authority end is given like an inline reference on an entry; a record end by `uuid` (or `identifier`). The consumer reads the relations after the entries, so an end may name a record of the same document.

```json
"relations": [
  {
    "name": "broader",
    "source": { "entity": "keyword", "authority": { "uuid": "…", "label": { "de": "Brief" }, "match_by": "uuid", "on_not_found": "create" } },
    "target": { "entity": "keyword", "authority": { "label": { "de": "Schrift" } } },
    "is_primary": true
  },
  {
    "name": "isRelatedTo",
    "source": { "entity": "keyword", "authority": { "label": { "de": "Brief" } } },
    "target": { "entity": "object", "object": { "uuid": "…" } }
  }
]
```

`is_primary` marks the broader term that decides the place in the tree; `position`, `comment`, `label`, `date_text`, `date_start` and `date_end` are optional. A name the consumer does not know is kept as given.

**Write this field only to a consumer that reads it.** An importer before v0.10 ignores `relations`. A producer writes it only when `reads` on `GET /api/import-format` is 0.10 or later.

### Labels of controlled terms (v0.11)

An entry names its object type by the term's name (`"object_type": "Brief"`), a termselect value by taxonomy and name (`term_values[].taxonomy`, `.name`). Where the consumer may lack such a term, list it once in a top-level `terms` list with its labels; the consumer creates a missing term with them and leaves a term it has as it is.

```json
"terms": [
  { "taxonomy": "object_type", "name": "file", "label": { "de": "Mischkonvolut", "en": "File", "fr": "Dossier" } },
  { "taxonomy": "reproduction_terms", "name": "frei", "label": { "de": "frei" } }
]
```

`plural` is optional, like `label` keyed by locale. A name the list does not hold is still a valid reference; the consumer then labels a new term with its name.

**Write this field only to a consumer that reads it.** An importer before v0.11 ignores `terms`. A producer writes it only when `reads` on `GET /api/import-format` is 0.11 or later.

### Protection period, status, detail and location (v0.12)

Four optional fields on an entry, for what an archive keeps about access and custody (anton#897):

```json
"period_of_protection": "30 Jahre",
"status_of_description": "final",
"detail_of_description": "partial",
"location": { "path": ["Magazin 1", "Regal 4", "Fach 2"] }
```

The three terms go by name, as `object_type` does. The consumer looks a name up in its own list and does not create it: the years of a protection period are the archive's own, and a status or detail it does not know is left empty and logged, not made up. `terms` does not apply to them.

`location.path` names the location and its ancestors by their labels, root first, in the producer's first content language. The consumer finds each step under the one before, by its label in any language, and creates the steps it lacks.

**Write these fields only to a consumer that reads them.** An importer before v0.12 ignores them. A producer writes them only when `reads` on `GET /api/import-format` is 0.12 or later. Anton reads them in its native round trip (`anton:export-native` → `anton:import-native`) since Anton v0.133.0; its SIP import does not take them.

### Authority records no entry names (v0.13)

An archive holds keywords, actors and places that no record uses yet, or no longer. The export of a whole archive lists them in a top-level `authorities` list, in the inline form of an entry (anton#932):

```json
"authorities": [
  { "entity": "place", "authority": { "uuid": "…", "label": { "de": "Altdorf" }, "match_by": "uuid", "on_not_found": "create" } }
]
```

What an entry or a relation already names is not repeated here. The consumer finds or creates each record and links it to nothing. The export of a part of an archive leaves the list out.

More fields for the round trip (anton#298):

- On a file: `private_media` (locked or not), `dont_show_in_gallery` and `original_name`, the name it was first delivered under. Write `private_media` for every file, also when it is `false`: left out, it means that the producer does not say.
- On an inline authority: `links`, `[{provider, url}]`, for links that carry no identifier. `resources` stays for identifiers, by which a consumer looks the record up.
- On an inline authority: `unknown: true` for the record that stands for «not known». Every installation has one with a uuid of its own; the consumer takes its own instead of creating a second.

**Write these fields only to a consumer that reads them.** An importer before v0.13 ignores them. A producer writes them only when `reads` on `GET /api/import-format` is 0.13 or later. Anton reads them in its native round trip; its SIP import does not take them.

## What producers MAY skip

- `tenant` (set to `null` or omit entirely if unknown).
- `defaults` (schema-level fallbacks apply).
- `match_by` / `on_not_found` on individual specs (inherits from
  `defaults` or schema-level).
- Empty arrays — `events: []` may be omitted; same for `notes`,
  `keywords`, `places`, `actors`, `suggestions`, `languages`, `files`.
- Optional file-level fields (everything except `name`, `mime_type`,
  `md5sum`).
