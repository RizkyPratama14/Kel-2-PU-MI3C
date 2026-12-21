<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Camera;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * US-1007: Controller untuk fitur ulasan, kritik, dan saran dari penyewa.
 */
class ReviewController extends Controller
{
    /**
     * Daftar ulasan/masukan publik yang berstatus 'tampil'.
     */
    public function index(Request $request)
    {
        $query = Review::with(['user:id,name', 'camera:id,nama,merek'])
            ->tampil()
            ->orderByDesc('id');

        if ($request->filled('kategori') && in_array(strtolower((string) $request->kategori), Review::VALID_KATEGORIS, true)) {
            $query->kategori((string) $request->kategori);
        }

        if ($request->filled('camera_id')) {
            $query->where('camera_id', (int) $request->camera_id);
        }

        $reviews = $query->get();

        $avgRating = Review::tampil()
            ->where('kategori', Review::KATEGORI_ULASAN)
            ->whereNotNull('rating')
            ->when($request->filled('camera_id'), fn ($q) => $q->where('camera_id', (int) $request->camera_id))
            ->avg('rating');

        $payload = [
            'reviews'     => $reviews,
            'rata_rating' => $avgRating !== null ? round((float) $avgRating, 2) : null,
            'total'       => $reviews->count(),
        ];

        if ($request->expectsJson() || ! view()->exists('ulasan.index')) {
            return response()->json($payload);
        }

        $payload['cameras'] = Camera::orderBy('nama')->get(['id', 'nama', 'merek']);

        return view('ulasan.index', $payload);
    }

    /**
     * Simpan ulasan, kritik, atau saran baru dari penyewa yang sudah login (US-1007).
     */
    public function store(StoreReviewRequest $request)
    {
        $validated = $request->validated();

        $review = Review::create([
            'user_id'    => Auth::id(),
            'camera_id'  => $validated['camera_id'] ?? null,
            'booking_id' => $validated['booking_id'] ?? null,
            'kategori'   => $validated['kategori'],
            'rating'     => $validated['rating'] ?? null,
            'judul'      => $validated['judul'] ?? null,
            'isi_pesan'  => $validated['isi_pesan'],
            'status'     => Review::STATUS_TAMPIL,
        ]);

        $message = match ($review->kategori) {
            Review::KATEGORI_ULASAN => 'Terima kasih! Ulasan Anda berhasil dikirim.',
            Review::KATEGORI_KRITIK => 'Terima kasih! Kritik Anda berhasil dicatat untuk evaluasi kami.',
            default                 => 'Terima kasih! Saran Anda berhasil dikirim.',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data'    => $review->load(['user:id,name', 'camera:id,nama,merek']),
            ], 201);
        }

        return back()->with('success', $message);
    }

    /**
     * Daftar seluruh ulasan, kritik, dan saran untuk Admin.
     */
    public function adminIndex(Request $request)
    {
        $query = Review::with(['user:id,name,email,no_whatsapp', 'camera:id,nama,merek', 'booking:id,kode_booking'])
            ->orderByDesc('id');

        if ($request->filled('kategori') && in_array(strtolower((string) $request->kategori), Review::VALID_KATEGORIS, true)) {
            $query->kategori((string) $request->kategori);
        }

        if ($request->filled('status') && in_array(strtolower((string) $request->status), Review::VALID_STATUSES, true)) {
            $query->where('status', strtolower((string) $request->status));
        }

        $reviews = $query->get();

        if ($request->expectsJson() || ! view()->exists('admin.reviews.index')) {
            return response()->json([
                'data'  => $reviews,
                'total' => $reviews->count(),
            ]);
        }

        return view('admin.reviews.index', compact('reviews'));
    }

    /**
     * Perbarui status moderasi ulasan (baru, tampil, disembunyikan).
     */
    public function updateStatus(Request $request, Review $review)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:baru,tampil,disembunyikan'],
        ], [
            'status.required' => 'Status ulasan wajib dipilih.',
            'status.in'       => 'Status ulasan harus bernilai baru, tampil, atau disembunyikan.',
        ]);

        $review->update(['status' => $validated['status']]);

        $message = "Status ulasan berhasil diubah menjadi {$review->status}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data'    => $review->fresh(),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Hapus ulasan oleh Admin.
     */
    public function destroy(Request $request, Review $review)
    {
        $review->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ulasan berhasil dihapus.']);
        }

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
