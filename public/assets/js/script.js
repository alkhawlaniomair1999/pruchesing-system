const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');
const toggleBtn = document.getElementById('toggleBtn');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');

if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        if (window.innerWidth > 768) {
            if (content) {
                content.classList.toggle('expanded');
            }
        } else if (sidebarBackdrop) {
            sidebarBackdrop.classList.toggle('active', sidebar.classList.contains('collapsed'));
        }
    });
}

if (sidebarBackdrop && sidebar) {
    sidebarBackdrop.addEventListener('click', () => {
        sidebar.classList.remove('collapsed');
        sidebarBackdrop.classList.remove('active');
    });
}

function searchTable(input, tableId) {
    const filter = input.value.toLowerCase();
    const table = document.getElementById(tableId);
    if (!table) return;
    const tbody = table.tBodies && table.tBodies[0] ? table.tBodies[0] : null;
    const rows = tbody ? Array.from(tbody.rows) : Array.from(table.rows).slice(1);

    for (let i = 0; i < rows.length; i++) {
        const cells = rows[i].getElementsByTagName('td');
        let match = false;
        for (let j = 0; j < cells.length; j++) {
            if (cells[j]) {
                if (cells[j].innerText.toLowerCase().indexOf(filter) > -1) {
                    match = true;
                    break;
                }
            }
        }
        rows[i].style.display = match ? '' : 'none';
    }
}

function sortTable(columnIndex, tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;
    const tbody = table.tBodies && table.tBodies[0] ? table.tBodies[0] : table;
    const rows = table.tBodies && table.tBodies[0]
        ? Array.from(tbody.rows)
        : Array.from(table.rows).slice(1);
    const isAscending = table.getAttribute('data-sort-order') === 'asc';
    table.setAttribute('data-sort-order', isAscending ? 'desc' : 'asc');

    rows.sort((a, b) => {
        const cellA = (a.cells[columnIndex]?.innerText || '').trim();
        const cellB = (b.cells[columnIndex]?.innerText || '').trim();

        const numA = parseFloat(cellA.replace(/,/g, ''));
        const numB = parseFloat(cellB.replace(/,/g, ''));
        const isNumA = !isNaN(numA) && /^[-+]?[\d,.]+$/.test(cellA);
        const isNumB = !isNaN(numB) && /^[-+]?[\d,.]+$/.test(cellB);

        if (isNumA && isNumB) {
            return isAscending ? numA - numB : numB - numA;
        } else {
            return isAscending ? cellA.localeCompare(cellB) : cellB.localeCompare(cellA);
        }
    });

    rows.forEach(row => tbody.appendChild(row));
}

function paginateTable(tableId, paginationId, rowsPerPage = 5) {
    const table = document.getElementById(tableId);
    const pagination = document.getElementById(paginationId);
    if (!table || !pagination) return;
    const tbody = table.tBodies && table.tBodies[0] ? table.tBodies[0] : null;
    const rows = tbody ? Array.from(tbody.rows) : Array.from(table.rows).slice(1);
    const pageCount = Math.ceil(rows.length / rowsPerPage);
    let currentPage = 1;

    function renderTable() {
        rows.forEach((row, index) => {
            row.style.display = (index >= (currentPage - 1) * rowsPerPage && index < currentPage * rowsPerPage) ? '' : 'none';
        });
    }

    function renderPagination() {
        pagination.innerHTML = '';
        if (pageCount <= 1) return;
        for (let i = 1; i <= pageCount; i++) {
            const button = document.createElement('button');
            button.innerText = i;
            button.className = i === currentPage ? 'disabled' : '';
            button.onclick = () => {
                currentPage = i;
                renderTable();
                renderPagination();
            };
            pagination.appendChild(button);
        }
    }

    renderTable();
    renderPagination();
}

document.addEventListener('DOMContentLoaded', () => {
    paginateTable('branches-table', 'branches-pagination');
    paginateTable('accounts-table', 'accounts-pagination');
    paginateTable('casher-table', 'casher-pagination');
    paginateTable('suppliers-table', 'suppliers-pagination', 15);
    paginateTable('departments-table', 'departments-pagination', 10);
    paginateTable('units-table', 'units-pagination', 10);
    paginateTable('pro-table', 'pro-pagination');
    paginateTable('sys-table', 'sys-pagination');
    paginateTable('receipt-table', 'receipt-pagination');
    paginateTable('employee-table', 'employee-pagination');
    paginateTable('vacations-summary-table', 'vacations-summary-pagination', 15);
    paginateTable('vacations-history-table', 'vacations-history-pagination', 10);
});

function toggleForm() {
    var form = document.getElementById("detailsForm");
    var button = document.getElementById("toggleButton");
    if (!form || !button) {
        return;
    }

    if (form.style.display === "none") {
        form.style.display = "block";
        button.textContent = "-";
    } else {
        form.style.display = "none";
        button.textContent = "+";
    }
}

setTimeout(function() {
    document.getElementById('success-alert')?.remove();
    document.getElementById('error-alert')?.remove();
}, 5000);

function getYesterdayIsoDate() {
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);
    const year = yesterday.getFullYear();
    const month = String(yesterday.getMonth() + 1).padStart(2, '0');
    const day = String(yesterday.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function applyDefaultYesterdayDates(root = document) {
    if (!root) {
        return;
    }
    const yesterday = getYesterdayIsoDate();
    let inputs = [];

    if (root.nodeType === 1 && root.matches && root.matches('input[type="date"]')) {
        inputs = [root];
    } else if (root.querySelectorAll) {
        inputs = Array.from(root.querySelectorAll('input[type="date"]'));
    }

    inputs.forEach(input => {
        if (
            input.disabled ||
            input.readOnly ||
            input.dataset.allowEmpty === '1' ||
            input.closest('.modal')
        ) {
            return;
        }
        if (!input.value) {
            input.value = yesterday;
        }
    });
}

function setSelectValue(selectOrId, value) {
    const select = typeof selectOrId === 'string'
        ? document.getElementById(selectOrId)
        : selectOrId;
    if (!select) {
        return;
    }
    const targetValue = value === null || value === undefined ? '' : String(value).trim();
    let matched = false;
    for (let i = 0; i < select.options.length; i++) {
        if (String(select.options[i].value).trim() === targetValue) {
            select.selectedIndex = i;
            matched = true;
            break;
        }
    }
    if (!matched) {
        select.value = targetValue;
    }
}

function closeVisibleModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        if (modal.style.display === 'block' || modal.style.display === 'flex') {
            modal.style.display = 'none';
        }
    });
}

// دالة تصدير أي جدول إلى ملف أكسل (Excel)
function exportTableToExcel(tableID, filename = 'excel_data') {
    if (typeof XLSX === 'undefined') {
        alert('مكتبة تصدير الإكسل غير محملة، يرجى التأكد من الاتصال بالإنترنت وإعادة المحاولة.');
        return;
    }

    const table = document.getElementById(tableID);
    if (!table) {
        alert('لم يتم العثور على الجدول المطلوب تصديره!');
        return;
    }

    // نسخ الجدول لعدم التأثير على الجدول الأصلي
    const clone = table.cloneNode(true);

    // إظهار كافة الصفوف في النسخة إذا كانت مخفية بسبب بحث أو ترقيم
    const rows = clone.querySelectorAll('tr');
    rows.forEach(row => {
        row.style.display = '';
    });

    // إزالة أزرار العمليات غير المرغوبة من التصدير
    clone.querySelectorAll('.action-buttons, .no-export, .btn, button').forEach(el => el.remove());

    const workbook = XLSX.utils.table_to_book(clone, {
        sheet: "التقرير",
        raw: false
    });

    // ضبط اتجاه الورقة من اليمين إلى اليسار للغة العربية RTL
    if (!workbook.Workbook) workbook.Workbook = {};
    if (!workbook.Workbook.Views) workbook.Workbook.Views = [{}];
    workbook.Workbook.Views[0].RTL = true;
    if (workbook.Sheets["التقرير"]) {
        workbook.Sheets["التقرير"]['!dir'] = 'rtl';
    }

    XLSX.writeFile(workbook, `${filename}.xlsx`);
}

// ==========================================================================
// تحويل جميع القوائم المنسدلة (<select>) إلى قوائم قابلة للبحث تلقائياً
// ==========================================================================
function normalizeArabicSearchText(str) {
    return (str || '')
        .toString()
        .toLowerCase()
        .replace(/[٠-٩]/g, d => String(d.charCodeAt(0) - 0x0660))
        .replace(/[۰-۹]/g, d => String(d.charCodeAt(0) - 0x06F0))
        .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
        .replace(/[أإآ]/g, 'ا')
        .replace(/ة/g, 'ه')
        .replace(/[ىئ]/g, 'ي')
        .replace(/ؤ/g, 'و')
        .replace(/([^\d\s])(\d)/g, '$1 $2')
        .replace(/(\d)([^\d\s])/g, '$1 $2')
        .replace(/\s+/g, ' ')
        .trim();
}

function matchesArabicSearchQuery(optionText, queryText) {
    const normFilter = normalizeArabicSearchText(queryText);
    if (normFilter === '') {
        return true;
    }
    const normOpt = normalizeArabicSearchText(optionText);
    if (normOpt.indexOf(normFilter) > -1) {
        return true;
    }
    const compactOpt = normOpt.replace(/\s+/g, '');
    const compactFilter = normFilter.replace(/\s+/g, '');
    if (compactFilter !== '' && compactOpt.indexOf(compactFilter) > -1) {
        return true;
    }
    const tokens = normFilter.split(' ').filter(Boolean);
    return tokens.length > 1 && tokens.every(tok => normOpt.indexOf(tok) > -1);
}

let activeCloseSearchableDropdown = null;

function enhanceSelectWithSearch(select) {
    if (!select || select.dataset.searchableEnhanced === '1' || select.multiple) {
        return;
    }
    select.dataset.searchableEnhanced = '1';

    const container = document.createElement('div');
    container.className = 'ss-container';

    const trigger = document.createElement('div');
    trigger.className = 'ss-trigger';
    trigger.tabIndex = 0;

    const triggerText = document.createElement('span');
    triggerText.className = 'ss-trigger-text';

    const arrow = document.createElement('i');
    arrow.className = 'fa-solid fa-chevron-down ss-arrow';

    trigger.appendChild(triggerText);
    trigger.appendChild(arrow);

    const dropdown = document.createElement('div');
    dropdown.className = 'ss-dropdown';

    const searchWrap = document.createElement('div');
    searchWrap.className = 'ss-search-wrap';

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'ss-search-input';
    searchInput.placeholder = '🔍 ابحث هنا...';
    searchInput.autocomplete = 'off';

    searchWrap.appendChild(searchInput);

    const optionsList = document.createElement('div');
    optionsList.className = 'ss-options-list';

    dropdown.appendChild(searchWrap);
    dropdown.appendChild(optionsList);

    container.appendChild(trigger);
    container.appendChild(dropdown);

    // إدراج القائمة المخصصة بجانب الـ select الأصلي وإخفاء الـ select بصرياً مع إبقائه وظيفياً
    select.parentNode.insertBefore(container, select.nextSibling);
    select.classList.add('ss-hidden-select');

    function syncTriggerText() {
        const idx = select.selectedIndex;
        if (idx >= 0 && select.options[idx]) {
            triggerText.textContent = select.options[idx].text.trim();
        } else if (select.options.length > 0) {
            triggerText.textContent = select.options[0].text.trim();
        } else {
            triggerText.textContent = '-- اختر --';
        }
    }

    function updateDropdownPosition() {
        if (!container.classList.contains('ss-open')) {
            return;
        }
        if (!document.body.contains(trigger)) {
            closeDropdown();
            return;
        }
        const rect = trigger.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) {
            closeDropdown();
            return;
        }

        const viewportW = window.innerWidth || document.documentElement.clientWidth;
        const viewportH = window.innerHeight || document.documentElement.clientHeight;
        const dropWidth = Math.max(rect.width, 220);

        let leftPos = rect.right - dropWidth;
        if (leftPos < 8) {
            leftPos = 8;
        }
        if (leftPos + dropWidth > viewportW - 8) {
            leftPos = Math.max(8, viewportW - dropWidth - 8);
        }

        const spaceBelow = viewportH - rect.bottom - 10;
        const spaceAbove = rect.top - 10;
        const openUpwards = spaceBelow < 190 && spaceAbove > spaceBelow;

        dropdown.style.position = 'fixed';
        dropdown.style.right = 'auto';
        dropdown.style.left = leftPos + 'px';
        dropdown.style.width = dropWidth + 'px';

        if (openUpwards) {
            const maxListH = Math.min(220, Math.max(90, spaceAbove - 56));
            optionsList.style.maxHeight = maxListH + 'px';
            dropdown.style.top = 'auto';
            dropdown.style.bottom = (viewportH - rect.top + 4) + 'px';
        } else {
            const maxListH = Math.min(220, Math.max(90, spaceBelow - 56));
            optionsList.style.maxHeight = maxListH + 'px';
            dropdown.style.bottom = 'auto';
            dropdown.style.top = (rect.bottom + 4) + 'px';
        }
    }

    function onWindowScrollOrResize(e) {
        if (e && e.target && dropdown.contains(e.target)) {
            return;
        }
        updateDropdownPosition();
    }

    function closeDropdown() {
        if (!container.classList.contains('ss-open') && !dropdown.classList.contains('ss-dropdown-open')) {
            return;
        }
        container.classList.remove('ss-open');
        dropdown.classList.remove('ss-dropdown-open');
        window.removeEventListener('scroll', onWindowScrollOrResize, true);
        window.removeEventListener('resize', onWindowScrollOrResize);
        if (dropdown.parentNode !== container) {
            container.appendChild(dropdown);
        }
        if (activeCloseSearchableDropdown === closeDropdown) {
            activeCloseSearchableDropdown = null;
        }
    }

    function openDropdown() {
        if (activeCloseSearchableDropdown && activeCloseSearchableDropdown !== closeDropdown) {
            activeCloseSearchableDropdown();
        }
        document.querySelectorAll('.ss-container.ss-open').forEach(openContainer => {
            if (openContainer !== container) {
                openContainer.classList.remove('ss-open');
            }
        });

        searchInput.value = '';
        renderOptions('');
        container.classList.add('ss-open');
        dropdown.classList.add('ss-dropdown-open');

        if (dropdown.parentNode !== document.body) {
            document.body.appendChild(dropdown);
        }
        updateDropdownPosition();

        activeCloseSearchableDropdown = closeDropdown;
        window.addEventListener('scroll', onWindowScrollOrResize, true);
        window.addEventListener('resize', onWindowScrollOrResize);

        setTimeout(() => {
            searchInput.focus();
            const selectedEl = optionsList.querySelector('.ss-option-item.ss-selected');
            if (selectedEl && selectedEl.scrollIntoView) {
                selectedEl.scrollIntoView({ block: 'nearest' });
            }
        }, 20);
    }

    function renderOptions(filterQuery = '') {
        optionsList.innerHTML = '';
        const normFilter = normalizeArabicSearchText(filterQuery);
        let matchCount = 0;

        Array.from(select.options).forEach((opt, index) => {
            if (opt.disabled && opt.value === '' && normFilter !== '') {
                return;
            }
            const optText = opt.text.trim();

            if (matchesArabicSearchQuery(optText, filterQuery)) {
                matchCount++;
                const item = document.createElement('div');
                item.className = 'ss-option-item' + (select.selectedIndex === index ? ' ss-selected' : '');
                item.textContent = optText;
                item.dataset.index = index;

                item.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectOptionByIndex(index);
                });

                optionsList.appendChild(item);
            }
        });

        if (matchCount === 0) {
            const emptyMsg = document.createElement('div');
            emptyMsg.className = 'ss-no-results';
            emptyMsg.textContent = 'لا توجد نتائج مطابقة';
            optionsList.appendChild(emptyMsg);
        }
    }

    function selectOptionByIndex(index) {
        const proto = Object.getPrototypeOf(select);
        const idxDesc = Object.getOwnPropertyDescriptor(proto, 'selectedIndex');
        if (idxDesc && idxDesc.set) {
            idxDesc.set.call(select, index);
        } else {
            select.selectedIndex = index;
        }
        syncTriggerText();
        closeDropdown();

        select.dispatchEvent(new Event('change', { bubbles: true }));
        select.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // اعتراض التغييرات البرمجية على value و selectedIndex لتحديث النص المعروض فوراً
    try {
        const proto = HTMLSelectElement.prototype;
        const valDesc = Object.getOwnPropertyDescriptor(proto, 'value');
        const idxDesc = Object.getOwnPropertyDescriptor(proto, 'selectedIndex');

        if (valDesc && valDesc.get && valDesc.set) {
            Object.defineProperty(select, 'value', {
                get: function () {
                    return valDesc.get.call(this);
                },
                set: function (v) {
                    valDesc.set.call(this, v === null || v === undefined ? '' : String(v));
                    syncTriggerText();
                },
                configurable: true
            });
        }

        if (idxDesc && idxDesc.get && idxDesc.set) {
            Object.defineProperty(select, 'selectedIndex', {
                get: function () {
                    return idxDesc.get.call(this);
                },
                set: function (i) {
                    idxDesc.set.call(this, i);
                    syncTriggerText();
                },
                configurable: true
            });
        }
    } catch (e) {}

    select.addEventListener('change', syncTriggerText);

    trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        const isOpen = container.classList.contains('ss-open');

        if (!isOpen) {
            openDropdown();
        } else {
            closeDropdown();
        }
    });

    trigger.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
            e.preventDefault();
            e.stopPropagation();
            if (!container.classList.contains('ss-open')) {
                openDropdown();
            }
        } else if (e.key === 'Escape') {
            closeDropdown();
        }
    });

    dropdown.addEventListener('click', function (e) {
        e.stopPropagation();
    });

    searchInput.addEventListener('click', function (e) {
        e.stopPropagation();
    });

    searchInput.addEventListener('input', function () {
        renderOptions(this.value);
        updateDropdownPosition();
    });

    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const firstOption = optionsList.querySelector('.ss-option-item');
            if (firstOption && firstOption.dataset.index !== undefined) {
                selectOptionByIndex(parseInt(firstOption.dataset.index, 10));
            }
        } else if (e.key === 'Escape') {
            closeDropdown();
        }
    });

    // مراقبة تغير الخيارات داخل الـ select (مثل تصفية الحسابات حسب الفرع)
    const optionObserver = new MutationObserver(() => {
        syncTriggerText();
    });
    optionObserver.observe(select, { childList: true, subtree: true, attributes: true });

    syncTriggerText();
}

function initAllSearchableSelects(root = document) {
    root.querySelectorAll('select').forEach(select => {
        enhanceSelectWithSearch(select);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initAllSearchableSelects(document);
    applyDefaultYesterdayDates(document);

    // إغلاق القوائم المنسدلة عند النقر خارجها وإغلاق النوافذ المنبثقة عند النقر على الخلفية
    document.addEventListener('click', function (e) {
        if (activeCloseSearchableDropdown) {
            activeCloseSearchableDropdown();
        }
        document.querySelectorAll('.ss-container.ss-open').forEach(c => c.classList.remove('ss-open'));
        document.querySelectorAll('.ss-dropdown.ss-dropdown-open').forEach(d => d.classList.remove('ss-dropdown-open'));

        if (e.target && e.target.classList && e.target.classList.contains('modal')) {
            e.target.style.display = 'none';
        }
    });

    // إغلاق القائمة المفتوحة أو النافذة المنبثقة بزر Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (activeCloseSearchableDropdown) {
                activeCloseSearchableDropdown();
                return;
            }
            closeVisibleModals();
        }
    });

    // مراقبة أي نوافذ منبثقة أو عناصر تضاف ديناميكياً للصفحة
    const bodyObserver = new MutationObserver(mutations => {
        mutations.forEach(m => {
            m.addedNodes.forEach(node => {
                if (node.nodeType === 1) {
                    if (node.tagName === 'SELECT') {
                        enhanceSelectWithSearch(node);
                    } else if (node.querySelectorAll) {
                        initAllSearchableSelects(node);
                    }
                    applyDefaultYesterdayDates(node);
                }
            });
        });
    });

    if (document.body) {
        bodyObserver.observe(document.body, { childList: true, subtree: true });
    }
});

