<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatProductMentionAndReplyTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $seller;
    private User $otherUser;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::create([
            'username' => 'seller_chat_test',
            'full_name' => 'Seller Chat Store',
            'email' => 'seller_chat@example.test',
            'password' => bcrypt('password'),
            'role' => 'seller',
            'is_suspended' => false,
        ]);

        $this->customer = User::create([
            'username' => 'customer_chat_test',
            'full_name' => 'Customer Chat',
            'email' => 'customer_chat@example.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $this->otherUser = User::create([
            'username' => 'outsider_chat_test',
            'full_name' => 'Outsider User',
            'email' => 'outsider_chat@example.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $this->product = Product::create([
            'name' => 'Figma Pro 2 Tahun',
            'price' => 15000,
            'description' => 'Akun Figma Edu Pro 2 tahun bergaransi.',
            'creator_id' => $this->seller->id,
            'is_suspended' => false,
        ]);
    }

    public function test_catalog_detail_chat_button_passes_contact_id_and_product_id(): void
    {
        $response = $this->actingAs($this->customer)->get(route('catalog.show', $this->product->id));

        $response->assertStatus(200);
        $expectedUrl = route('chat.index', [
            'contact_id' => $this->seller->id,
            'product_id' => $this->product->id,
        ]);
        $response->assertSee($expectedUrl);
    }

    public function test_chat_page_displays_product_mention_composer_when_opened_from_product(): void
    {
        $response = $this->actingAs($this->customer)->get(route('chat.index', [
            'contact_id' => $this->seller->id,
            'product_id' => $this->product->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('id="productMentionComposer"', false);
        $response->assertSee('Figma Pro 2 Tahun');
        $response->assertSee('Rp 15.000');
        $response->assertSee('value="' . $this->product->id . '"', false);
    }

    public function test_user_can_send_product_mention_only_and_with_message_and_fetch_returns_product(): void
    {
        // 1. Product mention only (empty text message allowed)
        $resOnly = $this->actingAs($this->customer)->postJson(route('chat.send'), [
            'receiver_id' => $this->seller->id,
            'product_id' => $this->product->id,
        ]);

        $resOnly->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.product.id', $this->product->id)
            ->assertJsonPath('message.product.name', 'Figma Pro 2 Tahun')
            ->assertJsonPath('message.product.formatted_price', 'Rp 15.000');

        // 2. Product mention + text message
        $resWithText = $this->actingAs($this->customer)->postJson(route('chat.send'), [
            'receiver_id' => $this->seller->id,
            'product_id' => $this->product->id,
            'message' => 'Halo kak, apakah stok ready?',
        ]);

        $resWithText->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.message', 'Halo kak, apakah stok ready?')
            ->assertJsonPath('message.product.id', $this->product->id);

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $this->customer->id,
            'receiver_id' => $this->seller->id,
            'product_id' => $this->product->id,
            'message' => 'Halo kak, apakah stok ready?',
        ]);

        // 3. Seller fetches messages and sees product payload + unread notification
        $fetchRes = $this->actingAs($this->seller)->getJson(route('chat.fetch', $this->customer->id));
        $fetchRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.product.id', $this->product->id)
            ->assertJsonPath('messages.1.product.name', 'Figma Pro 2 Tahun');

        // 4. Notification includes product context
        $this->assertGreaterThanOrEqual(1, $this->seller->notifications()->count());
        $latestNotif = $this->seller->notifications()->latest()->first();
        $this->assertStringContainsString('Figma Pro 2 Tahun', (string) ($latestNotif->data['message'] ?? ''));
    }

    public function test_user_can_reply_to_existing_message_in_same_thread_and_combine_with_product(): void
    {
        $original = ChatMessage::create([
            'sender_id' => $this->customer->id,
            'receiver_id' => $this->seller->id,
            'message' => 'Apakah akun ini bergaransi 30 hari?',
            'product_id' => $this->product->id,
            'is_read' => false,
        ]);

        // Seller replies to customer's message
        $replyRes = $this->actingAs($this->seller)->postJson(route('chat.send'), [
            'receiver_id' => $this->customer->id,
            'message' => 'Betul kak, bergaransi penuh sesuai deskripsi.',
            'reply_to_message_id' => $original->id,
        ]);

        $replyRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.reply_to.id', $original->id)
            ->assertJsonPath('message.reply_to.is_mine', false)
            ->assertJsonPath('message.reply_to.snippet', 'Apakah akun ini bergaransi 30 hari?')
            ->assertJsonPath('message.reply_to.product_name', 'Figma Pro 2 Tahun');

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $this->seller->id,
            'receiver_id' => $this->customer->id,
            'reply_to_message_id' => $original->id,
        ]);

        // Customer fetches thread and sees quoted reply properly oriented (is_mine = true for original sender)
        $fetchRes = $this->actingAs($this->customer)->getJson(route('chat.fetch', $this->seller->id));
        $fetchRes->assertStatus(200)
            ->assertJsonPath('messages.1.reply_to.id', $original->id)
            ->assertJsonPath('messages.1.reply_to.is_mine', true);
    }

    public function test_reply_to_message_from_another_conversation_is_blocked_with_422(): void
    {
        // Private message between seller and otherUser
        $privateMsg = ChatMessage::create([
            'sender_id' => $this->otherUser->id,
            'receiver_id' => $this->seller->id,
            'message' => 'Rahasia transaksi user lain',
            'is_read' => false,
        ]);

        // Customer tries to reply to privateMsg (cross-conversation IDOR attempt)
        $res = $this->actingAs($this->customer)->postJson(route('chat.send'), [
            'receiver_id' => $this->seller->id,
            'message' => 'Coba intip pesan orang lain',
            'reply_to_message_id' => $privateMsg->id,
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseMissing('chat_messages', [
            'sender_id' => $this->customer->id,
            'reply_to_message_id' => $privateMsg->id,
        ]);
    }

    public function test_soft_deleted_mentioned_product_still_renders_safely_in_chat_history(): void
    {
        ChatMessage::create([
            'sender_id' => $this->customer->id,
            'receiver_id' => $this->seller->id,
            'message' => 'Tanya produk lama',
            'product_id' => $this->product->id,
            'is_read' => false,
        ]);

        $this->product->delete();

        $fetchRes = $this->actingAs($this->customer)->getJson(route('chat.fetch', $this->seller->id));
        $fetchRes->assertStatus(200)
            ->assertJsonPath('messages.0.product.name', 'Figma Pro 2 Tahun')
            ->assertJsonPath('messages.0.product.is_deleted', true)
            ->assertJsonPath('messages.0.product.url', null);
    }
}
