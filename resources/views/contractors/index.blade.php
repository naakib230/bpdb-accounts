@extends('layouts.app')

@section('title', 'Contractors & Fuel Contractors | বিউবো অ্যাকাউন্টস')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-helmet-safety text-warning me-2"></i>কন্ট্রাক্টর তালিকা (Contractors &amp; Fuel Contractors)
            </h4>
            <p class="text-muted small mb-0">General Contractors (144, 147, 310, 310A, 311) এবং Fuel Contractors (144A) ব্যবস্থাপনা</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form method="GET" action="{{ route('contractors.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-secondary mb-1">সার্চ (Name / TIN / BIN)</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="নাম, TIN বা BIN লিখুন...">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">ধরন (Type)</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">সকল ধরন</option>
                    <option value="general" @selected(request('type') === 'general')>General Contractor</option>
                    <option value="fuel" @selected(request('type') === 'fuel')>Fuel Contractor</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>খুঁজুন
                </button>
                <a href="{{ route('contractors.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">রিসেট</a>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>কন্ট্রাক্টরের নাম (Name)</th>
                        <th>ধরন (Type)</th>
                        <th>TIN No.</th>
                        <th>BIN No.</th>
                        <th>ফোন ও ঠিকানা</th>
                        <th class="text-end">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contractors as $c)
                        <tr>
                            <td class="text-muted small">{{ $loop->iteration + ($contractors->currentPage() - 1) * $contractors->perPage() }}</td>
                            <td class="fw-semibold text-dark">{{ $c->name }}</td>
                            <td>
                                @if ($c->type === 'fuel')
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Fuel Contractor</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">General Contractor</span>
                                @endif
                            </td>
                            <td class="font-monospace small">{{ $c->tin_no ?: '-' }}</td>
                            <td class="font-monospace small">{{ $c->bin_no ?: '-' }}</td>
                            <td class="small text-muted">
                                {{ $c->phone ?: '-' }}
                                @if ($c->address) <div class="text-truncate" style="max-width: 200px;">{{ $c->address }}</div> @endif
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('contractors.destroy', $c) }}" class="d-inline" onsubmit="return confirm('এই কন্ট্রাক্টরটি মুছে ফেলতে চান?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">কোনো কন্ট্রাক্টর পাওয়া যায়নি।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($contractors->hasPages())
            <div class="p-3 border-top">{{ $contractors->links() }}</div>
        @endif
    </div>
</div>
@endsection
