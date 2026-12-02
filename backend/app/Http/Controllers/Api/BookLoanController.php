<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookLoan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BookLoanController extends Controller
{
    public const MAX_ACTIVE_LOANS = 2;

    /**
     * Tampilkan daftar peminjaman milik pengguna yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $loans = $request->user()
            ->bookLoans()
            ->with('book:id,title,author,year,stock')
            ->latest('borrowed_at')
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $loans,
        ], 200);
    }

    /**
     * Buat peminjaman buku baru (mengurangi stok & menegakkan batas peminjaman aktif).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => 'required|integer',
        ]);

        $user = $request->user();

        return DB::transaction(function () use ($validated, $user): JsonResponse {
            $book = Book::lockForUpdate()->find($validated['book_id']);

            if (! $book) {
                return response()->json([
                    'success' => false,
                    'message' => 'Buku tidak ditemukan.',
                ], 404);
            }

            $alreadyBorrowed = BookLoan::where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->whereNull('returned_at')
                ->exists();

            if ($alreadyBorrowed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Buku ini sedang Anda pinjam.',
                ], 422);
            }

            $activeLoanCount = BookLoan::where('user_id', $user->id)
                ->whereNull('returned_at')
                ->count();

            if ($activeLoanCount >= self::MAX_ACTIVE_LOANS) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maksimal 2 buku dapat dipinjam secara bersamaan.',
                ], 422);
            }

            if ($book->stock < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok buku habis.',
                ], 422);
            }

            $book->decrement('stock');

            $borrowedAt = now();
            $loan = BookLoan::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'loan_code' => 'LN-' . $borrowedAt->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'borrowed_at' => $borrowedAt,
                'due_at' => $borrowedAt->copy()->addDays(7),
                'returned_at' => null,
            ]);

            $loan->load('book:id,title,author,year,stock');

            Log::info('Book borrowed', [
                'actor' => 'authenticated_user',
                'user_id' => $user->id,
                'book_id' => $book->id,
                'loan_id' => $loan->id,
                'loan_code' => $loan->loan_code,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dipinjam.',
                'data' => $loan,
            ], 201);
        });
    }

    /**
     * Kembalikan buku yang sedang dipinjam dan pulihkan stok.
     */
    public function returnBook(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($id, $user): JsonResponse {
            $loan = BookLoan::lockForUpdate()->find($id);

            if (! $loan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data peminjaman tidak ditemukan.',
                ], 404);
            }

            if ((int) $loan->user_id !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak berhak mengembalikan peminjaman ini.',
                ], 403);
            }

            if ($loan->returned_at !== null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Buku sudah dikembalikan.',
                ], 422);
            }

            $loan->update([
                'returned_at' => now(),
            ]);

            Book::whereKey($loan->book_id)->increment('stock');

            $loan->load('book:id,title,author,year,stock');

            Log::info('Book returned', [
                'actor' => 'authenticated_user',
                'user_id' => $user->id,
                'book_id' => $loan->book_id,
                'loan_id' => $loan->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dikembalikan.',
                'data' => $loan,
            ], 200);
        });
    }
}
