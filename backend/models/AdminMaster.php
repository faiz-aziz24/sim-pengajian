<?php

namespace backend\models;

use common\models\{Daerah, Desa, Jamaah, Keluarga, Kelompok, OperatorRoles, Penceramah, PosInfaq};

final class AdminMaster
{
    public const LOOKUPS = [
        'daerah_id' => [Daerah::class, 'nama_daerah'],
        'desa_id' => [Desa::class, 'nama_desa'],
        'kelompok_id' => [Kelompok::class, 'nama_kelompok'],
        'keluarga_id' => [Keluarga::class, 'no_kk'],
        'jamaah_id' => [Jamaah::class, 'nama_lengkap'],
        'kepala_keluarga_id' => [Jamaah::class, 'nama_lengkap'],
    ];

    public const JAMAAH_STATUSES = ['AKTIF', 'MERANTAU', 'KELUAR_DAERAH', 'MENINGGAL', 'PINDAH_FAHAM', 'PENCERAMAH_LUAR'];

    public const DEFINITIONS = [
        'daerah' => [
            'class' => Daerah::class,
            'label' => 'Daerah',
            'fields' => ['nama_daerah' => 'Nama daerah'],
            'columns' => ['nama_daerah' => 'Nama daerah'],
        ],
        'desa' => [
            'class' => Desa::class,
            'label' => 'Desa',
            'fields' => ['daerah_id' => 'Daerah induk', 'nama_desa' => 'Nama desa'],
            'columns' => ['nama_desa' => 'Nama desa', 'daerah_id' => 'Daerah'],
        ],
        'kelompok' => [
            'class' => Kelompok::class,
            'label' => 'Kelompok dan Masjid',
            'fields' => [
                'desa_id' => 'Desa induk', 'nama_kelompok' => 'Nama kelompok',
                'nama_masjid' => 'Nama masjid', 'alamat_masjid' => 'Alamat masjid',
            ],
            'columns' => [
                'nama_kelompok' => 'Nama kelompok', 'nama_masjid' => 'Nama masjid',
                'desa_id' => 'Desa', 'daerah_induk' => 'Daerah',
            ],
        ],
        'keluarga' => [
            'class' => Keluarga::class,
            'label' => 'Keluarga',
            'fields' => ['no_kk' => 'Nomor kartu keluarga', 'alamat_domisili' => 'Alamat domisili', 'kepala_keluarga_id' => 'Kepala keluarga'],
            'columns' => ['no_kk' => 'Nomor kartu keluarga', 'kepala_keluarga_id' => 'Kepala keluarga',
                'jumlah_anggota' => 'Jumlah anggota', 'alamat_domisili' => 'Alamat domisili'],
        ],
        'jamaah' => [
            'class' => Jamaah::class,
            'label' => 'Jamaah',
            'fields' => [
                'kelompok_id' => 'Kelompok', 'nama_lengkap' => 'Nama lengkap', 'keluarga_id' => 'Nomor kartu keluarga',
                'jenis_kelamin' => 'Jenis kelamin', 'tanggal_lahir' => 'Tanggal lahir', 'no_telepon' => 'Nomor WhatsApp',
                'hubungan_keluarga' => 'Hubungan keluarga', 'status_pernikahan' => 'Status pernikahan',
                'is_berpenghasilan' => 'Berpenghasilan', 'is_ready_taaruf' => 'Ditandai siap Ta’aruf', 'username' => 'Username',
            ],
            'columns' => [
                'nama_lengkap' => 'Nama lengkap', 'kelompok_id' => 'Kelompok',
                'username' => 'Username', 'status_jamaah' => 'Status jamaah',
            ],
        ],
        'penceramah' => [
            'class' => Penceramah::class,
            'label' => 'Penceramah',
            'fields' => [
                'jamaah_id' => 'Jamaah', 'spesialisasi_materi' => 'Spesialisasi materi',
                'is_penceramah_luar' => 'Penceramah luar', 'catatan' => 'Catatan',
            ],
            'columns' => ['jamaah_id' => 'Nama penceramah', 'spesialisasi_materi' => 'Spesialisasi materi', 'is_penceramah_luar' => 'Penceramah luar'],
        ],
        'pos' => [
            'class' => PosInfaq::class,
            'label' => 'Pos Infaq',
            'fields' => [
                'daerah_id' => 'Daerah', 'nama_pos' => 'Nama pos', 'jenis_pos' => 'Jenis pos',
                'tingkat_penerima' => 'Tingkat penerima akhir', 'deskripsi' => 'Deskripsi', 'is_active' => 'Pos aktif',
            ],
            'columns' => [
                'kode_pos' => 'Kode pos', 'nama_pos' => 'Nama pos', 'daerah_id' => 'Daerah', 'jenis_pos' => 'Jenis pos',
                'tingkat_penerima' => 'Tingkat penerima akhir', 'is_active' => 'Aktif',
            ],
        ],
        'role' => [
            'class' => OperatorRoles::class,
            'label' => 'Peran Operator',
            'fields' => [
                'jamaah_id' => 'Akun jamaah', 'role_type' => 'Peran', 'scope_level' => 'Cakupan',
                'daerah_id' => 'Daerah', 'desa_id' => 'Desa', 'kelompok_id' => 'Kelompok',
            ],
            'columns' => ['jamaah_id' => 'Nama jamaah', 'role_type' => 'Peran', 'scope_level' => 'Cakupan', 'wilayah' => 'Wilayah'],
        ],
    ];
}
