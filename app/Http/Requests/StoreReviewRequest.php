<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * US-1007: Validasi pengiriman kritik, saran, dan ulasan dari penyewa yang sudah login.
 */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kategori') && is_string($this->input('kategori'))) {
            $this->merge([
                'kategori' => strtolower(trim($this->input('kategori'))),
            ]);
        }

        if ($this->has('isi_pesan') && is_string($this->input('isi_pesan'))) {
            $this->merge([
                'isi_pesan' => trim($this->input('isi_pesan')),
            ]);
        }

        if ($this->has('judul') && is_string($this->input('judul'))) {
            $trimmedJudul = trim($this->input('judul'));
            $this->merge([
                'judul' => $trimmedJudul === '' ? null : $trimmedJudul,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'kategori'   => ['required', 'in:ulasan,kritik,saran'],
            'rating'     => ['required_if:kategori,ulasan', 'nullable', 'integer', 'between:1,5'],
            'camera_id'  => ['nullable', 'exists:cameras,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'judul'      => ['nullable', 'string', 'max:120'],
            'isi_pesan'  => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori.required'  => 'Kategori pesan wajib dipilih (ulasan, kritik, atau saran).',
            'kategori.in'        => 'Kategori tidak valid. Pilih salah satu: ulasan, kritik, atau saran.',
            'rating.required_if' => 'Rating bintang (1–5) wajib diisi untuk ulasan kamera.',
            'rating.integer'     => 'Rating harus berupa angka bulat antara 1 sampai 5.',
            'rating.between'     => 'Rating harus bernilai antara 1 sampai 5.',
            'camera_id.exists'   => 'Unit kamera yang dipilih tidak ditemukan.',
            'booking_id.exists'  => 'Data booking yang dipilih tidak ditemukan.',
            'judul.max'          => 'Judul ulasan maksimal 120 karakter.',
            'isi_pesan.required' => 'Isi kritik, saran, atau ulasan wajib diisi.',
            'isi_pesan.min'      => 'Isi pesan minimal 10 karakter agar jelas dan bermakna.',
            'isi_pesan.max'      => 'Isi pesan maksimal 2000 karakter.',
        ];
    }

    /**
     * Validasi tambahan: jika booking_id diisi, pastikan booking milik user yang sedang login.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $bookingId = $this->input('booking_id');
            if ($bookingId !== null && $bookingId !== '' && $this->user()) {
                $booking = Booking::find($bookingId);
                if ($booking && (int) $booking->user_id !== (int) $this->user()->id) {
                    $v->errors()->add('booking_id', 'Anda hanya dapat menautkan ulasan ke booking milik akun Anda sendiri.');
                }
            }
        });
    }
}
