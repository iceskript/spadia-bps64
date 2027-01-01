<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Attachment;
use App\Models\Kegiatan;
use App\Models\Laporan;
use App\Models\Pegawai;
use App\Models\PejabatTtd;
use App\Models\Setting;
use App\Models\Spt;
use App\Models\SptPegawai;
use App\Models\SptRealisasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PegawaiSptTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_the_logged_in_pegawai_spt_and_filters_status_and_year(): void
    {
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'mine');
        $otherUser = $this->userWithRole('admin');
        $otherPegawai = $this->pegawai($otherUser, 'other');
        $kegiatan = $this->kegiatan();
        $this->assignment($user, $pegawai, $kegiatan, 'mine-panjar', 2027, 'panjar');
        $this->assignment($user, $pegawai, $kegiatan, 'mine-rampung', 2026, 'rampung');
        $this->assignment($otherUser, $otherPegawai, $kegiatan, 'other', 2027, 'panjar');

        $this->actingAs($user);
        $response = $this->get(route('pegawai.spt.index'))->assertOk();
        $this->assertCount(2, $response->viewData('data')->getCollection());

        $filtered = $this->get(route('pegawai.spt.index', [
            'status' => 'rampung',
            'tahun' => 2026,
        ]))->assertOk();
        $this->assertCount(1, $filtered->viewData('data')->getCollection());
        $this->assertSame('SPT-mine-rampung', $filtered->viewData('data')->first()->spt->no_spt);
    }

    public function test_pegawai_can_view_and_submit_only_own_realisation_with_standard_validation(): void
    {
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'owner');
        $otherUser = $this->userWithRole('admin');
        $otherPegawai = $this->pegawai($otherUser, 'other-owner');
        $kegiatan = $this->kegiatan();
        $assignment = $this->assignment($user, $pegawai, $kegiatan, 'owner', 2027, 'panjar', [
            'acuan_tiket_pesawat' => 100,
            'acuan_total' => 100,
        ]);
        $otherAssignment = $this->assignment($otherUser, $otherPegawai, $kegiatan, 'other-owner', 2027, 'panjar');

        $this->actingAs($user)
            ->get(route('pegawai.spt.show', $assignment))
            ->assertOk()
            ->assertSee('Acuan biaya dan realisasi');

        $route = route('pegawai.spt.realisasi', $assignment);
        $this->post($route, [
            'real_tiket_pesawat' => '125.50',
        ])->assertSessionHasErrors('alasan_melebihi_standar');

        $this->post($route, [
            'real_tiket_pesawat' => '125.50',
            'alasan_melebihi_standar' => 'Harga tiket meningkat.',
        ])->assertRedirect(route('pegawai.spt.show', $assignment));

        $realisasi = SptRealisasi::query()->where('spt_pegawai_id', $assignment->getKey())->firstOrFail();
        $this->assertSame('125.50', $realisasi->real_total);
        $this->assertSame('25.50', $realisasi->selisih_total);
        $this->assertSame('pending', $realisasi->status_verifikasi);

        $defaultAssignment = $this->assignment($user, $pegawai, $kegiatan, 'default', 2027, 'panjar', [
            'acuan_diklat' => 20,
            'acuan_total' => 20,
        ]);
        $this->post(route('pegawai.spt.realisasi', $defaultAssignment), [])
            ->assertRedirect(route('pegawai.spt.show', $defaultAssignment));
        $this->assertSame(
            '20.00',
            SptRealisasi::query()->where('spt_pegawai_id', $defaultAssignment->getKey())->firstOrFail()->real_total
        );

        $this->get(route('pegawai.spt.show', $otherAssignment))->assertNotFound();
        $this->get(route('pegawai.spt.laporan.docx', $otherAssignment))->assertNotFound();
        $this->post(route('pegawai.spt.realisasi', $otherAssignment), [])->assertForbidden();
    }

    public function test_pegawai_can_see_attachments_and_download_their_spt_report_as_docx(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'docx-owner');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'docx', 2027, 'panjar');
        Laporan::query()->create([
            'spt_id' => $assignment->spt_id,
            'pegawai_id' => $pegawai->getKey(),
            'konten' => "Laporan kegiatan telah dilaksanakan & diselesaikan.\nHasilnya telah disampaikan.",
            'ai_generated' => false,
        ]);
        $assignment->attachments()->create([
            'file_type' => 'tiket',
            'file_path' => 'bukti/tiket.pdf',
            'file_name' => 'tiket.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
            'uploaded_by' => $user->getKey(),
        ]);
        $assignment->spt->attachments()->create([
            'file_type' => 'bukti_spt',
            'file_path' => 'bukti/spt.pdf',
            'file_name' => 'surat-spt.pdf',
            'mime_type' => 'application/pdf',
            'size' => 256,
            'uploaded_by' => $user->getKey(),
        ]);

        $this->actingAs($user)
            ->from(route('pegawai.spt.show', $assignment))
            ->post(route('pegawai.spt.bukti.store', $assignment), [
                'file_type' => 'foto_kegiatan',
                'file' => UploadedFile::fake()->image('kegiatan.png'),
            ])
            ->assertRedirect(route('pegawai.spt.show', $assignment));

        $this->get(route('pegawai.spt.show', $assignment))
            ->assertOk()
            ->assertSee('tiket.pdf')
            ->assertSee('surat-spt.pdf')
            ->assertSee('Generate DOCX Laporan');

        $legacyResponse = $this->get(route('pegawai.spt.laporan.docx', $assignment))
            ->assertOk()
            ->assertDownload('laporan-spt-'.$assignment->getKey().'.docx');
        $legacyPath = $legacyResponse->baseResponse->getFile()->getPathname();
        $this->assertFileExists($legacyPath);
        if (is_file($legacyPath)) {
            unlink($legacyPath);
        }

        $response = $this->get(route('pegawai.spt.generate-laporan-docx', $assignment))
            ->assertOk()
            ->assertDownload('laporan_spt_docx_pegawai_docx_owner.docx');
        $docxPath = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $opened = $zip->open($docxPath);
        try {
            $this->assertSame(true, $opened);
            $xml = $zip->getFromName('word/document.xml');
            $this->assertStringContainsString('Laporan kegiatan telah dilaksanakan', $xml);
            $this->assertStringContainsString('&amp;', $xml);
            $this->assertStringContainsString('<w:br/>', $xml);
            $this->assertStringNotContainsString('(Tidak ada foto)', $xml);
            $hasImage = false;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                if (str_starts_with($zip->getNameIndex($index), 'word/media/')) {
                    $hasImage = true;
                    break;
                }
            }
            $this->assertTrue($hasImage);
            $this->assertStringNotContainsString('${', $xml);
            $document = new \DOMDocument;
            $this->assertTrue($document->loadXML($xml));
        } finally {
            if ($opened === true) {
                $zip->close();
            }
            if (is_file($docxPath)) {
                unlink($docxPath);
            }
        }

    }

    public function test_spt_docx_fills_all_page_one_fields_and_clones_member_rows(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('admin');
        $pegawai = $this->pegawai($user, 'template-spt');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'template-spt', 2027, 'panjar');
        $spt = $assignment->spt;
        $otherUser = $this->userWithRole('pegawai', 'second-template-member@example.test');
        $otherPegawai = $this->pegawai($otherUser, 'template-member-2');
        SptPegawai::query()->create([
            'spt_id' => $spt->getKey(),
            'pegawai_id' => $otherPegawai->getKey(),
            'nomor_urut' => 2,
            'golongan' => $otherPegawai->golongan,
            'jabatan' => 'Analis',
        ]);

        $headUser = $this->userWithRole('pimpinan');
        $headPegawai = $this->pegawai($headUser, 'kepala');
        $pejabatTtd = PejabatTtd::query()->create([
            'pegawai_id' => $headPegawai->getKey(),
            'sebagai' => 'Kepala Dinas',
            'dari_tanggal' => '2027-01-01',
            'sampai_tanggal' => '2027-12-31',
        ]);
        $spt->sptPejabat()->create([
            'pejabat_ttd_id' => $pejabatTtd->getKey(),
            'sebagai' => 'Kepala Dinas',
            'urutan' => 1,
        ]);
        Anggaran::query()->create([
            'tahun' => 2027,
            'version_type' => 'murni',
            'kegiatan_id' => $spt->kegiatan_id,
            'kode_pok' => '524119',
            'pagu' => 100000,
            'realisasi' => 0,
        ]);
        Setting::set('kota', 'Bandung');

        $response = $this->actingAs($user)
            ->get(route('spt.generate-spt-docx', $spt))
            ->assertOk()
            ->assertDownload('spt_spt_template_spt.docx');
        $docxPath = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $opened = $zip->open($docxPath);
        try {
            $this->assertSame(true, $opened);
            $xml = $zip->getFromName('word/document.xml');
            $this->assertStringContainsString($spt->no_spt, $xml);
            $this->assertStringContainsString($pegawai->nip, $xml);
            $this->assertStringContainsString($otherPegawai->nip, $xml);
            $this->assertStringContainsString($headPegawai->nama, $xml);
            $this->assertStringContainsString('524119', $xml);
            $this->assertStringContainsString('Bandung', $xml);
            $this->assertStringContainsString('10-03-2027 s.d. 10-03-2027', $xml);
            $this->assertStringContainsString('(Tidak ada foto)', $xml);
            $this->assertStringNotContainsString('${', $xml);
            $document = new \DOMDocument;
            $this->assertTrue($document->loadXML($xml));
        } finally {
            if ($opened === true) {
                $zip->close();
            }
            if (is_file($docxPath)) {
                unlink($docxPath);
            }
        }
    }

    public function test_report_docx_uses_the_requested_member_for_individual_placeholders(): void
    {
        Storage::fake('public');
        $creator = $this->userWithRole('admin');
        $firstPegawai = $this->pegawai($creator, 'report-first');
        $firstAssignment = $this->assignment($creator, $firstPegawai, $this->kegiatan(), 'report-members', 2027, 'panjar');
        $targetUser = $this->userWithRole('pegawai', 'report-target@example.test');
        $targetPegawai = $this->pegawai($targetUser, 'report-target');
        $targetAssignment = SptPegawai::query()->create([
            'spt_id' => $firstAssignment->spt_id,
            'pegawai_id' => $targetPegawai->getKey(),
            'nomor_urut' => 2,
            'golongan' => $targetPegawai->golongan,
            'jabatan' => 'Analis',
        ]);
        Laporan::query()->create([
            'spt_id' => $targetAssignment->spt_id,
            'pegawai_id' => $targetPegawai->getKey(),
            'konten' => 'Laporan kegiatan pegawai kedua telah diselesaikan sesuai dengan arahan.',
            'ai_generated' => false,
        ]);

        $response = $this->actingAs($targetUser)
            ->get(route('pegawai.spt.generate-laporan-docx', $targetAssignment))
            ->assertOk()
            ->assertDownload('laporan_spt_report_members_pegawai_report_target.docx');
        $docxPath = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $opened = $zip->open($docxPath);
        try {
            $this->assertSame(true, $opened);
            $xml = $zip->getFromName('word/document.xml');
            $this->assertStringContainsString('Nama pegawai: '.$targetPegawai->nama, $xml);
            $this->assertStringContainsString('NIP pegawai: '.$targetPegawai->nip, $xml);
            $this->assertStringNotContainsString('Nama pegawai: '.$firstPegawai->nama, $xml);
        } finally {
            if ($opened === true) {
                $zip->close();
            }
            if (is_file($docxPath)) {
                unlink($docxPath);
            }
        }
    }

    public function test_pegawai_cannot_generate_another_pegawai_template_report(): void
    {
        $owner = $this->userWithRole('pegawai');
        $ownerPegawai = $this->pegawai($owner, 'template-owner');
        $assignment = $this->assignment($owner, $ownerPegawai, $this->kegiatan(), 'template-owner', 2027, 'panjar');
        $otherUser = $this->userWithRole('pegawai', 'other-template-user@example.test');

        $this->actingAs($otherUser)
            ->get(route('pegawai.spt.generate-laporan-docx', $assignment))
            ->assertNotFound();
    }

    public function test_pegawai_can_upload_and_delete_private_evidence_for_their_own_assignment(): void
    {
        Storage::fake('local');
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'upload-owner');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'upload', 2027, 'panjar');

        $this->actingAs($user)
            ->from(route('pegawai.spt.show', $assignment))
            ->post(route('pegawai.spt.bukti.store', $assignment), [
                'file_type' => 'foto_kegiatan',
                'file' => UploadedFile::fake()->image('kegiatan.jpg'),
            ])
            ->assertRedirect(route('pegawai.spt.show', $assignment))
            ->assertSessionHas('success', 'Bukti berhasil diupload');

        $attachment = Attachment::query()->sole();
        $this->assertSame(SptPegawai::class, $attachment->attachable_type);
        $this->assertSame($assignment->getKey(), $attachment->attachable_id);
        $this->assertSame($user->getKey(), $attachment->uploaded_by);
        $this->assertSame('foto_kegiatan', $attachment->file_type);
        $this->assertStringStartsWith("spt/{$assignment->spt_id}/", $attachment->file_path);
        Storage::disk('local')->assertExists($attachment->file_path);

        $this->get(route('pegawai.spt.show', $assignment))
            ->assertOk()
            ->assertSee('kegiatan.jpg')
            ->assertSee('Hapus');

        $this->from(route('pegawai.spt.show', $assignment))
            ->delete(route('pegawai.bukti.destroy', $attachment))
            ->assertRedirect(route('pegawai.spt.show', $assignment))
            ->assertSessionHas('success', 'Bukti berhasil dihapus');
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->getKey()]);
        Storage::disk('local')->assertMissing($attachment->file_path);
    }

    public function test_pegawai_upload_rejects_invalid_files_and_oversized_files(): void
    {
        Storage::fake('local');
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'invalid-upload');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'invalid-upload', 2027, 'panjar');
        $this->actingAs($user);

        $this->post(route('pegawai.spt.bukti.store', $assignment), [
            'file_type' => 'tiket',
            'file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('file');

        $this->post(route('pegawai.spt.bukti.store', $assignment), [
            'file_type' => 'tiket',
            'file' => UploadedFile::fake()->image('large.jpg')->size(5121),
        ])->assertSessionHasErrors('file');

        $this->post(route('pegawai.spt.bukti.store', $assignment), [
            'file_type' => 'unknown',
            'file' => UploadedFile::fake()->image('valid.jpg'),
        ])->assertSessionHasErrors('file_type');

        $this->assertDatabaseCount('attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_pegawai_cannot_upload_or_delete_evidence_for_another_pegawai(): void
    {
        Storage::fake('local');
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'access-owner');
        $otherUser = User::query()->forceCreate([
            'name' => 'Other Pegawai',
            'email' => 'other-pegawai-access@example.test',
            'password' => Hash::make('password'),
            'role_id' => $user->role_id,
            'is_active' => true,
        ]);
        $otherUser->assignRole(Role::query()->where('name', 'pegawai')->firstOrFail());
        $otherPegawai = $this->pegawai($otherUser, 'access-other');
        $kegiatan = $this->kegiatan();
        $assignment = $this->assignment($user, $pegawai, $kegiatan, 'access-owner', 2027, 'panjar');
        $otherAssignment = $this->assignment($otherUser, $otherPegawai, $kegiatan, 'access-other', 2027, 'panjar');
        $attachment = $assignment->attachments()->create([
            'file_type' => 'tiket',
            'file_path' => "spt/{$assignment->spt_id}/ticket.jpg",
            'file_name' => 'ticket.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 100,
            'uploaded_by' => $user->getKey(),
        ]);
        Storage::disk('local')->put($attachment->file_path, 'image');

        $this->actingAs($otherUser)
            ->post(route('pegawai.spt.bukti.store', $assignment), [
                'file_type' => 'tiket',
                'file' => UploadedFile::fake()->image('other.jpg'),
            ])
            ->assertNotFound();

        $this->delete(route('pegawai.bukti.destroy', $attachment))->assertNotFound();
        $this->assertDatabaseHas('attachments', ['id' => $attachment->getKey()]);
        Storage::disk('local')->assertExists($attachment->file_path);

        $this->from(route('pegawai.spt.show', $otherAssignment))
            ->post(route('pegawai.spt.bukti.store', $otherAssignment), [
                'file_type' => 'tiket',
                'file' => UploadedFile::fake()->image('own.jpg'),
            ])->assertRedirect(route('pegawai.spt.show', $otherAssignment));
    }

    public function test_pegawai_can_save_and_update_their_report_with_server_validation(): void
    {
        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'report-owner');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'report', 2027, 'panjar');
        $firstContent = 'Laporan kegiatan perjalanan dinas dilaksanakan sesuai dengan rencana yang telah ditetapkan.';
        $updatedContent = 'Laporan perjalanan dinas berhasil dilaksanakan dan seluruh hasil kegiatan telah disampaikan.';

        $this->actingAs($user)
            ->from(route('pegawai.spt.show', $assignment))
            ->post(route('pegawai.spt.laporan.store', $assignment), [
                'konten' => $firstContent,
                'ai_generated' => '0',
            ])
            ->assertRedirect(route('pegawai.spt.show', $assignment))
            ->assertSessionHas('success', 'Laporan disimpan');

        $laporan = Laporan::query()->sole();
        $this->assertSame($firstContent, $laporan->konten);
        $this->assertFalse($laporan->ai_generated);

        $this->post(route('pegawai.spt.laporan.store', $assignment), [
            'konten' => $updatedContent,
            'ai_generated' => '1',
        ])->assertRedirect();

        $this->assertDatabaseCount('laporan', 1);
        $this->assertDatabaseHas('laporan', [
            'spt_id' => $assignment->spt_id,
            'pegawai_id' => $pegawai->getKey(),
            'konten' => $updatedContent,
            'ai_generated' => true,
        ]);
        $this->post(route('pegawai.spt.laporan.store', $assignment), [
            'konten' => 'Pendek',
        ])->assertSessionHasErrors('konten');
    }

    public function test_gemini_assistance_returns_a_draft_from_the_owned_spt_data(): void
    {
        config()->set('services.gemini.key', 'testing-key');
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Draf laporan perjalanan dinas.']]]],
                ],
            ]),
        ]);

        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'ai-owner');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'ai', 2027, 'panjar');

        $this->actingAs($user)
            ->postJson(route('pegawai.laporan.generate-ai'), [
                'spt_pegawai_id' => $assignment->getKey(),
            ])
            ->assertOk()
            ->assertExactJson(['konten' => 'Draf laporan perjalanan dinas.']);

        Http::assertSent(function (ClientRequest $request): bool {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($request->url(), 'models/gemini-2.5-flash:generateContent')
                && str_contains($request->url(), 'key=testing-key')
                && str_contains($prompt, 'Bandung')
                && str_contains($prompt, 'Kegiatan SPT Pegawai')
                && str_contains($prompt, 'Pegawai Ai-owner');
        });
    }

    public function test_gemini_failure_returns_a_generic_json_error_and_does_not_leak_provider_details(): void
    {
        config()->set('services.gemini.key', 'testing-key');
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'provider internal diagnostic'],
            ], 503),
        ]);

        $user = $this->userWithRole('pegawai');
        $pegawai = $this->pegawai($user, 'ai-failure');
        $assignment = $this->assignment($user, $pegawai, $this->kegiatan(), 'ai-failure', 2027, 'panjar');

        $this->actingAs($user)
            ->postJson(route('pegawai.laporan.generate-ai'), [
                'spt_pegawai_id' => $assignment->getKey(),
            ])
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Bantuan AI gagal membuat draf laporan.']);
    }

    public function test_ai_generation_cannot_access_another_pegawai_assignment(): void
    {
        Http::fake();
        $owner = $this->userWithRole('pegawai');
        $ownerPegawai = $this->pegawai($owner, 'ai-access-owner');
        $assignment = $this->assignment($owner, $ownerPegawai, $this->kegiatan(), 'ai-access', 2027, 'panjar');
        $otherUser = $this->userWithRole('pegawai', 'other-ai-user@example.test');

        $this->actingAs($otherUser)
            ->postJson(route('pegawai.laporan.generate-ai'), [
                'spt_pegawai_id' => $assignment->getKey(),
            ])
            ->assertNotFound();

        Http::assertNothingSent();
    }

    private function userWithRole(string $roleName, ?string $email = null): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::query()->forceCreate([
            'name' => ucfirst($roleName).' Pegawai SPT',
            'email' => $email ?? $roleName.'-pegawai-spt@example.test',
            'password' => Hash::make('password'),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function pegawai(User $user, string $suffix): Pegawai
    {
        return Pegawai::query()->create([
            'nip' => 'NIP-'.$suffix,
            'nama' => 'Pegawai '.ucfirst($suffix),
            'golongan' => 'III/a',
            'email' => $user->email,
            'is_active' => true,
        ]);
    }

    private function kegiatan(): Kegiatan
    {
        return Kegiatan::query()->create([
            'kode' => 'SPT-PEGAWAI-2027',
            'nama' => 'Kegiatan SPT Pegawai',
            'tahun' => 2027,
            'pagu' => 100000,
        ]);
    }

    private function assignment(
        User $creator,
        Pegawai $pegawai,
        Kegiatan $kegiatan,
        string $suffix,
        int $year,
        string $status,
        array $acuan = [],
    ): SptPegawai {
        $date = "{$year}-03-10";
        $spt = Spt::query()->create([
            'no_spt' => 'SPT-'.$suffix,
            'tahun' => $year,
            'kegiatan_id' => $kegiatan->getKey(),
            'kategori_dinas' => 'luar_daerah',
            'tujuan_1' => 'Bandung',
            'dari_tanggal' => $date,
            'sampai_tanggal' => $date,
            'lama' => 1,
            'status_spt' => $status,
            'created_by' => $creator->getKey(),
        ]);

        return SptPegawai::query()->create([
            ...$acuan,
            'spt_id' => $spt->getKey(),
            'pegawai_id' => $pegawai->getKey(),
            'nomor_urut' => 1,
            'golongan' => $pegawai->golongan,
            'jabatan' => 'Analis',
        ]);
    }
}
