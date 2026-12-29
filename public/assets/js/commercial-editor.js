(function () {
    const form = document.getElementById('commercial-doc-form');
    const linesContainer = document.getElementById('lines-container');
    const addLineBtn = document.getElementById('add-line-btn');
    const catalogPicker = document.getElementById('catalog-picker');
    const clientSelect = document.getElementById('client_id');
    const manualClientFields = document.getElementById('manual-client-fields');
    const currencySelect = document.getElementById('currency');
    const globalDiscountInput = document.getElementById('global_discount_rate');
    const submitActionInput = document.getElementById('submit-action-input');
    const btnDraft = document.getElementById('btn-save-draft');
    const btnFinalize = document.getElementById('btn-finalize');
    const autosaveStatus = document.getElementById('autosave-status');

    if (!form || !linesContainer) return;

    let dirty = false;
    let saving = false;

    const formatMoney = (val) => {
        const currency = (currencySelect ? currencySelect.value : 'XOF') || 'XOF';
        const decimals = (currency === 'XOF' || currency === 'XAF') ? 0 : 2;
        return new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }).format(val) + ' ' + currency;
    };

    const reindexLines = () => {
        linesContainer.querySelectorAll('.doc-line').forEach((row, index) => {
            row.querySelectorAll('input[name^="items["]').forEach((input) => {
                input.name = input.name.replace(/^items\[\d+\]/, `items[${index}]`);
            });
        });
    };

    const recalc = () => {
        let subtotalBeforeGlobal = 0;
        let lineDiscounts = 0;
        let taxBeforeGlobal = 0;

        linesContainer.querySelectorAll('.doc-line').forEach((row) => {
            const qty = Math.max(0, parseFloat(row.querySelector('.line-qty')?.value || '0') || 0);
            const price = Math.max(0, parseFloat(row.querySelector('.line-price')?.value || '0') || 0);
            const disc = Math.min(100, Math.max(0, parseFloat(row.querySelector('.line-discount')?.value || '0') || 0));
            const tax = Math.min(100, Math.max(0, parseFloat(row.querySelector('.line-tax')?.value || '0') || 0));

            const gross = qty * price;
            const discAmt = gross * (disc / 100);
            const ht = gross - discAmt;
            const taxAmt = ht * (tax / 100);

            subtotalBeforeGlobal += ht;
            lineDiscounts += discAmt;
            taxBeforeGlobal += taxAmt;

            const display = row.querySelector('.line-total-display');
            if (display) display.textContent = formatMoney(ht);
        });

        const globalRate = Math.min(100, Math.max(0, parseFloat(globalDiscountInput?.value || '0') || 0));
        const globalFactor = globalRate / 100;
        const globalDisc = subtotalBeforeGlobal * globalFactor;
        const netHt = subtotalBeforeGlobal - globalDisc;
        const netTax = taxBeforeGlobal * (1 - globalFactor);
        const totalDiscount = lineDiscounts + globalDisc;
        const totalTtc = netHt + netTax;

        const setEl = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = formatMoney(val);
        };
        setEl('summary-ht', netHt);
        setEl('summary-discount', totalDiscount);
        setEl('summary-tax', netTax);
        setEl('summary-ttc', totalTtc);
    };

    const createLineRow = (preset = {}) => {
        const idx = linesContainer.querySelectorAll('.doc-line').length;
        const wrapper = document.createElement('div');
        wrapper.className = 'doc-line rounded-lg border border-slate-200 bg-slate-50/50 p-3.5';
        wrapper.innerHTML = `
            <div class="grid grid-cols-12 gap-2.5 items-start">
                <div class="col-span-12 lg:col-span-4">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Désignation *</label>
                    <input type="text" name="items[${idx}][name]" required placeholder="ex. Prestation de service"
                           class="line-name w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                    <input type="text" name="items[${idx}][description]" placeholder="Description courte (optionnel)"
                           class="line-desc mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                </div>
                <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Qté</label>
                    <input type="number" step="0.01" min="0" name="items[${idx}][quantity]" value="1"
                           class="line-qty w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                </div>
                <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Unité</label>
                    <input type="text" name="items[${idx}][unit]" value="unité"
                           class="line-unit w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                </div>
                <div class="col-span-4 sm:col-span-3 lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Prix unitaire HT</label>
                    <input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" value="0"
                           class="line-price w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                </div>
                <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Rem. %</label>
                    <input type="number" step="0.01" min="0" max="100" name="items[${idx}][discount_rate]" value="0"
                           class="line-discount w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                </div>
                <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">TVA %</label>
                    <input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" value="0"
                           class="line-tax w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                </div>
                <div class="col-span-4 sm:col-span-1 lg:col-span-2 flex flex-col items-end justify-between">
                    <span class="text-[11px] font-medium text-slate-500 mb-1">Total HT</span>
                    <div class="flex items-center gap-2">
                        <span class="line-total-display text-sm font-semibold text-slate-900">0</span>
                        <button type="button" class="remove-line-btn text-slate-400 hover:text-red-600 p-1 cursor-pointer" title="Supprimer la ligne" aria-label="Supprimer la ligne">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                <path d="M10 11v6"/><path d="M14 11v6"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        `;

        if (preset.name) wrapper.querySelector('.line-name').value = preset.name;
        if (preset.description) wrapper.querySelector('.line-desc').value = preset.description;
        if (preset.unit) wrapper.querySelector('.line-unit').value = preset.unit;
        if (preset.unit_price !== undefined) wrapper.querySelector('.line-price').value = preset.unit_price;
        if (preset.tax_rate !== undefined) wrapper.querySelector('.line-tax').value = preset.tax_rate;

        linesContainer.appendChild(wrapper);
        recalc();
        dirty = true;
    };

    if (addLineBtn) {
        addLineBtn.addEventListener('click', () => createLineRow());
    }

    if (catalogPicker) {
        catalogPicker.addEventListener('change', () => {
            if (!catalogPicker.value) return;
            try {
                const preset = JSON.parse(catalogPicker.value);
                // Si la première ligne est vide, la remplir directement
                const firstRow = linesContainer.querySelector('.doc-line');
                const firstName = firstRow?.querySelector('.line-name');
                if (linesContainer.querySelectorAll('.doc-line').length === 1 && firstName && firstName.value.trim() === '') {
                    firstName.value = preset.name || '';
                    firstRow.querySelector('.line-desc').value = preset.description || '';
                    firstRow.querySelector('.line-unit').value = preset.unit || 'unité';
                    firstRow.querySelector('.line-price').value = preset.unit_price ?? 0;
                    firstRow.querySelector('.line-tax').value = preset.tax_rate ?? 0;
                    recalc();
                    dirty = true;
                } else {
                    createLineRow(preset);
                }
            } catch (e) {
                // Ignorer JSON invalide
            }
            catalogPicker.value = '';
        });
    }

    linesContainer.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-line-btn');
        if (!btn) return;
        const rows = linesContainer.querySelectorAll('.doc-line');
        if (rows.length <= 1) return;
        btn.closest('.doc-line').remove();
        reindexLines();
        recalc();
        dirty = true;
    });

    form.addEventListener('input', () => {
        dirty = true;
        recalc();
    });

    if (clientSelect && manualClientFields) {
        clientSelect.addEventListener('change', () => {
            manualClientFields.classList.toggle('hidden', clientSelect.value !== '');
            dirty = true;
        });
    }

    if (btnDraft && submitActionInput) {
        btnDraft.addEventListener('click', () => {
            submitActionInput.value = 'draft';
        });
    }

    if (btnFinalize && submitActionInput) {
        btnFinalize.addEventListener('click', () => {
            submitActionInput.value = 'finalize';
        });
    }

    // Auto-sauvegarde brouillon toutes les 20 secondes si modifié
    setInterval(async () => {
        if (!dirty || saving) return;
        const titleInput = document.getElementById('title');
        if (!titleInput || titleInput.value.trim() === '') return;

        saving = true;
        try {
            const fd = new FormData(form);
            fd.set('submit_action', 'draft');
            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: fd,
            });
            if (resp.ok) {
                const json = await resp.json();
                if (json.ok) {
                    dirty = false;
                    if (json.update_url && form.action.endsWith('/documents')) {
                        form.action = json.update_url;
                        window.history.replaceState({}, '', json.update_url + '/edit');
                    }
                    if (autosaveStatus && json.saved_at) {
                        autosaveStatus.textContent = `Brouillon enregistré à ${json.saved_at}`;
                    }
                }
            }
        } catch (err) {
            // Silencieux en cas de perte réseau temporaire
        } finally {
            saving = false;
        }
    }, 20000);

    recalc();
})();
