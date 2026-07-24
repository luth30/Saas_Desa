<?php

namespace Tests\Feature\Public;

use App\Livewire\Public\ChatbotWidget;
use App\Models\Faq;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature tests for the public ChatbotWidget Livewire component.
 * Validates Requirements 10.1, 10.2, 10.3, 10.6.
 */
class ChatbotWidgetTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Desa Chatbot Test',
            'slug' => 'desa-chatbot-test',
            'domain' => 'chatbot-test.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
        ]);

        // Bind tenant to container
        app()->instance('currentTenant', $this->tenant);
    }

    private function createWarga(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Warga Test',
            'email' => 'warga@test.com',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ], $overrides));
    }

    public function test_unauthenticated_user_sees_chat_input(): void
    {
        // Requirement 11.7: No authentication required
        Livewire::test(ChatbotWidget::class)
            ->assertSee('Ketik pertanyaan');
    }

    public function test_authenticated_warga_sees_chat_input(): void
    {
        $warga = $this->createWarga();

        Livewire::actingAs($warga)
            ->test(ChatbotWidget::class)
            ->assertSee('Ketik pertanyaan')
            ->assertDontSee('Login untuk menggunakan chatbot');
    }

    public function test_warga_can_send_message_and_receive_response(): void
    {
        $warga = $this->createWarga();

        Faq::create([
            'tenant_id' => $this->tenant->id,
            'question' => 'Bagaimana cara membuat KTP?',
            'answer' => 'Silakan datang ke kantor desa dengan membawa dokumen pendukung.',
            'keywords' => ['ktp', 'membuat', 'cara'],
            'is_active' => true,
        ]);

        Livewire::actingAs($warga)
            ->test(ChatbotWidget::class)
            ->set('message', 'cara membuat ktp')
            ->call('sendMessage')
            ->assertSet('message', '')
            ->assertSee('cara membuat ktp')
            ->assertSee('Silakan datang ke kantor desa dengan membawa dokumen pendukung.');
    }

    public function test_empty_message_is_not_sent(): void
    {
        $warga = $this->createWarga();

        Livewire::actingAs($warga)
            ->test(ChatbotWidget::class)
            ->set('message', '   ')
            ->call('sendMessage')
            ->assertSet('messages', []);
    }

    public function test_message_exceeding_500_chars_is_rejected(): void
    {
        $warga = $this->createWarga();

        $longMessage = str_repeat('a', 501);

        Livewire::actingAs($warga)
            ->test(ChatbotWidget::class)
            ->set('message', $longMessage)
            ->call('sendMessage')
            ->assertSet('messages', []);
    }

    public function test_unauthenticated_user_can_send_message(): void
    {
        // Requirement 11.7: No authentication required
        Faq::create([
            'tenant_id' => $this->tenant->id,
            'question' => 'Apa jam buka kantor desa?',
            'answer' => 'Kantor desa buka Senin-Jumat pukul 08.00-16.00.',
            'keywords' => ['jam', 'buka', 'kantor'],
            'is_active' => true,
        ]);

        Livewire::test(ChatbotWidget::class)
            ->set('message', 'jam buka kantor')
            ->call('sendMessage')
            ->assertSee('jam buka kantor')
            ->assertSee('Kantor desa buka Senin-Jumat pukul 08.00-16.00.');
    }

    public function test_fallback_response_when_no_faq_matches(): void
    {
        $warga = $this->createWarga();

        Livewire::actingAs($warga)
            ->test(ChatbotWidget::class)
            ->set('message', 'xyz random question no match')
            ->call('sendMessage')
            ->assertSee('Maaf, saya belum bisa menjawab pertanyaan itu');
    }
}
