<?php

namespace App\Services;

use Sastrawi\Stemmer\StemmerFactory;
use Sastrawi\StopWordRemover\StopWordRemoverFactory;

class TextPreprocessor
{
    private $stemmer;
    private $stopword;
    private $whitelist;
    private $topicDictionaryCache;

    public function __construct()
    {
        $stemmerFactory = new StemmerFactory();
        $this->stemmer = $stemmerFactory->createStemmer();

        $stopWordFactory = new StopWordRemoverFactory();
        $this->stopword = $stopWordFactory->createStopWordRemover();

        // Memuat whitelist dan menyeragamkan huruf serta spasi.
        $this->whitelist = collect(config('technical_whitelist.terms', []))
            ->map(fn ($term) => mb_strtolower(trim($term)))
            ->sortByDesc(fn ($term) => mb_strlen($term))
            ->values()
            ->all();

        $this->topicDictionaryCache = null;
    }

    /**
     * Membersihkan teks melalui pipeline NLP terpusat.
     */
    public function process(?string $text): string
    {
        return $this->processText($text, true, true);
    }

    /**
     * Menormalkan teks untuk pencocokan topik tanpa
     * memetakan alias ke target dan tanpa mencatat istilah baru.
     */
    public function processForTopicMatching(?string $text): string
    {
        return $this->processText($text, false, false);
    }

    private function processText(
        ?string $text,
        bool $applyTopicDictionary,
        bool $logUnknownTerms
    ): string {
        if (blank($text)) {
            return '';
        }

        // 1. Case folding.
        $cleaned = mb_strtolower(trim($text));

        // 2. Normalisasi tanda hubung di antara huruf atau angka.
        // Contoh: content-based menjadi content based.
        $cleaned = preg_replace(
            '/(?<=[\p{L}\p{N}])\p{Pd}(?=[\p{L}\p{N}])/u',
            ' ',
            $cleaned
        );

        // 3. Menghapus tanda baca dan simbol lainnya.
        // Karakter underscore dipertahankan untuk placeholder.
        $cleaned = preg_replace(
            '/[^\p{L}\p{N}\s_]/u',
            ' ',
            $cleaned
        );

        // 4. Menyeragamkan spasi.
        $cleaned = preg_replace('/\s+/u', ' ', $cleaned);
        $cleaned = trim($cleaned);

        // 5. Melindungi seluruh istilah whitelist.
        // Perlindungan dilakukan sebelum stopword removal dan stemming.
        $protectedTerms = [];

        foreach ($this->whitelist as $index => $term) {
            $placeholder = "__whitelist_{$index}__";

            // Batas kata agar istilah tidak cocok sebagai bagian kata lain.
            $pattern = '/(?<![\p{L}\p{N}_])'
                . preg_quote($term, '/')
                . '(?![\p{L}\p{N}_])/u';

            $cleaned = preg_replace($pattern, $placeholder, $cleaned);

            $protectedTerms[$placeholder] = $term;
        }

        // 6. Menghapus stopword.
        // Istilah whitelist tetap aman karena sudah diganti placeholder.
        $cleaned = $this->stopword->remove($cleaned);

        if ($cleaned === '') {
            return '';
        }

        // 7. Tokenisasi.
        $tokens = preg_split(
            '/\s+/u',
            $cleaned,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $processed = [];

        foreach ($tokens as $token) {

            // 8. Mengembalikan istilah whitelist.
            if (isset($protectedTerms[$token])) {
                $protectedTerm = $protectedTerms[$token];

                // Alias whitelist satu kata tetap dapat dipetakan
                // ke target kanonis melalui TopicDictionary.
                // Whitelist berbentuk frasa tetap dipertahankan.
                $mapping = (
                    $applyTopicDictionary
                    && !str_contains($protectedTerm, ' ')
                )
                    ? $this->lookupTopicDictionary($protectedTerm)
                    : null;

                $processed[] = $mapping ?? $protectedTerm;

                continue;
            }

            // Melewati token angka dan token sangat pendek.
            if (
                preg_match('/^\d+$/u', $token)
                || mb_strlen($token) <= 1
            ) {
                $processed[] = $token;
                continue;
            }

            // 9. Alias-first lookup melalui TopicDictionary.
            $mapping = $applyTopicDictionary
                ? $this->lookupTopicDictionary($token)
                : null;

            if ($mapping) {
                $processed[] = $mapping;
                continue;
            }

            // 10. Melindungi token teknis yang mengandung angka
            // atau karakter khusus yang masih tersisa.
            if (preg_match('/[0-9]|[^a-z0-9_]/u', $token)) {
                $processed[] = $token;
                continue;
            }

            // 11. Stemming untuk token biasa.
            $stemmed = $this->stemmer->stem($token);
            $processed[] = $stemmed;

            // 12. Mencatat istilah yang belum dikenali.
            if (
                $logUnknownTerms
                && ! $mapping
                && mb_strlen($token) > 3
            ) {
                $this->logUnknownTerm($token);
            }
        }

        return implode(' ', $processed);
    }

    private function lookupTopicDictionary(string $keyword): ?string
    {
        if ($this->topicDictionaryCache === null) {
            $this->topicDictionaryCache = cache()->rememberForever(
                'topic_dictionary_keyword_to_topic',
                function () {
                    return \App\Models\TopicDictionary::query()
                        ->pluck('target_topic', 'keyword')
                        ->map(fn ($target) => mb_strtolower($target))
                        ->toArray();
                }
            );
        }

        $keyword = mb_strtolower($keyword);

        return $this->topicDictionaryCache[$keyword] ?? null;
    }

    private function logUnknownTerm(string $token): void
    {
        try {
            $path = storage_path('logs/unknown_terms.log');

            $line = '[' . now()->toDateTimeString() . '] '
                . $token . PHP_EOL;

            file_put_contents(
                $path,
                $line,
                FILE_APPEND | LOCK_EX
            );
        } catch (\Throwable $e) {
            // Kegagalan pencatatan tidak boleh menghentikan preprocessing.
        }
    }
}
