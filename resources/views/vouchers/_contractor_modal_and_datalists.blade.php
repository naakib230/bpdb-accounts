<!-- Shared Datalists for Conditional Particulars -->
<datalist id="contractorsGeneralList">
    @foreach ($generalContractors as $c)
        <option value="{{ $c->name }}{{ $c->tin_no ? ' | TIN: ' . $c->tin_no : '' }}{{ $c->bin_no ? ' | BIN: ' . $c->bin_no : '' }}">
            {{ $c->phone ?? 'General Contractor' }}
        </option>
    @endforeach
</datalist>

<datalist id="contractorsFuelList">
    @foreach ($fuelContractors as $c)
        <option value="{{ $c->name }}{{ $c->tin_no ? ' | TIN: ' . $c->tin_no : '' }}{{ $c->bin_no ? ' | BIN: ' . $c->bin_no : '' }}">
            {{ $c->phone ?? 'Fuel Contractor' }}
        </option>
    @endforeach
</datalist>

<datalist id="employeesOnlyList">
    @foreach ($employees as $emp)
        <option value="{{ $emp->erp_no ? $emp->erp_no . ' - ' : '' }}{{ $emp->name }}">
            {{ $emp->designation ?? $emp->name_bn }}
        </option>
    @endforeach
</datalist>

<datalist id="costCenterBankAccountsList"></datalist>

<!-- Add Contractor / Fuel Contractor Modal -->
<div class="modal fade" id="addContractorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold" id="contractorModalTitle">
                    <i class="fa-solid fa-user-plus me-2"></i>Add New Contractor
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="contractorTypeInput" value="general">
                <div id="contractorAlertBox" class="alert d-none small py-2 mb-3"></div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Contractor Name <span class="text-danger">*</span></label>
                    <input type="text" id="contractorNameInput" class="form-control form-control-sm" placeholder="Enter contractor / company name" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">TIN No.</label>
                        <input type="text" id="contractorTinInput" class="form-control form-control-sm" placeholder="e.g. 123456789012">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">BIN No. (Unique)</label>
                        <input type="text" id="contractorBinInput" class="form-control form-control-sm" placeholder="e.g. 001234567-0101">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Phone</label>
                        <input type="text" id="contractorPhoneInput" class="form-control form-control-sm" placeholder="01XXXXXXXXX">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Address</label>
                        <input type="text" id="contractorAddressInput" class="form-control form-control-sm" placeholder="Address">
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-warning rounded-pill px-3 d-none" id="confirmDupTinBtn" onclick="submitContractorModal(true)">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Add Anyway (Duplicate TIN)
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" id="saveContractorBtn" onclick="submitContractorModal(false)">
                    <i class="fa-solid fa-check me-1"></i>Save Contractor
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let activeParticularsRow = null;
const allBankAccountsData = @json($bankAccounts ?? []);

function refreshBankAccountsDatalist() {
    const ccId = document.getElementById('cost_center_id')?.value;
    const dl = document.getElementById('costCenterBankAccountsList');
    if (!dl) return;
    dl.innerHTML = '';

    const filtered = ccId
        ? allBankAccountsData.filter(b => String(b.cost_center_id) === String(ccId))
        : allBankAccountsData;

    const listToUse = filtered.length > 0 ? filtered : allBankAccountsData;
    listToUse.forEach(b => {
        const opt = document.createElement('option');
        opt.value = `${b.bank_name} - ${b.account_number}`;
        opt.textContent = b.account_title || '';
        dl.appendChild(opt);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    refreshBankAccountsDatalist();
    const ccSel = document.getElementById('cost_center_id');
    if (ccSel) {
        ccSel.addEventListener('change', refreshBankAccountsDatalist);
    }
});

function applyParticularsCondition(row, rawCode) {
    const particularsInput = row.querySelector('.particulars-input');
    const addBtn = row.querySelector('.add-contractor-btn');
    if (!particularsInput) return;

    const upper = (rawCode || '').trim().toUpperCase();
    const num = parseInt(upper, 10);

    // Reset
    particularsInput.removeAttribute('list');
    if (addBtn) addBtn.classList.add('d-none');

    // 1. 144A -> Fuel Contractor List + Add button
    if (upper === '144A' || upper.startsWith('144A')) {
        particularsInput.setAttribute('list', 'contractorsFuelList');
        particularsInput.placeholder = 'Search Fuel Contractor (TIN/BIN/Name)...';
        if (addBtn) {
            addBtn.classList.remove('d-none');
            addBtn.dataset.contractorType = 'fuel';
            addBtn.title = 'Add New Fuel Contractor';
        }
        return;
    }

    // 2. 144, 147, 310, 310A, 311 -> General Contractor List + Add button
    const generalCodes = ['144', '147', '310', '310A', '311'];
    if (generalCodes.includes(upper) || (!isNaN(num) && [144, 147, 310, 311].includes(num) && !upper.startsWith('144A'))) {
        particularsInput.setAttribute('list', 'contractorsGeneralList');
        particularsInput.placeholder = 'Search Contractor (TIN/BIN/Name)...';
        if (addBtn) {
            addBtn.classList.remove('d-none');
            addBtn.dataset.contractorType = 'general';
            addBtn.title = 'Add New Contractor';
        }
        return;
    }

    // 3. 145, 146A, 148, 150 -> Employee List
    const empCodes = ['145', '146A', '148', '150'];
    if (empCodes.includes(upper) || (!isNaN(num) && [145, 148, 150].includes(num))) {
        particularsInput.setAttribute('list', 'employeesOnlyList');
        particularsInput.placeholder = 'Select Employee...';
        return;
    }

    // 4. 901 to 925 -> Office Code & Employee List
    if (!isNaN(num) && num >= 901 && num <= 925) {
        particularsInput.setAttribute('list', 'particulars901to925List');
        particularsInput.placeholder = 'Type Office Code or Employee...';
        return;
    }

    // 5. 130 to 140 (excluding 131) -> Cost Center Assigned Bank Accounts
    if (!isNaN(num) && num >= 130 && num <= 140 && num !== 131) {
        refreshBankAccountsDatalist();
        particularsInput.setAttribute('list', 'costCenterBankAccountsList');
        particularsInput.placeholder = 'Select Assigned Bank A/C...';
        return;
    }

    particularsInput.placeholder = 'Particulars (optional)';
}

function openContractorModal(btn) {
    activeParticularsRow = btn.closest('tr');
    const type = btn.dataset.contractorType || 'general';
    document.getElementById('contractorTypeInput').value = type;
    document.getElementById('contractorModalTitle').innerHTML = type === 'fuel'
        ? '<i class="fa-solid fa-gas-pump me-2"></i>Add New Fuel Contractor'
        : '<i class="fa-solid fa-user-plus me-2"></i>Add New Contractor';

    document.getElementById('contractorNameInput').value = '';
    document.getElementById('contractorTinInput').value = '';
    document.getElementById('contractorBinInput').value = '';
    document.getElementById('contractorPhoneInput').value = '';
    document.getElementById('contractorAddressInput').value = '';
    document.getElementById('contractorAlertBox').className = 'alert d-none small py-2 mb-3';
    document.getElementById('confirmDupTinBtn').classList.add('d-none');
    document.getElementById('saveContractorBtn').classList.remove('d-none');

    const modal = new bootstrap.Modal(document.getElementById('addContractorModal'));
    modal.show();
}

async function submitContractorModal(confirmDupTin) {
    const type = document.getElementById('contractorTypeInput').value;
    const name = document.getElementById('contractorNameInput').value.trim();
    const tin  = document.getElementById('contractorTinInput').value.trim();
    const bin  = document.getElementById('contractorBinInput').value.trim();
    const phone = document.getElementById('contractorPhoneInput').value.trim();
    const address = document.getElementById('contractorAddressInput').value.trim();
    const alertBox = document.getElementById('contractorAlertBox');

    if (!name) {
        alertBox.className = 'alert alert-danger small py-2 mb-3';
        alertBox.textContent = 'Contractor Name is required.';
        return;
    }

    const res = await fetch(`{{ route('contractors.store') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
        },
        body: JSON.stringify({
            name, type, tin_no: tin, bin_no: bin, phone, address,
            confirm_duplicate_tin: confirmDupTin ? 1 : 0,
        }),
    });

    const json = await res.json();

    if (res.status === 422 && json.code === 'DUPLICATE_BIN') {
        alertBox.className = 'alert alert-danger small py-2 mb-3';
        alertBox.innerHTML = `<i class="fa-solid fa-ban me-1"></i>${json.message}`;
        document.getElementById('confirmDupTinBtn').classList.add('d-none');
        return;
    }

    if (res.status === 409 && json.code === 'DUPLICATE_TIN') {
        alertBox.className = 'alert alert-warning small py-2 mb-3';
        alertBox.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-1"></i>${json.message}`;
        document.getElementById('confirmDupTinBtn').classList.remove('d-none');
        document.getElementById('saveContractorBtn').classList.add('d-none');
        return;
    }

    if (json.success && json.contractor) {
        const c = json.contractor;
        const label = c.name + (c.tin_no ? ' | TIN: ' + c.tin_no : '') + (c.bin_no ? ' | BIN: ' + c.bin_no : '');
        const listId = c.type === 'fuel' ? 'contractorsFuelList' : 'contractorsGeneralList';
        const opt = document.createElement('option');
        opt.value = label;
        opt.textContent = c.phone || (c.type === 'fuel' ? 'Fuel Contractor' : 'General Contractor');
        document.getElementById(listId).appendChild(opt);

        if (activeParticularsRow) {
            const pInput = activeParticularsRow.querySelector('.particulars-input');
            if (pInput) pInput.value = label;
        }

        bootstrap.Modal.getInstance(document.getElementById('addContractorModal')).hide();
    } else {
        alertBox.className = 'alert alert-danger small py-2 mb-3';
        alertBox.textContent = json.message || 'Failed to save contractor.';
    }
}
</script>
