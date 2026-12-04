<?php

namespace App\Enums;

enum JenisDokumen: string
{
    case SuratPermohonan = 'surat_permohonan';
    case Proposal = 'proposal';
    case BuktiMou = 'bukti_mou';
    case Akreditasi = 'akreditasi';
    case ProposalKompetensi = 'proposal_kompetensi';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::SuratPermohonan => 'Surat permohonan',
            self::Proposal => 'Proposal',
            self::BuktiMou => 'Bukti MoU',
            self::Akreditasi => 'Akreditasi',
            self::ProposalKompetensi => 'Proposal kompetensi',
            self::Lainnya => 'Lainnya',
        };
    }

    /** KF-04: surat, proposal, bukti MoU, akreditasi. */
    public static function wajib(): array
    {
        return [self::SuratPermohonan, self::Proposal, self::BuktiMou, self::Akreditasi];
    }
}
