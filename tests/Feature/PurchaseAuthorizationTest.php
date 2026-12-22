<?php

namespace Tests\Feature;

use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reader_can_only_view_their_own_purchase(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $purchase = Purchase::factory()->for($owner, 'user')->create();

        $this->assertTrue($owner->can('view', $purchase));
        $this->assertFalse($other->can('view', $purchase));
    }

    public function test_admin_and_developer_can_view_and_review_purchases(): void
    {
        $purchase = Purchase::factory()->create();

        foreach ([
            User::factory()->admin()->create(),
            User::factory()->developer()->create(),
        ] as $staff) {
            $this->assertTrue($staff->can('view', $purchase));
            $this->assertTrue($staff->can('review', $purchase));
        }
    }

    public function test_a_reader_cannot_review_a_purchase(): void
    {
        $reader = User::factory()->create();
        $purchase = Purchase::factory()->for($reader, 'user')->create();

        $this->assertFalse($reader->can('review', $purchase));
    }

    public function test_payment_proof_visibility_follows_the_purchase(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $purchase = Purchase::factory()->for($owner, 'user')->create();
        $proof = PaymentProof::factory()->for($purchase)->create();

        $this->assertTrue($owner->can('view', $proof));
        $this->assertFalse($other->can('view', $proof));
        $this->assertTrue($admin->can('view', $proof));
    }
}
