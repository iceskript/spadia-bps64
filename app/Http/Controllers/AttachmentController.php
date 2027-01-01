<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Pegawai;
use App\Models\SptPegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AttachmentController extends Controller
{
    private const FILE_TYPES = [
        'bukti_spt',
        'foto_kegiatan',
        'bill_hotel',
        'tiket',
        'berkas_lain',
    ];

    public function store(Request $request, SptPegawai $sptPegawai): RedirectResponse
    {
        $this->authorizeAssignment($request, $sptPegawai);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,pdf,png,doc,docx', 'max:5120'],
            'file_type' => ['required', 'string', Rule::in(self::FILE_TYPES)],
        ]);

        $file = $validated['file'];
        $path = $file->store("spt/{$sptPegawai->spt_id}", 'local');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Bukti gagal disimpan ke penyimpanan privat.');
        }

        try {
            DB::transaction(fn () => Attachment::query()->create([
                'attachable_type' => SptPegawai::class,
                'attachable_id' => $sptPegawai->getKey(),
                'file_type' => $validated['file_type'],
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->getKey(),
            ]));
        } catch (Throwable $exception) {
            if (! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('Bukti gagal dibersihkan setelah penyimpanan record gagal.'));
            }

            throw $exception;
        }

        return back()->with('success', 'Bukti berhasil diupload');
    }

    public function destroy(Request $request, Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable_type === SptPegawai::class, 404);

        $sptPegawai = SptPegawai::query()->findOrFail($attachment->attachable_id);
        $this->authorizeAssignment($request, $sptPegawai);
        abort_unless((int) $attachment->uploaded_by === (int) $request->user()->getKey(), 404);

        $disk = Storage::disk('local');
        DB::transaction(function () use ($attachment, $disk): void {
            if ($disk->exists($attachment->file_path) && ! $disk->delete($attachment->file_path)) {
                throw new RuntimeException('Bukti gagal dihapus dari penyimpanan privat.');
            }

            if (! $attachment->delete()) {
                throw new RuntimeException('Record bukti gagal dihapus.');
            }
        });

        return back()->with('success', 'Bukti berhasil dihapus');
    }

    private function authorizeAssignment(Request $request, SptPegawai $sptPegawai): void
    {
        $email = mb_strtolower($request->user()->email);
        $pegawai = Pegawai::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->firstOrFail();

        abort_unless((int) $sptPegawai->pegawai_id === (int) $pegawai->getKey(), 404);
        abort_if(! $sptPegawai->spt()->exists(), 404);
    }
}
