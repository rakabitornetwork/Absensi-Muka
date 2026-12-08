<?php

return [
    'after' => ':Attribute harus setelah :date.',
    'after_or_equal' => ':Attribute tidak boleh sebelum :date.',
    'array' => ':Attribute tidak valid.',
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
    ],
    'boolean' => ':Attribute tidak valid.',
    'date_format' => 'Format :attribute tidak valid.',
    'digits' => ':Attribute harus :digits digit.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'file' => ':Attribute harus berupa berkas.',
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'list' => ':Attribute tidak valid.',
    'max' => [
        'numeric' => ':Attribute maksimal :max.',
        'file' => ':Attribute maksimal :max KB.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'mimes' => ':Attribute harus berformat: :values.',
    'min' => [
        'numeric' => ':Attribute minimal :min.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'required_with' => ':Attribute wajib diisi.',
    'size' => [
        'array' => ':Attribute harus berisi :size nilai.',
    ],
    'starts_with' => 'Format :attribute tidak valid.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah terdaftar.',
    'uploaded' => ':Attribute gagal diunggah.',

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'date' => 'tanggal',
        'logo' => 'logo',
        'office_latitude' => 'latitude kantor',
        'office_longitude' => 'longitude kantor',
        'max_radius_meters' => 'radius GPS',
        'face_match_threshold' => 'ambang batas wajah',
    ],
];
