/**
 * TurfSaaS – Laravel Dynamic Form Builder & Live Preview
 * Syncs field cards <-> Live Checkout Preview and serializes JSON into #fieldsJsonInput on form submit.
 */
document.addEventListener('DOMContentLoaded', function () {
    const builderForm = document.getElementById('customFormBuilderSubmit');
    const fieldsContainer = document.getElementById('formFields');
    const previewFieldsWrap = document.getElementById('formPreviewFields');
    const emptyPreviewMsg = document.getElementById('formPreviewEmpty');
    const fieldsJsonInput = document.getElementById('fieldsJsonInput');

    if (!builderForm || !fieldsContainer || !previewFieldsWrap || !fieldsJsonInput) return;

    const fieldCardTemplate = document.getElementById('fbFieldCardTemplate');
    const tplInput = document.getElementById('fbPreviewInputTemplate');
    const tplTextarea = document.getElementById('fbPreviewTextareaTemplate');
    const tplSelect = document.getElementById('fbPreviewSelectTemplate');
    const tplChoiceGroup = document.getElementById('fbPreviewChoiceGroupTemplate');
    const tplChoiceItem = document.getElementById('fbPreviewChoiceItemTemplate');

    let fieldCounter = 200;

    const FIELD_DEFAULTS = {
        text:     { badge: 'Text Input',     icon: 'bi-input-cursor-text', placeholder: 'Enter text...' },
        email:    { badge: 'Email',          icon: 'bi-envelope',          placeholder: 'player@example.com' },
        phone:    { badge: 'Phone Number',   icon: 'bi-telephone',         placeholder: '+91 98765 43210' },
        number:   { badge: 'Number',         icon: 'bi-123',               placeholder: 'Enter number...' },
        textarea: { badge: 'Text Area',      icon: 'bi-textarea-resize',   placeholder: 'Additional notes...' },
        dropdown: { badge: 'Dropdown',       icon: 'bi-menu-button-wide',  placeholder: 'Select an option...' },
        radio:    { badge: 'Radio Buttons',  icon: 'bi-ui-radios',         placeholder: '' },
        checkbox: { badge: 'Checkbox',       icon: 'bi-ui-checks',         placeholder: '' },
        date:     { badge: 'Date Picker',    icon: 'bi-calendar-date',     placeholder: '' },
        players:  { badge: 'No. of Players', icon: 'bi-people',            placeholder: 'e.g. 12' }
    };

    function readCardData(card) {
        const type = card.getAttribute('data-field-type') || 'text';
        const id = card.getAttribute('data-field-id') || 'field';
        const label = card.querySelector('.field-label')?.value.trim() || 'Untitled Field';
        const placeholder = card.querySelector('.field-placeholder')?.value || '';
        const required = Boolean(card.querySelector('.field-required')?.checked);
        const optionsRaw = card.querySelector('.field-options')?.value || '';
        const options = optionsRaw.split(',').map(function (s) { return s.trim(); }).filter(Boolean);

        return { id: id, type: type, label: label, placeholder: placeholder, required: required, options: options };
    }

    function bindCardEvents(card) {
        card.querySelectorAll('.field-label, .field-placeholder, .field-required, .field-options').forEach(function (el) {
            el.addEventListener('input', syncLivePreview);
            el.addEventListener('change', syncLivePreview);
        });

        card.querySelector('.remove-field')?.addEventListener('click', function () {
            card.remove();
            syncLivePreview();
        });

        card.querySelector('.move-up')?.addEventListener('click', function () {
            if (card.previousElementSibling) {
                fieldsContainer.insertBefore(card, card.previousElementSibling);
                syncLivePreview();
            }
        });

        card.querySelector('.move-down')?.addEventListener('click', function () {
            if (card.nextElementSibling) {
                fieldsContainer.insertBefore(card.nextElementSibling, card);
                syncLivePreview();
            }
        });
    }

    function addField(type) {
        if (!fieldCardTemplate?.content) return;
        fieldCounter++;
        const def = FIELD_DEFAULTS[type] || FIELD_DEFAULTS.text;
        const id = 'field_' + fieldCounter;
        const hasOptions = type === 'dropdown' || type === 'radio' || type === 'checkbox';

        const frag = fieldCardTemplate.content.cloneNode(true);
        const card = frag.querySelector('.fb-field-card');
        card.setAttribute('data-field-id', id);
        card.setAttribute('data-field-type', type);

        const iconEl = card.querySelector('[data-fb-icon]');
        const badgeEl = card.querySelector('[data-fb-type-label]');
        const labelInput = card.querySelector('.field-label');
        const placeholderInput = card.querySelector('.field-placeholder');
        const placeholderWrap = card.querySelector('[data-fb-placeholder-wrap]');
        const reqCheck = card.querySelector('.field-required');
        const reqLabel = card.querySelector('[data-fb-req-label]');
        const optionsWrap = card.querySelector('[data-fb-options-wrap]');
        const optionsInput = card.querySelector('.field-options');

        if (iconEl) iconEl.className = 'bi ' + def.icon + ' me-1';
        if (badgeEl) badgeEl.textContent = def.badge;
        if (labelInput) labelInput.value = def.badge;
        if (placeholderInput) placeholderInput.value = def.placeholder;
        if (placeholderWrap && (type === 'radio' || type === 'checkbox' || type === 'date')) {
            placeholderWrap.classList.add('d-none');
        }
        if (reqCheck) reqCheck.id = 'req_' + id;
        if (reqLabel) reqLabel.setAttribute('for', 'req_' + id);
        if (optionsWrap) optionsWrap.classList.toggle('d-none', !hasOptions);
        if (optionsInput && hasOptions) optionsInput.value = 'Option 1, Option 2, Option 3';

        bindCardEvents(card);
        fieldsContainer.appendChild(card);
        syncLivePreview();
    }

    document.querySelectorAll('[data-add-field]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            addField(this.getAttribute('data-add-field'));
        });
    });

    function buildPreviewNode(field) {
        if (field.type === 'textarea' && tplTextarea) {
            const frag = tplTextarea.content.cloneNode(true);
            frag.querySelector('[data-preview-label]').textContent = field.label;
            frag.querySelector('[data-preview-required]').classList.toggle('d-none', !field.required);
            const ta = frag.querySelector('textarea');
            if (ta) {
                ta.name = 'payload[' + field.label + ']';
                ta.placeholder = field.placeholder;
                ta.required = field.required;
            }
            return frag;
        }

        if (field.type === 'dropdown' && tplSelect) {
            const frag = tplSelect.content.cloneNode(true);
            frag.querySelector('[data-preview-label]').textContent = field.label;
            frag.querySelector('[data-preview-required]').classList.toggle('d-none', !field.required);
            const sel = frag.querySelector('select');
            if (sel) {
                sel.name = 'payload[' + field.label + ']';
                sel.required = field.required;
                field.options.forEach(function (optText) {
                    const opt = document.createElement('option');
                    opt.value = optText;
                    opt.textContent = optText;
                    sel.appendChild(opt);
                });
            }
            return frag;
        }

        if ((field.type === 'radio' || field.type === 'checkbox') && tplChoiceGroup && tplChoiceItem) {
            const frag = tplChoiceGroup.content.cloneNode(true);
            frag.querySelector('[data-preview-label]').textContent = field.label;
            frag.querySelector('[data-preview-required]').classList.toggle('d-none', !field.required);
            const wrap = frag.querySelector('[data-preview-choices]');
            field.options.forEach(function (optText, idx) {
                const item = tplChoiceItem.content.cloneNode(true);
                const inp = item.querySelector('input');
                const lbl = item.querySelector('label');
                const inputId = 'pv_' + field.id + '_' + idx;
                if (inp) {
                    inp.type = field.type;
                    inp.id = inputId;
                    inp.name = field.type === 'checkbox'
                        ? 'payload[' + field.label + '][]'
                        : 'payload[' + field.label + ']';
                    inp.value = optText;
                }
                if (lbl) {
                    lbl.setAttribute('for', inputId);
                    lbl.textContent = optText;
                }
                wrap.appendChild(item);
            });
            return frag;
        }

        if (tplInput) {
            const frag = tplInput.content.cloneNode(true);
            frag.querySelector('[data-preview-label]').textContent = field.label;
            frag.querySelector('[data-preview-required]').classList.toggle('d-none', !field.required);
            const inp = frag.querySelector('input');
            if (inp) {
                const typeMap = { phone: 'tel', players: 'number' };
                inp.type = typeMap[field.type] || field.type;
                inp.name = 'payload[' + field.label + ']';
                inp.placeholder = field.placeholder;
                inp.required = field.required;
            }
            return frag;
        }

        return document.createDocumentFragment();
    }

    function serializeFields() {
        const cards = Array.from(fieldsContainer.querySelectorAll('.fb-field-card'));
        const list = cards.map(readCardData);
        fieldsJsonInput.value = JSON.stringify(list);
        return list;
    }

    function syncLivePreview() {
        const list = serializeFields();
        previewFieldsWrap.replaceChildren();
        if (emptyPreviewMsg) emptyPreviewMsg.classList.toggle('d-none', list.length > 0);
        list.forEach(function (field) {
            previewFieldsWrap.appendChild(buildPreviewNode(field));
        });
    }

    fieldsContainer.querySelectorAll('.fb-field-card').forEach(bindCardEvents);
    syncLivePreview();

    builderForm.addEventListener('submit', function () {
        serializeFields();
    });
});
