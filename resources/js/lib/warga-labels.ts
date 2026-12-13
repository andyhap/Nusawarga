const ROLE_LABELS: Record<string, string> = {
    warga: 'Warga',
    sekretaris: 'Sekretaris',
    bendahara: 'Bendahara',
    ketua: 'Ketua RT',
};

const FAMILY_RELATIONSHIP_LABELS: Record<string, string> = {
    kepala_keluarga: 'Kepala Keluarga',
    suami: 'Suami',
    istri: 'Istri',
    anak: 'Anak',
    menantu: 'Menantu',
    cucu: 'Cucu',
    orang_tua: 'Orang Tua',
    mertua: 'Mertua',
    famili_lain: 'Famili Lain',
    lainnya: 'Lainnya',
};

const RELIGION_LABELS: Record<string, string> = {
    islam: 'Islam',
    kristen: 'Kristen',
    katolik: 'Katolik',
    hindu: 'Hindu',
    buddha: 'Buddha',
    konghucu: 'Konghucu',
    kepercayaan: 'Kepercayaan',
};

const MARITAL_STATUS_LABELS: Record<string, string> = {
    belum_kawin: 'Belum Kawin',
    kawin: 'Kawin',
    cerai_hidup: 'Cerai Hidup',
    cerai_mati: 'Cerai Mati',
};

const RESIDENCY_STATUS_LABELS: Record<string, string> = {
    tetap: 'Tetap',
    pendatang: 'Pendatang',
};

const GENDER_LABELS: Record<string, string> = {
    L: 'Laki-laki',
    P: 'Perempuan',
};

const POPULATION_EVENT_TYPE_LABELS: Record<string, string> = {
    lahir: 'Kelahiran',
    meninggal: 'Kematian',
    pindah_masuk: 'Pindah Masuk',
    pindah_keluar: 'Pindah Keluar',
    pindah_kk: 'Pindah KK',
    ganti_kepala: 'Penggantian Kepala Keluarga',
};

const CHANGE_FIELD_LABELS: Record<string, string> = {
    address: 'Alamat',
    whatsapp_number: 'Nomor WhatsApp',
    education: 'Pendidikan',
    occupation: 'Pekerjaan',
    marital_status: 'Status Perkawinan',
    blood_type: 'Golongan Darah',
};

export function roleLabel(value: string): string {
    return ROLE_LABELS[value] ?? value;
}

export function familyRelationshipLabel(value: string): string {
    return FAMILY_RELATIONSHIP_LABELS[value] ?? value;
}

export function religionLabel(value: string): string {
    return RELIGION_LABELS[value] ?? value;
}

export function maritalStatusLabel(value: string): string {
    return MARITAL_STATUS_LABELS[value] ?? value;
}

export function residencyStatusLabel(value: string): string {
    return RESIDENCY_STATUS_LABELS[value] ?? value;
}

export function genderLabel(value: string): string {
    return GENDER_LABELS[value] ?? value;
}

export function populationEventTypeLabel(value: string): string {
    return POPULATION_EVENT_TYPE_LABELS[value] ?? value;
}

export function changeFieldLabel(field: string): string {
    return CHANGE_FIELD_LABELS[field] ?? field;
}

export function formatChangeFieldValue(
    field: string,
    value: string | null | undefined,
): string {
    if (value === null || value === undefined || value.trim() === '') {
        return 'Belum diisi';
    }

    if (field === 'marital_status') {
        return maritalStatusLabel(value);
    }

    if (field === 'blood_type' && value === '-') {
        return 'Tidak diketahui';
    }

    return value;
}
