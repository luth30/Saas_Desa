<?php

namespace App\Contracts\Services;

use App\DTOs\ChatbotResponse;
use App\Models\Faq;
use App\Models\Tenant;
use Illuminate\Support\Collection;

interface ChatbotServiceInterface
{
    /**
     * Process a chatbot message for a tenant by scoring active FAQs and
     * returning the best match (or a fallback when no FAQ scores at or above
     * the configured confidence threshold).
     */
    public function processMessage(Tenant $tenant, string $message): ChatbotResponse;

    /**
     * Return the active FAQs for the given tenant.
     *
     * @return Collection<int, Faq>
     */
    public function getFaqs(Tenant $tenant): Collection;

    /**
     * Create a new FAQ record for the given tenant.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFaq(Tenant $tenant, array $data): Faq;

    /**
     * Update the given FAQ with the supplied attributes.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFaq(Faq $faq, array $data): Faq;

    /**
     * Convenience helper that returns just the matched answer string for the
     * given question, or null when the chatbot falls back.
     */
    public function findAnswer(Tenant $tenant, string $question): ?string;
}
