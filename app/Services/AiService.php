<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiService
{
    public function generateLaporan(string $tujuan, int $lama, string $kegiatan, string $pegawai): string
    {
        $apiKey = config('services.gemini.key');
        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $prompt = "Buatkan paragraf laporan perjalanan dinas ke {$tujuan} selama {$lama} hari untuk kegiatan {$kegiatan} oleh {$pegawai}. Gaya formal pemerintahan Indonesia, dengan format per hari (hari, tanggal).";

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='.rawurlencode($apiKey),
                    [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                    ]
                );
        } catch (ConnectionException) {
            throw new RuntimeException('Tidak dapat terhubung ke layanan Gemini.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Layanan Gemini gagal membuat draf laporan.');
        }

        $content = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('Layanan Gemini tidak mengembalikan teks laporan.');
        }

        return trim($content);
    }
}
