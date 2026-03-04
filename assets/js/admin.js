jQuery(document).ready(function($) {
    'use strict';

    // Variabili globali
    let isLoading = false;
    let autoSaveTimeout = null;

    // Inizializzazione
    function init() {
        initTabs();
        initLanguageToggles();
        initFormValidation();
        initAutoLinks();
        initFieldEnhancements();
        initKeyboardShortcuts();
        initLoadingStates();
        initEncodingUpdate();
        initAccordion();
        initEmailTemplateGenerator();
        showWelcomeMessage();
    }

    // Sistema di tab navigation
    function initTabs() {
        $('.tab-button').on('click', function(e) {
            e.preventDefault();
            
            if (isLoading) return;
            
            const targetTab = $(this).data('tab');
            
            // Animazione smooth per il cambio tab
            $('.tab-content.active').fadeOut(200, function() {
                $(this).removeClass('active');
                $('#tab-' + targetTab).fadeIn(300).addClass('active');
            });
            
            // Update navigation
            $('.tab-button').removeClass('active');
            $(this).addClass('active');
            
            // Store ultimo tab aperto
            localStorage.setItem('dr_be_last_tab', targetTab);
        });
        
        // Ripristina ultimo tab aperto
        const lastTab = localStorage.getItem('dr_be_last_tab');
        if (lastTab && $('.tab-button[data-tab="' + lastTab + '"]').length) {
            $('.tab-button[data-tab="' + lastTab + '"]').click();
        }
    }

    // Gestione language toggles
    function initLanguageToggles() {
        $('.language-checkbox').on('change', function(e) {
            e.preventDefault();
            
            const $checkbox = $(this);
            const $card = $checkbox.closest('.language-card');
            const langCode = $checkbox.val();
            const isActive = $checkbox.is(':checked');
            
            // Previeni disattivazione italiano
            if (langCode === 'it' && !isActive) {
                $checkbox.prop('checked', true);
                showToast(drBeData.strings?.error || 'L\'italiano non può essere disattivato', 'error');
                return false;
            }
            
            // Stato loading
            $card.addClass('loading');
            setLoadingState(true);
            
            // AJAX request
            $.ajax({
                url: drBeData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'toggle_language',
                    lang_code: langCode,
                    active: isActive,
                    nonce: drBeData.nonce
                },
                timeout: 10000,
                success: function(response) {
                    if (response.success) {
                        showToast(response.data.message || 'Lingua aggiornata');
                        
                        // Update hidden field for form submission
                        updateActiveLanguagesField(response.data.active_languages);
                        
                        // Ricarica pagina dopo un delay per aggiornare i tab
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        handleAjaxError($checkbox, isActive, response.data || 'Errore sconosciuto');
                    }
                },
                error: function(xhr, status, error) {
                    // console.error('AJAX Error:', status, error);
                    handleAjaxError($checkbox, isActive, 'Errore di connessione');
                },
                complete: function() {
                    $card.removeClass('loading');
                    setLoadingState(false);
                }
            });
        });
    }

    // Update hidden field with active languages
    function updateActiveLanguagesField(activeLanguages) {
        const $hiddenField = $('input[name="dr_be_data_active_languages"]');
        if ($hiddenField.length && activeLanguages) {
            $hiddenField.val(activeLanguages.join(','));
        }
    }

    // Gestione errori AJAX
    function handleAjaxError($checkbox, originalState, message) {
        $checkbox.prop('checked', !originalState);
        showToast(message, 'error');
    }

    // Auto-generazione link intelligente
    function initAutoLinks() {
        // Email links con soggetto automatico
        $('input[name*="_email"]').not('input[name*="_link_"]').on('blur', function() {
            generateEmailLink($(this));
        });

        // Phone links con +39
        $('input[name*="_telefono"], input[name*="_cellulare"]').not('input[name*="_link_"]').on('blur', function() {
            generatePhoneLink($(this));
        });

        // WhatsApp links
        $('input[name*="_whatsapp"]').not('input[name*="_link_"]').on('blur', function() {
            generateWhatsAppLink($(this));
        });

        // Auto-update on related field changes
        $('input[name*="_dominio"], input[name*="_email_subject"]').on('blur', function() {
            const name = $(this).attr('name');
            const langMatch = name.match(/udet_(\w+)_/);
            if (langMatch) {
                const langCode = langMatch[1];
                
                // Update email link
                const $emailField = $('input[name="udet_' + langCode + '_email"]');
                if ($emailField.length && $emailField.val()) {
                    generateEmailLink($emailField);
                }
                
                // Update WhatsApp link
                const $whatsappField = $('input[name="udet_' + langCode + '_whatsapp"]');
                if ($whatsappField.length && $whatsappField.val()) {
                    generateWhatsAppLink($whatsappField);
                }
            }
        });
    }

    // Generazione link email
    function generateEmailLink($emailField) {
        const emailValue = $emailField.val().trim();
        if (!emailValue) return;

        const langMatch = $emailField.attr('name').match(/udet_(\w+)_email/);
        if (!langMatch) return;

        const langCode = langMatch[1];
        
        // Prova a prendere l'email subject specifico per la lingua, altrimenti usa il fallback
        let subject = $('input[name="udet_' + langCode + '_email_subject"]').val();
        
        // Se non trova il campo o è vuoto, usa i subject predefiniti per lingua
        if (!subject || subject.trim() === '') {
            const defaultSubjects = {
                'it': 'Nuova richiesta di contatto',
                'en': 'New contact request', 
                'es': 'Nueva solicitud de contacto',
                'fr': 'Nouvelle demande de contact',
                'de': 'Neue Kontaktanfrage'
            };
            subject = defaultSubjects[langCode] || defaultSubjects['it'];
            
            // Aggiorna il campo nascosto con il subject di default se era vuoto
            if ($('input[name="udet_' + langCode + '_email_subject"]').length) {
                $('input[name="udet_' + langCode + '_email_subject"]').val(subject);
            }
        }
        
        const dominio = $('input[name="udet_' + langCode + '_dominio"]').val() || '';
        
        // Debug: Log per verificare cosa stiamo generando
        /*
        console.log('CBE Debug - Email Link Generation:', {
            lang: langCode,
            subject: subject,
            dominio: dominio,
            fullSubject: subject + ' ' + dominio
        });
        */
        
        const emailLink = 'mailto:' + emailValue + '?subject=' + encodeURIComponent(subject + ' ' + dominio);
        $('input[name="udet_' + langCode + '_link_email"]').val(emailLink);
        
        showToast('Link email generato per ' + langCode.toUpperCase(), 'success');
    }

    // Generazione link telefono
    function generatePhoneLink($phoneField) {
        const phoneValue = $phoneField.val().trim();
        if (!phoneValue) return;

        const fieldMatch = $phoneField.attr('name').match(/udet_(\w+)_(telefono|cellulare)/);
        if (!fieldMatch) return;

        const langCode = fieldMatch[1];
        const fieldType = fieldMatch[2];
        
        let cleanPhone = phoneValue.replace(/[^\d+]/g, '');
        if (!cleanPhone.startsWith('+')) {
            cleanPhone = '+39' + cleanPhone.replace(/^39/, '');
        }
        
        const phoneLink = 'tel:' + cleanPhone;
        $('input[name="udet_' + langCode + '_link_' + fieldType + '"]').val(phoneLink);
        
        showToast('Link telefono generato', 'success');
    }

    // Generazione link WhatsApp
    function generateWhatsAppLink($whatsappField) {
        const whatsappValue = $whatsappField.val().trim();
        if (!whatsappValue) return;

        const langMatch = $whatsappField.attr('name').match(/udet_(\w+)_whatsapp/);
        if (!langMatch) return;

        const langCode = langMatch[1];
        
        let cleanWhatsApp = whatsappValue.replace(/[^\d+]/g, '');
        if (!cleanWhatsApp.startsWith('+')) {
            cleanWhatsApp = '+39' + cleanWhatsApp.replace(/^39/, '');
        }
        
        let whatsappLink = 'https://wa.me/' + cleanWhatsApp;
        
        // Get domain for message
        const $dominioField = $('input[name="udet_' + langCode + '_dominio"]');
        const dominioValue = $dominioField.val();
        
        if (dominioValue && dominioValue.trim()) {
            // Clean domain to extract just the domain name
            const domainName = dominioValue.trim().replace(/^https?:\/\/(www\.)?/i, '').replace(/\/.*$/, '');
            const message = 'richiesta inviata da www.' + domainName;
            whatsappLink += '?text=' + encodeURIComponent(message);
        }
        
        $('input[name="udet_' + langCode + '_link_whatsapp"]').val(whatsappLink);
        
        showToast('Link WhatsApp generato' + (dominioValue && dominioValue.trim() ? ' con messaggio' : ''), 'success');
    }

    // Validazione form migliorata
    function initFormValidation() {
        $('.cbe-data-form').on('submit', function(e) {
            if (isLoading) {
                e.preventDefault();
                return false;
            }

            // Ensure active languages are preserved
            updateActiveLanguagesFromCheckboxes();

            let hasErrors = false;
            
            // Reset errori precedenti
            $('.field-input').removeClass('error');
            $('.form-field').removeClass('error');
            
            // Validazione email
            $('input[type="email"]').each(function() {
                if (!validateEmail($(this))) {
                    hasErrors = true;
                }
            });
            
            // Validazione URL
            $('input[type="url"]').each(function() {
                if (!validateUrl($(this))) {
                    hasErrors = true;
                }
            });
            
            // Validazione campi richiesti (solo italiano)
            $('input[name*="udet_it_"]').filter('[name*="nome_sito"], [name*="email"]').each(function() {
                if (!$(this).val().trim()) {
                    $(this).addClass('error').closest('.form-field').addClass('error');
                    hasErrors = true;
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
                showToast('Controlla i campi evidenziati in rosso', 'error');
                
                // Scroll al primo errore
                const $firstError = $('.field-input.error').first();
                if ($firstError.length) {
                    $firstError.focus();
                    $('html, body').animate({
                        scrollTop: $firstError.offset().top - 100
                    }, 500);
                }
                
                return false;
            }
            
            // Loading state durante submit
            setLoadingState(true);
            showToast(drBeData.strings?.saving || 'Salvataggio in corso...', 'info');
        });
    }

    // Update hidden field from current checkbox states
    function updateActiveLanguagesFromCheckboxes() {
        const activeLanguages = [];
        $('.language-checkbox:checked').each(function() {
            activeLanguages.push($(this).val());
        });
        
        // Ensure Italian is always included
        if (!activeLanguages.includes('it')) {
            activeLanguages.push('it');
        }
        
        updateActiveLanguagesField(activeLanguages);
    }

    // Validatori
    function validateEmail($field) {
        const email = $field.val().trim();
        if (!email) return true; // Campo opzionale
        
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const isValid = regex.test(email);
        
        if (!isValid) {
            $field.addClass('error').closest('.form-field').addClass('error');
        }
        
        return isValid;
    }

    function validateUrl($field) {
        const url = $field.val().trim();
        if (!url) return true; // Campo opzionale
        
        try {
            new URL(url);
            return true;
        } catch {
            $field.addClass('error').closest('.form-field').addClass('error');
            return false;
        }
    }

    // Miglioramenti campo
    function initFieldEnhancements() {
        // Focus/blur animations
        $('.field-input').on('focus', function() {
            $(this).closest('.form-field').addClass('focused');
        }).on('blur', function() {
            $(this).closest('.form-field').removeClass('focused');
            
            // Rimuovi errori quando l'utente corregge
            if ($(this).hasClass('error') && $(this).val().trim()) {
                $(this).removeClass('error').closest('.form-field').removeClass('error');
            }
        });

        // Caratteri restanti per textarea
        $('.textarea-field .field-input').on('input', function() {
            updateCharacterCount($(this));
        });

        // Auto-resize textarea
        $('.textarea-field .field-input').on('input', function() {
            autoResizeTextarea($(this));
        });
    }

    function updateCharacterCount($textarea) {
        const maxLength = 2000;
        const currentLength = $textarea.val().length;
        const remaining = maxLength - currentLength;
        
        let $counter = $textarea.siblings('.char-counter');
        if (!$counter.length) {
            $counter = $('<div class="char-counter"></div>');
            $textarea.after($counter);
        }
        
        $counter.text(remaining + ' caratteri rimanenti')
                .toggleClass('warning', remaining < 100)
                .toggleClass('danger', remaining < 0);
    }

    function autoResizeTextarea($textarea) {
        $textarea.css('height', 'auto');
        const scrollHeight = $textarea[0].scrollHeight;
        $textarea.css('height', Math.min(scrollHeight, 300) + 'px');
    }

    // Scorciatoie tastiera
    function initKeyboardShortcuts() {
        $(document).on('keydown', function(e) {
            // Ctrl/Cmd + S = Salva
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                $('.cbe-data-form').submit();
                return false;
            }
            
            // Ctrl/Cmd + 1-4 = Cambia tab
            if ((e.ctrlKey || e.metaKey) && e.key >= '1' && e.key <= '4') {
                e.preventDefault();
                const tabIndex = parseInt(e.key) - 1;
                const $targetTab = $('.tab-button').eq(tabIndex);
                if ($targetTab.length) {
                    $targetTab.click();
                }
                return false;
            }

            // Esc = Chiudi toast
            if (e.key === 'Escape') {
                $('.cbe-toast').removeClass('show');
            }
        });
    }

    // Stati di loading
    function initLoadingStates() {
        // Gestisci loading durante AJAX
        $(document).ajaxStart(function() {
            setLoadingState(true);
        }).ajaxStop(function() {
            setLoadingState(false);
        });
    }

    function setLoadingState(loading) {
        isLoading = loading;
        $('body').toggleClass('cbe-loading', loading);
        $('.cbe-save-button').prop('disabled', loading);
        
        if (loading) {
            $('.cbe-save-button').html('<i class="fas fa-spinner fa-spin"></i> Salvataggio...');
        } else {
            $('.cbe-save-button').html('<i class="fas fa-save"></i> Salva Configurazione');
        }
    }

    // Sistema toast notifications
    function showToast(message, type = 'success', duration = 3000) {
        // Rimuovi toast esistenti
        $('.cbe-toast').removeClass('show');
        setTimeout(() => $('.cbe-toast').remove(), 300);
        
        const $toast = $(`
            <div class="cbe-toast ${type}">
                <i class="fas ${getToastIcon(type)}"></i>
                <span>${message}</span>
            </div>
        `);
        
        $('body').append($toast);
        
        // Mostra toast
        setTimeout(() => $toast.addClass('show'), 100);
        
        // Nascondi toast automaticamente
        if (duration > 0) {
            setTimeout(() => {
                $toast.removeClass('show');
                setTimeout(() => $toast.remove(), 300);
            }, duration);
        }
        
        // Click per chiudere
        $toast.on('click', function() {
            $(this).removeClass('show');
            setTimeout(() => $(this).remove(), 300);
        });
    }

    function getToastIcon(type) {
        switch (type) {
            case 'success': return 'fa-check-circle';
            case 'error': return 'fa-exclamation-circle';
            case 'warning': return 'fa-exclamation-triangle';
            case 'info': return 'fa-info-circle';
            default: return 'fa-check-circle';
        }
    }

    // Messaggio di benvenuto
    function showWelcomeMessage() {
        if (localStorage.getItem('dr_be_data_welcome') !== 'shown') {
            setTimeout(() => {
                showToast('👋 Benvenuto in CBE Data! Configura i tuoi dati multilingua.', 'info', 5000);
                localStorage.setItem('dr_be_data_welcome', 'shown');
            }, 1000);
        }
    }

    // Auto-save (experimental)
    function initAutoSave() {
        $('.field-input').on('input', function() {
            clearTimeout(autoSaveTimeout);
            
            autoSaveTimeout = setTimeout(() => {
                if (!isLoading) {
                    // Implementa auto-save se necessario
                    // console.log('Auto-save triggered');
                }
            }, 5000);
        });
    }

    // Gestione errori globali
    /*
    window.addEventListener('error', function(e) {
        console.error('JavaScript Error:', e);
        showToast('Si è verificato un errore. Ricarica la pagina.', 'error');
    });
    */

    // Gestione notice WordPress
    function handleWordPressNotices() {
        // Nascondi notices dopo successo
        $('.notice-success').delay(3000).fadeOut();
        
        // Converti notices in toast
        $('.notice').each(function() {
            const $notice = $(this);
            const message = $notice.find('p').text();
            const type = $notice.hasClass('notice-error') ? 'error' : 
                        $notice.hasClass('notice-warning') ? 'warning' : 'success';
            
            if (message) {
                setTimeout(() => showToast(message, type), 500);
                $notice.fadeOut();
            }
        });
    }

    // Gestione aggiornamento encoding
    function initEncodingUpdate() {
        $('#update-encoding-btn').on('click', function() {
            const $button = $(this);
            const $status = $('#encoding-status');
            
            // Loading state
            $button.prop('disabled', true);
            $button.find('i').addClass('fa-spin');
            $status.html('<i class="fas fa-spinner fa-spin"></i> Aggiornamento in corso...');
            
            $.ajax({
                url: drBeData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'dr_be_update_encoding',
                    nonce: drBeData.nonce
                },
                timeout: 30000,
                success: function(response) {
                    if (response.success) {
                        $status.html('<i class="fas fa-check-circle" style="color: #10b981;"></i> ' + response.data.message).css('color', '#10b981');
                        showToast(response.data.message, 'success');
                        
                        // Se sono stati aggiornati dei messaggi, suggerisci di ricaricare
                        if (response.data.count > 0) {
                            setTimeout(function() {
                                if (confirm('Alcuni messaggi sono stati aggiornati. Vuoi ricaricare la pagina per vedere le modifiche?')) {
                                    window.location.reload();
                                }
                            }, 2000);
                        }
                    } else {
                        $status.html('<i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i> Errore: ' + (response.data || 'Errore sconosciuto')).css('color', '#ef4444');
                        showToast('Errore durante l\'aggiornamento dell\'encoding', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    // console.error('AJAX Error:', status, error);
                    $status.html('<i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i> Errore di connessione').css('color', '#ef4444');
                    showToast('Errore di connessione durante l\'aggiornamento', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false);
                    $button.find('i').removeClass('fa-spin');
                }
            });
        });
    }

    // Gestione accordion
    function initAccordion() {
        $('.accordion-header').on('click', function() {
            const $header = $(this);
            const targetId = $header.data('target');
            const $content = $('#' + targetId);
            const $icon = $header.find('.accordion-icon');
            
            // Toggle current accordion
            if ($content.hasClass('active')) {
                // Chiudi accordion corrente
                $content.removeClass('active');
                $header.removeClass('active');
                $icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
            } else {
                // Chiudi tutti gli altri accordion (comportamento esclusivo)
                $('.accordion-content.active').removeClass('active');
                $('.accordion-header.active').removeClass('active');
                $('.accordion-header .accordion-icon').removeClass('fa-chevron-up').addClass('fa-chevron-down');
                
                // Apri accordion corrente
                $content.addClass('active');
                $header.addClass('active');
                $icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
            }
        });

        // Mostra un accordion aperto per default (opzionale)
        // Decommenta se vuoi che il primo accordion sia aperto di default
        // $('.accordion-header').first().trigger('click');
    }

    // ==========================================
    // EMAIL TEMPLATE GENERATOR
    // ==========================================
    
    let foundForms = [];
    let selectedFormFields = [];
    
    function initEmailTemplateGenerator() {
        // Se non esiste la sezione, esci
        if ($('#cbe-scan-forms-btn').length === 0) {
            return;
        }
        
        // Scansiona form
        $('#cbe-scan-forms-btn').on('click', scanElementorForms);
        
        // Selezione form
        $('#cbe-form-select').on('change', onFormSelected);
        
        // Genera template
        $('#cbe-generate-admin-btn').on('click', function() {
            generateEmailTemplate('admin');
        });
        
        $('#cbe-generate-client-btn').on('click', function() {
            generateEmailTemplate('client');
        });
        
        // Copia template
        $('#cbe-copy-template-btn').on('click', copyTemplateToClipboard);
        
        // Sincronizza color picker con input hex
        initColorPickers();
    }
    
    function initColorPickers() {
        const colorFields = ['primary', 'header-bg', 'footer-bg', 'footer-text'];
        
        colorFields.forEach(function(field) {
            const $picker = $('#cbe-color-' + field);
            const $hex = $('#cbe-color-' + field + '-hex');
            
            // Color picker → Hex input
            $picker.on('input change', function() {
                $hex.val($(this).val());
            });
            
            // Hex input → Color picker
            $hex.on('input change', function() {
                let val = $(this).val();
                // Aggiungi # se mancante
                if (val && !val.startsWith('#')) {
                    val = '#' + val;
                }
                // Valida hex
                if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                    $picker.val(val);
                }
            });
        });
    }
    
    function scanElementorForms() {
        const $btn = $('#cbe-scan-forms-btn');
        const $select = $('#cbe-form-select');
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Scansione...');
        
        $.ajax({
            url: drBeData.ajaxurl,
            type: 'POST',
            data: {
                action: 'dr_be_scan_elementor_forms',
                nonce: drBeData.nonce
            },
            success: function(response) {
                if (response.success) {
                    foundForms = response.data.forms;
                    
                    $select.empty();
                    
                    if (foundForms.length === 0) {
                        $select.append('<option value="">Nessun form trovato</option>');
                        showToast('Nessun form Elementor trovato nel sito', 'warning');
                    } else {
                        $select.append('<option value="">-- Seleziona un form (' + foundForms.length + ' trovati) --</option>');
                        
                        foundForms.forEach(function(form, index) {
                            $select.append(
                                '<option value="' + index + '">' + 
                                form.form_name + ' (' + form.post_title + ') - ' + form.fields.length + ' campi' +
                                '</option>'
                            );
                        });
                        
                        showToast('Trovati ' + foundForms.length + ' form!', 'success');
                    }
                } else {
                    showToast('Errore durante la scansione: ' + response.data, 'error');
                }
            },
            error: function() {
                showToast('Errore di connessione', 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="fas fa-search"></i> Scansiona Form');
            }
        });
    }
    
    function onFormSelected() {
        const selectedIndex = $(this).val();
        const $fieldsPreview = $('#cbe-form-fields-preview');
        const $fieldsList = $('#cbe-fields-list');
        const $generateBtns = $('#cbe-generate-admin-btn, #cbe-generate-client-btn');
        const $output = $('#cbe-template-output');
        
        // Nascondi output precedente
        $output.hide();
        
        if (selectedIndex === '' || !foundForms[selectedIndex]) {
            $fieldsPreview.hide();
            $generateBtns.prop('disabled', true);
            selectedFormFields = [];
            return;
        }
        
        const form = foundForms[selectedIndex];
        selectedFormFields = form.fields;
        
        // Mostra anteprima campi
        let fieldsHtml = '<table style="width: 100%; border-collapse: collapse;">';
        fieldsHtml += '<thead><tr style="background: #e5e7eb;">';
        fieldsHtml += '<th style="padding: 8px; text-align: left; font-size: 12px;">ID</th>';
        fieldsHtml += '<th style="padding: 8px; text-align: left; font-size: 12px;">Label</th>';
        fieldsHtml += '<th style="padding: 8px; text-align: left; font-size: 12px;">Tipo</th>';
        fieldsHtml += '<th style="padding: 8px; text-align: left; font-size: 12px;">Placeholder</th>';
        fieldsHtml += '</tr></thead><tbody>';
        
        form.fields.forEach(function(field) {
            fieldsHtml += '<tr style="border-bottom: 1px solid #e5e7eb;">';
            fieldsHtml += '<td style="padding: 8px; font-family: monospace; font-size: 12px; color: #1e40af;">' + field.id + '</td>';
            fieldsHtml += '<td style="padding: 8px; font-size: 13px;">' + (field.label || '-') + '</td>';
            fieldsHtml += '<td style="padding: 8px; font-size: 12px;"><span style="background: #dbeafe; padding: 2px 6px; border-radius: 4px;">' + field.type + '</span></td>';
            fieldsHtml += '<td style="padding: 8px; font-size: 12px; color: #6b7280;">' + (field.placeholder || '-') + '</td>';
            fieldsHtml += '</tr>';
        });
        
        fieldsHtml += '</tbody></table>';
        fieldsHtml += '<p style="margin: 10px 0 0 0; font-size: 12px; color: #6b7280;">';
        fieldsHtml += '<i class="fas fa-external-link-alt"></i> <a href="' + form.edit_url + '" target="_blank">Modifica questo form in Elementor</a>';
        fieldsHtml += '</p>';
        
        $fieldsList.html(fieldsHtml);
        $fieldsPreview.show();
        $generateBtns.prop('disabled', false);
    }
    
    function generateEmailTemplate(type) {
        const $btn = type === 'admin' ? $('#cbe-generate-admin-btn') : $('#cbe-generate-client-btn');
        const langCode = $('#cbe-template-lang').val();
        const logoUrl = $('#cbe-logo-url').val();
        
        // Raccogli colori
        const colorPrimary = $('#cbe-color-primary').val() || '#3b82f6';
        const colorHeaderBg = $('#cbe-color-header-bg').val() || '#ffffff';
        const colorFooterBg = $('#cbe-color-footer-bg').val() || '#111827';
        const colorFooterText = $('#cbe-color-footer-text').val() || '#ffffff';
        
        const selectedIndex = $('#cbe-form-select').val();
        const formName = foundForms[selectedIndex] ? foundForms[selectedIndex].form_name : 'Modulo di contatto';
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generazione...');
        
        $.ajax({
            url: drBeData.ajaxurl,
            type: 'POST',
            data: {
                action: 'dr_be_generate_email_template',
                nonce: drBeData.nonce,
                fields: JSON.stringify(selectedFormFields),
                template_type: type,
                lang_code: langCode,
                logo_url: logoUrl,
                form_name: formName,
                color_primary: colorPrimary,
                color_header_bg: colorHeaderBg,
                color_footer_bg: colorFooterBg,
                color_footer_text: colorFooterText
            },
            success: function(response) {
                if (response.success) {
                    const $output = $('#cbe-template-output');
                    const $code = $('#cbe-template-code');
                    const $label = $('#cbe-template-type-label');
                    
                    $code.val(response.data.html);
                    
                    // Label in base alla lingua selezionata
                    const langLabels = {
                        'it': { admin: 'Template ADMIN (per chi gestisce il sito)', client: 'Template CLIENTE (copia per chi compila)' },
                        'en': { admin: 'ADMIN Template (for site manager)', client: 'CLIENT Template (copy for submitter)' },
                        'es': { admin: 'Plantilla ADMIN (para gestor del sitio)', client: 'Plantilla CLIENTE (copia para quien completa)' },
                        'fr': { admin: 'Modèle ADMIN (pour le gestionnaire du site)', client: 'Modèle CLIENT (copie pour l\'expéditeur)' },
                        'de': { admin: 'ADMIN-Vorlage (für Website-Manager)', client: 'KUNDEN-Vorlage (Kopie für Absender)' }
                    };
                    
                    const labels = langLabels[langCode] || langLabels['it'];
                    
                    if (type === 'admin') {
                        $label.html('<i class="fas fa-user-shield"></i> ' + labels.admin);
                    } else {
                        $label.html('<i class="fas fa-user"></i> ' + labels.client);
                    }
                    
                    $output.show();
                    
                    // Scroll al risultato
                    $('html, body').animate({
                        scrollTop: $output.offset().top - 100
                    }, 500);
                    
                    showToast('Template generato con successo!', 'success');
                } else {
                    showToast('Errore: ' + response.data, 'error');
                }
            },
            error: function() {
                showToast('Errore di connessione', 'error');
            },
            complete: function() {
                const btnText = type === 'admin' 
                    ? '<i class="fas fa-user-shield"></i> Genera Template ADMIN'
                    : '<i class="fas fa-user"></i> Genera Template CLIENTE';
                $btn.prop('disabled', false).html(btnText);
            }
        });
    }
    
    function copyTemplateToClipboard() {
        const $code = $('#cbe-template-code');
        const code = $code.val();
        
        if (!code) {
            showToast('Nessun template da copiare', 'warning');
            return;
        }
        
        // Usa l'API moderna se disponibile
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code).then(function() {
                showToast('Template copiato negli appunti!', 'success');
                highlightCopyButton();
            }).catch(function() {
                fallbackCopy($code);
            });
        } else {
            fallbackCopy($code);
        }
    }
    
    function fallbackCopy($textarea) {
        $textarea.select();
        try {
            document.execCommand('copy');
            showToast('Template copiato negli appunti!', 'success');
            highlightCopyButton();
        } catch (err) {
            showToast('Errore nella copia. Seleziona manualmente e copia.', 'error');
        }
    }
    
    function highlightCopyButton() {
        const $btn = $('#cbe-copy-template-btn');
        $btn.html('<i class="fas fa-check"></i> Copiato!').addClass('button-success');
        setTimeout(function() {
            $btn.html('<i class="fas fa-copy"></i> Copia Template').removeClass('button-success');
        }, 2000);
    }

    // Inizializza tutto
    init();
    
    // Gestisci notices WordPress dopo il caricamento
    setTimeout(handleWordPressNotices, 500);
    
    // Debug mode
    if (window.location.search.includes('debug=1')) {
        window.drBeDebug = {
            showToast,
            setLoadingState,
            generateEmailLink,
            generatePhoneLink,
            generateWhatsAppLink
        };
        console.log('CBE Data Debug mode enabled');
    }
}); 