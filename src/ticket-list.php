<?php
namespace Saklig;

/** Søk og sortering av en allerede tilgangskontrollert saksliste. Klassen henter aldri flere saker. */
final class TicketList
{
    public const SORTS = [
        'id_desc' => 'Saksnummer: høyest først',
        'id_asc' => 'Saksnummer: lavest først',
        'customer_asc' => 'Kundenavn: stigende',
        'customer_desc' => 'Kundenavn: synkende',
        'subject_asc' => 'Emne: stigende',
        'subject_desc' => 'Emne: synkende',
    ];
    public string $query;
    public string $status;
    public string $sort;

    public function __construct(array $input, array $statuses)
    {
        // GET kan manipuleres til arrays eller ugyldig UTF-8; bruk bare korte tekstverdier.
        $query = is_string($input['q'] ?? null) ? trim($input['q']) : '';
        $this->query = mb_check_encoding($query, 'UTF-8') ? mb_substr($query, 0, 150, 'UTF-8') : '';
        $this->status = is_string($input['status'] ?? null) && in_array($input['status'], $statuses, true) ? $input['status'] : '';
        $this->sort = is_string($input['sort'] ?? null) && isset(self::SORTS[$input['sort']]) ? $input['sort'] : 'id_desc';
    }

    public function apply(array $tickets): array
    {
        $query = mb_strtolower($this->query, 'UTF-8');
        $tickets = array_filter($tickets, function (array $ticket, int $id) use ($query): bool {
            if ($this->status !== '' && $ticket['status'] !== $this->status) return false;
            if ($query === '') return true;
            // Delvis treff i navn/emne; saksnummer med eller uten # må treffe nøyaktig.
            return ltrim($query, '#') === (string) $id
                || mb_strpos(mb_strtolower($ticket['customer'], 'UTF-8'), $query) !== false
                || mb_strpos(mb_strtolower($ticket['subject'], 'UTF-8'), $query) !== false;
        }, ARRAY_FILTER_USE_BOTH);

        [$field, $direction] = explode('_', $this->sort);
        $factor = $direction === 'asc' ? 1 : -1;
        // Behold saks-ID som arraynøkkel: lenkene må fortsatt åpne riktig sak etter sortering.
        uksort($tickets, function (int $a, int $b) use ($tickets, $field, $factor): int {
            if ($field === 'id') return ($a <=> $b) * $factor;
            $result = strcmp($this->sortKey($tickets[$a][$field]), $this->sortKey($tickets[$b][$field]));
            return $result === 0 ? $b <=> $a : $result * $factor;
        });
        return $tickets;
    }

    private function sortKey(string $text): string
    {
        // Norsk alfabet avsluttes med æ, ø, å. Plasser disse etter z uten krav om intl-utvidelsen.
        return strtr(mb_strtolower($text, 'UTF-8'), ['æ' => '{a', 'ø' => '{b', 'å' => '{c']);
    }

    public function queryString(): string
    {
        return http_build_query(['q' => $this->query, 'status' => $this->status, 'sort' => $this->sort]);
    }
}
