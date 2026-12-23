<?php

declare(strict_types=1);

namespace App\Import;

use App\Membership\HostFeature;

/** Turns „Du, FK, NR, HBf 2 km“ into ticked equipment; whatever is not understood stays in the notes. */
final class Abbreviations
{
    /** @return array{0:list<string>,1:string,2:array{house?:int,garden?:int}} features, remaining notes, places */
    public static function parse(string $text): array
    {
        $features = [];
        $rest = [];
        $places = [];
        foreach (preg_split('/\s*[,;]\s*/u', trim($text)) ?: [] as $part) {
            if ($part === '') {
                continue;
            }
            $tokens = preg_split('/\s+/u', $part) ?: [];
            $codes = [];
            $counts = [];
            foreach ($tokens as $token) {
                if (($code = HostFeature::fromAbbreviation($token)) !== null) {
                    $codes[] = $code;
                } elseif (preg_match('/^([HG]):?(\d{1,2})$/', $token, $m)) {
                    $counts[$m[1] === 'H' ? 'house' : 'garden'] = (int) $m[2];
                } else {
                    // One unknown word makes the whole phrase a note: „S von München“ is no sleeping bag.
                    $rest[] = $part;
                    continue 2;
                }
            }
            $features = array_merge($features, $codes);
            $places = $counts + $places;
        }

        return [HostFeature::clean($features), implode(', ', $rest), $places];
    }
}
