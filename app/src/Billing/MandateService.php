<?php

declare(strict_types=1);

namespace App\Billing;

use App\Membership\Host;
use App\Support\Cipher;
use App\Support\Iban;
use SilverStripe\Core\Injector\Injectable;

/** Every new account means a new mandate with its own reference; the caller writes the host. */
class MandateService
{
    use Injectable;

    public function sign(Host $host, string $iban, string $holder, string $bic = '', ?string $reference = null, ?string $signedOn = null, bool $used = false): void
    {
        $iban = Iban::normalise($iban);
        $host->PaymentMethod = Host::SEPA;
        $host->IbanEncrypted = Cipher::encrypt($iban);
        $host->IbanMasked = Iban::mask($iban);
        $host->AccountHolder = $holder;
        $host->Bic = strtoupper($bic);
        $host->MandateSequence = (int) $host->MandateSequence + 1;
        $host->MandateReference = $reference ?: $this->newReference();
        $host->MandateSignedOn = $signedOn ?: Host::today();
        $host->MandateUsed = $used;
    }

    public function revoke(Host $host): void
    {
        $host->PaymentMethod = Host::TRANSFER;
        foreach (['IbanEncrypted', 'IbanMasked', 'AccountHolder', 'Bic', 'MandateReference', 'MandateSignedOn'] as $field) {
            $host->$field = null;
        }
        $host->MandateUsed = false;
    }

    private function newReference(): string
    {
        do {
            $reference = 'DG' . date('ymd') . strtoupper(bin2hex(random_bytes(4)));
        } while (Host::get()->filter('MandateReference', $reference)->exists());

        return $reference;
    }
}
