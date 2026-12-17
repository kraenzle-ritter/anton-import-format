# Changelog

## v0.13.0 — authority records no entry names (2026-12-17)

Additive minor: an optional top-level `authorities` list beside `entries`. Anton's export of a whole archive carried an actor, a place or a keyword only where a record or a relation names it; the unused ones were lost with their notes and identifiers (anton#932). Declares besides what the native round trip carries of files and links since anton#298.

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.13 drops the fields through `additionalProperties`, and with `private_media` the lock of a file. Producers write them only to a consumer that reports it reads v0.13 (see `docs/producers.md`).

### Added

- **`authorities`** at the top level, `$defs/AuthorityRecord`: `entity` (`keyword`, `actor`, `place`) and `authority` (the inline form) required.
- **`private_media`**, **`dont_show_in_gallery`** (boolean) and **`original_name`** on `File`. A missing `private_media` means unknown, not open.
- **`links`** on inline authority specs, `$defs/AuthorityLink`: `url` required, `provider` optional.
- **`unknown`** (boolean) on inline authority specs: the record stands for «not known»; a consumer takes its own.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.13`.
- `ValidatorTest`: the new fields, ten malformed ones.

## v0.12.0 — protection period, status, detail and location (2026-12-04)

Additive minor: four optional fields on entries. `period_of_protection`, `status_of_description` and `detail_of_description` name a term by its name; `location` names a location by the labels of its path, root first. Anton's native round trip lost them until Anton v0.133.0, which carries them; this version declares what it writes (anton#897).

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.12 drops the fields through `additionalProperties`. Producers write them only to a consumer that reports it reads v0.12 (see `docs/producers.md`).

### Added

- **`period_of_protection`**, **`status_of_description`**, **`detail_of_description`** on `CollectionEntry` and `RecordEntry`: a non-empty string, the term's name. The consumer looks it up and does not create it.
- **`location`** on both entries, `$defs/Location`: `path` required, a non-empty list of non-empty labels, root first.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.12`.
- `ValidatorTest`: the four fields on a record and a collection, eight malformed ones.

## v0.11.0 — labels of controlled terms (2026-11-21)

Additive minor: `object_type` declared on entries, and an optional top-level `terms` list beside `entries`. Entries name a controlled term by taxonomy and name (`object_type`, `term_values`); `terms` carries its labels, so a consumer that lacks the term creates it labelled as the producer had it, translations and plurals included. Without it, Anton's native round trip into a fresh installation labelled a missing object type with its bare name (anton#861).

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.11 drops `terms` through `additionalProperties`. Producers write it only to a consumer that reports it reads v0.11 (see `docs/producers.md`). `object_type` itself is unchanged: it travelled undeclared since v0.3.

### Added

- **`terms`** at the top level, `$defs/Term` (`taxonomy`, `name` required; optional `label`, `plural` as `MultilingualString`).
- **`object_type`** declared on `CollectionEntry` and `RecordEntry`: a non-empty string, the term's name.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.11`.
- `ValidatorTest`: valid terms, five malformed ones, an empty object type.

## v0.10.0 — relations between entities (2026-11-08)

Additive minor: an optional top-level `relations` list, beside `entries`. It carries typed relations between keywords, actors, places and records as Anton stores them: broader and narrower terms, «see also», and the other types of `kraenzle-ritter/entity-relations`. With it Anton's native round-trip keeps them (anton#706).

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.10 drops the list through `additionalProperties`. Producers write it only to a consumer that reports it reads v0.10 (see `docs/producers.md`).

### Added

- **`relations`** at the top level, `$defs/Relation` (`name`, `source`, `target` required; optional `is_primary`, `position`, `comment`, `label`, `date_text`, `date_start`, `date_end`) and `$defs/RelationEnd` (`entity` with either an inline `authority` for keywords, actors and places, or an `object` reference for records).
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.10`.
- `ValidatorTest`: three valid relations, ten malformed ones.

## v0.9.0 — links as proposals (2026-11-06)

Additive minor: an optional `suggestions` list on entries. It carries links proposed for a person to decide on, not facts: a consumer keeps them and links nothing, and creates no authority record, before someone confirms (anton#819).

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.9 drops the field through `additionalProperties`. Producers write it only to a consumer that reports it reads v0.9 (see `docs/producers.md`).

### Added

- **`suggestions`** on `CollectionEntry` and `RecordEntry`, `$defs/Suggestion`: `kind` and `reference` required; optional `candidates`, `link_as` (`descriptor`, or `event` for actors, with `event`), `confidence`, `evidence`, `source`.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.9`.
- `ValidatorTest`: valid proposals, seven malformed ones.

## v0.8.0 — actors as descriptors (2026-11-06)

Additive minor: an optional `actors` list on entries, an `AuthorityReference[]` like `keywords` and `places`. It carries an actor without date or place. An actor with a date or a role still goes in `events` (anton#825).

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.8 drops the field through `additionalProperties`. Producers write it only to a consumer that reports it reads v0.8 (see `docs/producers.md`).

### Added

- **`actors`** on `CollectionEntry` and `RecordEntry`.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.8`.
- `ValidatorTest`: valid on both kinds of entry, malformed references invalid.

## v0.7.0 — external identifiers on authority references (2026-11-05)

Additive minor: an optional `resources` list on inline authority specs, so a producer can name an actor, place or keyword by its GND or Wikidata entry and not only by its label. Anton's importer searches by the identifier before `match_by` (anton#814).

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.7 drops the field through `additionalProperties`, and the reference falls back to the label. Producers write it only to a consumer that reports it reads v0.7 (see `docs/producers.md`).

**Stricter for documents that already carried the field.** It used to pass unchecked; now it is shape-checked whatever `version` a document declares. A numeric `provider_id` or a `url` that is not http(s) is invalid.

### Added

- **`resources`** on `AuthorityInlineSpec`: a list of `AuthorityResource` entries. The id-form of a reference takes no `resources`.
- `$defs/AuthorityResource`: `provider` and `provider_id` required (non-blank strings), `url` optional (http or https).
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.7`.
- `ValidatorTest`: two valid cases, eight malformed `resources`, one id-form with `resources`.

## v0.6.0 — kept versions and access copy (2026-10-21)

Additive minor: two optional fields on `File`, so a producer can deliver more than the master for one object (#3). `File` stays the master. Anton's importer reads them with anton#700; agate writes them with agate#15.

**Not silently backward-compatible on the consumer side.** An importer that does not read v0.6 drops both fields through `additionalProperties`, and with them a kept original. Producers write them only to a consumer that reports it reads v0.6 (see `docs/producers.md`).

### Added

- **`versions`** on `File`: a list of `FileVersion` entries, files kept behind the master. `role` is required; the only value is `original` (the file before a conversion or migration). Anton stores them in `media_versions`.
- **`access_copy`** on `File`: at most one `FileCopy`, the delivered access copy. Anton puts it in the slot of the `web` derivative or derives its own.
- `$defs/FileCopy` (`file_path`, `mime_type`, `md5sum` required; `name`, `sha512`, `size_bytes`, `pronom_id`, `source` optional) and `$defs/FileVersion` (`FileCopy` plus `role`).
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.6`.
- `ValidatorTest`: two valid and five invalid cases.

## v0.5.0 — format normalization on files (2026-10-15)

Additive minor: an optional `format_normalization` list on `File`, so a
producer that applies the format rules of `kraenzle-ritter/format-policy`
before delivery (agate, agate#9) can say what it did to each file. Anton turns
every entry into a `format-normalization` medium event, which keeps the
checksum of the file the producer received on record (anton#654).
Backward-compatible: documents without the field validate unchanged, and agate
documents that already carried it (through `additionalProperties`) now have it
shape-checked.

### Added

- **`format_normalization`** on `File`: a list of `FormatNormalization`
  entries, one per rule that applied, `{ rule, status, phase, details }`.
  `status` is `ok` (converted), `failed` or `info` (received file kept).
  `md5sum` on the file is the checksum after the conversion; the received
  file's is in `details.before`.
- `$defs/FormatNormalization` and `$defs/FileFixity` (`md5`, `sha512`, `size`,
  `pronom`, `mime` for `details.before` and `details.after`).
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.5`.
- `ValidatorTest`: one valid and three invalid normalization entries.

## v0.4.0 — portable authority identity (2026-07-08)

Additive minor: an optional `uuid` (and `match_by: "uuid"`) on inline authority
specs, so actors/places/keywords carry a **portable stable identity**. A
round-trip re-anchors an authority by uuid instead of collapsing distinct
same-label records (anton#231, rdf-bundle-reimport). Backward-compatible —
pre-v0.4 documents and label-matching producers (agate) validate unchanged.

### Added

- **`uuid`** on `AuthorityInlineSpec` — the authority's portable stable id.
- **`match_by: "uuid"`** in the `MatchBy` enum — match on the uuid and create
  the record with it when absent.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.4`.
- `ValidatorTest::test_inline_authority_with_uuid_is_valid` + `SchemaTest`
  version pin.

## v0.3.0 — round-trip fidelity fields (2026-07-08)

Additive minor: optional fields so an **Anton-native export can be re-imported
losslessly** (consumer: anton `rdf-bundle-reimport`, relates to anton#231).
Backward-compatible — pre-v0.3 documents and external producers (agate) that
omit the new fields continue to validate; `additionalProperties` was already
open, this makes the fields first-class and shape-checked.

### Added

- **`formset_id`** on Collection/Record entries — which ObjectForm/Objectformtype
  produced the record (governs which fields exist).
- **`term_values[]`** on entries — termselect values (`object_term_values`), each
  `{ antonfield, (term_id | taxonomy+name) }`. New `TermValue` `$def` requires a
  term reference (`term_id` or `name`).
- **`_raw`** on entries — opaque snapshot of exact pre-transform column values for
  byte-fidelity restore; non-Anton producers SHOULD omit.
- **`notes`** on `AuthorityInlineSpec` — notes on the authority record itself
  (actor/place/keyword biographies), reusing the object `Note` shape.
- **Media identity on `File`** — `collection_name`, `file_name`,
  `generated_conversions`, `av_duration_seconds`.
- `SchemaLoader::SCHEMA_ID` and the schema `$id` bumped to `0.3`.
- 3 new `ValidatorTest` cases (fidelity fields valid, inline-authority notes
  valid, term_value without a term reference fails) + `SchemaTest` version pin.

### Why

The A+ RDF bundle publishes a lossy CIDOC/RiC graph; a faithful re-import needs
the Anton-native identity/structure the graph drops. Carrying it in the one
canonical format (rather than a private sidecar) keeps a single source of truth.

## v0.2.1 — Note.tracks for time-stamped media content (2026-05-15)

Additive patch: optional `tracks` array on `Note`. Producers MAY omit;
consumers MUST treat as additive. Pre-tracks Notes remain valid.

### Added

- **`Note.tracks`** — optional array of `{timestamp, content}` objects.
  Timecode format is producer-defined (typical: `HH:MM:SS` or
  `HH:MM:SS.mmm`); consumers SHOULD treat as opaque text. Both fields
  are required and must be non-empty strings.
- 4 new `ValidatorTest` cases pinning the contract:
  `test_note_without_tracks_is_valid`,
  `test_note_with_tracks_is_valid`,
  `test_note_with_malformed_track_item_fails` (missing `content`),
  `test_note_with_empty_track_string_fails` (empty `timestamp`).

### Why

Foundation for Anton's KI-Erschliessung change (`add-ai-assisted-description`):
the existing `Notetype::movie_content` workflow stores per-scene
descriptions one-row-per-timestamp. To round-trip movie descriptions
through the import-format (so agate/AI-pipelines can emit them and
Anton can re-import them), the time-stamped structure had to make it
into the wire-level Note schema. Used initially by AI-generated
movie/audio transcripts; mapping into Anton's existing per-row
`movie_content` storage stays an importer detail.

### Compatibility

- **Backward**: pre-v0.2.1 documents without `tracks` validate
  unchanged.
- **Forward**: a v0.2.1 document with `tracks` validates against the
  v0.2.0 schema too, because `additionalProperties: true` is set on
  `Note` — the new field passes through as unknown. Consumers that
  want to enforce the structure must load the v0.2.1 schema.

## v0.2.0 — NARA category enum (2026-05-10)

Additive minor: optional `nara_category` field on `RecordEntry` and `File`.
Pre-v0.2 documents continue to validate (no required field added).

### Added

- **`$defs/NaraCategory`** — string enum covering NARA's 16 file-format categories: Audio, Video, Cinema, StillImage, Geospatial, NavCharts, DesignVector, Textual, Spreadsheets, Presentation, Code, Email, Web, Databases, StructuredData, Calendars.
- **`RecordEntry.nara_category`** — optional, references `NaraCategory`. Used by the consumer (Anton) to map to its tenant `object_types` taxonomy. Producers (notably agate) emit the raw NARA category and stop carrying Anton-internal labels.
- **`File.nara_category`** — same enum, optional, alongside the existing `nara_risk`. Lets per-file categorization survive into Anton's media records.
- **`tests/Fixtures/valid/with-nara-category.json`** — schema-valid example with `nara_category` populated on a record entry and two file rows.
- **`tests/Fixtures/broken/unknown-nara-category.json`** — confirms an off-list value (`Banana`) is rejected by the enum.

### Changed

- **`$id` and `SchemaLoader::SCHEMA_ID`** bumped to `0.2`. Schema document `description` updated to reflect the additive change.
- **`SchemaTest::test_schema_version_helper_returns_major_minor`** asserts `'0.2'`.
- **`ValidatorTest::test_no_version_warning_when_versions_match`** now uses `version: '0.2'`.

### Why

Producer-side hardcoded mapping of NARA-category-to-Anton-vocabulary is a layer violation: the producer ends up knowing the consumer's per-tenant taxonomy. This release moves the contract: producers emit NARA-standard categories, Anton owns the resolution to its own (potentially per-tenant) `object_types`. See anton#199 for the full rationale and Anton-side OpenSpec at `openspec/changes/nara-object-type-mapping/` in the anton repo.

### Compatibility

- **Backward**: pre-v0.2 documents that don't emit `nara_category` validate unchanged. The schema's top-level `version` field is a pattern (`^[0-9]+\.[0-9]+$`), not a hard-coded string, so a v0.1 document still passes structural validation against v0.2.
- **Forward**: a v0.2 document with `nara_category` will fail validation against the v0.1 schema (the field was undefined and `additionalProperties: true` was set on the entry — actually, additive fields don't reject in v0.1's permissive base — but the enum constraint is only enforced when v0.2 schema is loaded). Producers should target v0.2 once the consumer wiring lands.

## v0.1.0 — Initial release (2026-05-03)

### Pre-tag refinements (2026-05-03 evening)

After the initial main push, two cross-repo issues from agate's side
prompted the following adjustments before the v0.1.0 tag:

- **`Validator::validate()` returns `ValidationResult`**, a
  `final readonly` value object with a `valid: bool` flag and an
  `errors: list<ValidationError>` array (instead of a flat
  `array<int, array{...}>`). Aligns with agate's existing wiring and
  the sibling-package convention (`puidentify`, `nara-risk`).
  Self-documenting `if (! $result->valid)` instead of
  `count($errors) === 0`.
- **`tenant` is optional** at the top level (and nullable). Producer
  pipelines that don't know the target Anton tenant (notably agate)
  may omit it; Anton's importer overrides with `setting('slug')`
  regardless.
- **New `docs/producers.md`** — concrete field-by-field mapping guide
  for agate's pre-restructure emit (`parent_uuid`, `creation_*`,
  `scope_and_content`, …) to v0.1 wrapper shape.
- **New `tests/Fixtures/agate-target/folder-input.json`** — schema-valid
  reference for what agate's `CreateMetadataJsonStep` should emit
  after its restructure. Companion to the read-only
  `legacy-agate-output/` snapshots.

### Initial release contents

First public release of the canonical Anton-import format.

### Schema (`schema/anton-import.schema.json`)

- Top-level wrapper with `version`, `tenant`, `generator`, optional
  `defaults`, and `entries[]`.
- ObjectReference: `uuid` (primary), `identifier`, or `id`. Resolution
  order documented; SIP/Directory imports rely on UUID-only.
- Multilingual content fields keyed by ISO-639-1 two-letter codes
  (`title`, authority `label`, note locale).
- Authorities (Actor / Place / Keyword): id-form (`{id: N}`) OR
  inline-form (`{label, type?, match_by?, on_not_found?, ...}`),
  mutually exclusive.
- `match_by` enum: `label`, `label.de`, `label.fr`, `label.en`,
  `label.it`, `alternative_names`.
- `on_not_found` enum: `create`, `error`, `skip`.
- Top-level `defaults` block; per-spec overrides allowed.
- `files[]` nested in record entries; required `name`, `mime_type`,
  `md5sum`.
- `languages[]` array uses ISO-639-2 three-letter codes.
- `additionalProperties: true` on the base schema (forward-compatible).

### Validator (`src/Validator.php`)

- Framework-free, accepts `string | array | stdClass`.
- Returns a list of structured errors (`{path, keyword, message}`);
  empty list = valid.
- No exceptions for validation failures (only for malformed JSON
  string input or unreadable schema file).
- Optional `validateWithVersionWarning()` adds a structured warning
  when the document's `version` doesn't match the loaded schema.

### Tests

- 20 PHPUnit tests, 98 assertions covering happy-path fixtures
  (minimal, full) and intentionally-broken fixtures (8 cases:
  missing version, bare-string title, mixed authority form,
  locale-code mismatches, file without md5sum, empty parent ref,
  unknown on_not_found enum value).

### Stability

`0.x.y` may break across point and minor releases. Consumers should
pin `^0.1`. `1.0.0` will be the first stability commitment.
