<?php

namespace common\services;

/**
 * Nomor ayat dan awal juz dari Quran Metadata, Tanzil Project (CC BY).
 * https://tanzil.net/docs/quran_metadata
 */
final class PpgQuran
{
    private const SURAT = [
        1 => ['Al-Fatihah', 7],
        2 => ['Al-Baqarah', 286],
        3 => ['Ali Imran', 200],
        4 => ['An-Nisa', 176],
        5 => ['Al-Maidah', 120],
        6 => ['Al-An’aam', 165],
        7 => ['Al-A’raf', 206],
        8 => ['Al-Anfaal', 75],
        9 => ['At-Taubah', 129],
        10 => ['Yunus', 109],
        11 => ['Hud', 123],
        12 => ['Yusuf', 111],
        13 => ['Ar-Ra’d', 43],
        14 => ['Ibrahim', 52],
        15 => ['Al-Hijr', 99],
        16 => ['An-Nahl', 128],
        17 => ['Al-Isra', 111],
        18 => ['Al-Kahf', 110],
        19 => ['Maryam', 98],
        20 => ['Taha', 135],
        21 => ['Al-Anbiyaa', 112],
        22 => ['Al-Hajj', 78],
        23 => ['Al-Mu’minun', 118],
        24 => ['An-Nur', 64],
        25 => ['Al-Furqaan', 77],
        26 => ['Asy-Syu’ara', 227],
        27 => ['An-Naml', 93],
        28 => ['Al-Qasas', 88],
        29 => ['Al-Ankaboot', 69],
        30 => ['Ar-Rum', 60],
        31 => ['Luqman', 34],
        32 => ['As-Sajdah', 30],
        33 => ['Al-Ahzaab', 73],
        34 => ['Saba', 54],
        35 => ['Faatir', 45],
        36 => ['Yasin', 83],
        37 => ['As-Saffat', 182],
        38 => ['Sad', 88],
        39 => ['Az-Zumar', 75],
        40 => ['Gafir', 85],
        41 => ['Fussilat', 54],
        42 => ['Asy-Syura', 53],
        43 => ['Az-Zukhruf', 89],
        44 => ['Ad-Dukhaan', 59],
        45 => ['Al-Jaathiya', 37],
        46 => ['Al-Ahqaf', 35],
        47 => ['Muhammad', 38],
        48 => ['Al-Fath', 29],
        49 => ['Al-Hujurat', 18],
        50 => ['Qaf', 45],
        51 => ['Az-Zariyat', 60],
        52 => ['At-Tur', 49],
        53 => ['An-Najm', 62],
        54 => ['Al-Qamar', 55],
        55 => ['Ar-Rahman', 78],
        56 => ['Al-Waqi’ah', 96],
        57 => ['Al-Hadid', 29],
        58 => ['Al-Mujadalah', 22],
        59 => ['Al-Hasyr', 24],
        60 => ['Al-Mumtahanah', 13],
        61 => ['As-Saff', 14],
        62 => ['Al-Jumu’ah', 11],
        63 => ['Al-Munaafiqoon', 11],
        64 => ['At-Taghaabun', 18],
        65 => ['At-Talaq', 12],
        66 => ['At-Tahrim', 12],
        67 => ['Al-Mulk', 30],
        68 => ['Al-Qalam', 52],
        69 => ['Al-Haqqah', 52],
        70 => ['Al-Ma’arij', 44],
        71 => ['Nuh', 28],
        72 => ['Al-Jinn', 28],
        73 => ['Al-Muzzammil', 20],
        74 => ['Al-Muddassir', 56],
        75 => ['Al-Qiyamah', 40],
        76 => ['Al-Insan', 31],
        77 => ['Al-Mursalat', 50],
        78 => ['An-Naba’', 40],
        79 => ['An-Nazi’at', 46],
        80 => ['‘Abasa', 42],
        81 => ['At-Takwir', 29],
        82 => ['Al-Infitar', 19],
        83 => ['Al-Mutaffifin', 36],
        84 => ['Al-Insyiqaq', 25],
        85 => ['Al-Buruj', 22],
        86 => ['At-Tariq', 17],
        87 => ['Al-A’la', 19],
        88 => ['Al-Gasyiyah', 26],
        89 => ['Al-Fajr', 30],
        90 => ['Al-Balad', 20],
        91 => ['Asy-Syams', 15],
        92 => ['Al-Lail', 21],
        93 => ['Ad-Duha', 11],
        94 => ['Asy-Syarh', 8],
        95 => ['At-Tin', 8],
        96 => ['Al-‘Alaq', 19],
        97 => ['Al-Qadr', 5],
        98 => ['Al-Bayyinah', 8],
        99 => ['Az-Zalzalah', 8],
        100 => ['Al-‘Adiyat', 11],
        101 => ['Al-Qari’ah', 11],
        102 => ['At-Takasur', 8],
        103 => ['Al-‘Asr', 3],
        104 => ['Al-Humazah', 9],
        105 => ['Al-Fil', 5],
        106 => ['Quraisy', 4],
        107 => ['Al-Ma’un', 7],
        108 => ['Al-Kausar', 3],
        109 => ['Al-Kafirun', 6],
        110 => ['An-Nasr', 3],
        111 => ['Al-Lahab', 5],
        112 => ['Al-Ikhlas', 4],
        113 => ['Al-Falaq', 5],
        114 => ['An-Nas', 6],
    ];

    private const AWAL_JUZ = [
        1 => [1, 1],
        2 => [2, 142],
        3 => [2, 253],
        4 => [3, 93],
        5 => [4, 24],
        6 => [4, 148],
        7 => [5, 82],
        8 => [6, 111],
        9 => [7, 88],
        10 => [8, 41],
        11 => [9, 93],
        12 => [11, 6],
        13 => [12, 53],
        14 => [15, 1],
        15 => [17, 1],
        16 => [18, 75],
        17 => [21, 1],
        18 => [23, 1],
        19 => [25, 21],
        20 => [27, 56],
        21 => [29, 46],
        22 => [33, 31],
        23 => [36, 28],
        24 => [39, 32],
        25 => [41, 47],
        26 => [46, 1],
        27 => [51, 31],
        28 => [58, 1],
        29 => [67, 1],
        30 => [78, 1],
    ];

    public static function suratOptions(): array
    {
        $options = [];
        foreach (self::SURAT as $number => [$name]) {
            $options[$number] = "$number. $name";
        }
        return $options;
    }

    public static function suratName(int $number): string
    {
        return self::SURAT[$number][0];
    }

    public static function ayatCount(int $surat): int
    {
        return self::SURAT[$surat][1] ?? 0;
    }

    public static function ayatCounts(): array
    {
        return array_map(static fn (array $surat): int => $surat[1], self::SURAT);
    }

    public static function juzStart(int $juz): array
    {
        return self::AWAL_JUZ[$juz];
    }

    public static function juzEnd(int $juz): array
    {
        if ($juz === 30) {
            return [114, self::ayatCount(114)];
        }
        [$surat, $ayat] = self::juzStart($juz + 1);
        return $ayat > 1 ? [$surat, $ayat - 1] : [$surat - 1, self::ayatCount($surat - 1)];
    }

    public static function formData(): array
    {
        $juz = [];
        foreach (self::AWAL_JUZ as $number => $start) {
            $juz[$number] = ['start' => $start, 'end' => self::juzEnd($number)];
        }
        return ['juz' => $juz, 'ayat' => self::ayatCounts()];
    }
}
