<?php

namespace App\Domain\Achievement;

class AchievementFields
{
    public const TYPES = ['competition', 'paper', 'product'];

    public const SCALES = ['internal', 'nasional', 'internasional'];

    /**
     * @return array<string, array{label: string, name: string, ph: string, sub: string, subPh: string, web: string, proof: string, scale: ?string, statuses: list<string>}>
     */
    public static function all(): array
    {
        return [
            'competition' => [
                'label' => 'Competition',
                'name' => 'Nama Lomba',
                'ph' => 'Hackathon Nasional 2026',
                'sub' => 'Sub Cabang Lomba',
                'subPh' => 'Mobile App',
                'web' => 'Website Lomba',
                'proof' => 'Bukti mengikuti lomba',
                'scale' => 'Skala Lomba',
                'statuses' => ['partisipan', 'semifinalis', 'finalis', 'juara 3', 'juara 2', 'juara 1', 'others'],
            ],
            'paper' => [
                'label' => 'Paper',
                'name' => 'Judul Paper',
                'ph' => 'Prediksi Churn dengan Random Forest',
                'sub' => 'Konferensi / Jurnal',
                'subPh' => 'ICCSCI 2026',
                'web' => 'Website / DOI',
                'proof' => 'Bukti submit atau acceptance',
                'scale' => 'Skala Konferensi / Jurnal',
                'statuses' => ['submitted', 'accepted', 'presented'],
            ],
            'product' => [
                'label' => 'Product',
                'name' => 'Nama Produk',
                'ph' => 'Aplikasi Kasir UMKM',
                'sub' => 'Deskripsi Singkat',
                'subPh' => 'Aplikasi kasir untuk warung',
                'web' => 'URL Produk / Repository',
                'proof' => 'Bukti produk (tangkapan layar, dokumen)',
                'scale' => null,
                'statuses' => ['draft', 'selesai', 'dirilis'],
            ],
        ];
    }

    public static function for(string $type): array
    {
        return self::all()[$type] ?? self::all()['competition'];
    }

    public static function hasScale(string $type): bool
    {
        return self::for($type)['scale'] !== null;
    }
}
