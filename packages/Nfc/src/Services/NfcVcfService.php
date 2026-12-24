<?php

namespace Packages\Nfc\Services;

use Packages\Nfc\Models\NfcCard;

class NfcVcfService
{
    public function build(NfcCard $card): string
    {
        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:'.$this->escape($card->last_name).';'.$this->escape($card->first_name).';;;',
            'FN:'.$this->escape($card->fullName()),
        ];

        if (filled($card->company_name)) {
            $lines[] = 'ORG:'.$this->escape($card->company_name);
        }
        if (filled($card->job_title)) {
            $lines[] = 'TITLE:'.$this->escape($card->job_title);
        }
        if (filled($card->mobile)) {
            $lines[] = 'TEL;TYPE=CELL:'.$this->escape($card->mobile);
        }
        if (filled($card->phone)) {
            $phone = $card->phone.($card->extension ? ';ext='.$card->extension : '');
            $lines[] = 'TEL;TYPE=WORK:'.$this->escape($phone);
        }
        if (filled($card->email)) {
            $lines[] = 'EMAIL:'.$this->escape($card->email);
        }
        if (filled($card->address)) {
            $lines[] = 'ADR;TYPE=WORK:;;'.$this->escape($card->address).';;;;';
        }
        if (filled($card->website)) {
            $lines[] = 'URL:'.$this->escape($card->website);
        }
        if (filled($card->short_bio)) {
            $lines[] = 'NOTE:'.$this->escape($card->short_bio);
        }

        $lines[] = 'END:VCARD';

        return implode("\r\n", $lines)."\r\n";
    }

    private function escape(string $value): string
    {
        return str_replace(["\\", ',', ';', "\n"], ['\\\\', '\,', '\;', '\n'], $value);
    }
}
