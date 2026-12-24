@php use App\Helpers\FormatHelper; @endphp

<div>
@include('livewire.account.partials.page-head', [
    'title' => 'کارت‌های هوشمند من',
    'subtitle' => 'کارت‌های NFC متصل به حساب شما، لینک عمومی و آمار بازدید',
])

<div class="acc-card">
    @if ($cards->isEmpty())
        <div class="acc-empty">
            <i class="far fa-id-card"></i>
            <span>کارتی به حساب شما متصل نیست.</span>
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>کارت</th>
                        <th>لینک عمومی</th>
                        <th>بازدید</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cards as $card)
                        <tr>
                            <td>
                                <strong>{{ $card->admin_title }}</strong>
                                <div>{{ $card->fullName() }}</div>
                            </td>
                            <td>
                                <a class="acc-link" href="{{ $card->publicUrl() }}" target="_blank" rel="noopener" dir="ltr">{{ $card->slug }}</a>
                            </td>
                            <td>{{ FormatHelper::faNum($card->visits_count) }}</td>
                            <td>{{ $card->is_active ? 'فعال' : 'غیرفعال' }}</td>
                            <td>
                                <a class="acc-link" href="{{ route('account.nfc.show', $card) }}">جزئیات</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
</div>
