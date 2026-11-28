<?php

namespace Tests\Unit;

use App\Models\Card;
use App\Support\VCard;
use Tests\TestCase;

class VCardTest extends TestCase
{
    public function test_name_is_split_into_first_and_last(): void
    {
        $this->assertSame(['Mary Ann', 'Smith'], VCard::splitName('Mary Ann Smith'));
        $this->assertSame(['Cher', ''], VCard::splitName('Cher'));
    }

    public function test_special_characters_are_escaped(): void
    {
        $this->assertSame('Smith\, Jones \; Partners', VCard::escape('Smith, Jones ; Partners'));
    }

    public function test_card_is_converted_to_vcard(): void
    {
        // We build a card in memory, without touching the database.
        $card = new Card([
            'full_name' => 'Zoë Brontë',
            'company' => 'Brontë Design',
            'phone' => '+1 212 555 0147',
        ]);
        $card->setRelation('links', collect());

        $vcard = VCard::fromCard($card);

        $this->assertStringStartsWith("BEGIN:VCARD\r\nVERSION:3.0\r\n", $vcard);
        $this->assertStringContainsString("N:Brontë;Zoë;;;\r\n", $vcard);
        $this->assertStringContainsString("TEL;TYPE=CELL:+1 212 555 0147\r\n", $vcard);
        $this->assertStringNotContainsString('EMAIL', $vcard);
        $this->assertStringEndsWith("END:VCARD\r\n", $vcard);
    }
}
