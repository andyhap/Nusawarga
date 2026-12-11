<?php

namespace App\Domain\Dokumen\Enums;

enum DocumentRequestLogAction: string
{
    case Diajukan = 'diajukan';
    case DikirimUlang = 'dikirim_ulang';
    case PerluPerbaikan = 'perlu_perbaikan';
    case Diverifikasi = 'diverifikasi';
    case Ditolak = 'ditolak';
    case Disetujui = 'disetujui';
    case Dibatalkan = 'dibatalkan';
    case Cetak = 'cetak';
    case CetakUlang = 'cetak_ulang';
    case SiapDiambil = 'siap_diambil';
    case Diambil = 'diambil';
    case DiteruskanRw = 'diteruskan_rw';
}
