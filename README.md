# anton-import-format

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="art/pelikan-dark.png">
    <img src="art/pelikan.png" alt="A pelican, drawn in the style of a wood engraving" width="280">
  </picture>
</p>

[![Test](https://github.com/kraenzle-ritter/anton-import-format/actions/workflows/test.yml/badge.svg)](https://github.com/kraenzle-ritter/anton-import-format/actions/workflows/test.yml)
[![Latest Version](https://img.shields.io/packagist/v/kraenzle-ritter/anton-import-format)](https://packagist.org/packages/kraenzle-ritter/anton-import-format)
[![Downloads](https://img.shields.io/packagist/dt/kraenzle-ritter/anton-import-format)](https://packagist.org/packages/kraenzle-ritter/anton-import-format)
[![GitHub Release](https://img.shields.io/github/v/release/kraenzle-ritter/anton-import-format)](https://github.com/kraenzle-ritter/anton-import-format/releases)
[![License](https://img.shields.io/github/license/kraenzle-ritter/anton-import-format)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue)](https://www.php.net/)

Canonical specification of the formats Anton's importers consume — and a
framework-free PHP Validator for the JSON one.

Anton accepts data in **two input shapes**, and this package is the single
source of truth for both:

| Shape | Carrier | Spec | Validator here |
|---|---|---|---|
| **JSON wrapper** | `metadata.json` | this README + [JSON Schema](schema/) | yes — `Validator` |
| **Tabular (Excel)** | `.xlsx` spreadsheet | [`docs/tabular-format.md`](docs/tabular-format.md) | no (validated in Anton) |

The **JSON wrapper** is used by Anton itself (read-side validation in
`AgateImportHelper`, write-side dump via `anton:import --dump-metadata-json`)
and by external producers (notably [agate](https://github.com/kraenzle-ritter/agate),
the digital-preservation pipeline). The rest of this README documents it and
its `Validator`.

The **tabular (Excel) format** is the flat, column-based shape archivists
author by hand for data migration and bulk cataloguing. It is not JSON, so it
has no schema or validator in this package — but its canonical specification
lives here: [`docs/tabular-format.md`](docs/tabular-format.md).

## Install

This package is distributed via VCS / GitHub. Add the repository entry and
the package as a Composer dependency:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/kraenzle-ritter/anton-import-format"
    }
  ],
  "require": {
    "kraenzle-ritter/anton-import-format": "^0.1"
  }
}
```

## Quickstart

```php
use KraenzleRitter\AntonImportFormat\Validator;

$validator = new Validator();
$result = $validator->validate($metadataJson); // string | array | stdClass

if ($result->valid) {
    // proceed with import
} else {
    foreach ($result->errors as $error) {
        // each error has ->path, ->keyword, ->message
        printf("[%s] %s: %s\n", $error->keyword, $error->path, $error->message);
    }
}
```

`Validator::validate()` returns a `ValidationResult`:

```php
final readonly class ValidationResult {
    public bool $valid;
    /** @var list<ValidationError> */
    public array $errors;

    public function toArray(): array;  // for JSON-serialisation into ImportEvent / pipeline-result payloads
}
```

### Version-aware validation

If you want a structured warning when the document declares a `version`
that does not match the loaded schema's major.minor:

```php
$result = $validator->validateWithVersionWarning($metadataJson);
// $result->errors may include a {path: '/version', keyword: 'schema_version_mismatch', ...} entry.
// $result->valid still reflects only structural validation — the version mismatch is informational.
```

## Schema reference

A document is a top-level wrapper object with these required fields:

```json
{
  "version": "0.1",
  "tenant": "<anton-tenant-slug>",
  "generator": "<producer@version>",
  "defaults": { "match_by": "label", "on_not_found": "create" },
  "entries": [ ... ]
}
```

### Entries

Each entry is a `collection` or `record` and includes (among others):

- `uuid` (required) — UUID of the AntonObject. Primary identifier across
  the import; works even before DB ids exist.
- `type` — `"collection"` or `"record"`.
- `level_of_description` — ISAD(G) level: `collection`, `recordgroup`,
  `fonds`, `series`, `class`, `file`, `item`.
- `identifier` — archival signature (e.g. `KBA 1.1.1`).
- `title` — multilingual object: `{de: "...", fr: "...", en: "..."}`.
  Keys MUST be ISO-639-1 two-letter codes.
- `parent` — object reference: `{uuid: "..."}` (preferred), or
  `{identifier: "..."}` / `{id: 42}` for already-persisted parents.
- `events`, `notes`, `keywords`, `places`, `actors`, `languages` — see below. `actors` (v0.8) are actors as descriptors, without date or place; with a date or a role they go in `events`. `suggestions` (v0.9) are links proposed for a person to decide on, not facts.
- `files` — only on `record` entries. Each file has at minimum
  `name`, `mime_type`, `md5sum`.

### Relations

`relations` (v0.10), beside `entries`: typed relations between keywords, actors, places and records, such as broader terms or «see also». Each has a `name`, a `source` and a `target`; an end is `{entity, authority}` for an authority record or `{entity: "object", object}` for a record. See [docs/producers.md](docs/producers.md#relations-between-entities-v010).

### Terms

`terms` (v0.11), beside `entries`: the labels of the controlled terms that entries name by taxonomy and name, the object type (`object_type`) and termselect values (`term_values`). Each has `taxonomy` and `name`, optionally `label` and `plural` per locale. See [docs/producers.md](docs/producers.md#labels-of-controlled-terms-v011).

### Protection period, status, detail and location

`period_of_protection`, `status_of_description`, `detail_of_description` (v0.12) on an entry: the name of a term in the consumer's list, looked up and not created. `location` (v0.12): `{path: [...]}`, the labels of the location and its ancestors, root first; missing steps are created. See [docs/producers.md](docs/producers.md#protection-period-status-detail-and-location-v012).

### Authority records no entry names

`authorities` (v0.13), beside `entries`: keywords, actors and places that neither an entry nor a relation names, each `{entity, authority}`. Only for the export of a whole archive. See [docs/producers.md](docs/producers.md#authority-records-no-entry-names-v013).

### References to other AntonObjects

Use `parent` or any other object-reference slot with the resolution order
**uuid > identifier > id**:

```json
"parent": { "uuid": "0193e8f7-..." }            // preferred (always works)
"parent": { "identifier": "KBA 1" }              // works if parent in DB
"parent": { "id": 42 }                           // works if parent in DB
```

### Authority references (Actor, Place, Keyword)

Two mutually-exclusive forms:

```json
// id-form: existing DB record
"actor": { "id": 42 }

// inline-form: match-or-create with explicit policy
"actor": {
  "label":    { "de": "Anna Müller" },
  "type":     "person",
  "match_by": "label",
  "on_not_found": "create"
}
```

`match_by` enum: `label` (any locale), `label.de`, `label.fr`, `label.en`,
`label.it`, `alternative_names`.

`on_not_found` enum: `create`, `error`, `skip`.

Both default from the wrapper's `defaults` object; per-spec values override.

An inline reference can also carry external identifiers, which a consumer searches by before `match_by` (v0.7, see `docs/producers.md`):

```json
"resources": [{ "provider": "gnd", "provider_id": "118540238" }]
```

### Multilingual content

Keys are ISO-639-1 two-letter codes (`de`, `fr`, `en`, `it`). The
`languages[]` array on entries uses ISO-639-2 three-letter codes (`ger`,
`fre`, `eng`, `lat`) — matching Anton's `languages.name` column.

### Files

Files are nested inside record entries (1:N):

```json
"files": [
  {
    "name":       "brief.pdf",
    "mime_type":  "application/pdf",
    "md5sum":     "5d41402abc4b2a76b9719d911017c592",
    "size_bytes": 20697,
    "pronom_id":  "fmt/14",
    "nara_risk":  "low"
  }
]
```

`md5sum` is required and must match `^[a-f0-9]{32}$`. `nara_risk` enum:
`low`, `moderate`, `high`, `unknown`.

## Version policy

- `0.x.y` releases may break across both `y` (point) and `x` (minor)
  while the schema iterates.
- `1.0.0` will be the first stability commitment — breaking changes from
  then on require a major bump.
- Consumers should pin `^0.1` while the schema is in 0.x.

## Test fixtures

Under `tests/Fixtures/`:

- `valid/minimal.json` — smallest valid document.
- `valid/full.json` — exercises every schema feature.
- `broken/*.json` — intentionally-broken cases, each pinning the
  validator's error reporting against regression.
- `agate-target/folder-input.json` — the v0.1 form that agate's
  `CreateMetadataJsonStep` should emit *after* migration. Companion
  to `legacy-agate-output/folder-input.json` (pre-restructure).
- `legacy-agate-output/*.json` — read-only snapshots of agate's
  pre-restructure emit. **Not validated** against the current
  schema; kept as migration baseline.

## Producer mapping

If you're emitting `metadata.json` from a producer (agate's
`CreateMetadataJsonStep`, Anton's Excel-Import dump, anything new),
read [`docs/producers.md`](docs/producers.md). It maps the
producer-side flat fields (e.g. agate's `parent_uuid`,
`creation_actors`, `scope_and_content`) to the v0.1 wrapper shape.

## Development

```bash
composer install
composer test       # PHPUnit
composer analyse    # PHPStan level 8
```

## Consumers

- [Anton](https://github.com/kraenzle-ritter/anton) — read-side validation
  in `AgateImportHelper`, write-side dump option in `anton:import`.
- [agate](https://github.com/kraenzle-ritter/agate) — pipeline emits
  this shape in `CreateMetadataJsonStep` and validates pre-finalize via
  `ValidateInitializedStep`.

## License

MIT — see [LICENSE](LICENSE).
