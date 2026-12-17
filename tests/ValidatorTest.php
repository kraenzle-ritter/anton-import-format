<?php

declare(strict_types=1);

namespace KraenzleRitter\AntonImportFormat\Tests;

use KraenzleRitter\AntonImportFormat\ValidationError;
use KraenzleRitter\AntonImportFormat\ValidationResult;
use KraenzleRitter\AntonImportFormat\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    public function test_accepts_string_input(): void
    {
        $json = '{"version":"0.1","tenant":"x","generator":"y","entries":[]}';
        $result = $this->validator->validate($json);
        $this->assertTrue($result->valid);
        $this->assertSame([], $result->errors);
    }

    public function test_accepts_array_input(): void
    {
        $arr = ['version' => '0.1', 'tenant' => 'x', 'generator' => 'y', 'entries' => []];
        $this->assertTrue($this->validator->validate($arr)->valid);
    }

    public function test_accepts_stdclass_input(): void
    {
        $obj = json_decode('{"version":"0.1","tenant":"x","generator":"y","entries":[]}', false);
        $this->assertNotNull($obj);
        $this->assertTrue($this->validator->validate($obj)->valid);
    }

    public function test_returns_invalid_result_with_structured_errors_on_failure(): void
    {
        $result = $this->validator->validate(['tenant' => 'x']);

        $this->assertInstanceOf(ValidationResult::class, $result);
        $this->assertFalse($result->valid);
        $this->assertNotEmpty($result->errors);
        foreach ($result->errors as $error) {
            $this->assertInstanceOf(ValidationError::class, $error);
            $this->assertNotSame('', $error->path);
            $this->assertNotSame('', $error->keyword);
            $this->assertNotSame('', $error->message);
        }
    }

    public function test_validation_error_serialises_to_array(): void
    {
        $result = $this->validator->validate(['tenant' => 'x']);
        $first = $result->errors[0];

        $arr = $first->toArray();
        $this->assertArrayHasKey('path', $arr);
        $this->assertArrayHasKey('keyword', $arr);
        $this->assertArrayHasKey('message', $arr);
    }

    public function test_validation_result_serialises_to_array(): void
    {
        $result = $this->validator->validate(['tenant' => 'x']);
        $arr = $result->toArray();

        $this->assertArrayHasKey('valid', $arr);
        $this->assertArrayHasKey('errors', $arr);
        $this->assertFalse($arr['valid']);
        $this->assertNotEmpty($arr['errors']);
        $this->assertArrayHasKey('path', $arr['errors'][0]);
    }

    public function test_does_not_throw_on_validation_failure(): void
    {
        $result = $this->validator->validate(['version' => 'invalid-version-pattern']);
        $this->assertFalse($result->valid);
        $this->assertNotEmpty($result->errors);
    }

    public function test_throws_jsonexception_on_malformed_string(): void
    {
        $this->expectException(\JsonException::class);
        $this->validator->validate('{not valid json');
    }

    public function test_version_warning_when_declared_does_not_match_loaded(): void
    {
        $result = $this->validator->validateWithVersionWarning([
            'version' => '0.99',
            'tenant' => 'x',
            'generator' => 'y',
            'entries' => [],
        ]);

        $this->assertTrue($result->valid, 'Structural validation should pass; only the version warning is appended.');
        $this->assertCount(1, $result->errors);
        $this->assertSame('/version', $result->errors[0]->path);
        $this->assertSame('schema_version_mismatch', $result->errors[0]->keyword);
        $this->assertStringContainsString('0.99', $result->errors[0]->message);
    }

    public function test_no_version_warning_when_versions_match(): void
    {
        $result = $this->validator->validateWithVersionWarning([
            'version' => '0.13',
            'tenant' => 'x',
            'generator' => 'y',
            'entries' => [],
        ]);

        $this->assertTrue($result->valid);
        $this->assertSame([], $result->errors);
    }

    /**
     * v0.4 — inline authority specs may carry a portable `uuid` and
     * `match_by: "uuid"` for stable-identity round-trips. Additive/optional.
     */
    public function test_inline_authority_with_uuid_is_valid(): void
    {
        $result = $this->validator->validate([
            'version' => '0.4',
            'tenant' => 'x',
            'generator' => 'anton-native@1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '44444444-4444-4444-4444-444444444444',
                    'title' => ['de' => 'Mit Akteur-uuid'],
                    'events' => [
                        [
                            'type' => 'creation',
                            'actor' => [
                                'uuid' => '55555555-5555-5555-5555-555555555555',
                                'label' => ['de' => 'Meret Oppenheim'],
                                'match_by' => 'uuid',
                                'on_not_found' => 'create',
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    /**
     * @return array<string, mixed>
     */
    private function documentWithSuggestion(mixed $suggestion): array
    {
        return [
            'version' => '0.9',
            'tenant' => null,
            'generator' => 'agate@0.1.0',
            'entries' => [
                ['type' => 'record', 'uuid' => '88888888-8888-8888-8888-888888888883', 'title' => ['de' => 'Brief'], 'suggestions' => [$suggestion]],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function documentWithRelation(mixed $relation): array
    {
        return [
            'version' => '0.10',
            'tenant' => null,
            'generator' => 'anton@0.124.0',
            'entries' => [],
            'relations' => [$relation],
        ];
    }

    /**
     * @param  list<mixed>  $terms
     * @return array<string, mixed>
     */
    private function documentWithTerms(array $terms, string $objectType = 'Brief'): array
    {
        return [
            'version' => '0.11',
            'tenant' => null,
            'generator' => 'anton@0.129.0',
            'entries' => [[
                'uuid' => '88888888-8888-8888-8888-888888888881',
                'type' => 'record',
                'title' => ['de' => 'Ein Brief'],
                'object_type' => $objectType,
                'term_values' => [['antonfield' => 'object.reproduction', 'taxonomy' => 'reproduction_terms', 'name' => 'frei']],
            ]],
            'terms' => $terms,
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function documentWithAccessFields(array $fields, string $type = 'record'): array
    {
        return [
            'version' => '0.12',
            'tenant' => null,
            'generator' => 'anton@0.134.0',
            'entries' => [[
                'uuid' => '99999999-9999-9999-9999-999999999991',
                'type' => $type,
                'title' => ['de' => 'Akten'],
                ...$fields,
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function documentOfWholeArchive(array $fields): array
    {
        return ['version' => '0.13', 'tenant' => null, 'generator' => 'anton@0.140.0', 'entries' => [], ...$fields];
    }

    /**
     * v0.13 — authority records no entry names (anton#932), and what the
     * round trip carries of files and links (anton#298).
     */
    public function test_authorities_beside_the_entries_are_valid(): void
    {
        $result = $this->validator->validate($this->documentOfWholeArchive([
            'authorities' => [
                ['entity' => 'place', 'authority' => ['label' => ['de' => 'Altdorf'], 'uuid' => '55555555-5555-5555-5555-555555555555', 'match_by' => 'uuid']],
                ['entity' => 'keyword', 'authority' => ['label' => ['de' => 'Negativ']]],
                ['entity' => 'actor', 'authority' => ['label' => ['de' => 'unbekannt'], 'unknown' => true]],
                ['entity' => 'actor', 'authority' => ['label' => ['de' => 'Muster, Anna'], 'links' => [
                    ['provider' => 'wikipedia-de', 'url' => 'https://de.wikipedia.org/wiki/Anna_Muster'],
                    ['url' => 'http://example.org/anna'],
                ]]],
            ],
            'entries' => [[
                'uuid' => '99999999-9999-9999-9999-999999999991', 'type' => 'record', 'title' => ['de' => 'Plan'],
                'files' => [['name' => 'q_1-0001', 'mime_type' => 'image/tiff', 'md5sum' => str_repeat('a', 32), 'private_media' => false, 'dont_show_in_gallery' => true, 'original_name' => 'IMG_0012.tif']],
            ]],
        ]));

        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    /**
     * @dataProvider malformedWholeArchives
     *
     * @param  array<string, mixed>  $fields
     */
    public function test_malformed_authorities_links_and_file_marks_are_invalid(array $fields): void
    {
        $this->assertFalse($this->validator->validate($this->documentOfWholeArchive($fields))->valid);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function malformedWholeArchives(): array
    {
        $named = fn (array $more): array => ['authorities' => [['entity' => 'actor', 'authority' => ['label' => ['de' => 'Muster, Anna']] + $more]]];
        $file = fn (array $more): array => ['entries' => [[
            'uuid' => '99999999-9999-9999-9999-999999999991', 'type' => 'record', 'title' => ['de' => 'Plan'],
            'files' => [['name' => 'a', 'mime_type' => 'image/tiff', 'md5sum' => str_repeat('a', 32)] + $more],
        ]]];

        return [
            'no list' => [['authorities' => ['entity' => 'actor']]],
            'a record is no authority' => [['authorities' => [['entity' => 'object', 'authority' => ['label' => ['de' => 'x']]]]]],
            'without its entity' => [['authorities' => [['authority' => ['label' => ['de' => 'x']]]]]],
            'without the authority' => [['authorities' => [['entity' => 'actor']]]],
            'by id' => [['authorities' => [['entity' => 'actor', 'authority' => ['id' => 4]]]]],
            'a link without an address' => [$named(['links' => [['provider' => 'wikipedia-de']]])],
            'a link that is none' => [$named(['links' => [['url' => 'javascript:alert(1)']]])],
            'unknown that is no yes or no' => [$named(['unknown' => 'vielleicht'])],
            'a lock that is no yes or no' => [$file(['private_media' => 'ja'])],
            'an empty original name' => [$file(['original_name' => ''])],
        ];
    }

    /**
     * v0.12 — protection period, status, detail and location (anton#897).
     */
    public function test_access_status_and_location_are_valid(): void
    {
        $fields = [
            'period_of_protection' => '30 Jahre',
            'status_of_description' => 'final',
            'detail_of_description' => 'partial',
            'location' => ['path' => ['Magazin 1', 'Regal 4', 'Fach 2']],
        ];

        foreach (['record', 'collection'] as $type) {
            $result = $this->validator->validate($this->documentWithAccessFields($fields, $type));

            $this->assertTrue($result->valid, $type.': '.json_encode($result->toArray()));
        }
    }

    /**
     * @dataProvider malformedAccessFieldProvider
     *
     * @param  array<string, mixed>  $fields
     */
    public function test_malformed_access_status_and_location_are_invalid(array $fields): void
    {
        $this->assertFalse($this->validator->validate($this->documentWithAccessFields($fields))->valid);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function malformedAccessFieldProvider(): iterable
    {
        yield 'empty protection period' => [['period_of_protection' => '']];
        yield 'protection period as an id' => [['period_of_protection' => 3]];
        yield 'empty status' => [['status_of_description' => '']];
        yield 'detail as an object' => [['detail_of_description' => ['name' => 'partial']]];
        yield 'location as text' => [['location' => 'Magazin 1']];
        yield 'location without a path' => [['location' => ['label' => 'Magazin 1']]];
        yield 'location with an empty path' => [['location' => ['path' => []]]];
        yield 'location with an empty step' => [['location' => ['path' => ['Magazin 1', '']]]];
    }

    /**
     * v0.11 — labels of the controlled terms (anton#861).
     */
    public function test_terms_are_valid(): void
    {
        $result = $this->validator->validate($this->documentWithTerms([
            ['taxonomy' => 'object_type', 'name' => 'Brief', 'label' => ['de' => 'Brief', 'en' => 'Letter'], 'plural' => ['de' => 'Briefe']],
            ['taxonomy' => 'reproduction_terms', 'name' => 'frei'],
        ]));

        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    /**
     * @dataProvider malformedTermProvider
     */
    public function test_malformed_terms_are_invalid(mixed $term): void
    {
        $this->assertFalse($this->validator->validate($this->documentWithTerms([$term]))->valid);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function malformedTermProvider(): iterable
    {
        yield 'no taxonomy' => [['name' => 'Brief']];
        yield 'no name' => [['taxonomy' => 'object_type']];
        yield 'empty name' => [['taxonomy' => 'object_type', 'name' => '']];
        yield 'label as text' => [['taxonomy' => 'object_type', 'name' => 'Brief', 'label' => 'Brief']];
        yield 'label keyed by a long locale' => [['taxonomy' => 'object_type', 'name' => 'Brief', 'label' => ['deu' => 'Brief']]];
    }

    public function test_an_empty_object_type_is_invalid(): void
    {
        $this->assertFalse($this->validator->validate($this->documentWithTerms([], ''))->valid);
    }

    /**
     * v0.10 — relations between entities (anton#706).
     */
    public function test_relations_are_valid(): void
    {
        $letter = ['entity' => 'keyword', 'authority' => ['uuid' => '11111111-1111-1111-1111-111111111111', 'label' => ['de' => 'Brief'], 'match_by' => 'uuid', 'on_not_found' => 'create']];
        $writing = ['entity' => 'keyword', 'authority' => ['label' => ['de' => 'Schrift']]];

        foreach ([
            ['name' => 'broader', 'source' => $letter, 'target' => $writing, 'is_primary' => true],
            ['name' => 'isRelatedTo', 'source' => $letter, 'target' => ['entity' => 'object', 'object' => ['uuid' => '88888888-8888-8888-8888-888888888883']], 'comment' => null, 'position' => null],
            ['name' => 'livedIn', 'source' => ['entity' => 'actor', 'authority' => ['label' => ['de' => 'Goethe']]], 'target' => ['entity' => 'place', 'authority' => ['label' => ['de' => 'Weimar']]], 'date_text' => '1775–1832', 'date_start' => '1775', 'date_end' => '1832'],
        ] as $relation) {
            $result = $this->validator->validate($this->documentWithRelation($relation));

            $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
        }
    }

    /**
     * @dataProvider malformedRelationProvider
     */
    public function test_malformed_relations_are_invalid(mixed $relation): void
    {
        $this->assertFalse($this->validator->validate($this->documentWithRelation($relation))->valid);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function malformedRelationProvider(): iterable
    {
        $keyword = ['entity' => 'keyword', 'authority' => ['label' => ['de' => 'Brief']]];
        $record = ['entity' => 'object', 'object' => ['uuid' => '88888888-8888-8888-8888-888888888883']];

        yield 'no name' => [['source' => $keyword, 'target' => $keyword]];
        yield 'name with a space' => [['name' => 'broader term', 'source' => $keyword, 'target' => $keyword]];
        yield 'no target' => [['name' => 'broader', 'source' => $keyword]];
        yield 'unknown entity' => [['name' => 'broader', 'source' => ['entity' => 'page', 'authority' => ['label' => ['de' => 'x']]], 'target' => $keyword]];
        yield 'end without reference' => [['name' => 'broader', 'source' => ['entity' => 'keyword'], 'target' => $keyword]];
        yield 'record given as authority' => [['name' => 'isRelatedTo', 'source' => ['entity' => 'object', 'authority' => ['label' => ['de' => 'x']]], 'target' => $keyword]];
        yield 'keyword given as record' => [['name' => 'isRelatedTo', 'source' => ['entity' => 'keyword', 'object' => ['uuid' => '88888888-8888-8888-8888-888888888883']], 'target' => $record]];
        yield 'both references' => [['name' => 'isRelatedTo', 'source' => ['entity' => 'keyword', 'authority' => ['label' => ['de' => 'x']], 'object' => ['id' => 3]], 'target' => $record]];
        yield 'authority by id' => [['name' => 'broader', 'source' => ['entity' => 'keyword', 'authority' => ['id' => 3]], 'target' => $keyword]];
        yield 'primary as text' => [['name' => 'broader', 'source' => $keyword, 'target' => $keyword, 'is_primary' => 'yes']];
    }

    /**
     * v0.9 — links as proposals rather than facts (anton#819).
     */
    public function test_entries_with_suggestions_are_valid(): void
    {
        foreach ([
            ['kind' => 'keyword', 'reference' => ['label' => ['de' => 'Bergbau']]],
            ['kind' => 'actor', 'reference' => ['id' => 7], 'candidates' => [['id' => 7], ['id' => 8]], 'confidence' => 'hoch', 'evidence' => 'im Text', 'source' => 'Werkzeug'],
            ['kind' => 'actor', 'reference' => ['label' => ['de' => 'Goethe']], 'link_as' => 'event', 'event' => ['type' => 'creation', 'date_start' => '1900-01-01']],
        ] as $suggestion) {
            $result = $this->validator->validate($this->documentWithSuggestion($suggestion));

            $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
        }
    }

    /**
     * @dataProvider malformedSuggestionProvider
     */
    public function test_entries_with_malformed_suggestions_are_invalid(mixed $suggestion): void
    {
        $this->assertFalse($this->validator->validate($this->documentWithSuggestion($suggestion))->valid);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function malformedSuggestionProvider(): iterable
    {
        yield 'no kind' => [['reference' => ['id' => 7]]];
        yield 'unknown kind' => [['kind' => 'person', 'reference' => ['id' => 7]]];
        yield 'no reference' => [['kind' => 'actor']];
        yield 'event without event' => [['kind' => 'actor', 'reference' => ['id' => 7], 'link_as' => 'event']];
        yield 'event for a place' => [['kind' => 'place', 'reference' => ['id' => 7], 'link_as' => 'event', 'event' => ['type' => 'creation']]];
        yield 'unknown link' => [['kind' => 'actor', 'reference' => ['id' => 7], 'link_as' => 'fact']];
        yield 'candidate without id' => [['kind' => 'actor', 'reference' => ['id' => 7], 'candidates' => [['label' => 'x']]]];
    }

    /**
     * v0.8 — actors as descriptors, on both kinds of entry (anton#825).
     */
    public function test_entries_with_actors_are_valid(): void
    {
        $actors = [['label' => ['de' => 'Goethe, Johann Wolfgang'], 'type' => 'person'], ['id' => 7]];

        $result = $this->validator->validate([
            'version' => '0.8',
            'tenant' => null,
            'generator' => 'agate@0.1.0',
            'entries' => [
                ['type' => 'collection', 'uuid' => '88888888-8888-8888-8888-888888888881', 'title' => ['de' => 'Bestand'], 'actors' => $actors],
                ['type' => 'record', 'uuid' => '88888888-8888-8888-8888-888888888882', 'title' => ['de' => 'Brief'], 'actors' => $actors],
            ],
        ]);

        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    /**
     * @dataProvider malformedActorsProvider
     */
    public function test_entries_with_malformed_actors_are_invalid(mixed $actors): void
    {
        $result = $this->validator->validate([
            'version' => '0.8',
            'tenant' => null,
            'generator' => 'agate@0.1.0',
            'entries' => [
                ['type' => 'record', 'uuid' => '88888888-8888-8888-8888-888888888882', 'title' => ['de' => 'Brief'], 'actors' => $actors],
            ],
        ]);

        $this->assertFalse($result->valid);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function malformedActorsProvider(): iterable
    {
        yield 'not a list' => [['label' => ['de' => 'Goethe']]];
        yield 'bare name' => [['Goethe']];
        yield 'neither id nor label' => [[['type' => 'person']]];
        yield 'id and label' => [[['id' => 7, 'label' => ['de' => 'Goethe']]]];
    }

    /**
     * v0.7 — inline authority specs may name the authority in external
     * registers (anton#814). Additive/optional, on all three kinds of
     * reference, with or without a link.
     */
    public function test_inline_authority_with_resources_is_valid(): void
    {
        $resources = [
            ['provider' => 'gnd', 'provider_id' => '118540238'],
            ['provider' => 'wikidata', 'provider_id' => 'Q5879', 'url' => 'https://www.wikidata.org/wiki/Q5879'],
        ];
        $reference = ['label' => ['de' => 'Goethe, Johann Wolfgang'], 'resources' => $resources];

        $result = $this->validator->validate($this->documentWithAuthorities($reference));

        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_inline_authority_with_empty_resources_is_valid(): void
    {
        $reference = ['label' => ['de' => 'Goethe, Johann Wolfgang'], 'resources' => []];

        $result = $this->validator->validate($this->documentWithAuthorities($reference));

        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    /**
     * @dataProvider malformedResourceProvider
     */
    public function test_inline_authority_with_malformed_resources_is_invalid(mixed $resources): void
    {
        $reference = ['label' => ['de' => 'Goethe, Johann Wolfgang'], 'resources' => $resources];

        $result = $this->validator->validate($this->documentWithAuthorities($reference));

        $this->assertFalse($result->valid);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function malformedResourceProvider(): iterable
    {
        yield 'not a list' => [['provider' => 'gnd', 'provider_id' => '118540238']];
        yield 'bare identifier' => [['118540238']];
        yield 'no provider' => [[['provider_id' => '118540238']]];
        yield 'no provider_id' => [[['provider' => 'gnd']]];
        yield 'empty provider' => [[['provider' => '', 'provider_id' => '118540238']]];
        yield 'blank provider_id' => [[['provider' => 'gnd', 'provider_id' => ' ']]];
        yield 'numeric provider_id' => [[['provider' => 'gnd', 'provider_id' => 118540238]]];
        yield 'url of another scheme' => [[['provider' => 'gnd', 'provider_id' => '118540238', 'url' => 'javascript:alert(1)']]];
    }

    /**
     * The id-form names an existing record and carries nothing else.
     */
    public function test_id_reference_with_resources_is_invalid(): void
    {
        $reference = ['id' => 42, 'resources' => [['provider' => 'gnd', 'provider_id' => '118540238']]];

        $result = $this->validator->validate($this->documentWithAuthorities($reference));

        $this->assertFalse($result->valid);
    }

    /**
     * @param  array<string, mixed>  $reference
     * @return array<string, mixed>
     */
    private function documentWithAuthorities(array $reference): array
    {
        return [
            'version' => '0.7',
            'tenant' => null,
            'generator' => 'agate@0.1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '88888888-8888-8888-8888-888888888888',
                    'title' => ['de' => 'Mit Normdaten'],
                    'events' => [['type' => 'creation', 'actor' => $reference]],
                    'keywords' => [$reference],
                    'places' => [$reference],
                ],
            ],
        ];
    }

    /**
     * v0.5 — a file may say what the producer's format rules did to it
     * (anton#654). Additive/optional; the entry is shaped like Anton's
     * `format-normalization` medium event.
     */
    public function test_file_with_format_normalization_is_valid(): void
    {
        $result = $this->validator->validate($this->documentWithNormalization([
            'rule' => 'tiff_zip',
            'status' => 'ok',
            'phase' => 'preingest',
            'details' => [
                'rule' => 'tiff_zip',
                'source' => 'agate',
                'tools' => ['tiffcp' => '4.7.1'],
                'before' => ['md5' => str_repeat('a', 32), 'sha512' => str_repeat('b', 128), 'size' => 13126, 'pronom' => 'fmt/353', 'mime' => 'image/tiff'],
                'after' => ['md5' => str_repeat('c', 32), 'sha512' => str_repeat('d', 128), 'size' => 1300, 'pronom' => 'fmt/353', 'mime' => 'image/tiff'],
                'verification' => ['command' => 'pixel_signature', 'passed' => true],
                'original' => 'discarded',
            ],
        ]));
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_format_normalization_with_unknown_status_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithNormalization([
            'rule' => 'tiff_zip',
            'status' => 'converted',
            'details' => [],
        ]));
        $this->assertFalse($result->valid);
    }

    public function test_format_normalization_without_rule_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithNormalization([
            'status' => 'ok',
            'details' => [],
        ]));
        $this->assertFalse($result->valid);
    }

    public function test_format_normalization_with_malformed_checksum_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithNormalization([
            'rule' => 'tiff_zip',
            'status' => 'ok',
            'details' => ['before' => ['md5' => 'not-a-checksum']],
        ]));
        $this->assertFalse($result->valid);
    }

    /**
     * @param  array<string, mixed>  $normalization
     * @return array<string, mixed>
     */
    private function documentWithNormalization(array $normalization): array
    {
        return [
            'version' => '0.5',
            'tenant' => null,
            'generator' => 'agate@0.1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '66666666-6666-6666-6666-666666666666',
                    'title' => ['de' => 'Umgepacktes TIFF'],
                    'files' => [
                        [
                            'name' => 'scan.tif',
                            'mime_type' => 'image/tiff',
                            'md5sum' => str_repeat('c', 32),
                            'format_normalization' => [$normalization],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * v0.6 — `File` stays the master; kept versions and a delivered access
     * copy ride along (#3, anton#700). Additive/optional.
     */
    public function test_file_with_versions_and_access_copy_is_valid(): void
    {
        $result = $this->validator->validate($this->documentWithFile([
            'format_normalization' => [[
                'rule' => 'tiff_zip',
                'status' => 'ok',
                'phase' => 'preingest',
                'details' => ['original' => 'kept'],
            ]],
            'versions' => [[
                'role' => 'original',
                'file_path' => 'originals/scan.tif',
                'name' => 'scan.tif',
                'mime_type' => 'image/tiff',
                'md5sum' => str_repeat('a', 32),
                'sha512' => str_repeat('b', 128),
                'size_bytes' => 13126,
                'pronom_id' => 'fmt/353',
            ]],
            'access_copy' => [
                'file_path' => 'representations/rep2/data/scan.jpg',
                'mime_type' => 'image/jpeg',
                'md5sum' => str_repeat('e', 32),
                'source' => 'rep2',
            ],
        ]));
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_file_with_several_versions_is_valid(): void
    {
        $version = ['role' => 'original', 'file_path' => 'a.tif', 'mime_type' => 'image/tiff', 'md5sum' => str_repeat('a', 32)];
        $result = $this->validator->validate($this->documentWithFile([
            'versions' => [$version, ['file_path' => 'b.tif', 'md5sum' => str_repeat('b', 32)] + $version],
        ]));
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_version_with_unknown_role_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithFile([
            'versions' => [['role' => 'unknown', 'file_path' => 'a.tif', 'mime_type' => 'image/tiff', 'md5sum' => str_repeat('a', 32)]],
        ]));
        $this->assertFalse($result->valid);
    }

    public function test_version_without_role_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithFile([
            'versions' => [['file_path' => 'a.tif', 'mime_type' => 'image/tiff', 'md5sum' => str_repeat('a', 32)]],
        ]));
        $this->assertFalse($result->valid);
    }

    public function test_version_without_md5sum_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithFile([
            'versions' => [['role' => 'original', 'file_path' => 'a.tif', 'mime_type' => 'image/tiff']],
        ]));
        $this->assertFalse($result->valid);
    }

    public function test_access_copy_without_file_path_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithFile([
            'access_copy' => ['mime_type' => 'image/jpeg', 'md5sum' => str_repeat('e', 32)],
        ]));
        $this->assertFalse($result->valid);
    }

    public function test_access_copy_as_list_is_invalid(): void
    {
        $result = $this->validator->validate($this->documentWithFile([
            'access_copy' => [['file_path' => 'a.jpg', 'mime_type' => 'image/jpeg', 'md5sum' => str_repeat('e', 32)]],
        ]));
        $this->assertFalse($result->valid);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function documentWithFile(array $fields): array
    {
        return [
            'version' => '0.6',
            'tenant' => null,
            'generator' => 'agate@0.1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '77777777-7777-7777-7777-777777777777',
                    'title' => ['de' => 'Scan mit Original'],
                    'files' => [
                        [
                            'name' => 'scan.tif',
                            'file_path' => 'representations/rep1/data/scan.tif',
                            'mime_type' => 'image/tiff',
                            'md5sum' => str_repeat('c', 32),
                        ] + $fields,
                    ],
                ],
            ],
        ];
    }

    /**
     * v0.3 round-trip fidelity fields — all additive and optional, so a
     * document without them stays valid and a document with them validates.
     */
    public function test_entry_with_roundtrip_fidelity_fields_is_valid(): void
    {
        $result = $this->validator->validate([
            'version' => '0.3',
            'tenant' => 'x',
            'generator' => 'anton-native@1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '11111111-1111-1111-1111-111111111111',
                    'title' => ['de' => 'Mit Fidelity'],
                    'formset_id' => 12,
                    'term_values' => [
                        ['antonfield' => 'reproduction_conditions', 'term_id' => 7],
                        ['antonfield' => 'reproduction_conditions', 'taxonomy' => 'repro', 'name' => 'cc-by'],
                    ],
                    '_raw' => ['location' => 'POINT(46.9480 7.4474)'],
                    'files' => [
                        [
                            'name' => 'scan.jpg',
                            'mime_type' => 'image/jpeg',
                            'md5sum' => 'd41d8cd98f00b204e9800998ecf8427e',
                            'collection_name' => 'image',
                            'file_name' => 'scan.jpg',
                            'generated_conversions' => ['web' => ['width' => 800, 'height' => 600], 'thumb' => true],
                            'av_duration_seconds' => 0,
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_inline_authority_notes_are_valid(): void
    {
        $result = $this->validator->validate([
            'version' => '0.3',
            'tenant' => 'x',
            'generator' => 'anton-native@1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '22222222-2222-2222-2222-222222222222',
                    'title' => ['de' => 'Mit Akteur-Bio'],
                    'events' => [
                        [
                            'type' => 'creation',
                            'actor' => [
                                'label' => ['de' => 'Meret Oppenheim'],
                                'type' => 'person',
                                'notes' => [
                                    ['type' => 'bioghist', 'locale' => 'de', 'text' => 'Schweizer Künstlerin.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_term_value_without_term_reference_fails(): void
    {
        $result = $this->validator->validate([
            'version' => '0.3',
            'tenant' => 'x',
            'generator' => 'anton-native@1.0',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '33333333-3333-3333-3333-333333333333',
                    'title' => ['de' => 'Kaputter Termwert'],
                    'term_values' => [
                        ['antonfield' => 'reproduction_conditions'],
                    ],
                ],
            ],
        ]);
        $this->assertFalse($result->valid, 'term_value needs term_id or name');
    }

    /**
     * Note.tracks — optional time-stamped track entries (movie_content /
     * audio_content notes). Pre-tracks Notes remain valid; tracks-bearing
     * Notes must validate too. Malformed track items fail.
     */
    public function test_note_without_tracks_is_valid(): void
    {
        $result = $this->validator->validate([
            'version' => '0.2',
            'tenant' => 'x',
            'generator' => 'y',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '11111111-1111-1111-1111-111111111111',
                    'title' => ['de' => 'Trackless record'],
                    'notes' => [
                        ['type' => 'general_note', 'locale' => 'de', 'text' => 'plain text only'],
                    ],
                ],
            ],
        ]);
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_note_with_tracks_is_valid(): void
    {
        $result = $this->validator->validate([
            'version' => '0.2',
            'tenant' => 'x',
            'generator' => 'y',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '11111111-1111-1111-1111-111111111111',
                    'title' => ['de' => 'Filmclip'],
                    'notes' => [
                        [
                            'type' => 'movie_content',
                            'locale' => 'de',
                            'text' => 'Vollständige Beschreibung',
                            'tracks' => [
                                ['timestamp' => '00:00:05', 'content' => 'Anfangsszene'],
                                ['timestamp' => '00:01:23.500', 'content' => 'Schnitt mit Reflexion'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertTrue($result->valid, (string) json_encode($result->toArray()));
    }

    public function test_note_with_malformed_track_item_fails(): void
    {
        $result = $this->validator->validate([
            'version' => '0.2',
            'tenant' => 'x',
            'generator' => 'y',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '11111111-1111-1111-1111-111111111111',
                    'title' => ['de' => 'Bad track'],
                    'notes' => [
                        [
                            'type' => 'movie_content',
                            'locale' => 'de',
                            'text' => 'OK',
                            'tracks' => [
                                ['timestamp' => '00:00:05'], // missing required `content`
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertFalse($result->valid);
        $this->assertNotEmpty($result->errors);
    }

    public function test_note_with_empty_track_string_fails(): void
    {
        $result = $this->validator->validate([
            'version' => '0.2',
            'tenant' => 'x',
            'generator' => 'y',
            'entries' => [
                [
                    'type' => 'record',
                    'uuid' => '11111111-1111-1111-1111-111111111111',
                    'title' => ['de' => 'Empty track string'],
                    'notes' => [
                        [
                            'type' => 'movie_content',
                            'locale' => 'de',
                            'text' => 'OK',
                            'tracks' => [
                                ['timestamp' => '', 'content' => 'irgendwas'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertFalse($result->valid);
    }
}
