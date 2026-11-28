<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Chapter 2's "Security review": old links must keep working when an address changes */
class SlugHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_address_redirects_to_the_new_one(): void
    {
        $card = Card::factory()->create(['slug' => 'zoe-bronte']);
        $card->update(['slug' => 'zoe-bronte-design']);

        $this->get('/c/zoe-bronte')->assertRedirect('/c/zoe-bronte-design')->assertStatus(301);
        $this->get('/c/zoe-bronte/vcard')->assertRedirect('/c/zoe-bronte-design/vcard');
        $this->get('/c/no-such-card')->assertNotFound();
    }

    public function test_another_card_cannot_take_an_old_address(): void
    {
        Card::factory()->create(['slug' => 'zoe-bronte'])->update(['slug' => 'zoe-bronte-design']);

        // Another user tries to take the old address: QR codes printed with it must not lead to them
        $this->actingAs(User::factory()->create())->post(route('cards.store'), [
            'full_name' => 'Zoë Brontë',
            'slug' => 'zoe-bronte',
            'theme' => 'classic',
        ])->assertSessionHasErrors('slug');

        // The generated address skips the old one too
        $this->assertSame('zoe-bronte-2', Card::uniqueSlug('Zoë Brontë'));
    }

    public function test_card_can_return_to_its_own_old_address(): void
    {
        $card = Card::factory()->create(['slug' => 'zoe-bronte']);
        $card->update(['slug' => 'zoe-bronte-design']);

        $this->actingAs($card->user)->put(route('cards.update', $card), [
            'full_name' => $card->full_name,
            'slug' => 'zoe-bronte',
            'theme' => 'classic',
        ])->assertSessionHasNoErrors();

        $this->assertSame('zoe-bronte', $card->fresh()->slug);
        $this->assertSame(['zoe-bronte-design'], $card->slugHistories()->pluck('slug')->all());
    }
}
