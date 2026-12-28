<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Finds blocked terms in the text of a donation, seeing through the usual
 * tricks: accents, capitals, punctuation, spaced-out letters and digits
 * standing in for letters.
 */
class ListingScreener
{
    private const LOOKALIKES = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's'];

    /**
     * @return list<string> the blocked terms found
     */
    public function flaggedTerms(string ...$texts): array
    {
        return $this->matching(config('moderation.blocked_terms', []), ...$texts);
    }

    /**
     * Whether a message talks about money or codes, the usual signs of a scam.
     */
    public function looksLikeScam(string $text): bool
    {
        // A postal code is asked for all the time when arranging a pickup.
        $text = preg_replace('/c[oó]digo[\s-]+postal/iu', ' ', $text) ?? $text;

        return $this->matching(config('moderation.message_warning_terms', []), $text) !== [];
    }

    /**
     * @param  array<int, string>  $terms
     * @return list<string> the terms found
     */
    private function matching(array $terms, string ...$texts): array
    {
        [$tokens, $spelled] = $this->tokens(implode(' ', $texts));
        $sentence = ' '.implode(' ', $tokens).' ';

        $found = [];

        foreach ($terms as $term) {
            $words = $this->tokens((string) $term)[0];
            $needle = ' '.implode(' ', $words).' ';

            if ($words === []) {
                continue;
            }

            // Letters typed one by one may carry a neighbouring one-letter word ("é c o c a").
            $spelledOut = count($words) === 1 && strlen($words[0]) >= 4
                && array_filter($spelled, fn (string $run): bool => str_contains($run, $words[0])) !== [];

            if (str_contains($sentence, $needle) || $spelledOut) {
                $found[] = (string) $term;
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * @return array{list<string>, list<string>} every word, and the words that were typed letter by letter
     */
    private function tokens(string $text): array
    {
        $words = [];

        // Invisible characters are dropped and the euro sign is spelled out before anything else.
        $text = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        $text = str_replace('€', ' euros ', $text);

        foreach (preg_split('/\s+/', Str::lower(Str::ascii($text)), flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            // Digits only count as letters inside a word, so "20" stays a number.
            if (preg_match('/[a-z]/', $word) === 1) {
                $word = strtr($word, self::LOOKALIKES);
            }

            array_push($words, ...(preg_split('/[^a-z0-9]+/', $word, flags: PREG_SPLIT_NO_EMPTY) ?: []));
        }

        // "c o c a" becomes "coca".
        $tokens = [];
        $spelled = [];
        $letters = '';

        foreach ([...$words, ''] as $word) {
            if (strlen($word) === 1) {
                $letters .= $word;

                continue;
            }

            if ($letters !== '') {
                $tokens[] = $letters;

                if (strlen($letters) > 1) {
                    $spelled[] = $letters;
                }

                $letters = '';
            }

            if ($word !== '') {
                $tokens[] = $word;
            }
        }

        return [$tokens, $spelled];
    }
}
