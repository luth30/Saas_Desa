<?php

namespace App\DTOs;

/**
 * Response object returned by the ChatbotService for a single message.
 *
 * - `answer` is either the matched FAQ answer or the fallback message.
 * - `confidence` is in the range [0.0, 1.0]. For fallback responses it is 0.0.
 * - `faqId` references the matched FAQ when a match was found, otherwise null.
 * - `isFallback` is true when no FAQ matched at or above the confidence
 *   threshold (or when the input was empty / no FAQs were available).
 */
final class ChatbotResponse
{
    public function __construct(
        public readonly string $answer,
        public readonly float $confidence,
        public readonly ?int $faqId,
        public readonly bool $isFallback,
    ) {
    }
}
