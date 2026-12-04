<?php

use App\Models\MicroPearl;
use App\Models\MicroPearlEdit;
use App\Models\MicroPearlImport;
use App\Models\TosCompetency;
use App\Models\User;
use App\Services\MicroPearlImportService;
use App\Services\MicroPearlWorkflowService;
use Database\Seeders\TosSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    $this->seed(TosSeeder::class);
});

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function pearlImportRow(array $overrides = []): array
{
    return array_replace([
        'competency_code' => 'PC-01',
        'title' => 'Imported Calcium Lesson',
        'mnemonic_summary' => 'Calcium supports bones and coagulation.',
        'lesson_content' => 'Calcium is essential for bone structure, muscle contraction, nerve transmission, and coagulation.',
        'learning_objectives' => 'Explain calcium functions || Identify important clinical applications',
        'key_points' => 'Most calcium is stored in bone || Ionized calcium is biologically active',
        'common_pitfalls' => 'Do not confuse total calcium with ionized calcium',
        'recall_prompts' => 'Where is most calcium stored? | Bone || Which form is biologically active? | Ionized calcium',
        'source_references' => 'Faculty-authored lesson || Katzung Basic and Clinical Pharmacology, 15th edition',
        'estimated_read_seconds' => '180',
        'order_index' => '1',
        'rights_status' => 'original',
    ], $overrides);
}

/**
 * @param  array<int, array<string, string>>  $rows
 * @param  null|array<int, string>  $headers
 */
function pearlImportUpload(
    array $rows,
    ?array $headers = null,
): UploadedFile {
    $headers ??= MicroPearlImportService::HEADERS;

    $stream = fopen('php://temp', 'w+b');

    if ($stream === false) {
        throw new RuntimeException('Unable to create the test CSV.');
    }

    fputcsv($stream, $headers, ',', '"', '');

    foreach ($rows as $row) {
        fputcsv(
            $stream,
            array_map(
                fn (string $header): string => $row[$header] ?? '',
                $headers,
            ),
            ',',
            '"',
            '',
        );
    }

    rewind($stream);
    $contents = stream_get_contents($stream);
    fclose($stream);

    if ($contents === false) {
        throw new RuntimeException('Unable to read the test CSV.');
    }

    return UploadedFile::fake()->createWithContent(
        'micro-pearls.csv',
        $contents,
    );
}

it('redirects guests from the import page', function (): void {
    $this->get(route('content.pearls.imports.create'))
        ->assertRedirect(route('login'));

    $this->get(route('content.pearls.imports.workbook'))
        ->assertRedirect(route('login'));
});

it('blocks students from the import page', function (): void {
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($student)
        ->get(route('content.pearls.imports.create'))
        ->assertForbidden();

    $this->get(route('content.pearls.imports.workbook'))
        ->assertForbidden();
});

it('allows authorized editors to open the import page', function (
    string $role,
): void {
    $editor = User::factory()->create(['role' => $role]);

    $this->actingAs($editor)
        ->get(route('content.pearls.imports.create'))
        ->assertOk()
        ->assertSeeText('Import Micro Pearl lessons')
        ->assertSeeText('Download Faculty Workbook')
        ->assertSeeText('Download CSV Template');
})->with([
    'administrator' => 'admin',
    'faculty' => 'faculty',
]);

it('downloads the formatted faculty workbook', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->get(route('content.pearls.imports.workbook'))
        ->assertOk()
        ->assertDownload('micro-pearl-import-template.xlsx')
        ->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
});

it('downloads a template with only faculty lesson fields', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $response = $this->actingAs($faculty)
        ->get(route('content.pearls.imports.template'))
        ->assertOk()
        ->assertDownload('micro-pearl-import-template.csv');

    expect(trim($response->streamedContent()))
        ->toBe(
            "\xEF\xBB\xBF"
            .'competency_code,title,mnemonic_summary,lesson_content,learning_objectives,key_points,common_pitfalls,recall_prompts,source_references,estimated_read_seconds,order_index,rights_status'
        );
});

it('creates a preview without creating lessons', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $response = $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ]);

    $import = MicroPearlImport::query()->firstOrFail();

    $response
        ->assertRedirect(
            route('content.pearls.imports.show', ['import' => $import]),
        )
        ->assertSessionHasNoErrors();

    expect(MicroPearl::query()->count())
        ->toBe(0)
        ->and($import->row_count)
        ->toBe(1)
        ->and($import->status)
        ->toBe(MicroPearlImport::STATUS_PREVIEWED)
        ->and(Storage::disk('local')->exists($import->storage_path))
        ->toBeTrue();
});

it('rejects an invalid CSV header', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->from(route('content.pearls.imports.create'))
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload(
                [['bad_header' => 'bad value']],
                ['bad_header'],
            ),
        ])
        ->assertRedirect(route('content.pearls.imports.create'))
        ->assertSessionHasErrors('csv');

    expect(MicroPearlImport::query()->count())->toBe(0);
});

it('previews unknown competencies as invalid rows and refuses their selection', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $this->actingAs($faculty)->post(route('content.pearls.imports.preview'), [
        'csv' => pearlImportUpload([pearlImportRow(['competency_code' => 'UNKNOWN-01'])]),
    ])->assertSessionHasNoErrors();
    $import = MicroPearlImport::query()->sole();
    expect($import->preview_rows[0]['errors'])->not->toBeEmpty()
        ->and(MicroPearl::query()->count())->toBe(0);
    $this->post(route('content.pearls.imports.commit', $import), [
        'expected_lock_version' => $import->lock_version, 'selected_rows' => [2],
    ])->assertSessionHasErrors('selected_rows');
    expect(MicroPearl::query()->count())->toBe(0);
});

it('marks duplicate CSV lessons invalid instead of discarding the whole preview', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $row = pearlImportRow();
    $this->actingAs($faculty)->post(route('content.pearls.imports.preview'), [
        'csv' => pearlImportUpload([$row, $row]),
    ])->assertSessionHasNoErrors();
    $import = MicroPearlImport::query()->sole();
    expect($import->preview_rows[0]['errors'])->toBe([])
        ->and($import->preview_rows[1]['errors'])->not->toBeEmpty();
    $this->post(route('content.pearls.imports.commit', $import), [
        'expected_lock_version' => $import->lock_version, 'selected_rows' => [2, 3],
    ])->assertSessionHasErrors('selected_rows');
    expect(MicroPearl::query()->count())->toBe(0);
});

it('rejects the legacy CSV layout with AI columns', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload(
                [pearlImportRow()],
                [
                    ...MicroPearlImportService::HEADERS,
                    'is_ai_generated',
                    'ai_enrichment_allowed',
                    'generation_provider',
                    'generation_model',
                    'prompt_version',
                ],
            ),
        ])
        ->assertSessionHasErrors('csv');

    expect(MicroPearlImport::query()->count())->toBe(0);
});

it('prevents another editor from viewing or committing a preview', function (): void {
    $owner = User::factory()->create(['role' => 'faculty']);
    $otherFaculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($owner)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ])
        ->assertSessionHasNoErrors();

    $import = MicroPearlImport::query()->firstOrFail();

    $this->actingAs($otherFaculty)
        ->get(route('content.pearls.imports.show', ['import' => $import]))
        ->assertForbidden();

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        ['expected_lock_version' => $import->lock_version, 'selected_rows' => [2]],
    )->assertForbidden();

    expect(MicroPearl::query()->count())->toBe(0);
});

it('commits a preview without a password or typed reason', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ])
        ->assertSessionHasNoErrors();

    $import = MicroPearlImport::query()->firstOrFail();

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        ['expected_lock_version' => $import->lock_version, 'selected_rows' => [2]],
    )
        ->assertRedirect(route('content.pearls.index'))
        ->assertSessionHasNoErrors();

    expect($import->fresh()->status)
        ->toBe(MicroPearlImport::STATUS_COMMITTED)
        ->and(MicroPearl::query()->count())
        ->toBe(1)
        ->and(MicroPearl::query()->firstOrFail()->content_status)
        ->toBe(MicroPearl::STATUS_DRAFT);
});

it('rejects an expired preview', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ]);

    $import = MicroPearlImport::query()->firstOrFail();

    $import->forceFill([
        'expires_at' => now()->subMinute(),
    ])->save();

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        ['expected_lock_version' => $import->lock_version, 'selected_rows' => [2]],
    )->assertSessionHasErrors('csv');

    expect(MicroPearl::query()->count())->toBe(0);
});

it('rejects a changed file after preview', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ]);

    $import = MicroPearlImport::query()->firstOrFail();

    Storage::disk('local')->put(
        $import->storage_path,
        'tampered content',
    );

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        ['expected_lock_version' => $import->lock_version, 'selected_rows' => [2]],
    )->assertSessionHasErrors('csv');

    expect(MicroPearl::query()->count())->toBe(0);
});

it('rejects a stale preview version', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ])
        ->assertSessionHasNoErrors();

    $import = MicroPearlImport::query()->firstOrFail();

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        ['expected_lock_version' => $import->lock_version + 1, 'selected_rows' => [2]],
    )->assertSessionHasErrors('csv');

    expect(MicroPearl::query()->count())->toBe(0);
});

it('commits all lessons as private drafts', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([
                pearlImportRow(),
                pearlImportRow([
                    'title' => 'Imported Ionic Bond Lesson',
                    'order_index' => '2',
                    'lesson_content' => 'An ionic bond forms through electrostatic attraction between oppositely charged ions.',
                ]),
            ]),
        ])
        ->assertSessionHasNoErrors();

    $import = MicroPearlImport::query()->firstOrFail();
    $storedPath = $import->storage_path;

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        ['expected_lock_version' => $import->lock_version, 'selected_rows' => [2, 3]],
    )
        ->assertRedirect(route('content.pearls.index'))
        ->assertSessionHasNoErrors();

    $pearls = MicroPearl::query()
        ->orderBy('order_index')
        ->get();

    expect($pearls)
        ->toHaveCount(2)
        ->and($pearls->every(
            fn (MicroPearl $pearl): bool => $pearl->content_status
                === MicroPearl::STATUS_DRAFT,
        ))
        ->toBeTrue()
        ->and($pearls->every(
            fn (MicroPearl $pearl): bool => $pearl->created_by
                === $faculty->user_id,
        ))
        ->toBeTrue()
        ->and(
            MicroPearlEdit::query()
                ->where('action', 'created')
                ->count()
        )
        ->toBe(2);

    $import->refresh();

    expect($import->status)
        ->toBe(MicroPearlImport::STATUS_COMMITTED)
        ->and($import->storage_path)
        ->toBeNull()
        ->and(Storage::disk('local')->exists($storedPath))
        ->toBeFalse();

    $this->actingAs($student)
        ->get(route('pearls.index'))
        ->assertOk()
        ->assertDontSeeText('Imported Calcium Lesson')
        ->assertDontSeeText('Imported Ionic Bond Lesson');
});

it('rejects replaying a committed import', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), [
            'csv' => pearlImportUpload([pearlImportRow()]),
        ])
        ->assertSessionHasNoErrors();

    $import = MicroPearlImport::query()->firstOrFail();

    $payload = [
        'expected_lock_version' => $import->lock_version,
        'selected_rows' => [2],
    ];

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        $payload,
    )->assertSessionHasNoErrors();

    $this->post(
        route('content.pearls.imports.commit', ['import' => $import]),
        $payload,
    )->assertSessionHasErrors('csv');

    expect(MicroPearl::query()->count())->toBe(1);
});

it('requires a row selection without consuming a valid preview', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $this->actingAs($faculty)->post(route('content.pearls.imports.preview'), [
        'csv' => pearlImportUpload([pearlImportRow()]),
    ])->assertSessionHasNoErrors();
    $import = MicroPearlImport::query()->sole();
    $this->post(route('content.pearls.imports.commit', $import), ['expected_lock_version' => $import->lock_version])
        ->assertSessionHasErrors('selected_rows');
    expect($import->fresh()->status)->toBe(MicroPearlImport::STATUS_PREVIEWED)
        ->and(MicroPearl::query()->count())->toBe(0);
});

it('creates only the selected eligible lesson', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $this->actingAs($faculty)->post(route('content.pearls.imports.preview'), [
        'csv' => pearlImportUpload([
            pearlImportRow(),
            pearlImportRow(['title' => 'Second lesson only', 'order_index' => '2']),
        ]),
    ])->assertSessionHasNoErrors();
    $import = MicroPearlImport::query()->sole();
    $this->post(route('content.pearls.imports.commit', $import), [
        'expected_lock_version' => $import->lock_version, 'selected_rows' => [3],
    ])->assertSessionHasNoErrors();
    expect(MicroPearl::query()->count())->toBe(1)
        ->and(MicroPearl::query()->sole()->title)->toBe('Second lesson only')
        ->and(MicroPearl::query()->sole()->content_status)->toBe(MicroPearl::STATUS_DRAFT);
});

it('rechecks lesson eligibility when records change after preview', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $this->actingAs($faculty)->post(route('content.pearls.imports.preview'), [
        'csv' => pearlImportUpload([pearlImportRow()]),
    ])->assertSessionHasNoErrors();
    $import = MicroPearlImport::query()->sole();
    app(MicroPearlWorkflowService::class)->create($faculty, [
        'competency_id' => TosCompetency::query()->where('competency_code', 'PC-01')->sole()->competency_id,
        'title' => pearlImportRow()['title'], 'order_index' => 1,
    ]);
    $this->post(route('content.pearls.imports.commit', $import), [
        'expected_lock_version' => $import->lock_version, 'selected_rows' => [2],
    ])->assertSessionHasErrors('selected_rows');
    expect(MicroPearl::query()->count())->toBe(1);
});

it('previews and commits a direct xlsx workbook upload from the Lessons tab', function (): void {
    $faculty = User::factory()->create(['role' => 'faculty']);
    $row = pearlImportRow();

    $tempPath = tempnam(sys_get_temp_dir(), 'pearl-xlsx-').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($tempPath);
    $writer->getCurrentSheet()->setName('Lessons');
    $writer->addRow(Row::fromValues(MicroPearlImportService::HEADERS));
    $writer->addRow(Row::fromValues(
        array_map(fn (string $h): string => $row[$h] ?? '', MicroPearlImportService::HEADERS),
    ));
    $writer->addNewSheetAndMakeItCurrent()->setName('Faculty Guide');
    $writer->addRow(Row::fromValues(['Guide', 'Ignored during import']));
    $writer->close();

    $upload = new UploadedFile(
        $tempPath,
        'micro-pearls.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );

    $this->actingAs($faculty)
        ->post(route('content.pearls.imports.preview'), ['csv' => $upload])
        ->assertSessionHasNoErrors();

    @unlink($tempPath);

    $import = MicroPearlImport::query()->sole();
    expect($import->row_count)->toBe(1)
        ->and($import->preview_rows[0]['errors'])->toBe([]);

    $this->post(route('content.pearls.imports.commit', $import), [
        'expected_lock_version' => $import->lock_version,
        'selected_rows' => [2],
    ])->assertSessionHasNoErrors();

    expect(MicroPearl::query()->sole()->title)->toBe($row['title']);
});
