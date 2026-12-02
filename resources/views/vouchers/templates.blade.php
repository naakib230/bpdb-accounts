@extends('layouts.app')

@section('title', 'Voucher Templates | বিউবো অ্যাকাউন্টস')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-layer-group text-primary me-2"></i>ভাউচার টেমপ্লেট (Recurring / Voucher Templates)
            </h4>
            <p class="text-muted small mb-0">ক্যাশ ও জার্নাল ভাউচারের জন্য সংরক্ষিত পুনঃব্যবহারযোগ্য টেমপ্লেট তালিকা</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>টেমপ্লেটের নাম (Name)</th>
                        <th>ভাউচারের ধরন</th>
                        <th>কস্ট সেন্টার</th>
                        <th>বিবরণ (Narration)</th>
                        <th>তৈরিকারী</th>
                        <th class="text-end">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $tpl)
                        <tr>
                            <td class="text-muted small">{{ $loop->iteration + ($templates->currentPage() - 1) * $templates->perPage() }}</td>
                            <td class="fw-semibold text-dark">{{ $tpl->name }}</td>
                            <td>
                                @if ($tpl->voucher_type === 'cash_voucher')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Cash Voucher</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Journal Voucher</span>
                                @endif
                            </td>
                            <td class="small">{{ $tpl->costCenter ? ($tpl->costCenter->code . ' - ' . $tpl->costCenter->name) : '-' }}</td>
                            <td class="small text-muted text-truncate" style="max-width: 240px;">{{ $tpl->narration ?: '-' }}</td>
                            <td class="small">{{ $tpl->creator?->name ?: '-' }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0" onclick="deleteTemplate({{ $tpl->id }}, this)">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">কোনো ভাউচার টেমপ্লেট সংরক্ষিত নেই।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($templates->hasPages())
            <div class="p-3 border-top">{{ $templates->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
async function deleteTemplate(id, btn) {
    if (!confirm('এই টেমপ্লেটটি মুছে ফেলতে চান?')) return;
    const res = await fetch(`/vouchers/templates/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    });
    const json = await res.json();
    if (json.success) {
        btn.closest('tr').remove();
    }
}
</script>
@endpush
