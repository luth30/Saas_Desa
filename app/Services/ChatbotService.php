<?php

namespace App\Services;

use App\Contracts\Services\ChatbotServiceInterface;
use App\DTOs\ChatbotResponse;
use App\Models\Faq;
use App\Models\Tenant;
use Illuminate\Support\Collection;

class ChatbotService implements ChatbotServiceInterface
{
    /**
     * Minimum confidence score required to return a matched FAQ answer.
     * Below this threshold the chatbot returns the fallback message.
     */
    public const CONFIDENCE_THRESHOLD = 0.3;

    /**
     * Fallback message returned when no FAQ matches with sufficient
     * confidence, or when the input is empty/whitespace-only, or when the
     * tenant has no active FAQs.
     */
    public const FALLBACK_MESSAGE = 'Maaf, saya belum bisa menjawab pertanyaan itu. Silakan hubungi kantor desa untuk informasi lebih lanjut.';

    /**
     * {@inheritDoc}
     */
    public function processMessage(Tenant $tenant, string $message): ChatbotResponse
    {
        // R10.6: empty / whitespace-only input returns fallback without
        // performing FAQ matching (no DB query).
        if (trim($message) === '') {
            return $this->fallback();
        }

        $normalized = $this->normalize($message);
        $messageTokens = $this->tokenize($normalized);

        if (count($messageTokens) === 0) {
            return $this->fallback();
        }

        $faqs = $this->getFaqsForTenant($tenant);

        if ($faqs->isEmpty()) {
            return $this->fallback();
        }

        $best = null;          // matched Faq
        $bestScore = 0.0;      // its confidence

        foreach ($faqs as $faq) {
            $score = $this->scoreFaq($faq, $messageTokens);

            if ($best === null || $score > $bestScore) {
                $best = $faq;
                $bestScore = $score;
                continue;
            }

            // R10.7: tie-break by highest hit_count when scores are equal.
            if ($score === $bestScore && $score > 0.0) {
                if ($faq->hit_count > $best->hit_count) {
                    $best = $faq;
                }
            }
        }

        // R10.3: below threshold -> fallback.
        if ($best === null || $bestScore < self::CONFIDENCE_THRESHOLD) {
            return $this->fallback();
        }

        // R10.2: increment hit_count on the matched FAQ.
        $best->increment('hit_count');

        return new ChatbotResponse(
            answer: $best->answer,
            confidence: $this->clamp01($bestScore),
            faqId: $best->id,
            isFallback: false,
        );
    }

    /**
     * {@inheritDoc}
     */
    public function getFaqs(Tenant $tenant): Collection
    {
        return $this->getFaqsForTenant($tenant);
    }

    /**
     * {@inheritDoc}
     */
    public function createFaq(Tenant $tenant, array $data): Faq
    {
        $data['tenant_id'] = $tenant->id;

        return Faq::withoutTenantScope()->create($data);
    }

    /**
     * {@inheritDoc}
     */
    public function updateFaq(Faq $faq, array $data): Faq
    {
        // tenant_id is immutable from this entry point.
        unset($data['tenant_id']);

        $faq->fill($data)->save();

        return $faq;
    }

    /**
     * {@inheritDoc}
     */
    public function findAnswer(Tenant $tenant, string $question): ?string
    {
        $response = $this->processMessage($tenant, $question);

        return $response->isFallback ? null : $response->answer;
    }

    /**
     * Normalize a chatbot input string per R10.5:
     * - lowercase
     * - trim leading/trailing whitespace
     * - replace any non-alphanumeric character (except spaces) with a space
     * - collapse repeated whitespace into a single space
     */
    public function normalize(string $input): string
    {
        $lower = mb_strtolower($input, 'UTF-8');

        // Replace anything that is not a-z, 0-9 or whitespace with a space.
        $cleaned = preg_replace('/[^a-z0-9\s]+/u', ' ', $lower) ?? '';

        // Collapse consecutive whitespace into a single ASCII space.
        $collapsed = preg_replace('/\s+/u', ' ', $cleaned) ?? '';

        return trim($collapsed);
    }

    /**
     * Fetch active FAQs for the tenant. Uses withoutTenantScope so this
     * service works correctly whether or not a tenant context is bound on
     * the application container.
     *
     * @return Collection<int, Faq>
     */
    private function getFaqsForTenant(Tenant $tenant): Collection
    {
        return Faq::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Compute a confidence score in [0.0, 1.0] for a single FAQ against the
     * tokenized normalized message.
     *
     * Score = (number of distinct message tokens that match a token from the
     * FAQ keywords or question) / max(distinct message token count, 1).
     */
    private function scoreFaq(Faq $faq, array $messageTokens): float
    {
        $faqTokens = $this->faqTokens($faq);

        if (count($faqTokens) === 0) {
            return 0.0;
        }

        $distinctMessageTokens = array_values(array_unique($messageTokens));
        $denominator = max(count($distinctMessageTokens), 1);

        $matches = 0;
        foreach ($distinctMessageTokens as $token) {
            if (in_array($token, $faqTokens, true)) {
                $matches++;
            }
        }

        return $this->clamp01($matches / $denominator);
    }

    /**
     * Build the deduplicated set of tokens for a FAQ, drawn from its
     * `keywords` array and the words of its normalized question.
     *
     * @return array<int, string>
     */
    private function faqTokens(Faq $faq): array
    {
        $tokens = [];

        $keywords = $faq->keywords;
        if (is_array($keywords)) {
            foreach ($keywords as $keyword) {
                if (! is_string($keyword)) {
                    continue;
                }
                foreach ($this->tokenize($this->normalize($keyword)) as $token) {
                    $tokens[] = $token;
                }
            }
        }

        foreach ($this->tokenize($this->normalize((string) $faq->question)) as $token) {
            $tokens[] = $token;
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Split a normalized string into non-empty whitespace-delimited tokens.
     *
     * @return array<int, string>
     */
    private function tokenize(string $normalized): array
    {
        if ($normalized === '') {
            return [];
        }

        $parts = preg_split('/\s+/u', $normalized) ?: [];

        return array_values(array_filter(
            $parts,
            static fn (string $token): bool => $token !== '',
        ));
    }

    /**
     * Clamp a float into the closed range [0.0, 1.0].
     */
    private function clamp01(float $value): float
    {
        if ($value < 0.0) {
            return 0.0;
        }
        if ($value > 1.0) {
            return 1.0;
        }

        return $value;
    }

    /**
     * Build the standard fallback ChatbotResponse.
     */
    private function fallback(): ChatbotResponse
    {
        return new ChatbotResponse(
            answer: self::FALLBACK_MESSAGE,
            confidence: 0.0,
            faqId: null,
            isFallback: true,
        );
    }
}
