<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\Spt;
use App\Models\SptPegawai;
use App\Models\SptRealisasi;
use App\Models\User;
use App\Notifications\SptRealisasiReviewed;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SptApprovalWorkflow
{
    public function approve(
        SptRealisasi $anchor,
        int $anggaranId,
        string $scope,
        User $approver,
        ?string $note,
        ?string $ip,
        ?string $userAgent,
    ): array {
        return $this->transition($anchor, 'approved', $scope, $approver, $note, $ip, $userAgent, $anggaranId);
    }

    public function reject(
        SptRealisasi $anchor,
        string $scope,
        User $approver,
        string $note,
        ?string $ip,
        ?string $userAgent,
    ): array {
        return $this->transition($anchor, 'rejected', $scope, $approver, $note, $ip, $userAgent);
    }

    private function transition(
        SptRealisasi $anchor,
        string $status,
        string $scope,
        User $approver,
        ?string $note,
        ?string $ip,
        ?string $userAgent,
        ?int $anggaranId = null,
    ): array {
        $records = DB::transaction(function () use ($anchor, $status, $scope, $approver, $note, $ip, $userAgent, $anggaranId) {
            $anchorRecord = SptRealisasi::query()
                ->with('sptPegawai')
                ->findOrFail($anchor->getKey());
            $sptId = $anchorRecord->sptPegawai?->spt_id;
            if (! $sptId) {
                abort(404);
            }

            $spt = Spt::query()->lockForUpdate()->findOrFail($sptId);
            $sptPegawaiIds = SptPegawai::query()
                ->where('spt_id', $spt->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $pendingQuery = SptRealisasi::query()
                ->where('status_verifikasi', 'pending')
                ->whereIn('spt_pegawai_id', $sptPegawaiIds);
            if ($scope === 'pegawai') {
                $pendingQuery->whereKey($anchorRecord->getKey());
            }

            $records = $pendingQuery
                ->with('sptPegawai.pegawai')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($records->isEmpty()) {
                throw ValidationException::withMessages([
                    'status_verifikasi' => 'Tidak ada realisasi pending untuk lingkup yang dipilih.',
                ]);
            }

            $totalCents = $records->sum(fn (SptRealisasi $record) => Money::toCents($record->real_total));
            if ($status === 'approved') {
                $anggaran = Anggaran::query()
                    ->whereKey($anggaranId)
                    ->where('tahun', $spt->tahun)
                    ->where('kegiatan_id', $spt->kegiatan_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $remainingCents = Money::toCents($anggaran->pagu) - Money::toCents($anggaran->realisasi);

                if ($totalCents > $remainingCents) {
                    throw ValidationException::withMessages([
                        'anggaran_id' => 'Realisasi melebihi sisa pagu',
                    ]);
                }

                $newBudgetRealization = Money::toCents($anggaran->realisasi) + $totalCents;
                if ($newBudgetRealization > 999999999999999) {
                    throw ValidationException::withMessages([
                        'anggaran_id' => 'Realisasi melebihi sisa pagu',
                    ]);
                }
                $anggaran->realisasi = Money::fromCents($newBudgetRealization);
                $anggaran->save();
            }

            foreach ($records as $record) {
                $record->update([
                    'status_verifikasi' => $status,
                    'verified_by' => $approver->getKey(),
                    'verified_at' => now(),
                    'catatan_verifikasi' => $note,
                ]);

                DB::table('activity_logs')->insert([
                    'type' => 'approval',
                    'action' => $status === 'approved' ? 'Approve realisasi' : 'Reject realisasi',
                    'user_id' => $approver->getKey(),
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($status === 'approved') {
                $hasEmployees = $spt->sptPegawai()->exists();
                $hasUnapprovedEmployees = $spt->sptPegawai()
                    ->whereDoesntHave('realisasi', fn ($query) => $query->where('status_verifikasi', 'approved'))
                    ->exists();
                if ($hasEmployees && ! $hasUnapprovedEmployees) {
                    $spt->update(['status_spt' => 'rampung']);
                }
            }

            return $records->load('sptPegawai.spt');
        });

        $warnings = $this->sendNotifications($records, $status, $note);

        return [
            'records' => $records,
            'warnings' => $warnings,
        ];
    }

    private function sendNotifications(Collection $records, string $status, ?string $note): array
    {
        $warnings = [];

        foreach ($records as $record) {
            $record->loadMissing('sptPegawai.pegawai', 'sptPegawai.spt');
            $pegawai = $record->sptPegawai?->pegawai;
            $email = $pegawai?->email;
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $warnings[] = 'Notifikasi tidak terkirim untuk '.($pegawai?->nama ?? 'pegawai tanpa identitas').': email kosong atau tidak valid.';

                continue;
            }

            try {
                Notification::route('mail', $email)->notify(new SptRealisasiReviewed(
                    $record->sptPegawai->spt->no_spt,
                    $status,
                    $note,
                ));
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                $warnings[] = "Notifikasi email gagal dikirim ke {$email}.";
            }
        }

        return $warnings;
    }
}
