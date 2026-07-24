<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\ChatbotServiceInterface;
use App\DTOs\ChatbotResponse;
use App\Models\Faq;
use App\Models\Tenant;
use App\Services\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ChatbotService
    {
        return app(ChatbotService::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
        ], $overrides));
    }

    private function createFaq(Tenant $tenant, array $overrides = []): Faq
    {
        $attributes = array_merge([
            'tenant_id' => $tenant->id,
            'question' => 'Bagaimana cara membuat KTP?',
            'answer' => 'Datang ke kantor desa membawa KK.',
            'category' => 'umum',
            'keywords' => ['ktp', 'kartu', 'tanda', 'penduduk'],
            'hit_count' => 0,
            'is_active' => true,
        ], $overrides);

        return Faq::withoutTenantScope()->create($attributes);
    }

    // --- container binding -------------------------------------------------

    public function test_interface_resolves_to_chatbot_service(): void
    {
        $resolved = app(ChatbotServiceInterface::class);

        $this->assertInstanceOf(ChatbotService::class, $resolved);
    }

    // --- empty / whitespace inputs (R10.6) --------------------------------

    public function test_empty_message_returns_fallback_without_querying_faqs(): void
    {
        $tenant = $this->createTenant();
        // Create a FAQ so we can verify hit_count never changes.
        $faq = $this->createFaq($tenant);

        $response = $this->service()->processMessage($tenant, '');

        $this->assertTrue($response->isFallback);
        $this->assertSame(ChatbotService::FALLBACK_MESSAGE, $response->answer);
        $this->assertNull($response->faqId);
        $this->assertSame(0.0, $response->confidence);

        $faq->refresh();
        $this->assertSame(0, $faq->hit_count);
    }

    public function test_whitespace_only_message_returns_fallback(): void
    {
        $tenant = $this->createTenant();
        $faq = $this->createFaq($tenant);

        $response = $this->service()->processMessage($tenant, "   \t\n   ");

        $this->assertTrue($response->isFallback);
        $this->assertSame(ChatbotService::FALLBACK_MESSAGE, $response->answer);

        $faq->refresh();
        $this->assertSame(0, $faq->hit_count);
    }

    // --- tenant has no active FAQs (R10.3) --------------------------------

    public function test_returns_fallback_when_tenant_has_no_active_faqs(): void
    {
        $tenant = $this->createTenant();
        $this->createFaq($tenant, ['is_active' => false]);

        $response = $this->service()->processMessage($tenant, 'Bagaimana cara membuat KTP?');

        $this->assertTrue($response->isFallback);
        $this->assertNull($response->faqId);
    }

    // --- successful match (R10.1, R10.2) ----------------------------------

    public function test_returns_faq_answer_when_match_above_threshold(): void
    {
        $tenant = $this->createTenant();
        $faq = $this->createFaq($tenant, [
            'question' => 'Bagaimana cara membuat KTP?',
            'answer' => 'Datang ke kantor desa membawa KK dan akta lahir.',
            'keywords' => ['ktp', 'kartu', 'penduduk'],
            'hit_count' => 0,
        ]);

        $response = $this->service()->processMessage($tenant, 'Cara buat KTP?');

        $this->assertFalse($response->isFallback);
        $this->assertSame($faq->id, $response->faqId);
        $this->assertSame('Datang ke kantor desa membawa KK dan akta lahir.', $response->answer);
        $this->assertGreaterThanOrEqual(ChatbotService::CONFIDENCE_THRESHOLD, $response->confidence);
        $this->assertLessThanOrEqual(1.0, $response->confidence);

        // hit_count incremented
        $faq->refresh();
        $this->assertSame(1, $faq->hit_count);
    }

    // --- non-match below threshold (R10.3) --------------------------------

    public function test_returns_fallback_when_no_faq_matches_above_threshold(): void
    {
        $tenant = $this->createTenant();
        $faq = $this->createFaq($tenant, [
            'question' => 'Bagaimana cara membuat KTP?',
            'keywords' => ['ktp'],
            'hit_count' => 5,
        ]);

        $response = $this->service()->processMessage(
            $tenant,
            'Apa kabar selamat siang halo dunia teman teman semuanya'
        );

        $this->assertTrue($response->isFallback);
        $this->assertSame(ChatbotService::FALLBACK_MESSAGE, $response->answer);
        $this->assertNull($response->faqId);

        $faq->refresh();
        $this->assertSame(5, $faq->hit_count); // unchanged
    }

    // --- tie-breaking (R10.7) ---------------------------------------------

    public function test_ties_are_broken_by_highest_hit_count(): void
    {
        $tenant = $this->createTenant();

        $low = $this->createFaq($tenant, [
            'question' => 'KTP elektronik',
            'answer' => 'Jawaban A (hit_count rendah)',
            'keywords' => ['ktp'],
            'hit_count' => 2,
        ]);

        $high = $this->createFaq($tenant, [
            'question' => 'KTP elektronik',
            'answer' => 'Jawaban B (hit_count tinggi)',
            'keywords' => ['ktp'],
            'hit_count' => 50,
        ]);

        $response = $this->service()->processMessage($tenant, 'KTP');

        $this->assertSame($high->id, $response->faqId);
        $this->assertSame('Jawaban B (hit_count tinggi)', $response->answer);

        $high->refresh();
        $low->refresh();
        $this->assertSame(51, $high->hit_count);
        $this->assertSame(2, $low->hit_count);
    }

    // --- tenant isolation -------------------------------------------------

    public function test_only_matches_faqs_belonging_to_the_given_tenant(): void
    {
        $tenantA = $this->createTenant([
            'name' => 'Desa A',
            'slug' => 'desa-a',
            'domain' => 'desa-a.smartvillage.id',
        ]);
        $tenantB = $this->createTenant([
            'name' => 'Desa B',
            'slug' => 'desa-b',
            'domain' => 'desa-b.smartvillage.id',
        ]);

        // Only tenant B has the FAQ.
        $faqB = $this->createFaq($tenantB, [
            'question' => 'Bagaimana cara membuat KTP?',
            'answer' => 'Jawaban Desa B',
            'keywords' => ['ktp'],
        ]);

        $response = $this->service()->processMessage($tenantA, 'Cara buat KTP?');

        $this->assertTrue($response->isFallback);
        $this->assertNull($response->faqId);

        $faqB->refresh();
        $this->assertSame(0, $faqB->hit_count);
    }

    // --- normalize() (R10.5) ----------------------------------------------

    public function test_normalize_lowercases_and_trims_input(): void
    {
        $output = $this->service()->normalize('   Hello World!   ');

        $this->assertSame('hello world', $output);
    }

    public function test_normalize_removes_non_alphanumeric_except_spaces(): void
    {
        $output = $this->service()->normalize('KTP? siapa-saja, & berapa lama!!!');

        // Punctuation replaced with spaces, collapsed, trimmed.
        $this->assertSame('ktp siapa saja berapa lama', $output);
    }

    public function test_normalize_collapses_repeated_whitespace(): void
    {
        $output = $this->service()->normalize("hello\n\n\tworld   foo");

        $this->assertSame('hello world foo', $output);
    }

    public function test_normalize_returns_empty_string_for_only_punctuation(): void
    {
        $output = $this->service()->normalize('!!!???...');

        $this->assertSame('', $output);
    }

    // --- confidence bounds (R10.4) ----------------------------------------

    public function test_confidence_score_is_in_unit_interval_for_match(): void
    {
        $tenant = $this->createTenant();
        $this->createFaq($tenant, [
            'question' => 'Apa itu KTP?',
            'keywords' => ['ktp'],
        ]);

        $response = $this->service()->processMessage($tenant, 'KTP');

        $this->assertGreaterThanOrEqual(0.0, $response->confidence);
        $this->assertLessThanOrEqual(1.0, $response->confidence);
    }

    public function test_confidence_score_is_zero_for_fallback(): void
    {
        $tenant = $this->createTenant();

        $response = $this->service()->processMessage($tenant, '');

        $this->assertSame(0.0, $response->confidence);
    }

    // --- findAnswer wrapper ----------------------------------------------

    public function test_find_answer_returns_null_for_fallback(): void
    {
        $tenant = $this->createTenant();

        $this->assertNull($this->service()->findAnswer($tenant, ''));
    }

    public function test_find_answer_returns_answer_string_for_match(): void
    {
        $tenant = $this->createTenant();
        $this->createFaq($tenant, [
            'question' => 'Apa itu KTP?',
            'answer' => 'Kartu Tanda Penduduk.',
            'keywords' => ['ktp'],
        ]);

        $this->assertSame(
            'Kartu Tanda Penduduk.',
            $this->service()->findAnswer($tenant, 'KTP')
        );
    }

    // --- response shape ---------------------------------------------------

    public function test_process_message_returns_chatbot_response_dto(): void
    {
        $tenant = $this->createTenant();

        $response = $this->service()->processMessage($tenant, '');

        $this->assertInstanceOf(ChatbotResponse::class, $response);
    }
}
