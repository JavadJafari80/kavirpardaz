<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcPayment;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionList extends Component
{
    public string $card_id = '';
    public string $owner = '';
    public string $payer = '';
    public string $mobile = '';
    public string $tracking = '';
    public string $status = '';
    public string $from = '';
    public string $to = '';
    public string $min_amount = '';
    public string $max_amount = '';

    public function export(): StreamedResponse
    {
        $this->card_id = (string) request('card_id', $this->card_id);
        $this->owner = (string) request('owner', $this->owner);
        $this->payer = (string) request('payer', $this->payer);
        $this->mobile = (string) request('mobile', $this->mobile);
        $this->tracking = (string) request('tracking', $this->tracking);
        $this->status = (string) request('status', $this->status);
        $this->from = (string) request('from', $this->from);
        $this->to = (string) request('to', $this->to);
        $this->min_amount = (string) request('min_amount', $this->min_amount);
        $this->max_amount = (string) request('max_amount', $this->max_amount);

        $rows = $this->query()->latest()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['id', 'reference', 'card', 'owner', 'payer', 'mobile', 'amount', 'tracking', 'status', 'paid_at']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id, $row->transaction_reference, $row->card_name, $row->owner_name,
                    $row->payer_name, $row->payer_mobile, $row->amount, $row->tracking_code,
                    $row->status, $row->paid_at ? fa_datetime($row->paid_at) : '',
                ]);
            }
            fclose($out);
        }, 'nfc-transactions.csv');
    }

    public function render()
    {
        return view('livewire.admin.nfc.transaction-list', [
            'cards' => NfcCard::query()->orderBy('admin_title')->get(['id', 'admin_title']),
            'filters' => [
                'card_id' => $this->card_id,
                'owner' => $this->owner,
                'payer' => $this->payer,
                'mobile' => $this->mobile,
                'tracking' => $this->tracking,
                'status' => $this->status,
                'from' => $this->from,
                'to' => $this->to,
                'min_amount' => $this->min_amount,
                'max_amount' => $this->max_amount,
            ],
        ])->layout('admin.layouts.master');
    }

    public function query()
    {
        return NfcPayment::query()
            ->when($this->card_id !== '', fn ($q) => $q->where('nfc_card_id', $this->card_id))
            ->when($this->owner !== '', fn ($q) => $q->where('owner_name', 'like', '%'.$this->owner.'%'))
            ->when($this->payer !== '', fn ($q) => $q->where('payer_name', 'like', '%'.$this->payer.'%'))
            ->when($this->mobile !== '', fn ($q) => $q->where('payer_mobile', 'like', '%'.$this->mobile.'%'))
            ->when($this->tracking !== '', fn ($q) => $q->where('tracking_code', 'like', '%'.$this->tracking.'%'))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->from !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->to))
            ->when($this->min_amount !== '', fn ($q) => $q->where('amount', '>=', (int) $this->min_amount))
            ->when($this->max_amount !== '', fn ($q) => $q->where('amount', '<=', (int) $this->max_amount));
    }
}
