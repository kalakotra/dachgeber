<?php

declare(strict_types=1);

namespace App\Billing;

use App\Membership\Host;
use App\Support\Cipher;
use App\Support\Iban;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\SiteConfig\SiteConfig;

/** Fees and fee year from the settings. */
final class FeeSchedule
{
    public function __construct(
        public readonly int $standardCents,
        public readonly int $adfcCents,
        public readonly int $joiningCents,
        public readonly int $currentYear,
    ) {
    }

    public static function current(): self
    {
        $config = SiteConfig::current_site_config();

        return new self(
            (int) $config->FeeStandardCents,
            (int) $config->FeeAdfcCents,
            (int) $config->FeeJoiningCents,
            (int) $config->CurrentFeeYear ?: (int) date('Y', DBDatetime::now()->getTimestamp()),
        );
    }

    public function annual(bool $adfc): int
    {
        return $adfc ? $this->adfcCents : $this->standardCents;
    }

    /**
     * What a new member pays first.
     *
     * @return list<array{kind:string,year:int,cents:int}>
     */
    public function firstPayment(bool $hostOnly, bool $adfc, bool $startsNow): array
    {
        if ($hostOnly) {
            return [];
        }
        $lines = [];
        if ($startsNow) {
            $lines[] = ['kind' => Due::ANNUAL, 'year' => $this->currentYear, 'cents' => $this->annual($adfc)];
        }
        $lines[] = ['kind' => Due::ANNUAL, 'year' => $this->currentYear + 1, 'cents' => $this->annual($adfc)];
        $lines[] = ['kind' => Due::JOINING, 'year' => $this->currentYear + 1, 'cents' => $this->joiningCents];

        return $lines;
    }

    /** Direct debit needs creditor ID, own account and the encryption key; otherwise only bank transfer is offered. */
    public static function sepaAvailable(): bool
    {
        $config = SiteConfig::current_site_config();

        return trim((string) $config->SepaCreditorId) !== '' && Iban::isValid((string) $config->BankIban) && Cipher::isAvailable();
    }
}
