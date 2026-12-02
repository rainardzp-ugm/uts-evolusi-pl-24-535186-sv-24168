<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiBookLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_loan_endpoints(): void
    {
        $this->getJson('/api/loans')->assertStatus(401);
        $this->postJson('/api/loans', ['book_id' => 1])->assertStatus(401);
    }

    public function test_authenticated_user_can_borrow_available_book_and_decrements_stock(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create([
            'title' => 'Clean Code',
            'stock' => 3,
        ]);

        $response = $this->postJson('/api/loans', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.book_id', $book->id)
            ->assertJsonPath('data.returned_at', null)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'user_id',
                    'book_id',
                    'loan_code',
                    'borrowed_at',
                    'due_at',
                    'returned_at',
                    'book',
                ],
            ]);

        $this->assertDatabaseHas('book_loans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'returned_at' => null,
        ]);

        $this->assertSame(2, $book->fresh()->stock);
    }

    public function test_borrowing_book_with_zero_stock_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create([
            'title' => 'Out Of Stock Book',
            'stock' => 0,
        ]);

        $response = $this->postJson('/api/loans', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Stok buku habis.');

        $this->assertDatabaseCount('book_loans', 0);
        $this->assertSame(0, $book->fresh()->stock);
    }

    public function test_third_active_loan_by_same_user_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book1 = Book::factory()->create(['stock' => 2]);
        $book2 = Book::factory()->create(['stock' => 2]);
        $book3 = Book::factory()->create(['stock' => 2]);

        $this->postJson('/api/loans', ['book_id' => $book1->id])->assertStatus(201);
        $this->postJson('/api/loans', ['book_id' => $book2->id])->assertStatus(201);

        $thirdResponse = $this->postJson('/api/loans', ['book_id' => $book3->id]);

        $thirdResponse->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Maksimal 2 buku dapat dipinjam secara bersamaan.');

        $this->assertSame(2, BookLoan::where('user_id', $user->id)->whereNull('returned_at')->count());
        $this->assertSame(2, $book3->fresh()->stock);
    }

    public function test_borrowing_same_active_book_twice_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create(['stock' => 5]);

        $this->postJson('/api/loans', ['book_id' => $book->id])->assertStatus(201);

        $duplicateResponse = $this->postJson('/api/loans', ['book_id' => $book->id]);

        $duplicateResponse->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Buku ini sedang Anda pinjam.');

        $this->assertSame(4, $book->fresh()->stock);
    }

    public function test_owner_can_return_book_and_restores_stock_and_prevents_double_return(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create(['stock' => 2]);

        $loanResponse = $this->postJson('/api/loans', ['book_id' => $book->id]);
        $loanResponse->assertStatus(201);
        $loanId = $loanResponse->json('data.id');

        $this->assertSame(1, $book->fresh()->stock);

        $returnResponse = $this->postJson("/api/loans/{$loanId}/return");
        $returnResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNotNull(BookLoan::find($loanId)?->returned_at);
        $this->assertSame(2, $book->fresh()->stock);

        $secondReturn = $this->postJson("/api/loans/{$loanId}/return");
        $secondReturn->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Buku sudah dikembalikan.');
    }

    public function test_other_user_cannot_return_someone_elses_loan(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $otherUser = User::factory()->create(['email' => 'other@example.com']);
        $book = Book::factory()->create(['stock' => 2]);

        Sanctum::actingAs($owner);
        $loanResponse = $this->postJson('/api/loans', ['book_id' => $book->id]);
        $loanResponse->assertStatus(201);
        $loanId = $loanResponse->json('data.id');

        Sanctum::actingAs($otherUser);
        $forbiddenResponse = $this->postJson("/api/loans/{$loanId}/return");
        $forbiddenResponse->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Anda tidak berhak mengembalikan peminjaman ini.');

        $this->assertNull(BookLoan::find($loanId)?->returned_at);
        $this->assertSame(1, $book->fresh()->stock);
    }

    public function test_user_only_sees_their_own_loans(): void
    {
        $userA = User::factory()->create(['email' => 'usera@example.com']);
        $userB = User::factory()->create(['email' => 'userb@example.com']);
        $book1 = Book::factory()->create(['stock' => 3]);
        $book2 = Book::factory()->create(['stock' => 3]);

        Sanctum::actingAs($userA);
        $this->postJson('/api/loans', ['book_id' => $book1->id])->assertStatus(201);

        Sanctum::actingAs($userB);
        $this->postJson('/api/loans', ['book_id' => $book2->id])->assertStatus(201);

        $listResponse = $this->getJson('/api/loans');
        $listResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.book_id', $book2->id);
    }
}
