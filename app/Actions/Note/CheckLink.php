<?php

namespace App\Actions\Note;

use App\Models\Note;

class CheckLink
{
    /**
     * Check if link already exists (exact or domain match)
     */
    public function execute(string $url): array
    {
        // Parse the input URL to get domain
        $inputDomain = $this->extractDomain($url);

        if (! $inputDomain) {
            return [
                'exists' => false,
                'matches' => [],
            ];
        }

        // Build query for exact match OR domain match
        $query = Note::query()
            ->whereNotNull('link')
            ->where('link', '!=', '')
            ->where(function ($q) use ($url, $inputDomain) {
                // Exact match
                $q->where('link', $url)
                    // Domain match using LIKE
                    ->orWhere('link', 'like', '%://'.$inputDomain.'/%')
                    ->orWhere('link', 'like', '%://'.$inputDomain);
            });

        $notes = $query->get(['id', 'name', 'link', 'link_summarize']);

        // Categorize matches
        $exactMatches = [];
        $domainMatches = [];

        foreach ($notes as $note) {
            $noteDomain = $this->extractDomain($note->link);

            $matchData = [
                'id' => $note->id,
                'name' => $note->name,
                'link' => $note->link,
                'match_type' => $note->link === $url ? 'exact' : 'domain',
            ];

            if ($note->link === $url) {
                $exactMatches[] = $matchData;
            } elseif ($noteDomain === $inputDomain || $this->isSubdomainMatch($inputDomain, $noteDomain)) {
                $domainMatches[] = $matchData;
            }
        }

        return [
            'exists' => count($exactMatches) > 0 || count($domainMatches) > 0,
            'matches' => array_merge($exactMatches, $domainMatches),
        ];
    }

    /**
     * Extract domain from URL
     */
    protected function extractDomain(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parsed = parse_url($url);
        $host = $parsed['host'] ?? null;

        if (! $host) {
            return null;
        }

        return $host;
    }

    /**
     * Check if two domains match (including subdomain)
     * e.g., blog.example.com matches example.com
     */
    protected function isSubdomainMatch(?string $domain1, ?string $domain2): bool
    {
        if (! $domain1 || ! $domain2) {
            return false;
        }

        // Remove www. prefix if present
        $domain1 = $this->removeWww($domain1);
        $domain2 = $this->removeWww($domain2);

        // Get root domain (last two parts for common TLDs)
        $parts1 = explode('.', $domain1);
        $parts2 = explode('.', $domain2);

        // Get root domain (at least last 2 parts)
        $root1 = count($parts1) >= 2
            ? implode('.', array_slice($parts1, -2))
            : $domain1;
        $root2 = count($parts2) >= 2
            ? implode('.', array_slice($parts2, -2))
            : $domain2;

        return $root1 === $root2;
    }

    /**
     * Remove www. prefix from domain
     */
    protected function removeWww(string $domain): string
    {
        return preg_replace('/^www\./', '', $domain);
    }
}
