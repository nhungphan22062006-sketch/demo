<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatAndPasswordToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_show_password_checkbox_is_rendered_on_all_password_forms(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Hiện mật khẩu')
            ->assertSee('data-toggle-password', false);

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('Hiện mật khẩu')
            ->assertSee('data-toggle-password', false);

        $this->get(route('admin.login'))
            ->assertStatus(200)
            ->assertSee('Hiện mật khẩu')
            ->assertSee('data-toggle-password', false);

        $customer = User::where('role', 'customer')->firstOrFail();
        $this->actingAs($customer);
        $this->get(route('account.profile'))
            ->assertStatus(200)
            ->assertSee('Hiện mật khẩu')
            ->assertSee('data-toggle-password', false);

        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->actingAs($admin);

        foreach ([
            route('admin.customers.create'),
            route('admin.customers.edit', $customer->id),
            route('admin.staff.create'),
            route('admin.staff.edit', $staff->id),
        ] as $url) {
            $this->get($url)
                ->assertStatus(200)
                ->assertSee('Hiện mật khẩu')
                ->assertSee('data-toggle-password', false);
        }
    }

    public function test_customer_frontend_renders_bottom_right_chat_widget(): void
    {
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('tataCustomerChatWidget', false)
            ->assertSee('Chat với TATA')
            ->assertSee('Hỗ Trợ Trực Tuyến TATA')
            ->assertDontSee('Kênh Quản Trị');
    }

    public function test_customer_and_admin_can_exchange_direct_messages(): void
    {
        $customer = User::where('role', 'customer')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        // 1. Customer sends a message
        $this->actingAs($customer);
        $this->postJson(route('chat.store'), ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        $sendRes = $this->postJson(route('chat.store'), [
            'message' => 'Cho mình hỏi đơn hàng giao tới Mỹ Tho mất bao lâu ạ?',
        ]);

        $sendRes->assertStatus(201)
            ->assertJsonPath('message.sender_type', 'customer')
            ->assertJsonPath('message.message', 'Cho mình hỏi đơn hàng giao tới Mỹ Tho mất bao lâu ạ?');

        $conversation = ChatConversation::where('user_id', $customer->id)->firstOrFail();

        // 2. Admin opens inbox and sees unread customer message, then replies
        $this->actingAs($admin);
        $this->get(route('admin.chats.index'))
            ->assertStatus(200)
            ->assertSee($customer->name)
            ->assertSee('Cho mình hỏi đơn hàng giao tới Mỹ Tho mất bao lâu ạ?');

        // Customer message was marked read when admin opened the conversation
        $this->assertEquals(
            0,
            ChatMessage::where('conversation_id', $conversation->id)
                ->where('sender_type', ChatMessage::SENDER_CUSTOMER)
                ->where('is_read', false)
                ->count()
        );

        $replyRes = $this->postJson(route('admin.chats.reply', $conversation->id), [
            'message' => 'Chào bạn, đơn giao khu vực Mỹ Tho dự kiến 25-30 phút nhé!',
        ]);

        $replyRes->assertStatus(201)
            ->assertJsonPath('message.sender_type', 'admin')
            ->assertJsonPath('message.message', 'Chào bạn, đơn giao khu vực Mỹ Tho dự kiến 25-30 phút nhé!');

        // 3. Customer polls without mark_read -> sees unread_count = 1; with mark_read=1 -> clears to 0
        $this->actingAs($customer);
        $this->getJson(route('chat.messages'))
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonFragment(['message' => 'Chào bạn, đơn giao khu vực Mỹ Tho dự kiến 25-30 phút nhé!']);

        $this->getJson(route('chat.messages', ['mark_read' => 1]))
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);
    }

    public function test_guest_visitor_can_chat_and_non_admin_cannot_access_admin_chat_inbox(): void
    {
        // Guest sends message
        $guestRes = $this->postJson(route('chat.store'), [
            'customer_name' => 'Khách Hỏi Món',
            'message' => 'Combo Trọn Vị còn hàng không shop?',
        ]);
        $guestRes->assertStatus(201);

        $conversation = ChatConversation::where('customer_name', 'Khách Hỏi Món')->firstOrFail();
        $this->assertNull($conversation->user_id);
        $this->assertNotEmpty($conversation->guest_token);

        // Guest cannot access admin chat inbox
        $this->get(route('admin.chats.index'))->assertRedirect(route('admin.login'));

        // Customer & staff cannot access admin chat inbox
        $customer = User::where('role', 'customer')->firstOrFail();
        $this->actingAs($customer);
        $this->get(route('admin.chats.index'))->assertStatus(403);

        $staff = User::where('role', 'staff')->firstOrFail();
        $this->actingAs($staff);
        $this->get(route('admin.chats.index'))->assertStatus(403);
    }
}
