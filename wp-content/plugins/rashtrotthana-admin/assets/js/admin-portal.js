/**
 * Rashtrotthana Admin Portal -- admin-portal.js
 * All dummy data removed. Everything calls real WordPress AJAX endpoints.
 */

( function () {
    'use strict';

    var cfg     = window.RADMConfig || {};
    var ajaxUrl = cfg.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php';
    var nonce   = cfg.nonce   || '';
    var curPage = cfg.page    || '';

    /* ── Utilities ────────────────────────────────────────────────────── */

    function esc( str ) {
        return String( str )
            .replace( /&/g, '&amp;' ).replace( /</g, '&lt;' )
            .replace( />/g, '&gt;'  ).replace( /"/g, '&quot;' )
            .replace( /'/g, '&#039;' );
    }

    function getInitials( name ) {
        var p = String( name ).trim().split( ' ' );
        return p.length >= 2
            ? ( p[0][0] + p[1][0] ).toUpperCase()
            : p[0].substring( 0, 2 ).toUpperCase();
    }

    function radmToast( msg, type ) {
        var old = document.getElementById( 'radm-toast-el' );
        if ( old ) old.remove();
        var icon = type === 'success'
            ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
        var t = document.createElement( 'div' );
        t.id = 'radm-toast-el';
        t.className = 'radm-toast radm-toast--' + ( type || 'success' );
        t.innerHTML = icon + msg;
        document.body.appendChild( t );
        requestAnimationFrame( function () { t.classList.add( 'radm-toast-show' ); } );
        setTimeout( function () {
            t.classList.remove( 'radm-toast-show' );
            setTimeout( function () { t.remove(); }, 300 );
        }, 2800 );
    }

    function setLoading( btn, loading ) {
        if ( !btn ) return;
        if ( loading ) {
            btn.dataset.origHtml = btn.innerHTML;
            btn.innerHTML = '<span style="opacity:.6">Saving...</span>';
            btn.disabled  = true;
        } else {
            if ( btn.dataset.origHtml ) btn.innerHTML = btn.dataset.origHtml;
            btn.disabled = false;
        }
    }

    function ajaxPost( action, data, callback ) {
        var fd = new FormData();
        fd.append( 'action', action );
        fd.append( 'nonce',  nonce  );
        Object.keys( data ).forEach( function ( k ) {
            var v = data[k];
            if ( Array.isArray( v ) ) {
                v.forEach( function ( item ) { fd.append( k + '[]', item ); } );
            } else {
                fd.append( k, v );
            }
        } );
        fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
            .then( function ( r ) { return r.json(); } )
            .then( callback )
            .catch( function () { radmToast( 'Network error. Please try again.', 'error' ); } );
    }

    function radmPost( action, data ) {
        var fd = new FormData();
        fd.append( 'action', action );
        fd.append( 'nonce',  nonce  );
        if ( data && typeof data === 'object' ) {
            Object.keys( data ).forEach( function ( k ) {
                var v = data[ k ];
                if ( v === undefined || v === null ) return;
                if ( Array.isArray( v ) ) {
                    v.forEach( function ( item ) { fd.append( k + '[]', item ); } );
                } else {
                    fd.append( k, v );
                }
            } );
        }
        return fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
            .then( function ( r ) { return r.json(); } );
    }

    /* ── Header: date + user ──────────────────────────────────────────── */

    var dateEl = document.getElementById( 'radm-date' );
    if ( dateEl ) {
        var now  = new Date();
        var opts = { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' };
        dateEl.textContent = now.toLocaleDateString( 'en-IN', opts );
    }

    var avatarEl = document.getElementById( 'radm-user-avatar' );
    if ( avatarEl && cfg.user ) {
        var pts = cfg.user.trim().split( ' ' );
        avatarEl.textContent = ( pts.length >= 2 ? pts[0][0] + pts[1][0] : pts[0][0] ).toUpperCase();
    }
    var nameEl = document.getElementById( 'radm-user-name' );
    if ( nameEl && cfg.user ) { nameEl.textContent = cfg.user; }

    /* ── Image upload preview ─────────────────────────────────────────── */

    var imageInput  = document.getElementById( 'radm-event-image' );
    var previewWrap = document.getElementById( 'radm-image-preview' );
    var previewImg  = document.getElementById( 'radm-preview-img' );
    var removeImgBtn = document.getElementById( 'radm-remove-img' );
    var uploadZone  = document.getElementById( 'radm-upload-zone' );

    if ( imageInput ) {
        imageInput.addEventListener( 'change', function () {
            var file = this.files[0];
            if ( !file ) return;
            var reader = new FileReader();
            reader.onload = function ( e ) {
                if ( previewImg ) previewImg.src = e.target.result;
                if ( previewWrap ) previewWrap.style.display = 'block';
                if ( uploadZone  ) uploadZone.style.display  = 'none';
            };
            reader.readAsDataURL( file );
        } );
    }
    if ( removeImgBtn ) {
        removeImgBtn.addEventListener( 'click', function () {
            if ( previewImg ) previewImg.src = '';
            if ( previewWrap ) previewWrap.style.display = 'none';
            if ( uploadZone  ) uploadZone.style.display  = '';
            if ( imageInput  ) imageInput.value = '';
        } );
    }
    if ( uploadZone ) {
        uploadZone.addEventListener( 'dragover', function ( e ) {
            e.preventDefault(); this.style.borderColor = '#2E7D32';
        } );
        uploadZone.addEventListener( 'dragleave', function () { this.style.borderColor = ''; } );
        uploadZone.addEventListener( 'drop', function ( e ) {
            e.preventDefault(); this.style.borderColor = '';
            var file = e.dataTransfer.files[0];
            if ( file && imageInput ) {
                var dt = new DataTransfer(); dt.items.add( file );
                imageInput.files = dt.files;
                imageInput.dispatchEvent( new Event( 'change' ) );
            }
        } );
    }

    /* ── Center search (create form) ──────────────────────────────────── */

    var centerSearch = document.getElementById( 'radm-center-search' );
    if ( centerSearch ) {
        centerSearch.addEventListener( 'input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll( '#radm-centers-list .radm-checkbox-item' ).forEach( function ( el ) {
                el.style.display = el.dataset.name.includes( q ) ? '' : 'none';
            } );
        } );
    }

    /* ── Registration toggle labels ───────────────────────────────────── */

    function wireToggle( toggleId, labelId ) {
        var toggle = document.getElementById( toggleId );
        var label  = document.getElementById( labelId );
        if ( toggle && label ) {
            toggle.addEventListener( 'change', function () {
                label.textContent = this.checked ? 'Registrations are open' : 'Registrations are closed';
            } );
        }
    }
    wireToggle( 'radm-reg-toggle', 'radm-reg-toggle-label' );
    wireToggle( 'radm-edit-event-reg-open', 'radm-edit-reg-label' );

    /* ================================================================
       DASHBOARD -- Load real stats + recent events
    ================================================================ */

    if ( curPage === 'radm-dashboard' ) {

        ajaxPost( 'radm_get_dashboard_stats', {}, function ( res ) {
            if ( !res.success ) return;
            var d = res.data;
            var el;
            el = document.getElementById( 'stat-total-registrations' );
            if ( el ) el.textContent = d.total_registrations;
            el = document.getElementById( 'stat-active-events' );
            if ( el ) el.textContent = d.active_events;
            el = document.getElementById( 'stat-today-registrations' );
            if ( el ) el.textContent = d.registrations_today;
        } );

        var dashTbody = document.getElementById( 'dash-events-tbody' );
        if ( dashTbody ) {
            ajaxPost( 'radm_get_events', { limit: 5 }, function ( res ) {
                if ( !res.success || !res.data.events.length ) {
                    dashTbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--radm-text-muted);">No events found.</td></tr>';
                    return;
                }
                var baseUrl = ajaxUrl.replace( 'admin-ajax.php', '' ) + 'admin.php';
                var html = '';
                res.data.events.forEach( function ( ev ) {
                    var viewUrl = baseUrl + '?page=radm-registrations&radm_tab=users&event=' + ev.id;
                    html += '<tr>'
                        + '<td style="color:var(--radm-text-muted);font-weight:600;">' + esc( ev.num ) + '</td>'
                        + '<td style="font-weight:500;">' + esc( ev.name ) + '</td>'
                        + '<td style="color:var(--radm-text-muted);">' + esc( ev.date ) + '</td>'
                        + '<td>' + esc( ev.reg_count ) + '</td>'
                        + '<td><span class="radm-badge ' + esc( ev.status ) + '">' + esc( ev.status.charAt(0).toUpperCase() + ev.status.slice(1) ) + '</span></td>'
                        + '<td><a href="' + esc( viewUrl ) + '" class="radm-btn-view">View<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg></a></td>'
                        + '</tr>';
                } );
                dashTbody.innerHTML = html;
            } );
        }
    }

    /* ================================================================
       CREATE EVENT FORM -- AJAX submit with file upload
    ================================================================ */

    var createForm   = document.getElementById( 'radm-create-event-form' );
    var createSubmit = document.getElementById( 'radm-create-event-submit' );
    var formNotice   = document.getElementById( 'radm-form-notice' );

    function syncCreateRegTypeUI() {
        if ( !createForm ) return;
        var selected = createForm.querySelector( 'input[name="registration_type"]:checked' );
        var isExt = selected && selected.value === 'external';
        var extWrap = document.getElementById( 'radm-create-ext-url-wrap' );
        var urlInput = document.getElementById( 'radm-google-form-url' );
        if ( extWrap ) extWrap.style.display = isExt ? 'block' : 'none';
        if ( urlInput ) {
            urlInput.required = !!isExt;
        }
        createForm.querySelectorAll( '#radm-create-reg-type-grid .radm-reg-type-card' ).forEach( function ( card ) {
            var r = card.querySelector( 'input[type="radio"]' );
            card.classList.toggle( 'is-selected', !!( r && r.checked ) );
        } );
    }

    if ( createForm ) {
        createForm.querySelectorAll( 'input[name="registration_type"]' ).forEach( function ( radio ) {
            radio.addEventListener( 'change', syncCreateRegTypeUI );
        } );
        syncCreateRegTypeUI();

        createForm.addEventListener( 'submit', function ( e ) {
            e.preventDefault();

            var checked = createForm.querySelectorAll( '[name="centers[]"]:checked' );
            if ( !checked.length ) {
                if ( formNotice ) {
                    formNotice.textContent   = 'Please select at least one center.';
                    formNotice.className     = 'radm-notice radm-notice--error';
                    formNotice.style.display = 'block';
                    formNotice.scrollIntoView( { behavior: 'smooth', block: 'center' } );
                }
                return;
            }

            var selectedTypeEl = createForm.querySelector( 'input[name="registration_type"]:checked' );
            var regType = selectedTypeEl ? selectedTypeEl.value : 'internal';
            var urlInput = document.getElementById( 'radm-google-form-url' );
            var extUrl = urlInput ? urlInput.value.trim() : '';

            if ( regType === 'external' && ( !extUrl || !/^https?:\/\/.+/i.test( extUrl ) ) ) {
                if ( formNotice ) {
                    formNotice.textContent   = 'Please enter a valid external registration URL (starting with http:// or https://).';
                    formNotice.className     = 'radm-notice radm-notice--error';
                    formNotice.style.display = 'block';
                    formNotice.scrollIntoView( { behavior: 'smooth', block: 'center' } );
                }
                if ( urlInput ) urlInput.focus();
                return;
            }

            setLoading( createSubmit, true );
            if ( formNotice ) formNotice.style.display = 'none';

            var fd = new FormData( createForm );
            fd.set( 'action', 'radm_create_event' );
            fd.set( 'nonce',  nonce );
            var regToggle = document.getElementById( 'radm-reg-toggle' );
            fd.set( 'registration_open', regToggle && regToggle.checked ? '1' : '0' );
            fd.set( 'registration_type', regType );
            fd.set( 'registration_link', regType === 'external' ? extUrl : '' );
            fd.set( 'use_google_form', regType === 'external' ? '1' : '0' );

            fetch( ajaxUrl, { method: 'POST', body: fd } )
                .then( function ( r ) { return r.json(); } )
                .then( function ( res ) {
                    setLoading( createSubmit, false );
                    if ( res.success ) {
                        radmToast( 'Event created successfully!', 'success' );
                        setTimeout( function () {
                            window.location.href = ajaxUrl.replace( 'admin-ajax.php', '' ) + 'admin.php?page=radm-registrations';
                        }, 1000 );
                    } else {
                        var msg = ( res.data && res.data.message ) ? res.data.message : 'Failed to create event.';
                        if ( formNotice ) {
                            formNotice.textContent   = msg;
                            formNotice.className     = 'radm-notice radm-notice--error';
                            formNotice.style.display = 'block';
                            formNotice.scrollIntoView( { behavior: 'smooth', block: 'center' } );
                        } else {
                            radmToast( msg, 'error' );
                        }
                    }
                } )
                .catch( function () {
                    setLoading( createSubmit, false );
                    radmToast( 'Network error. Please try again.', 'error' );
                } );
        } );
    }

    /* ── Events table search ──────────────────────────────────────────── */

    var eventSearch = document.getElementById( 'radm-event-search' );
    if ( eventSearch ) {
        eventSearch.addEventListener( 'input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll( '#radm-events-table .radm-event-row' ).forEach( function ( row ) {
                var name = row.querySelector( '.radm-event-name' );
                row.style.display = ( !q || ( name && name.textContent.toLowerCase().includes( q ) ) ) ? '' : 'none';
            } );
        } );
    }

    /* ================================================================
       EDIT EVENT MODAL
    ================================================================ */

    var editOverlay   = document.getElementById( 'radm-edit-event-overlay' );
    var editIdInput   = document.getElementById( 'radm-edit-event-id' );
    var editNameInput = document.getElementById( 'radm-edit-event-name' );
    var editDateInput = document.getElementById( 'radm-edit-event-date' );
    var editRegInput  = document.getElementById( 'radm-edit-event-reg-open' );
    var editRegLbl    = document.getElementById( 'radm-edit-reg-label' );
    var editSaveBtn   = document.getElementById( 'radm-edit-event-save' );
    var editUseGoogleForm = document.getElementById( 'radm-edit-use-google-form' );
    var editGoogleFormUrl = document.getElementById( 'radm-edit-google-form-url' );

    function getEditEventElements() {
        return {
            overlay:     document.getElementById( 'radm-edit-event-overlay' ),
            idInput:     document.getElementById( 'radm-edit-event-id' ),
            nameInput:   document.getElementById( 'radm-edit-event-name' ),
            dateInput:   document.getElementById( 'radm-edit-event-date' ),
            regInput:    document.getElementById( 'radm-edit-event-reg-open' ),
            regLbl:      document.getElementById( 'radm-edit-reg-label' ),
            saveBtn:     document.getElementById( 'radm-edit-event-save' ),
            typeInt:     document.getElementById( 'radm-edit-reg-type-internal' ),
            typeExt:     document.getElementById( 'radm-edit-reg-type-external' ),
            extWrap:     document.getElementById( 'radm-edit-ext-url-wrap' ),
            gfUrlInput:  document.getElementById( 'radm-edit-google-form-url' )
        };
    }

    function syncEditRegTypeUI() {
        var els = getEditEventElements();
        var isExt = !!( els.typeExt && els.typeExt.checked );
        if ( els.extWrap ) els.extWrap.style.display = isExt ? 'block' : 'none';
        if ( els.overlay ) {
            els.overlay.querySelectorAll( '#radm-edit-reg-type-grid .radm-reg-type-card' ).forEach( function ( card ) {
                var r = card.querySelector( 'input[type="radio"]' );
                card.classList.toggle( 'is-selected', !!( r && r.checked ) );
            } );
        }
    }

    document.addEventListener( 'change', function ( e ) {
        if ( e.target && e.target.name === 'radm_edit_reg_type' ) {
            syncEditRegTypeUI();
        }
    } );

    function openEditEventModal( btn ) {
        var els = getEditEventElements();
        if ( !els.overlay ) return;
        if ( els.idInput )   els.idInput.value   = btn.dataset.id     || '';
        if ( els.nameInput ) els.nameInput.value = btn.dataset.name   || '';
        if ( els.dateInput ) els.dateInput.value = btn.dataset.date   || '';
        var open = btn.dataset.status === 'open';
        var regLink = btn.dataset.regLink || btn.dataset.googleFormUrl || '';
        var regType = btn.dataset.regType || ( ( btn.dataset.useGoogleForm === '1' || !!regLink ) ? 'external' : 'internal' );
        var isExt = ( regType === 'external' );
        if ( els.regInput )  els.regInput.checked = open;
        if ( els.typeInt )   els.typeInt.checked  = !isExt;
        if ( els.typeExt )   els.typeExt.checked  = isExt;
        if ( els.gfUrlInput ) els.gfUrlInput.value = regLink;
        syncEditRegTypeUI();
        if ( els.regLbl )    els.regLbl.textContent = open ? 'Registrations are open' : 'Registrations are closed';
        els.overlay.setAttribute( 'aria-hidden', 'false' );
        els.overlay.classList.add( 'radm-modal-open' );
        if ( els.nameInput ) els.nameInput.focus();
    }

    function closeEditEventModal() {
        var els = getEditEventElements();
        if ( !els.overlay ) return;
        els.overlay.classList.remove( 'radm-modal-open' );
        els.overlay.setAttribute( 'aria-hidden', 'true' );
    }

    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-edit-event-btn' );
        if ( btn ) openEditEventModal( btn );
        var close = e.target.closest( '#radm-edit-event-close, #radm-edit-event-cancel' );
        if ( close ) closeEditEventModal();

        var overlay = document.getElementById( 'radm-edit-event-overlay' );
        if ( overlay && e.target === overlay ) closeEditEventModal();
    } );

    document.addEventListener( 'click', function ( e ) {
        var saveBtn = e.target.closest( '#radm-edit-event-save' );
        if ( !saveBtn ) return;
        var els = getEditEventElements();
        var evId  = els.idInput && els.idInput.value;
        var evNm  = els.nameInput && els.nameInput.value.trim();
        var evDt  = els.dateInput && els.dateInput.value;
        var regOp = els.regInput  && els.regInput.checked ? '1' : '0';
        var regType = ( els.typeExt && els.typeExt.checked ) ? 'external' : 'internal';
        var regLinkVal = els.gfUrlInput ? els.gfUrlInput.value.trim() : '';
        if ( !evNm ) { radmToast( 'Event name is required.', 'error' ); return; }
        if ( regType === 'external' && ( !regLinkVal || !/^https?:\/\/.+/i.test( regLinkVal ) ) ) {
            radmToast( 'Please enter a valid external registration URL (starting with http:// or https://).', 'error' );
            if ( els.gfUrlInput ) els.gfUrlInput.focus();
            return;
        }
        var effectiveLink = ( regType === 'external' ) ? regLinkVal : '';
        setLoading( saveBtn, true );
        ajaxPost( 'radm_update_event', {
            event_id: evId,
            event_name: evNm,
            event_date: evDt,
            registration_open: regOp,
            registration_type: regType,
            use_google_form: regType === 'external' ? 1 : 0,
            google_form_url: effectiveLink,
            registration_link: effectiveLink
        }, function ( res ) {
            setLoading( saveBtn, false );
            if ( res.success ) {
                closeEditEventModal();
                var savedType = ( res.data && res.data.registration_type ) || regType;
                var savedLink = ( res.data && typeof res.data.registration_link !== 'undefined' ) ? res.data.registration_link : effectiveLink;
                var row = document.querySelector( '.radm-event-row[data-id="' + evId + '"]' );
                if ( row ) {
                    var nc = row.querySelector( '.radm-event-name' );
                    if ( nc ) nc.textContent = res.data.new_name;
                    var modePill = row.querySelector( '.radm-reg-mode-pill' );
                    if ( modePill ) {
                        modePill.className = 'radm-reg-mode-pill radm-reg-mode-pill--' + savedType;
                        modePill.textContent = savedType === 'external' ? 'External Link' : 'Internal Form';
                    }
                    var badge = row.querySelector( '.radm-badge' );
                    if ( badge ) {
                        badge.className   = 'radm-badge ' + res.data.new_status;
                        badge.textContent = res.data.new_status.charAt(0).toUpperCase() + res.data.new_status.slice(1);
                    }
                    var eb = row.querySelector( '.radm-edit-event-btn' );
                    if ( eb ) {
                        eb.dataset.name          = res.data.new_name;
                        eb.dataset.date          = evDt;
                        eb.dataset.status        = res.data.new_status;
                        eb.dataset.regType       = savedType;
                        eb.dataset.googleFormUrl = savedLink;
                        eb.dataset.regLink       = savedLink;
                        eb.dataset.useGoogleForm = savedType === 'external' ? '1' : '0';
                    }
                }
                radmToast( 'Event updated.', 'success' );
            } else {
                radmToast( ( res.data && res.data.message ) || 'Update failed.', 'error' );
            }
        } );
    } );

    /* ================================================================
       DELETE CONFIRM MODAL (events + participants)
    ================================================================ */

    var pendTarget = null;

    function getDelModalElements() {
        return {
            overlay: document.getElementById( 'radm-delete-modal-overlay' ),
            labelEl: document.getElementById( 'radm-delete-label' ),
            yesBtn:  document.getElementById( 'radm-delete-confirm-btn' )
        };
    }

    function openDelModal( target ) {
        var els = getDelModalElements();
        if ( !els.overlay ) return;
        pendTarget = target;
        if ( els.labelEl ) els.labelEl.textContent = target.label;
        els.overlay.setAttribute( 'aria-hidden', 'false' );
        els.overlay.classList.add( 'radm-modal-open' );
    }

    function closeDelModal() {
        var els = getDelModalElements();
        if ( !els.overlay ) return;
        els.overlay.classList.remove( 'radm-modal-open' );
        els.overlay.setAttribute( 'aria-hidden', 'true' );
        pendTarget = null;
    }

    document.addEventListener( 'click', function ( e ) {
        if ( e.target.closest( '#radm-delete-cancel-btn, #radm-delete-modal-close' ) ) closeDelModal();
        var overlay = document.getElementById( 'radm-delete-modal-overlay' );
        if ( overlay && e.target === overlay ) closeDelModal();
    } );

    /* Delete event trigger */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-delete-event-btn' );
        if ( btn ) {
            openDelModal( {
                type:  'event',
                id:    btn.dataset.id,
                label: btn.dataset.label || 'this event',
                row:   btn.closest( '.radm-event-row' )
            } );
        }
    } );

    /* Delete participant trigger */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-delete-user-btn' );
        if ( btn ) {
            openDelModal( {
                type:    'participant',
                id:      btn.dataset.rowId,
                eventId: btn.dataset.eventId,
                label:   btn.dataset.label || 'this participant',
                row:     btn.closest( '.radm-user-row' )
            } );
        }
    } );

    document.addEventListener( 'click', function ( e ) {
        var yesBtn = e.target.closest( '#radm-delete-confirm-btn' );
        if ( !yesBtn || !pendTarget ) return;
        var t = pendTarget;
        closeDelModal();

            if ( t.type === 'event' ) {
                ajaxPost( 'radm_delete_event', { event_id: t.id }, function ( res ) {
                    if ( res.success ) {
                        if ( t.row ) {
                            t.row.style.transition = 'opacity .3s';
                            t.row.style.opacity    = '0';
                            setTimeout( function () { if ( t.row ) t.row.remove(); }, 320 );
                        }
                        radmToast( 'Event deleted.', 'success' );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Delete failed.', 'error' );
                    }
                } );
            } else {
                ajaxPost( 'radm_delete_participant', { reg_id: t.id }, function ( res ) {
                    if ( res.success ) {
                        if ( t.row ) {
                            t.row.classList.add( 'radm-row-deleting' );
                            setTimeout( function () {
                                if ( t.row ) t.row.remove();
                                rebuildSerials();
                            }, 370 );
                        }
                        radmToast( 'Participant removed.', 'success' );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Delete failed.', 'error' );
                    }
                } );
            }
        } );

    /* ================================================================
       PARTICIPANTS -- Search + serial rebuild
    ================================================================ */

    function rebuildSerials() {
        var rows = document.querySelectorAll( '#radm-users-table .radm-user-row' );
        var n = 1;
        rows.forEach( function ( r ) {
            var c = r.querySelector( '.radm-row-num' );
            if ( c ) c.textContent = n++;
        } );
        var cnt = document.getElementById( 'radm-users-count' );
        if ( cnt ) cnt.textContent = ( n - 1 ) + ' participant' + ( n - 1 !== 1 ? 's' : '' );
    }

    var usersSearch   = document.getElementById( 'radm-users-search' );
    var branchFilter  = document.getElementById( 'radm-users-branch-filter' );
    var statusFilter  = document.getElementById( 'radm-users-status-filter' );

    window.filterParticipants = function() {
        var q = ( usersSearch ? usersSearch.value : '' ).trim().toLowerCase();
        var b = ( branchFilter ? branchFilter.value : '' ).trim().toLowerCase();
        var s = ( statusFilter ? statusFilter.value : '' ).trim().toLowerCase();

        var visibleCount = 0;
        document.querySelectorAll( '#radm-users-table .radm-user-row' ).forEach( function ( row ) {
            var matchQ = !q
                || ( row.dataset.name && row.dataset.name.includes( q ) )
                || ( row.dataset.phone && row.dataset.phone.includes( q ) )
                || ( row.dataset.email && row.dataset.email.includes( q ) )
                || ( row.dataset.branch && row.dataset.branch.includes( q ) )
                || ( row.dataset.event && row.dataset.event.includes( q ) );
            var matchB = !b || ( row.dataset.branch && row.dataset.branch.toLowerCase().includes( b ) );
            var matchS = !s || ( row.dataset.status && row.dataset.status.toLowerCase() === s );

            var show = matchQ && matchB && matchS;
            row.style.display = show ? '' : 'none';
            if ( show ) visibleCount++;
        } );

        var cnt = document.getElementById( 'radm-users-count' );
        if ( cnt ) cnt.textContent = visibleCount + ' participant' + ( visibleCount !== 1 ? 's' : '' );
    };

    if ( usersSearch )  usersSearch.addEventListener( 'input', window.filterParticipants );
    if ( branchFilter ) branchFilter.addEventListener( 'change', window.filterParticipants );
    if ( statusFilter ) statusFilter.addEventListener( 'change', window.filterParticipants );

    /* ================================================================
       ADD / EDIT PARTICIPANT MODAL
    ================================================================ */

    var pModal      = document.getElementById( 'radm-user-modal-overlay' );
    var pTitle      = document.getElementById( 'radm-modal-title' );
    var pRowId      = document.getElementById( 'radm-modal-row-id' );
    var pEventId    = document.getElementById( 'radm-modal-event-id' );
    var pEventWrap  = document.getElementById( 'radm-modal-event-select-group' );
    var pEventSel   = document.getElementById( 'radm-modal-event-select' );
    var pName       = document.getElementById( 'radm-modal-name' );
    var pPhone      = document.getElementById( 'radm-modal-phone' );
    var pEmail      = document.getElementById( 'radm-modal-email' );
    var pBranch     = document.getElementById( 'radm-modal-branch' );
    var pSaveBtn    = document.getElementById( 'radm-modal-save-btn' );
    var pCancelBtn  = document.getElementById( 'radm-modal-cancel-btn' );
    var pCloseBtn   = document.getElementById( 'radm-modal-close-btn' );

    function openParticipantModal( opts ) {
        if ( !pModal ) return;
        if ( pTitle   ) pTitle.textContent   = opts.mode === 'edit' ? 'Edit Participant' : 'Add Participant';
        if ( pRowId   ) pRowId.value         = opts.rowId   || '';
        var parsedEid = opts.eventId && opts.eventId !== '0' ? opts.eventId : '';
        if ( pEventId ) pEventId.value       = parsedEid;
        if ( pEventWrap ) {
            pEventWrap.style.display = ( opts.mode === 'add' && !parsedEid ) ? 'block' : 'none';
        }
        if ( pEventSel ) pEventSel.value     = parsedEid;
        if ( pName    ) pName.value          = opts.name    || '';
        if ( pPhone   ) pPhone.value         = opts.phone   || '';
        if ( pEmail   ) pEmail.value         = opts.email   || '';
        if ( pBranch  ) pBranch.value        = opts.branch  || '';
        pModal.setAttribute( 'aria-hidden', 'false' );
        pModal.classList.add( 'radm-modal-open' );
        if ( pName ) pName.focus();
    }

    function closeParticipantModal() {
        if ( !pModal ) return;
        pModal.classList.remove( 'radm-modal-open' );
        pModal.setAttribute( 'aria-hidden', 'true' );
    }

    if ( pCancelBtn ) pCancelBtn.addEventListener( 'click', closeParticipantModal );
    if ( pCloseBtn  ) pCloseBtn.addEventListener(  'click', closeParticipantModal );
    if ( pModal ) pModal.addEventListener( 'click', function ( e ) {
        if ( e.target === pModal ) closeParticipantModal();
    } );

    /* Add participant button */
    var addUserBtn = document.getElementById( 'radm-add-user-btn' );
    if ( addUserBtn ) {
        addUserBtn.addEventListener( 'click', function () {
            openParticipantModal( { mode: 'add', eventId: this.dataset.eventId || '' } );
        } );
    }

    /* Edit participant click (delegated) */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-edit-user-btn' );
        if ( !btn ) return;
        var row = btn.closest( '.radm-user-row' );
        if ( !row ) return;
        openParticipantModal( {
            mode:    'edit',
            rowId:   btn.dataset.rowId,
            eventId: btn.dataset.eventId || '',
            name:    row.dataset.rawName  || '',
            phone:   row.dataset.rawPhone || '',
            email:   row.dataset.rawEmail || '',
            branch:  row.dataset.rawBranch || ''
        } );
    } );

    /* Save participant */
    if ( pSaveBtn ) {
        pSaveBtn.addEventListener( 'click', function () {
            var nm  = pName   ? pName.value.trim()  : '';
            var ph  = pPhone  ? pPhone.value.trim()  : '';
            var em  = pEmail  ? pEmail.value.trim()  : '';
            var br  = pBranch ? pBranch.value         : '';
            var rid = pRowId   ? pRowId.value          : '';
            var eid = ( pEventId && pEventId.value && pEventId.value !== '0' ) ? pEventId.value : ( pEventSel ? pEventSel.value : '' );

            if ( !nm || !ph ) { radmToast( 'Name and phone are required.', 'error' ); return; }
            if ( !rid && !eid ) { radmToast( 'Please select an event.', 'error' ); return; }

            setLoading( pSaveBtn, true );

            if ( rid ) {
                /* Edit mode */
                ajaxPost( 'radm_update_participant', {
                    reg_id: rid, name: nm, phone: ph, email: em, branch: br
                }, function ( res ) {
                    setLoading( pSaveBtn, false );
                    if ( res.success ) {
                        var row = document.querySelector( '.radm-user-row[data-id="' + rid + '"]' );
                        if ( row ) {
                            row.dataset.rawName = nm; row.dataset.name = nm.toLowerCase();
                            row.dataset.rawPhone = ph; row.dataset.phone = ph;
                            row.dataset.rawEmail = em; row.dataset.email = em.toLowerCase();
                            row.dataset.rawBranch = br; row.dataset.branch = br.toLowerCase();
                            var nc = row.querySelector( '.radm-user-name-text' );
                            var pc = row.querySelector( '.radm-cell-phone span' );
                            var ec = row.querySelector( '.radm-cell-email span' );
                            var bc = row.querySelector( '.radm-cell-branch' );
                            var ic = row.querySelector( '.radm-user-initials' );
                            if ( nc ) nc.textContent = nm;
                            if ( pc ) pc.textContent = ph;
                            if ( ec ) ec.textContent = em;
                            if ( bc ) bc.textContent = br;
                            if ( ic ) ic.textContent = getInitials( nm );
                            row.style.transition = 'background .2s';
                            row.style.background = 'var(--radm-green-bg)';
                            setTimeout( function () { if ( row ) row.style.background = ''; }, 900 );
                        }
                        closeParticipantModal();
                        radmToast( 'Participant updated.', 'success' );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Update failed.', 'error' );
                    }
                } );
            } else {
                /* Add mode */
                ajaxPost( 'radm_add_participant', {
                    event_id: eid, name: nm, phone: ph, email: em, branch: br
                }, function ( res ) {
                    setLoading( pSaveBtn, false );
                    if ( res.success ) {
                        var newId = res.data.id;
                        var ini   = getInitials( nm );
                        var tbl   = document.getElementById( 'radm-users-table' );
                        var tbody = document.getElementById( 'radm-users-tbody' );
                        if ( !tbody || !tbl ) {
                            closeParticipantModal();
                            radmToast( 'Participant added.', 'success' );
                            setTimeout( function () { window.location.reload(); }, 500 );
                            return;
                        }
                        var showEventCol = tbl.dataset.showEvent === '1';
                        var evNameText   = ( pEventSel && pEventSel.selectedIndex > 0 ) ? pEventSel.options[ pEventSel.selectedIndex ].text : '—';
                        var tr    = document.createElement( 'tr' );
                        tr.className = 'radm-user-row';
                        tr.dataset.id       = newId;
                        tr.dataset.name     = nm.toLowerCase();
                        tr.dataset.phone    = ph;
                        tr.dataset.email    = em.toLowerCase();
                        tr.dataset.branch   = br.toLowerCase();
                        tr.dataset.status   = 'confirmed';
                        tr.dataset.rawName  = nm;
                        tr.dataset.rawPhone = ph;
                        tr.dataset.rawEmail = em;
                        tr.dataset.rawBranch = br;
                        tr.innerHTML = '<td class="radm-row-num" style="color:var(--radm-text-muted);font-weight:600;"></td>'
                            + '<td><div class="radm-user-cell"><div class="radm-user-initials">' + esc( ini ) + '</div>'
                            + '<span class="radm-user-name-text" style="font-weight:500;">' + esc( nm ) + '</span></div></td>'
                            + '<td><a href="tel:' + esc( ph ) + '" class="radm-contact-link radm-phone-link radm-cell-phone">'
                            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="13" height="13"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 012.11 4.18 2 2 0 014.09 2H7.1a2 2 0 012 1.72c.13 1 .37 2 .72 2.93a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.15-1.15a2 2 0 012.11-.45c.93.35 1.93.59 2.93.72A2 2 0 0122 16.92z"/></svg>'
                            + '<span>' + esc( ph ) + '</span></a></td>'
                            + '<td><a href="mailto:' + esc( em ) + '" class="radm-contact-link radm-email-link radm-cell-email">'
                            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="13" height="13"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>'
                            + '<span>' + esc( em ) + '</span></a></td>'
                            + '<td><span class="radm-branch-badge radm-cell-branch">' + esc( br || '—' ) + '</span></td>'
                            + ( showEventCol ? '<td style="font-size:12.5px;color:var(--radm-text-muted);">' + esc( evNameText ) + '</td>' : '' )
                            + '<td><span class="radm-badge open">Confirmed</span></td>'
                            + '<td style="font-size:12.5px;color:var(--radm-text-muted);white-space:nowrap;">Just now</td>'
                            + '<td style="text-align:center;"><div class="radm-action-group" style="justify-content:center;">'
                            + '<button type="button" class="radm-icon-btn radm-icon-btn--edit radm-edit-user-btn" title="Edit participant" data-row-id="' + newId + '" data-event-id="' + esc( eid ) + '">'
                            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>'
                            + '<button type="button" class="radm-icon-btn radm-icon-btn--delete radm-delete-user-btn" title="Delete participant" data-row-id="' + newId + '" data-event-id="' + esc( eid ) + '" data-label="' + esc( nm ) + '">'
                            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg></button>'
                            + '</div></td>';
                        tbody.insertBefore( tr, tbody.firstChild );
                        rebuildSerials();
                        tr.style.opacity = '0'; tr.style.transform = 'translateY(-6px)';
                        requestAnimationFrame( function () {
                            tr.style.transition = 'opacity .3s, transform .3s';
                            tr.style.opacity = '1'; tr.style.transform = 'translateY(0)';
                        } );
                        closeParticipantModal();
                        radmToast( 'Participant added.', 'success' );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to add participant.', 'error' );
                    }
                } );
            }
        } );
    }



    /* ═══════════════════════════════════════════════════════════════════
       FORM GROUPS PAGE LOGIC (CRUD + DYNAMIC CENTRES + PREVIEW + ANALYTICS)
       ═══════════════════════════════════════════════════════════════════ */
    var fgModal          = document.getElementById( 'radm-fg-modal-overlay' );
    var fgModalTitle     = document.getElementById( 'radm-fg-modal-title' );
    var fgIdInput        = document.getElementById( 'radm-fg-id' );
    var fgTitleInput     = document.getElementById( 'radm-fg-title' );
    var fgSlugInput      = document.getElementById( 'radm-fg-slug' );
    var fgDescInput      = document.getElementById( 'radm-fg-desc' );
    var fgCentresWrap    = document.getElementById( 'radm-fg-centres-container' );
    var fgAddRowBtn      = document.getElementById( 'radm-fg-add-centre-row-btn' );
    var fgSaveBtn        = document.getElementById( 'radm-fg-save-btn' );
    var fgCancelBtn      = document.getElementById( 'radm-fg-cancel-btn' );
    var fgCloseBtn       = document.getElementById( 'radm-fg-modal-close' );

    // Preview modal
    var fgPrevModal      = document.getElementById( 'radm-fg-preview-overlay' );
    var fgPrevTitle      = document.getElementById( 'radm-fg-preview-title' );
    var fgPrevBody       = document.getElementById( 'radm-fg-preview-body' );
    var fgPrevCloseBtn   = document.getElementById( 'radm-fg-preview-close' );
    var fgPrevCloseBtn2  = document.getElementById( 'radm-fg-preview-close-btn' );

    // Analytics modal
    var fgAnalyticsModal     = document.getElementById( 'radm-fg-analytics-overlay' );
    var fgAnalyticsTitle     = document.getElementById( 'radm-fg-analytics-title' );
    var fgAnalyticsContent   = document.getElementById( 'radm-fg-analytics-content' );
    var fgAnalyticsCloseBtn  = document.getElementById( 'radm-fg-analytics-close' );
    var fgAnalyticsCloseBtn2 = document.getElementById( 'radm-fg-analytics-close-btn' );

    function createCentreRow( name, url, id ) {
        var row = document.createElement( 'div' );
        row.className = 'radm-fg-centre-row';
        row.style.display = 'grid';
        row.style.gridTemplateColumns = '1fr 1.5fr 36px';
        row.style.gap = '8px';
        row.style.alignItems = 'center';
        row.style.background = '#f8fafc';
        row.style.padding = '8px 12px';
        row.style.borderRadius = '8px';
        row.style.border = '1px solid var(--radm-border)';

        row.innerHTML = '<input type="hidden" class="fg-c-id" value="' + esc( id || '' ) + '">'
            + '<input type="text" class="radm-input fg-c-name" placeholder="Centre Name (e.g. Bangalore)" value="' + esc( name || '' ) + '" style="font-size:13px;padding:7px 10px;">'
            + '<input type="url" class="radm-input fg-c-url" placeholder="Google Form URL (docs.google.com/forms/...)" value="' + esc( url || '' ) + '" style="font-size:13px;padding:7px 10px;">'
            + '<button type="button" class="radm-icon-btn radm-icon-btn--delete fg-c-remove-btn" title="Remove centre" style="width:32px;height:32px;">'
            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
            + '</button>';

        return row;
    }

    function openFgModal( opts ) {
        if ( !fgModal ) return;
        if ( fgModalTitle ) fgModalTitle.textContent = opts.mode === 'edit' ? 'Edit Form Group' : 'Add Form Group';
        if ( fgIdInput    ) fgIdInput.value    = opts.id    || '';
        if ( fgTitleInput ) fgTitleInput.value = opts.title || '';
        if ( fgSlugInput  ) fgSlugInput.value  = opts.slug  || '';
        if ( fgDescInput  ) fgDescInput.value  = opts.desc  || '';

        var mode   = opts.action_mode || 'redirect';
        var layout = opts.ui_layout    || 'cards';
        
        var radioMode   = document.querySelector( 'input[name="radm_fg_action_mode"][value="' + mode + '"]' );
        if ( radioMode ) radioMode.checked = true;

        var radioLayout = document.querySelector( 'input[name="radm_fg_ui_layout"][value="' + layout + '"]' );
        if ( radioLayout ) radioLayout.checked = true;

        if ( fgCentresWrap ) {
            fgCentresWrap.innerHTML = '';
            var centres = opts.centres || [];
            if ( centres.length === 0 ) {
                // Add default empty rows
                fgCentresWrap.appendChild( createCentreRow( 'Bangalore', '' ) );
                fgCentresWrap.appendChild( createCentreRow( 'Mysore', '' ) );
            } else {
                centres.forEach( function ( c ) {
                    fgCentresWrap.appendChild( createCentreRow( c.name, c.url, c.id ) );
                } );
            }
        }

        fgModal.setAttribute( 'aria-hidden', 'false' );
        fgModal.classList.add( 'radm-modal-open' );
        if ( fgTitleInput ) fgTitleInput.focus();
    }

    function closeFgModal() {
        if ( !fgModal ) return;
        fgModal.classList.remove( 'radm-modal-open' );
        fgModal.setAttribute( 'aria-hidden', 'true' );
    }

    var addFgBtn = document.getElementById( 'radm-add-fg-btn' );
    if ( addFgBtn ) {
        addFgBtn.addEventListener( 'click', function () {
            openFgModal( { mode: 'add' } );
        } );
    }

    if ( fgAddRowBtn && fgCentresWrap ) {
        fgAddRowBtn.addEventListener( 'click', function () {
            fgCentresWrap.appendChild( createCentreRow( '', '' ) );
        } );
    }

    /* Delegate centre row remove */
    if ( fgCentresWrap ) {
        fgCentresWrap.addEventListener( 'click', function ( e ) {
            var rmBtn = e.target.closest( '.fg-c-remove-btn' );
            if ( !rmBtn ) return;
            var row = rmBtn.closest( '.radm-fg-centre-row' );
            if ( row ) row.remove();
        } );
    }

    if ( fgCancelBtn ) fgCancelBtn.addEventListener( 'click', closeFgModal );
    if ( fgCloseBtn  ) fgCloseBtn.addEventListener(  'click', closeFgModal );
    if ( fgModal     ) fgModal.addEventListener( 'click', function ( e ) {
        if ( e.target === fgModal ) closeFgModal();
    } );

    /* Save Form Group */
    if ( fgSaveBtn ) {
        fgSaveBtn.addEventListener( 'click', function () {
            var gid   = fgIdInput    ? fgIdInput.value    : '';
            var title = fgTitleInput ? fgTitleInput.value.trim() : '';
            var slug  = fgSlugInput  ? fgSlugInput.value.trim()  : '';
            var desc  = fgDescInput  ? fgDescInput.value.trim()  : '';
            
            var selMode   = document.querySelector( 'input[name="radm_fg_action_mode"]:checked' );
            var selLayout = document.querySelector( 'input[name="radm_fg_ui_layout"]:checked' );
            
            var mode   = selMode   ? selMode.value   : 'redirect';
            var layout = selLayout ? selLayout.value : 'cards';

            if ( !title ) { radmToast( 'Form Group Title is required.', 'error' ); return; }

            var rows    = fgCentresWrap ? fgCentresWrap.querySelectorAll( '.radm-fg-centre-row' ) : [];
            var centres = [];
            rows.forEach( function ( r ) {
                var cId   = r.querySelector( '.fg-c-id' )   ? r.querySelector( '.fg-c-id' ).value   : '';
                var cName = r.querySelector( '.fg-c-name' ) ? r.querySelector( '.fg-c-name' ).value.trim() : '';
                var cUrl  = r.querySelector( '.fg-c-url' )  ? r.querySelector( '.fg-c-url' ).value.trim()  : '';
                if ( cName ) {
                    centres.push( { id: cId, name: cName, url: cUrl } );
                }
            } );

            setLoading( fgSaveBtn, true );
            ajaxPost( 'radm_save_form_group', {
                group_id: gid, title: title, slug: slug, description: desc, action_mode: mode, ui_layout: layout, centres: centres
            }, function ( res ) {
                setLoading( fgSaveBtn, false );
                if ( res.success ) {
                    closeFgModal();
                    radmToast( res.data.message || 'Form Group saved.', 'success' );
                    setTimeout( function () { location.reload(); }, 500 );
                } else {
                    radmToast( ( res.data && res.data.message ) || 'Failed to save Form Group.', 'error' );
                }
            } );
        } );
    }

    /* Edit Form Group click (delegated) */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-edit-fg-btn' );
        if ( !btn ) return;
        var tr = btn.closest( '.radm-fg-row' );
        if ( !tr || !tr.dataset.group ) return;
        try {
            var g = JSON.parse( tr.dataset.group );
            openFgModal( {
                mode:        'edit',
                id:          g.id,
                title:       g.title || '',
                slug:        g.slug  || g.id || '',
                desc:        g.description || '',
                action_mode: g.action_mode || 'redirect',
                ui_layout:   g.ui_layout   || 'cards',
                centres:     g.centres || []
            } );
        } catch ( err ) {}
    } );

    /* Delete Form Group click (delegated) */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-delete-fg-btn' );
        if ( !btn ) return;
        var gid   = btn.dataset.id;
        var title = btn.dataset.title || 'this group';
        if ( confirm( 'Are you sure you want to delete Form Group "' + title + '"?' ) ) {
            ajaxPost( 'radm_delete_form_group', { group_id: gid }, function ( res ) {
                if ( res.success ) {
                    var tr = btn.closest( '.radm-fg-row' );
                    if ( tr ) {
                        tr.style.transition = 'opacity .3s, transform .3s';
                        tr.style.opacity = '0';
                        tr.style.transform = 'translateX(20px)';
                        setTimeout( function () { tr.remove(); }, 300 );
                    }
                    radmToast( 'Form Group deleted.', 'success' );
                } else {
                    radmToast( ( res.data && res.data.message ) || 'Failed to delete group.', 'error' );
                }
            } );
        }
    } );

    /* Copy Shortcode button */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-copy-sc-btn' );
        if ( !btn ) return;
        var code = btn.dataset.code || '';
        if ( code && navigator.clipboard ) {
            navigator.clipboard.writeText( code ).then( function () {
                radmToast( 'Copied to clipboard!', 'success' );
            } );
        }
    } );

    /* Preview Form Group Modal */
    function openFgPreviewModal( group ) {
        if ( !fgPrevModal || !fgPrevBody ) return;
        if ( fgPrevTitle ) fgPrevTitle.textContent = 'Preview — ' + ( group.title || 'Form Group' );

        var centres = group.centres || [];
        var optsHtml = '<option value="">-- Choose your Centre --</option>';
        centres.forEach( function( c ) {
            optsHtml += '<option value="' + esc( c.id || '' ) + '" data-url="' + esc( c.url || '' ) + '">' + esc( c.name || '' ) + '</option>';
        } );

        fgPrevBody.innerHTML = '<div class="ry-fg-container" style="box-shadow:none;border:1px solid #e2e8f0;margin:0;">'
            + '<div class="ry-fg-header" style="background:#1b365d;color:#fff;padding:20px 24px;border-radius:12px 12px 0 0;">'
            + '<h3 style="margin:0 0 4px;font-size:18px;color:#fff;">' + esc( group.title || '' ) + '</h3>'
            + '<p style="margin:0;font-size:13px;opacity:.88;">' + esc( group.description || '' ) + '</p>'
            + '</div>'
            + '<div class="ry-fg-body" style="padding:20px;">'
            + '<div class="ry-fg-select-group" style="margin-bottom:16px;">'
            + '<label class="ry-fg-label" style="display:block;font-weight:600;font-size:13.5px;margin-bottom:6px;">Select Centre:</label>'
            + '<select class="ry-fg-select" id="prev-fg-select" style="width:100%;padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:14px;">'
            + optsHtml
            + '</select>'
            + '</div>'
            + '<div class="ry-fg-iframe-wrap" id="prev-fg-iframe-wrap" style="display:none;position:relative;width:100%;min-height:500px;border-radius:8px;border:1px solid #e2e8f0;overflow:hidden;background:#f8fafc;">'
            + '<iframe src="" class="ry-fg-iframe" id="prev-fg-iframe" style="width:100%;height:520px;border:none;"></iframe>'
            + '</div>'
            + '<div id="prev-fg-no-form" style="display:none;padding:30px;text-align:center;color:#64748b;background:#f8fafc;border-radius:8px;border:1px dashed #cbd5e1;">'
            + '<p style="margin:0;font-size:13px;">No Google Form link configured for this centre.</p>'
            + '</div>'
            + '</div>'
            + '</div>';

        fgPrevModal.setAttribute( 'aria-hidden', 'false' );
        fgPrevModal.classList.add( 'radm-modal-open' );

        // Attach dynamic select handler
        var pSelect = document.getElementById( 'prev-fg-select' );
        var pWrap   = document.getElementById( 'prev-fg-iframe-wrap' );
        var pFrame  = document.getElementById( 'prev-fg-iframe' );
        var pNoForm = document.getElementById( 'prev-fg-no-form' );

        if ( pSelect ) {
            pSelect.addEventListener( 'change', function () {
                var opt = pSelect.options[pSelect.selectedIndex];
                if ( !opt || !opt.value ) {
                    pWrap.style.display = 'none'; pNoForm.style.display = 'none'; return;
                }
                var url = opt.getAttribute( 'data-url' );
                if ( !url ) {
                    pWrap.style.display = 'none'; pNoForm.style.display = 'block'; return;
                }
                pNoForm.style.display = 'none';
                pWrap.style.display  = 'block';
                var embedUrl = url;
                if ( !embedUrl.includes( 'embedded=true' ) ) {
                    embedUrl += ( embedUrl.includes( '?' ) ? '&' : '?' ) + 'embedded=true';
                }
                pFrame.src = embedUrl;
            } );
        }
    }

    function closeFgPreviewModal() {
        if ( !fgPrevModal ) return;
        fgPrevModal.classList.remove( 'radm-modal-open' );
        fgPrevModal.setAttribute( 'aria-hidden', 'true' );
    }

    if ( fgPrevCloseBtn  ) fgPrevCloseBtn.addEventListener(  'click', closeFgPreviewModal );
    if ( fgPrevCloseBtn2 ) fgPrevCloseBtn2.addEventListener( 'click', closeFgPreviewModal );
    if ( fgPrevModal     ) fgPrevModal.addEventListener( 'click', function ( e ) {
        if ( e.target === fgPrevModal ) closeFgPreviewModal();
    } );

    /* Analytics Breakdown Modal */
    function openFgAnalyticsModal( group ) {
        if ( !fgAnalyticsModal || !fgAnalyticsContent ) return;
        if ( fgAnalyticsTitle ) fgAnalyticsTitle.textContent = 'Click Analytics — ' + ( group.title || 'Form Group' );

        var centres   = group.centres   || [];
        var analytics = group.analytics || {};
        
        var totalClicks = 0;
        centres.forEach( function( c ) {
            totalClicks += parseInt( analytics[c.id] || 0, 10 );
        } );

        if ( centres.length === 0 ) {
            fgAnalyticsContent.innerHTML = '<p style="color:var(--radm-text-muted);text-align:center;padding:20px;">No centres configured for this group.</p>';
        } else {
            var rowsHtml = '';
            centres.forEach( function( c ) {
                var clicks = parseInt( analytics[c.id] || 0, 10 );
                var pct    = totalClicks > 0 ? Math.round( ( clicks / totalClicks ) * 100 ) : 0;
                rowsHtml += '<tr>'
                    + '<td style="font-weight:600;color:var(--radm-text);">' + esc( c.name ) + '</td>'
                    + '<td style="text-align:right;font-weight:700;color:#1b365d;">' + clicks + '</td>'
                    + '<td style="width:40%;">'
                    + '<div style="display:flex;align-items:center;gap:8px;">'
                    + '<div style="flex:1;background:#e2e8f0;height:8px;border-radius:4px;overflow:hidden;">'
                    + '<div style="background:#2E7D32;height:100%;width:' + pct + '%;"></div>'
                    + '</div>'
                    + '<span style="font-size:12px;color:var(--radm-text-muted);width:32px;text-align:right;">' + pct + '%</span>'
                    + '</div>'
                    + '</td>'
                    + '</tr>';
            } );

            fgAnalyticsContent.innerHTML = '<div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;background:#f8fafc;padding:12px 16px;border-radius:8px;border:1px solid #e2e8f0;">'
                + '<span style="color:var(--radm-text-muted);font-size:13px;">Total User Selections</span>'
                + '<strong style="font-size:18px;color:#2E7D32;">' + totalClicks + ' Clicks</strong>'
                + '</div>'
                + '<table class="radm-table" style="margin:0;">'
                + '<thead><tr><th>Centre Name</th><th style="text-align:right;">Clicks</th><th>Share</th></tr></thead>'
                + '<tbody>' + rowsHtml + '</tbody>'
                + '</table>';
        }

        fgAnalyticsModal.setAttribute( 'aria-hidden', 'false' );
        fgAnalyticsModal.classList.add( 'radm-modal-open' );
    }

    function closeFgAnalyticsModal() {
        if ( !fgAnalyticsModal ) return;
        fgAnalyticsModal.classList.remove( 'radm-modal-open' );
        fgAnalyticsModal.setAttribute( 'aria-hidden', 'true' );
    }

    if ( fgAnalyticsCloseBtn  ) fgAnalyticsCloseBtn.addEventListener(  'click', closeFgAnalyticsModal );
    if ( fgAnalyticsCloseBtn2 ) fgAnalyticsCloseBtn2.addEventListener( 'click', closeFgAnalyticsModal );
    if ( fgAnalyticsModal     ) fgAnalyticsModal.addEventListener( 'click', function ( e ) {
        if ( e.target === fgAnalyticsModal ) closeFgAnalyticsModal();
    } );

    /* Analytics button click (delegated) */
    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-fg-analytics-btn' );
        if ( !btn ) return;
        var tr = btn.closest( '.radm-fg-row' );
        if ( !tr || !tr.dataset.group ) return;
        try {
            var g = JSON.parse( tr.dataset.group );
            openFgAnalyticsModal( g );
        } catch ( err ) {}
    } );

    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.radm-preview-fg-btn' );
        if ( !btn ) return;
        var tr = btn.closest( '.radm-fg-row' );
        if ( !tr || !tr.dataset.group ) return;
        try {
            var g = JSON.parse( tr.dataset.group );
            openFgPreviewModal( g );
        } catch ( err ) {}
    } );

    /* Filter/Search Form Groups */
    /* ═══════════════════════════════════════════════════════════════════
       FORM GROUPS SYSTEM (MULTI-STEP CREATION, CENTER LINKS, ACTIONS)
       ═══════════════════════════════════════════════════════════════════ */
    if ( curPage === 'radm-form-groups' || document.getElementById( 'radm-fg-tbody' ) || document.getElementById( 'radm-fg-create-btn' ) ) {
        var fgPage     = 1;
        var fgPerPage  = 10;
        var fgSearch   = '';
        var fgStatus   = '';

        var fgTbody       = document.getElementById( 'radm-fg-tbody' );
        var fgFooter      = document.getElementById( 'radm-fg-footer' );
        var fgStartEl     = document.getElementById( 'radm-fg-start' );
        var fgEndEl       = document.getElementById( 'radm-fg-end' );
        var fgTotalEl     = document.getElementById( 'radm-fg-total' );
        var fgPagination  = document.getElementById( 'radm-fg-pagination' );

        var fgSearchInput = document.getElementById( 'radm-fg-search-input' );
        var fgStatusFilter= document.getElementById( 'radm-fg-status-filter' );
        var fgCreateBtn   = document.getElementById( 'radm-fg-create-btn' );

        // Multi-step Wizard Modal Elements
        var wizardOverlay = document.getElementById( 'radm-fg-wizard-overlay' );
        var wizardClose   = document.getElementById( 'radm-fg-wizard-close' );
        var modalHeading  = document.getElementById( 'radm-fg-modal-heading' );
        var fgIdInput     = document.getElementById( 'radm-fg-input-id' );
        var fgNameInput   = document.getElementById( 'radm-fg-input-name' );
        var fgStatusInput = document.getElementById( 'radm-fg-input-status' );
        var fgStatusLabel = document.getElementById( 'radm-fg-status-label' );
        var fgDescInput   = document.getElementById( 'radm-fg-input-desc' );
        var fgCharCount   = document.getElementById( 'radm-fg-char-count' );

        var stepNav1      = document.getElementById( 'radm-step-nav-1' );
        var stepNav2      = document.getElementById( 'radm-step-nav-2' );
        var stepNav3      = document.getElementById( 'radm-step-nav-3' );

        var stepPanel1    = document.getElementById( 'radm-step-panel-1' );
        var stepPanel2    = document.getElementById( 'radm-step-panel-2' );
        var stepPanel3    = document.getElementById( 'radm-step-panel-3' );

        var step1NextBtn  = document.getElementById( 'radm-step1-next-btn' );
        var step2BackBtn  = document.getElementById( 'radm-step2-back-btn' );
        var step2NextBtn  = document.getElementById( 'radm-step2-next-btn' );
        var step3BackBtn  = document.getElementById( 'radm-step3-back-btn' );
        var saveSubmitBtn = document.getElementById( 'radm-fg-save-submit-btn' );
        var saveSubmitText= document.getElementById( 'radm-fg-save-submit-text' );

        var centersTbody  = document.getElementById( 'radm-fg-centers-tbody' );
        var addCenterBtn  = document.getElementById( 'radm-fg-add-center-row-btn' );

        // Review elements
        var revName       = document.getElementById( 'radm-rev-name' );
        var revStatus     = document.getElementById( 'radm-rev-status' );
        var revDesc       = document.getElementById( 'radm-rev-desc' );
        var revTotal      = document.getElementById( 'radm-rev-total-centers' );
        var revList       = document.getElementById( 'radm-rev-centers-list' );

        // View Modal Elements
        var viewOverlay   = document.getElementById( 'radm-fg-view-overlay' );
        var viewTitle     = document.getElementById( 'radm-fg-view-title' );
        var viewDesc      = document.getElementById( 'radm-fg-view-desc' );
        var viewShortcode = document.getElementById( 'radm-fg-view-shortcode' );
        var viewCenterCnt = document.getElementById( 'radm-fg-view-center-count' );
        var viewCenterList= document.getElementById( 'radm-fg-view-centers-list' );
        var viewCopyBtn   = document.getElementById( 'radm-fg-copy-shortcode-btn' );
        var viewEditBtn   = document.getElementById( 'radm-fg-view-edit-btn' );
        var viewClose     = document.getElementById( 'radm-fg-view-close' );
        var viewCloseBtn  = document.getElementById( 'radm-fg-view-close-btn' );
        var currentViewingId = null;

        // Delete Modal Elements
        var delOverlay    = document.getElementById( 'radm-fg-delete-overlay' );
        var delName       = document.getElementById( 'radm-fg-delete-name' );
        var delClose      = document.getElementById( 'radm-fg-delete-close' );
        var delCancelBtn  = document.getElementById( 'radm-fg-delete-cancel-btn' );
        var delConfirmBtn = document.getElementById( 'radm-fg-delete-confirm-btn' );
        var pendingDelId  = null;

        var currentStep   = 1;

        // ── Load Form Groups List ───────────────────────────────────────
        function loadFormGroups() {
            if ( !fgTbody ) return;
            fgTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:var(--radm-text-muted);"><div class="radm-spinner" style="margin:0 auto 10px;"></div>Loading form groups...</td></tr>';

            ajaxPost( 'radm_get_form_groups', {
                search:   fgSearch,
                status:   fgStatus,
                page:     fgPage,
                per_page: fgPerPage
            }, function ( res ) {
                if ( !res.success ) {
                    fgTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#ef4444;">Failed to load form groups.</td></tr>';
                    return;
                }

                var d = res.data;
                if ( !d.items || d.items.length === 0 ) {
                    fgTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:50px 20px;color:var(--radm-text-muted);">'
                        + '<p style="font-size:15px;font-weight:600;margin:0 0 6px;color:var(--radm-text);">No Form Groups Found</p>'
                        + '<p style="font-size:13px;margin:0 0 16px;">Configure center-wise Google Form links to manage event registrations easily.</p>'
                        + '<button type="button" class="radm-btn radm-btn-primary" onclick="window.radmOpenCreateFormGroupModal();">+ Create Form Group</button>'
                        + '</td></tr>';
                    if ( fgFooter ) fgFooter.style.display = 'none';
                    return;
                }

                var html = '';
                d.items.forEach( function ( item, idx ) {
                    var rowNum = ( ( d.page - 1 ) * d.per_page ) + idx + 1;
                    var isActive = item.status === 'active';
                    var statusDotClass = isActive ? 'published' : 'draft';
                    var statusLabel = isActive ? 'Active' : 'Inactive';

                    // Center tags
                    var tagsHtml = '';
                    var cNames = item.center_names || [];
                    var maxTags = 3;
                    var visibleTags = cNames.slice( 0, maxTags );
                    visibleTags.forEach( function ( name ) {
                        tagsHtml += '<span class="radm-center-tag">' + esc( name ) + '</span>';
                    } );
                    if ( cNames.length > maxTags ) {
                        tagsHtml += '<span class="radm-center-tag-more">+' + ( cNames.length - maxTags ) + '</span>';
                    }
                    if ( !cNames.length ) {
                        tagsHtml = '<span style="color:var(--radm-text-muted);font-size:12px;">No centers</span>';
                    }

                    html += '<tr data-id="' + item.id + '" data-group=\'' + esc( JSON.stringify( item ) ) + '\'>'
                        + '<td style="text-align:center;color:var(--radm-text-muted);font-weight:500;">' + rowNum + '</td>'
                        + '<td class="radm-fg-name-cell">'
                        + '<strong>' + esc( item.name ) + '</strong>'
                        + ( item.description ? '<small>' + esc( item.description ) + '</small>' : '' )
                        + '</td>'
                        + '<td><div class="radm-center-tags-wrap">' + tagsHtml + '</div></td>'
                        + '<td style="text-align:center;font-weight:600;">' + item.total_centers + '</td>'
                        + '<td>'
                        + '<div class="radm-status-pill ' + statusDotClass + '" data-action="toggle-fg-status" title="Click to toggle status">'
                        + '<span class="dot"></span><span class="label-text">' + statusLabel + '</span>'
                        + '</div>'
                        + '</td>'
                        + '<td style="color:var(--radm-text-muted);font-size:13px;">' + esc( item.created_fmt ) + '</td>'
                        + '<td style="text-align:right;">'
                        + '<div class="radm-action-btn-group">'
                        + '<button type="button" class="radm-action-btn" data-action="view-fg">'
                        + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
                        + ' View</button>'
                        + '<div class="radm-card-actions-wrap">'
                        + '<button type="button" class="radm-card-more-btn" title="More Actions">•••</button>'
                        + '<div class="radm-card-dropdown">'
                        + '<button type="button" class="radm-card-menu-item" data-action="edit-fg">'
                        + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>'
                        + ' Edit</button>'
                        + '<button type="button" class="radm-card-menu-item" data-action="copy-fg-link">'
                        + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>'
                        + ' Copy Direct Link</button>'
                        + '<button type="button" class="radm-card-menu-item radm-card-menu-item--delete" data-action="delete-fg">'
                        + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>'
                        + ' Delete</button>'
                        + '</div>'
                        + '</div>'
                        + '</div>'
                        + '</td>'
                        + '</tr>';
                } );

                fgTbody.innerHTML = html;

                // Footer Pagination
                if ( fgFooter ) {
                    fgFooter.style.display = 'flex';
                    var startIdx = ( ( d.page - 1 ) * d.per_page ) + 1;
                    var endIdx   = Math.min( d.page * d.per_page, d.total );
                    if ( fgStartEl ) fgStartEl.textContent = startIdx;
                    if ( fgEndEl   ) fgEndEl.textContent   = endIdx;
                    if ( fgTotalEl ) fgTotalEl.textContent = d.total;

                    if ( fgPagination ) {
                        var pBtns = '';
                        pBtns += '<button type="button" class="radm-pg-btn" data-page="' + ( d.page - 1 ) + '" ' + ( d.page <= 1 ? 'disabled' : '' ) + '>&lt;</button>';
                        for ( var p = 1; p <= d.total_pages; p++ ) {
                            pBtns += '<button type="button" class="radm-pg-btn ' + ( p === d.page ? 'is-active' : '' ) + '" data-page="' + p + '">' + p + '</button>';
                        }
                        pBtns += '<button type="button" class="radm-pg-btn" data-page="' + ( d.page + 1 ) + '" ' + ( d.page >= d.total_pages ? 'disabled' : '' ) + '>&gt;</button>';
                        fgPagination.innerHTML = pBtns;
                    }
                }
            } );
        }

        // Initialize load
        loadFormGroups();

        // ── Search with debounce ────────────────────────────────────────
        var fgSearchTimer = null;
        if ( fgSearchInput ) {
            fgSearchInput.addEventListener( 'input', function () {
                var q = this.value.trim();
                clearTimeout( fgSearchTimer );
                fgSearchTimer = setTimeout( function () {
                    fgSearch = q;
                    fgPage   = 1;
                    loadFormGroups();
                }, 280 );
            } );
        }

        // ── Status Filter ───────────────────────────────────────────────
        if ( fgStatusFilter ) {
            fgStatusFilter.addEventListener( 'change', function () {
                fgStatus = this.value;
                fgPage   = 1;
                loadFormGroups();
            } );
        }

        // ── Pagination Click ────────────────────────────────────────────
        if ( fgPagination ) {
            fgPagination.addEventListener( 'click', function ( e ) {
                var btn = e.target.closest( '.radm-pg-btn' );
                if ( !btn || btn.disabled ) return;
                var p = parseInt( btn.dataset.page, 10 );
                if ( p && p !== fgPage ) {
                    fgPage = p;
                    loadFormGroups();
                }
            } );
        }

        // ── Wizard Step Navigation ──────────────────────────────────────
        function goToStep( stepNum ) {
            currentStep = stepNum;

            // Nav Indicators
            [ stepNav1, stepNav2, stepNav3 ].forEach( function ( item, idx ) {
                if ( !item ) return;
                var s = idx + 1;
                item.classList.remove( 'is-active', 'is-completed' );
                if ( s === stepNum ) {
                    item.classList.add( 'is-active' );
                } else if ( s < stepNum ) {
                    item.classList.add( 'is-completed' );
                }
            } );

            // Panels
            if ( stepPanel1 ) stepPanel1.style.display = ( stepNum === 1 ) ? 'block' : 'none';
            if ( stepPanel2 ) stepPanel2.style.display = ( stepNum === 2 ) ? 'block' : 'none';
            if ( stepPanel3 ) stepPanel3.style.display = ( stepNum === 3 ) ? 'block' : 'none';

            if ( stepNum === 3 ) {
                populateReview();
            }
        }

        if ( stepNav1 ) stepNav1.addEventListener( 'click', function () { goToStep( 1 ); } );
        if ( stepNav2 ) stepNav2.addEventListener( 'click', function () {
            if ( validateStep1() ) goToStep( 2 );
        } );
        if ( stepNav3 ) stepNav3.addEventListener( 'click', function () {
            if ( validateStep1() && validateStep2() ) goToStep( 3 );
        } );

        function validateStep1() {
            var name = fgNameInput ? fgNameInput.value.trim() : '';
            if ( !name ) {
                radmToast( 'Please enter a Form Group Name.', 'error' );
                if ( fgNameInput ) fgNameInput.focus();
                return false;
            }
            return true;
        }

        function validateStep2() {
            var rows = getCenterRowsData();
            if ( !rows.length ) {
                radmToast( 'Please add at least one center with a Google Form link.', 'error' );
                return false;
            }
            for ( var i = 0; i < rows.length; i++ ) {
                if ( !rows[i].center_name ) {
                    radmToast( 'Center Name is required for row #' + ( i + 1 ), 'error' );
                    return false;
                }
                if ( !rows[i].form_url || ( !rows[i].form_url.startsWith( 'http://' ) && !rows[i].form_url.startsWith( 'https://' ) ) ) {
                    radmToast( 'Please enter a valid URL (https://...) for row #' + ( i + 1 ), 'error' );
                    return false;
                }
            }
            return true;
        }

        if ( step1NextBtn ) {
            step1NextBtn.addEventListener( 'click', function () {
                if ( validateStep1() ) {
                    goToStep( 2 );
                }
            } );
        }

        if ( step2BackBtn ) {
            step2BackBtn.addEventListener( 'click', function () {
                goToStep( 1 );
            } );
        }

        if ( step2NextBtn ) {
            step2NextBtn.addEventListener( 'click', function () {
                if ( validateStep2() ) {
                    goToStep( 3 );
                }
            } );
        }

        if ( step3BackBtn ) {
            step3BackBtn.addEventListener( 'click', function () {
                goToStep( 2 );
            } );
        }

        // Status switch label update
        if ( fgStatusInput && fgStatusLabel ) {
            fgStatusInput.addEventListener( 'change', function () {
                if ( this.checked ) {
                    fgStatusLabel.textContent = 'Active';
                    fgStatusLabel.style.color = '#166534';
                } else {
                    fgStatusLabel.textContent = 'Inactive';
                    fgStatusLabel.style.color = '#64748b';
                }
            } );
        }

        // Char counter
        if ( fgDescInput && fgCharCount ) {
            fgDescInput.addEventListener( 'input', function () {
                fgCharCount.textContent = this.value.length + '/200';
            } );
        }

        // ── Dynamic Center Rows Management ──────────────────────────────
        function addCenterRow( name, url ) {
            if ( !centersTbody ) return;
            var tr = document.createElement( 'tr' );
            tr.className = 'radm-center-entry-row';
            tr.innerHTML = '<td class="radm-row-num" style="text-align:center;color:var(--radm-text-muted);font-weight:600;">1</td>'
                + '<td><input type="text" list="radm-fg-centers-datalist" class="radm-input radm-center-name-input" placeholder="Choose or type center..." value="' + esc( name || '' ) + '" required /></td>'
                + '<td><input type="url" class="radm-input radm-center-url-input" placeholder="https://forms.gle/..." value="' + esc( url || '' ) + '" required /></td>'
                + '<td style="text-align:center;"><button type="button" class="radm-btn-trash" title="Remove row"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg></button></td>';
            centersTbody.appendChild( tr );
            reindexCenterRows();
        }

        function reindexCenterRows() {
            if ( !centersTbody ) return;
            var rows = centersTbody.querySelectorAll( '.radm-center-entry-row' );
            rows.forEach( function ( r, idx ) {
                var numCell = r.querySelector( '.radm-row-num' );
                if ( numCell ) numCell.textContent = idx + 1;
            } );
        }

        if ( addCenterBtn ) {
            addCenterBtn.addEventListener( 'click', function () {
                addCenterRow( '', '' );
            } );
        }

        if ( centersTbody ) {
            centersTbody.addEventListener( 'click', function ( e ) {
                var trash = e.target.closest( '.radm-btn-trash' );
                if ( trash ) {
                    var row = trash.closest( 'tr' );
                    if ( row ) {
                        row.remove();
                        reindexCenterRows();
                    }
                }
            } );
        }

        function getCenterRowsData() {
            var data = [];
            if ( !centersTbody ) return data;
            var rows = centersTbody.querySelectorAll( '.radm-center-entry-row' );
            rows.forEach( function ( r ) {
                var nameInput = r.querySelector( '.radm-center-name-input' );
                var urlInput  = r.querySelector( '.radm-center-url-input' );
                var name = nameInput ? nameInput.value.trim() : '';
                var url  = urlInput ? urlInput.value.trim() : '';
                if ( name || url ) {
                    data.push( { center_name: name, form_url: url } );
                }
            } );
            return data;
        }

        function populateReview() {
            if ( revName ) revName.textContent = fgNameInput ? fgNameInput.value.trim() : '-';
            var isAct = fgStatusInput && fgStatusInput.checked;
            if ( revStatus ) {
                revStatus.innerHTML = '<span class="radm-status-pill ' + ( isAct ? 'published' : 'draft' ) + '"><span class="dot"></span>' + ( isAct ? 'Active' : 'Inactive' ) + '</span>';
            }
            if ( revDesc ) revDesc.textContent = ( fgDescInput && fgDescInput.value.trim() ) ? fgDescInput.value.trim() : 'No description provided';

            var centers = getCenterRowsData();
            if ( revTotal ) revTotal.textContent = centers.length;

            if ( revList ) {
                var cHtml = '';
                centers.forEach( function ( c, idx ) {
                    cHtml += '<div class="radm-review-center-item">'
                        + '<span><strong>' + ( idx + 1 ) + '. ' + esc( c.center_name ) + '</strong></span>'
                        + '<span class="radm-review-center-url" title="' + esc( c.form_url ) + '">' + esc( c.form_url ) + '</span>'
                        + '</div>';
                } );
                revList.innerHTML = cHtml || '<p style="color:var(--radm-text-muted);font-size:13px;margin:0;">No centers added.</p>';
            }
        }

        // ── Open / Close Wizard Modal ───────────────────────────────────
        function openFormGroupModal( group ) {
            if ( !wizardOverlay ) return;
            var isEdit = !!( group && group.id );

            if ( modalHeading ) modalHeading.textContent = isEdit ? 'Edit Form Group' : 'Create Form Group';
            if ( saveSubmitText ) saveSubmitText.textContent = isEdit ? 'Update Form Group' : 'Save Form Group';

            if ( fgIdInput ) fgIdInput.value = isEdit ? group.id : '';
            if ( fgNameInput ) fgNameInput.value = isEdit ? ( group.name || '' ) : '';
            if ( fgDescInput ) {
                fgDescInput.value = isEdit ? ( group.description || '' ) : '';
                if ( fgCharCount ) fgCharCount.textContent = fgDescInput.value.length + '/200';
            }

            var isAct = isEdit ? ( group.status === 'active' ) : true;
            if ( fgStatusInput ) fgStatusInput.checked = isAct;
            if ( fgStatusLabel ) {
                fgStatusLabel.textContent = isAct ? 'Active' : 'Inactive';
                fgStatusLabel.style.color = isAct ? '#166534' : '#64748b';
            }

            // Populate Centers
            if ( centersTbody ) {
                centersTbody.innerHTML = '';
                if ( isEdit && group.centers && group.centers.length ) {
                    group.centers.forEach( function ( c ) {
                        addCenterRow( c.center_name, c.form_url );
                    } );
                } else {
                    // Default empty 3 rows for fresh create matching preview
                    addCenterRow( '', '' );
                    addCenterRow( '', '' );
                }
            }

            goToStep( 1 );

            wizardOverlay.setAttribute( 'aria-hidden', 'false' );
            wizardOverlay.classList.add( 'radm-modal-open' );
            if ( fgNameInput ) fgNameInput.focus();
        }

        window.radmOpenCreateFormGroupModal = function () { openFormGroupModal( null ); };

        function closeWizardModal() {
            if ( !wizardOverlay ) return;
            wizardOverlay.classList.remove( 'radm-modal-open' );
            wizardOverlay.setAttribute( 'aria-hidden', 'true' );
        }

        if ( fgCreateBtn ) fgCreateBtn.addEventListener( 'click', function () { openFormGroupModal( null ); } );
        if ( wizardClose ) wizardClose.addEventListener( 'click', closeWizardModal );
        document.querySelectorAll( '.radm-wizard-cancel-btn' ).forEach( function ( b ) {
            b.addEventListener( 'click', closeWizardModal );
        } );

        // ── Save Form Group Form Submission ─────────────────────────────
        if ( saveSubmitBtn ) {
            saveSubmitBtn.addEventListener( 'click', function () {
                if ( !validateStep1() || !validateStep2() ) return;

                var id = fgIdInput ? parseInt( fgIdInput.value, 10 ) : 0;
                var name = fgNameInput.value.trim();
                var desc = fgDescInput.value.trim();
                var status = ( fgStatusInput && fgStatusInput.checked ) ? 'active' : 'inactive';
                var centers = getCenterRowsData();

                setLoading( saveSubmitBtn, true );

                ajaxPost( 'radm_save_form_group', {
                    id:          id,
                    name:        name,
                    description: desc,
                    status:      status,
                    centers:     JSON.stringify( centers )
                }, function ( res ) {
                    setLoading( saveSubmitBtn, false );
                    if ( res.success ) {
                        closeWizardModal();
                        radmToast( res.data.message || 'Form Group saved!', 'success' );
                        loadFormGroups();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to save form group.', 'error' );
                    }
                } );
            } );
        }

        // ── Actions Delegation (3-Dots Menu, View, Edit, Delete, Toggle Status) ──
        function positionFloatingMenu( btn, menu ) {
            if ( ! btn || ! menu ) return;
            var rect = btn.getBoundingClientRect();
            var estH = menu.offsetHeight || 175;
            var estW = menu.offsetWidth || 170;
            menu.style.position = 'fixed';
            menu.style.zIndex   = '99999';
            var spaceBelow = window.innerHeight - rect.bottom;
            if ( spaceBelow < estH + 12 && rect.top > estH + 12 ) {
                menu.style.top = Math.max( 10, rect.top - estH - 6 ) + 'px';
            } else {
                menu.style.top = Math.min( window.innerHeight - estH - 10, rect.bottom + 6 ) + 'px';
            }
            menu.style.left  = Math.max( 10, Math.min( rect.right - estW, window.innerWidth - estW - 10 ) ) + 'px';
            menu.style.right = 'auto';
        }
        function resetFloatingMenu( menu ) {
            if ( ! menu ) return;
            menu.style.position = '';
            menu.style.top      = '';
            menu.style.left     = '';
            menu.style.right    = '';
            menu.style.zIndex   = '';
        }
        document.addEventListener( 'click', function ( e ) {
            function closeAllDropdowns() {
                document.querySelectorAll( '.radm-card-dropdown.is-open' ).forEach( function ( d ) {
                    d.classList.remove( 'is-open' );
                    resetFloatingMenu( d );
                } );
                document.querySelectorAll( '.radm-card-more-btn.is-active' ).forEach( function ( b ) { b.classList.remove( 'is-active' ); } );
            }

            // 3-Dots More Button Toggle
            var moreBtn = e.target.closest( '.radm-card-more-btn' );
            if ( moreBtn ) {
                e.stopPropagation();
                var menu = moreBtn.nextElementSibling;
                var isOpen = menu && menu.classList.contains( 'is-open' );
                closeAllDropdowns();
                if ( menu && !isOpen ) {
                    menu.classList.add( 'is-open' );
                    moreBtn.classList.add( 'is-active' );
                    positionFloatingMenu( moreBtn, menu );
                }
                return;
            }

            // Close all dropdowns if clicking outside
            if ( !e.target.closest( '.radm-card-dropdown' ) ) {
                closeAllDropdowns();
            }

            // View Action
            var viewBtn = e.target.closest( '[data-action="view-fg"]' );
            if ( viewBtn ) {
                closeAllDropdowns();
                var row = viewBtn.closest( 'tr' );
                if ( row && row.dataset.group ) {
                    try {
                        var group = JSON.parse( row.dataset.group );
                        openViewModal( group );
                    } catch ( err ) {}
                }
                return;
            }

            // Edit Action (inside 3-dots)
            var editBtn = e.target.closest( '[data-action="edit-fg"]' );
            if ( editBtn ) {
                closeAllDropdowns();
                var eRow = editBtn.closest( 'tr' );
                if ( eRow && eRow.dataset.group ) {
                    try {
                        var gData = JSON.parse( eRow.dataset.group );
                        openFormGroupModal( gData );
                    } catch ( err ) {}
                }
                return;
            }

            // Copy Link Action (inside 3-dots)
            var copyBtn = e.target.closest( '[data-action="copy-fg-link"]' );
            if ( copyBtn ) {
                closeAllDropdowns();
                var cRow = copyBtn.closest( 'tr' );
                if ( cRow && cRow.dataset.id ) {
                    var directUrl = window.location.origin + '/?ry_form_group=' + cRow.dataset.id;
                    navigator.clipboard.writeText( directUrl );
                    radmToast( 'Direct Registration Link copied! (Share on WhatsApp, Posters, Events)', 'success' );
                }
                return;
            }

            // Delete Action (inside 3-dots)
            var delBtn = e.target.closest( '[data-action="delete-fg"]' );
            if ( delBtn ) {
                closeAllDropdowns();
                var dRow = delBtn.closest( 'tr' );
                if ( dRow && dRow.dataset.group ) {
                    try {
                        var delGroup = JSON.parse( dRow.dataset.group );
                        openDeleteModal( delGroup );
                    } catch ( err ) {}
                }
                return;
            }

            // Status Toggle Action
            var statusPill = e.target.closest( '[data-action="toggle-fg-status"]' );
            if ( statusPill ) {
                var sRow = statusPill.closest( 'tr' );
                if ( !sRow ) return;
                var gid = sRow.dataset.id;
                ajaxPost( 'radm_toggle_form_group_status', { id: gid }, function ( res ) {
                    if ( res.success ) {
                        var isAct = res.data.new_status === 'active';
                        statusPill.className = 'radm-status-pill ' + ( isAct ? 'published' : 'draft' );
                        statusPill.querySelector( '.label-text' ).textContent = isAct ? 'Active' : 'Inactive';
                        radmToast( res.data.message || 'Status updated.', 'success' );
                    } else {
                        radmToast( 'Failed to toggle status.', 'error' );
                    }
                } );
                return;
            }
        } );

        // ── View Modal Logic ────────────────────────────────────────────
        var viewDirectLink    = document.getElementById( 'radm-fg-view-directlink' );
        var viewOpenLink      = document.getElementById( 'radm-fg-view-open-link' );
        var viewCopyDirectBtn = document.getElementById( 'radm-fg-copy-directlink-btn' );

        function openViewModal( group ) {
            if ( !viewOverlay ) return;
            currentViewingId = group.id;

            if ( viewTitle ) viewTitle.textContent = group.name || 'Form Group';
            if ( viewDesc ) viewDesc.textContent = group.description || 'No description provided';
            if ( viewShortcode ) viewShortcode.value = '[ry_form_group id="' + group.id + '"]';

            var directUrl = window.location.origin + '/?ry_form_group=' + group.id;
            if ( viewDirectLink ) viewDirectLink.value = directUrl;
            if ( viewOpenLink ) viewOpenLink.href = directUrl;

            var centers = group.centers || [];
            if ( viewCenterCnt ) viewCenterCnt.textContent = centers.length;

            if ( viewCenterList ) {
                var html = '';
                centers.forEach( function ( c, idx ) {
                    html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid #f1f5f9;font-size:13px;">'
                        + '<span><strong>' + ( idx + 1 ) + '. ' + esc( c.center_name ) + '</strong></span>'
                        + '<a href="' + esc( c.form_url ) + '" target="_blank" style="color:#0284c7;font-size:12px;text-decoration:underline;">Test Link &rarr;</a>'
                        + '</div>';
                } );
                viewCenterList.innerHTML = html || '<div style="padding:14px;color:var(--radm-text-muted);">No centers configured.</div>';
            }

            viewOverlay.setAttribute( 'aria-hidden', 'false' );
            viewOverlay.classList.add( 'radm-modal-open' );
        }

        function closeViewModal() {
            if ( !viewOverlay ) return;
            viewOverlay.classList.remove( 'radm-modal-open' );
            viewOverlay.setAttribute( 'aria-hidden', 'true' );
            currentViewingId = null;
        }

        if ( viewClose ) viewClose.addEventListener( 'click', closeViewModal );
        if ( viewCloseBtn ) viewCloseBtn.addEventListener( 'click', closeViewModal );

        if ( viewCopyDirectBtn && viewDirectLink ) {
            viewCopyDirectBtn.addEventListener( 'click', function () {
                viewDirectLink.select();
                navigator.clipboard.writeText( viewDirectLink.value );
                radmToast( 'Direct Registration Link copied! (Ready for WhatsApp, Posters, Events)', 'success' );
            } );
        }

        if ( viewCopyBtn && viewShortcode ) {
            viewCopyBtn.addEventListener( 'click', function () {
                viewShortcode.select();
                navigator.clipboard.writeText( viewShortcode.value );
                radmToast( 'Shortcode copied to clipboard!', 'success' );
            } );
        }

        if ( viewEditBtn ) {
            viewEditBtn.addEventListener( 'click', function () {
                if ( currentViewingId ) {
                    var row = document.querySelector( 'tr[data-id="' + currentViewingId + '"]' );
                    if ( row && row.dataset.group ) {
                        closeViewModal();
                        try {
                            var gData = JSON.parse( row.dataset.group );
                            openFormGroupModal( gData );
                        } catch ( err ) {}
                    }
                }
            } );
        }

        var viewDelBtn = document.getElementById( 'radm-fg-view-del-btn' );
        if ( viewDelBtn ) {
            viewDelBtn.addEventListener( 'click', function () {
                if ( currentViewingId ) {
                    var row = document.querySelector( 'tr[data-id="' + currentViewingId + '"]' );
                    if ( row && row.dataset.group ) {
                        closeViewModal();
                        try {
                            var gData = JSON.parse( row.dataset.group );
                            openDeleteModal( gData );
                        } catch ( err ) {}
                    }
                }
            } );
        }

        // ── Delete Modal Logic ──────────────────────────────────────────
        function openDeleteModal( group ) {
            if ( !delOverlay ) return;
            pendingDelId = group.id;
            if ( delName ) delName.textContent = '"' + ( group.name || 'this form group' ) + '"';
            delOverlay.setAttribute( 'aria-hidden', 'false' );
            delOverlay.classList.add( 'radm-modal-open' );
        }

        function closeDeleteModal() {
            if ( !delOverlay ) return;
            delOverlay.classList.remove( 'radm-modal-open' );
            delOverlay.setAttribute( 'aria-hidden', 'true' );
            pendingDelId = null;
        }

        if ( delClose ) delClose.addEventListener( 'click', closeDeleteModal );
        if ( delCancelBtn ) delCancelBtn.addEventListener( 'click', closeDeleteModal );

        if ( delConfirmBtn ) {
            delConfirmBtn.addEventListener( 'click', function () {
                if ( !pendingDelId ) return;
                var id = pendingDelId;
                setLoading( delConfirmBtn, true );

                ajaxPost( 'radm_delete_form_group', { id: id }, function ( res ) {
                    setLoading( delConfirmBtn, false );
                    closeDeleteModal();
                    if ( res.success ) {
                        var row = document.querySelector( 'tr[data-id="' + id + '"]' );
                        if ( row ) {
                            row.style.transition = 'opacity 0.25s, transform 0.25s';
                            row.style.opacity = '0';
                            row.style.transform = 'scale(0.95)';
                            setTimeout( function () { loadFormGroups(); }, 260 );
                        } else {
                            loadFormGroups();
                        }
                        radmToast( 'Form Group deleted successfully.', 'success' );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to delete form group.', 'error' );
                    }
                } );
            } );
        }

    } // end radm-form-groups

    /* ═══════════════════════════════════════════════════════════════════
       EVENT GALLERY MANAGER (EVENT NAME, EVENT DATE, MULTI-PHOTO UPLOAD)
       ═══════════════════════════════════════════════════════════════════ */
    if ( curPage === 'radm-gallery' || document.getElementById( 'radm-gallery-grid' ) ) {

        var gStatusFilter = 'all';
        var gSearch       = '';
        var allGalleries  = [];

        var gridEl       = document.getElementById( 'radm-gallery-grid' );
        var countAllEl   = document.getElementById( 'radm-gcount-all' );
        var countPubEl   = document.getElementById( 'radm-gcount-publish' );
        var countDraftEl = document.getElementById( 'radm-gcount-draft' );
        var searchInput  = document.getElementById( 'radm-gallery-search-input' );

        // Create / Edit Modal Elements
        var gModalOverlay   = document.getElementById( 'radm-gallery-modal-overlay' );
        var gModalTitle     = document.getElementById( 'radm-gallery-modal-title' );
        var gModalClose     = document.getElementById( 'radm-gallery-modal-close' );
        var gModalCancel    = document.getElementById( 'radm-gallery-modal-cancel' );
        var gForm           = document.getElementById( 'radm-gallery-form' );
        var gSubmitBtn      = document.getElementById( 'radm-gallery-modal-submit' );
        var gSubmitText     = document.getElementById( 'radm-gsubmit-text' );
        var gDeleteAlbBtn   = document.getElementById( 'radm-gmodal-delete-album-btn' );

        var gIdInput        = document.getElementById( 'radm-gmedia-id' );
        var gEventNameInput = document.getElementById( 'radm-gevent-name' );
        var gEventDateInput = document.getElementById( 'radm-gevent-date' );
        var gEventDateHint  = document.getElementById( 'radm-gevent-date-hint' );
        var gStatusSelect   = document.getElementById( 'radm-gstatus' );
        var gCoverAttInput  = document.getElementById( 'radm-gcover-att-id' );
        var gCoverNewInput  = document.getElementById( 'radm-gcover-new-index' );

        var gUploaderBox    = document.getElementById( 'radm-guploader-box' );
        var gFileInput      = document.getElementById( 'radm-gfile-input' );
        var gBrowseBtn      = document.getElementById( 'radm-gbrowse-btn' );
        var gPickMediaBtn   = document.getElementById( 'radm-gpick-media-btn' );
        var gMultiWrap      = document.getElementById( 'radm-gmulti-wrap' );
        var gMultiGrid      = document.getElementById( 'radm-gmulti-preview-grid' );
        var gPhotoTotalBadge= document.getElementById( 'radm-gphoto-total-badge' );

        var gProgressWrap   = document.getElementById( 'radm-gupload-progress' );
        var gProgressText   = document.getElementById( 'radm-gupload-progress-text' );
        var gProgressPct    = document.getElementById( 'radm-gupload-progress-pct' );
        var gProgressBar    = document.getElementById( 'radm-gupload-progress-bar' );

        // Delete Confirmation Modal Elements
        var gDelOverlay     = document.getElementById( 'radm-gdelete-modal-overlay' );
        var gDelHeading     = document.getElementById( 'radm-gdelete-modal-heading' );
        var gDelTitle       = document.getElementById( 'radm-gdelete-title' );
        var gDelDesc        = document.getElementById( 'radm-gdelete-modal-desc' );
        var gDelConfirmBtn  = document.getElementById( 'radm-gdelete-confirm-btn' );
        var gDelCancelBtn   = document.getElementById( 'radm-gdelete-cancel-btn' );
        var gDelCloseBtn    = document.getElementById( 'radm-gdelete-modal-close' );

        var modalPhotos     = []; // { uid, kind: 'existing'|'library'|'new_file', attachmentId, ryGalleryId, file, url, thumb, title }
        var activeCoverUid  = '';
        var pendingDelete   = null; // { mode: 'gallery'|'photo', galleryId, title, photoUid, attachmentId, ryGalleryId }

        function updateStatusCounters( counts ) {
            if ( !counts ) return;
            if ( countAllEl )   countAllEl.textContent   = counts.all     || 0;
            if ( countPubEl )   countPubEl.textContent   = counts.publish || 0;
            if ( countDraftEl ) countDraftEl.textContent = counts.draft   || 0;
        }

        function renderGalleriesGrid() {
            if ( !gridEl ) return;

            if ( !allGalleries.length ) {
                gridEl.innerHTML = '<div style="grid-column:1/-1;background:#ffffff;border:1px dashed var(--radm-border);border-radius:12px;text-align:center;padding:60px 20px;">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48" style="color:#94a3b8;margin-bottom:12px;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>'
                    + '<h3 style="font-size:16px;color:var(--radm-text);margin:0 0 6px;">No event galleries found</h3>'
                    + '<p style="font-size:13px;color:var(--radm-text-muted);margin:0 0 16px;">Click "Create Gallery" to add an event name, date, and upload multiple photos.</p>'
                    + '<button type="button" class="radm-btn radm-btn-primary radm-open-upload-btn">+ Create Gallery</button>'
                    + '</div>';
                return;
            }

            var html = '';
            allGalleries.forEach( function ( gal ) {
                var isPub       = gal.status === 'publish';
                var statusClass = isPub ? 'published' : 'draft';
                var statusLabel = isPub ? 'Published' : 'Draft';
                var pCount      = parseInt( gal.photo_count, 10 ) || 0;
                var photoLabel  = pCount === 1 ? '1 Photo' : pCount + ' Photos';

                html += '<div class="radm-gallery-card" data-id="' + gal.id + '" data-status="' + esc( gal.status ) + '">'
                    + '<div class="radm-card-thumb-wrap" data-action="edit-gallery" style="cursor:pointer;" title="Click to manage photos">'
                    + '<img class="radm-card-thumb" src="' + esc( gal.cover_url ) + '" alt="' + esc( gal.event_name ) + '" loading="lazy" onerror="this.style.opacity=0.5;">'
                    + '<span class="radm-card-type-badge">' + esc( photoLabel ) + '</span>'
                    + '<button type="button" class="radm-card-delete-btn" data-action="delete-gallery" title="Delete Gallery" aria-label="Delete ' + esc( gal.event_name ) + '">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="15" height="15"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>'
                    + '</button>'
                    + '</div>'
                    + '<div class="radm-card-content">'
                    + '<h3 class="radm-card-title" title="' + esc( gal.event_name ) + '">' + esc( gal.event_name ) + '</h3>'
                    + '<div class="radm-card-date" style="margin-bottom:12px;">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>'
                    + '<span>' + esc( gal.date_fmt || gal.date_raw || 'No date' ) + '</span>'
                    + '</div>'
                    + '<div class="radm-card-footer">'
                    + '<div class="radm-status-pill ' + statusClass + '" data-action="toggle-status" title="Click to toggle Published / Draft">'
                    + '<span class="dot"></span>'
                    + '<span class="label-text">' + statusLabel + '</span>'
                    + '</div>'
                    + '<button type="button" class="radm-card-edit-btn" data-action="edit-gallery">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>'
                    + 'Manage'
                    + '</button>'
                    + '</div>'
                    + '</div>'
                    + '</div>';
            } );

            gridEl.innerHTML = html;
        }

        function loadEventGalleries( silent ) {
            if ( !gridEl ) return;
            if ( !silent ) {
                gridEl.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:50px 20px;color:var(--radm-text-muted);"><div class="radm-spinner" style="margin:0 auto 12px;"></div>Loading galleries...</div>';
            }

            ajaxPost( 'radm_get_event_galleries', {
                status: gStatusFilter,
                search: gSearch
            }, function ( res ) {
                if ( !res.success || !res.data ) {
                    gridEl.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">Failed to load galleries.</div>';
                    return;
                }
                allGalleries = res.data.galleries || [];
                updateStatusCounters( res.data.counts );
                renderGalleriesGrid();
            } );
        }

        function findGalleryById( id ) {
            var numId = parseInt( id, 10 ) || 0;
            return allGalleries.find( function ( g ) { return parseInt( g.id, 10 ) === numId; } ) || null;
        }

        // Initial Load
        loadEventGalleries( false );

        // Status Tabs Filter
        var statusTabs = document.querySelectorAll( '#radm-gallery-status-tabs .radm-gallery-tab' );
        statusTabs.forEach( function ( tab ) {
            tab.addEventListener( 'click', function () {
                statusTabs.forEach( function ( t ) { t.classList.remove( 'is-active' ); } );
                this.classList.add( 'is-active' );
                gStatusFilter = this.getAttribute( 'data-status' ) || 'all';
                loadEventGalleries( false );
            } );
        } );

        // Search with debounce
        var searchTimer = null;
        if ( searchInput ) {
            searchInput.addEventListener( 'input', function () {
                var val = this.value.trim();
                clearTimeout( searchTimer );
                searchTimer = setTimeout( function () {
                    gSearch = val;
                    loadEventGalleries( false );
                }, 260 );
            } );
        }

        // ── Modal Photo Previews & Cover Selection ──────────────────────
        function clearModalPhotos() {
            modalPhotos.forEach( function ( p ) {
                if ( p.kind === 'new_file' && p.thumb && p.thumb.indexOf( 'blob:' ) === 0 ) {
                    try { URL.revokeObjectURL( p.thumb ); } catch ( err ) {}
                }
            } );
            modalPhotos = [];
            activeCoverUid = '';
            renderModalPhotos();
        }

        function renderModalPhotos() {
            var cnt = modalPhotos.length;
            if ( gPhotoTotalBadge ) {
                gPhotoTotalBadge.textContent = cnt === 1 ? '1 photo' : cnt + ' photos';
            }

            // Ensure valid active cover selection
            if ( cnt > 0 && !modalPhotos.some( function ( p ) { return p.uid === activeCoverUid; } ) ) {
                var firstWithId = modalPhotos.find( function ( p ) { return p.attachmentId > 0 || p.kind === 'new_file'; } ) || modalPhotos[0];
                activeCoverUid = firstWithId ? firstWithId.uid : '';
            }
            if ( cnt === 0 ) {
                activeCoverUid = '';
            }

            if ( !gMultiWrap || !gMultiGrid ) return;

            if ( cnt === 0 ) {
                gMultiWrap.style.display = 'none';
                gMultiGrid.innerHTML = '';
                return;
            }

            gMultiWrap.style.display = 'block';
            gMultiGrid.innerHTML = '';

            modalPhotos.forEach( function ( p, idx ) {
                var isCover = ( p.uid === activeCoverUid );
                var canSetCover = ( p.attachmentId > 0 || p.kind === 'new_file' );

                var card = document.createElement( 'div' );
                card.className = 'radm-gmulti-item' + ( isCover ? ' is-cover' : '' );
                card.setAttribute( 'data-uid', p.uid );

                var thumbWrap = document.createElement( 'div' );
                thumbWrap.className = 'radm-gmulti-thumb-wrap';

                var imgEl = document.createElement( 'img' );
                imgEl.src = p.thumb || p.url;
                imgEl.alt = p.title || ( 'Photo ' + ( idx + 1 ) );

                var rmBtn = document.createElement( 'button' );
                rmBtn.type = 'button';
                rmBtn.className = 'radm-gmulti-remove-btn';
                rmBtn.title = 'Delete photo';
                rmBtn.setAttribute( 'aria-label', 'Delete photo' );
                rmBtn.innerHTML = '&times;';
                rmBtn.addEventListener( 'click', function ( ev ) {
                    ev.stopPropagation();
                    var currentGalId = parseInt( gIdInput ? gIdInput.value : '0', 10 ) || 0;
                    openGalleryDeleteModal( {
                        mode:         'photo',
                        galleryId:    currentGalId,
                        photoUid:     p.uid,
                        attachmentId: p.attachmentId || 0,
                        ryGalleryId:  p.ryGalleryId  || 0,
                        isSaved:      p.kind === 'existing',
                        title:        p.title || ( 'Photo #' + ( idx + 1 ) )
                    } );
                } );

                thumbWrap.appendChild( imgEl );
                thumbWrap.appendChild( rmBtn );
                card.appendChild( thumbWrap );

                if ( canSetCover ) {
                    var coverBtn = document.createElement( 'button' );
                    coverBtn.type = 'button';
                    coverBtn.className = 'radm-gmulti-cover-btn';
                    coverBtn.textContent = isCover ? '★ Cover Photo' : 'Set as Cover';
                    coverBtn.addEventListener( 'click', function ( ev ) {
                        ev.stopPropagation();
                        activeCoverUid = p.uid;
                        renderModalPhotos();
                    } );
                    card.appendChild( coverBtn );
                }

                gMultiGrid.appendChild( card );
            } );
        }

        function resetUploadProgress() {
            if ( gProgressWrap ) gProgressWrap.style.display = 'none';
            if ( gProgressBar ) gProgressBar.style.width = '0%';
            if ( gProgressPct ) gProgressPct.textContent = '0%';
            if ( gProgressText ) gProgressText.textContent = 'Uploading gallery photos...';
        }

        function enqueueDeviceFiles( fileList ) {
            if ( !fileList || !fileList.length ) return;
            var added = 0;
            Array.from( fileList ).forEach( function ( file ) {
                if ( !file.type || file.type.indexOf( 'image/' ) !== 0 ) return;
                var dup = modalPhotos.some( function ( existing ) {
                    return existing.kind === 'new_file' && existing.file && existing.file.name === file.name && existing.file.size === file.size;
                } );
                if ( dup ) return;

                var blobUrl = URL.createObjectURL( file );
                var uid = 'new_' + Date.now() + '_' + Math.random().toString( 36 ).slice( 2, 7 );
                modalPhotos.push( {
                    uid:          uid,
                    kind:         'new_file',
                    attachmentId: 0,
                    ryGalleryId:  0,
                    file:         file,
                    url:          blobUrl,
                    thumb:        blobUrl,
                    title:        file.name.replace( /.[^/.]+$/, '' ).replace( /[-_]+/g, ' ' ).trim() || 'Gallery Photo'
                } );
                if ( !activeCoverUid ) {
                    activeCoverUid = uid;
                }
                added++;
            } );

            if ( !added && fileList.length ) {
                var allBad = Array.from( fileList ).every( function ( f ) { return !f.type || f.type.indexOf( 'image/' ) !== 0; } );
                if ( allBad ) radmToast( 'Please select valid image files.', 'error' );
                return;
            }
            renderModalPhotos();
        }

        function enqueueLibraryItems( list ) {
            if ( !Array.isArray( list ) || !list.length ) return;
            list.forEach( function ( att ) {
                if ( !att || !att.url ) return;
                var attId = parseInt( att.id, 10 ) || 0;
                if ( !attId ) return;
                var exists = modalPhotos.some( function ( existing ) {
                    return existing.attachmentId === attId;
                } );
                if ( exists ) return;
                var uid = 'lib_' + attId;
                modalPhotos.push( {
                    uid:          uid,
                    kind:         'library',
                    attachmentId: attId,
                    ryGalleryId:  0,
                    file:         null,
                    url:          att.url,
                    thumb:        att.thumb || att.url,
                    title:        att.title || att.filename || 'Gallery Photo'
                } );
                if ( !activeCoverUid ) {
                    activeCoverUid = uid;
                }
            } );
            renderModalPhotos();
        }

        if ( gBrowseBtn && gFileInput ) {
            gBrowseBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                e.stopPropagation();
                gFileInput.click();
            } );
        }

        if ( gFileInput ) {
            gFileInput.addEventListener( 'change', function () {
                if ( this.files && this.files.length > 0 ) {
                    enqueueDeviceFiles( this.files );
                    this.value = '';
                }
            } );
        }

        if ( gUploaderBox ) {
            gUploaderBox.addEventListener( 'dragover', function ( e ) {
                e.preventDefault();
                e.stopPropagation();
                gUploaderBox.style.borderColor = '#EA580C';
                gUploaderBox.style.background = '#FFF7ED';
            } );
            gUploaderBox.addEventListener( 'dragleave', function ( e ) {
                e.preventDefault();
                e.stopPropagation();
                gUploaderBox.style.borderColor = '';
                gUploaderBox.style.background = '';
            } );
            gUploaderBox.addEventListener( 'drop', function ( e ) {
                e.preventDefault();
                e.stopPropagation();
                gUploaderBox.style.borderColor = '';
                gUploaderBox.style.background = '';
                if ( e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0 ) {
                    enqueueDeviceFiles( e.dataTransfer.files );
                }
            } );
        }

        if ( gPickMediaBtn ) {
            gPickMediaBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                e.stopPropagation();
                window.radmOpenDbMediaPicker(
                    null,
                    null,
                    null,
                    null,
                    function ( selectedResult ) {
                        if ( Array.isArray( selectedResult ) ) {
                            enqueueLibraryItems( selectedResult );
                        } else if ( selectedResult && selectedResult.url ) {
                            enqueueLibraryItems( [ selectedResult ] );
                        }
                    },
                    { multiple: true }
                );
            } );
        }

        function openGalleryModal( gallery ) {
            if ( !gModalOverlay ) return;
            var isEdit = !!( gallery && gallery.id );

            resetUploadProgress();
            clearModalPhotos();

            if ( gModalTitle ) gModalTitle.textContent = isEdit ? 'Edit Gallery: ' + ( gallery.event_name || '' ) : 'Create Gallery';
            if ( gSubmitText ) gSubmitText.textContent = isEdit ? 'Save Changes' : 'Save & Publish';
            if ( gDeleteAlbBtn ) {
                gDeleteAlbBtn.style.display = isEdit ? 'inline-flex' : 'none';
                gDeleteAlbBtn.setAttribute( 'data-id', isEdit ? String( gallery.id ) : '' );
            }

            if ( gIdInput ) gIdInput.value = isEdit ? String( gallery.id ) : '0';
            if ( gEventNameInput ) gEventNameInput.value = isEdit ? ( gallery.event_name || '' ) : '';

            if ( gEventDateInput ) {
                if ( isEdit ) {
                    gEventDateInput.value = gallery.date_raw || '';
                    if ( gEventDateHint ) {
                        if ( !gallery.date_raw && gallery.date_text ) {
                            gEventDateHint.textContent = 'Current date: ' + gallery.date_text;
                            gEventDateHint.style.display = 'block';
                        } else {
                            gEventDateHint.style.display = 'none';
                        }
                    }
                } else {
                    var today = new Date().toISOString().split( 'T' )[0];
                    gEventDateInput.value = today;
                    if ( gEventDateHint ) gEventDateHint.style.display = 'none';
                }
            }

            if ( gStatusSelect ) gStatusSelect.value = ( isEdit && gallery.status ) ? gallery.status : 'publish';
            if ( gFileInput ) gFileInput.value = '';

            if ( isEdit && Array.isArray( gallery.photos ) ) {
                var coverAttId = parseInt( gallery.cover_attachment_id || 0, 10 ) || 0;
                gallery.photos.forEach( function ( ph, idx ) {
                    var attId = parseInt( ph.attachment_id || 0, 10 ) || 0;
                    var ryId  = parseInt( ph.ry_gallery_id || 0, 10 ) || 0;
                    var uid   = attId > 0 ? 'att_' + attId : ( 'ry_' + ( ryId || idx ) );
                    modalPhotos.push( {
                        uid:          uid,
                        kind:         'existing',
                        attachmentId: attId,
                        ryGalleryId:  ryId,
                        file:         null,
                        url:          ph.url,
                        thumb:        ph.thumb || ph.url,
                        title:        ph.title || ''
                    } );
                    if ( coverAttId > 0 && attId === coverAttId ) {
                        activeCoverUid = uid;
                    }
                } );
            }

            renderModalPhotos();
            gModalOverlay.setAttribute( 'aria-hidden', 'false' );
            gModalOverlay.classList.add( 'radm-modal-open' );
            if ( gEventNameInput ) gEventNameInput.focus();
        }

        window.radmOpenGalleryModal = openGalleryModal;

        function closeGalleryModal() {
            if ( !gModalOverlay ) return;
            gModalOverlay.classList.remove( 'radm-modal-open' );
            gModalOverlay.setAttribute( 'aria-hidden', 'true' );
        }

        if ( gModalClose )  gModalClose.addEventListener( 'click', closeGalleryModal );
        if ( gModalCancel ) gModalCancel.addEventListener( 'click', closeGalleryModal );
        if ( gModalOverlay ) {
            gModalOverlay.addEventListener( 'click', function ( e ) {
                if ( e.target === gModalOverlay ) closeGalleryModal();
            } );
        }

        if ( gDeleteAlbBtn ) {
            gDeleteAlbBtn.addEventListener( 'click', function () {
                var gid = parseInt( gIdInput ? gIdInput.value : '0', 10 ) || 0;
                if ( !gid ) return;
                openGalleryDeleteModal( {
                    mode:      'gallery',
                    galleryId: gid,
                    title:     ( gEventNameInput && gEventNameInput.value.trim() ) || 'this gallery'
                } );
            } );
        }

        // Card grid delegated clicks
        document.addEventListener( 'click', function ( e ) {
            var createBtn = e.target.closest( '#radm-create-gallery-btn, .radm-open-upload-btn' );
            if ( createBtn ) {
                e.preventDefault();
                openGalleryModal( null );
                return;
            }

            var delGalBtn = e.target.closest( '.radm-gallery-card [data-action="delete-gallery"]' );
            if ( delGalBtn ) {
                e.stopPropagation();
                var delCard = delGalBtn.closest( '.radm-gallery-card' );
                var galObj = delCard ? findGalleryById( delCard.getAttribute( 'data-id' ) ) : null;
                if ( galObj ) {
                    openGalleryDeleteModal( {
                        mode:      'gallery',
                        galleryId: galObj.id,
                        title:     galObj.event_name || 'this gallery'
                    } );
                }
                return;
            }

            var editBtn = e.target.closest( '.radm-gallery-card [data-action="edit-gallery"]' );
            if ( editBtn ) {
                var editCard = editBtn.closest( '.radm-gallery-card' );
                var galEdit = editCard ? findGalleryById( editCard.getAttribute( 'data-id' ) ) : null;
                if ( galEdit ) openGalleryModal( galEdit );
                return;
            }

            var statusBtn = e.target.closest( '.radm-gallery-card [data-action="toggle-status"]' );
            if ( statusBtn ) {
                var card = statusBtn.closest( '.radm-gallery-card' );
                if ( !card ) return;
                var gid = parseInt( card.getAttribute( 'data-id' ), 10 ) || 0;
                ajaxPost( 'radm_toggle_event_gallery_status', { gallery_id: gid }, function ( res ) {
                    if ( res.success && res.data ) {
                        var isPub = res.data.new_status === 'publish';
                        var gObj = findGalleryById( gid );
                        if ( gObj ) gObj.status = res.data.new_status;
                        radmToast( res.data.message || 'Status updated.', 'success' );
                        loadEventGalleries( true );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to update status.', 'error' );
                    }
                } );
            }
        } );

        // Submit Create / Edit Event Gallery
        if ( gForm ) {
            gForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();

                var galleryId = parseInt( gIdInput ? gIdInput.value : '0', 10 ) || 0;
                var evName    = gEventNameInput ? gEventNameInput.value.trim() : '';
                var evDate    = gEventDateInput ? gEventDateInput.value.trim() : '';
                var existingGal = galleryId > 0 ? findGalleryById( galleryId ) : null;
                if ( !evDate && existingGal && existingGal.date_text ) {
                    evDate = existingGal.date_text;
                }

                if ( !evName ) {
                    radmToast( 'Please enter Event Name.', 'error' );
                    if ( gEventNameInput ) gEventNameInput.focus();
                    return;
                }
                if ( !evDate ) {
                    radmToast( 'Please select Event Date.', 'error' );
                    if ( gEventDateInput ) gEventDateInput.focus();
                    return;
                }
                if ( galleryId === 0 && modalPhotos.length === 0 ) {
                    radmToast( 'Please upload at least one photo for this gallery.', 'error' );
                    return;
                }

                var keptAttIds = [];
                var keptRyIds  = [];
                var libAttIds  = [];
                var newFiles   = [];
                var coverAttId = 0;
                var coverNewIx = -1;

                modalPhotos.forEach( function ( p ) {
                    if ( p.kind === 'existing' ) {
                        if ( p.attachmentId > 0 ) keptAttIds.push( p.attachmentId );
                        if ( p.ryGalleryId > 0 )  keptRyIds.push( p.ryGalleryId );
                        if ( p.uid === activeCoverUid && p.attachmentId > 0 ) {
                            coverAttId = p.attachmentId;
                        }
                    } else if ( p.kind === 'library' && p.attachmentId > 0 ) {
                        libAttIds.push( p.attachmentId );
                        if ( p.uid === activeCoverUid ) {
                            coverAttId = p.attachmentId;
                        }
                    } else if ( p.kind === 'new_file' && p.file ) {
                        var newIx = newFiles.length;
                        newFiles.push( p.file );
                        if ( p.uid === activeCoverUid ) {
                            coverNewIx = newIx;
                        }
                    }
                } );

                var fd = new FormData();
                fd.append( 'action', 'radm_save_event_gallery' );
                fd.append( 'nonce', nonce );
                fd.append( 'gallery_id', String( galleryId ) );
                fd.append( 'event_name', evName );
                fd.append( 'event_date', evDate );
                fd.append( 'status', gStatusSelect ? gStatusSelect.value : 'publish' );
                fd.append( 'cover_attachment_id', String( coverAttId ) );
                fd.append( 'cover_new_index', coverNewIx >= 0 ? String( coverNewIx ) : '' );
                if ( galleryId > 0 ) {
                    fd.append( 'kept_attachment_ids', JSON.stringify( keptAttIds ) );
                    fd.append( 'kept_ry_ids', JSON.stringify( keptRyIds ) );
                }
                fd.append( 'library_attachment_ids', JSON.stringify( libAttIds ) );
                newFiles.forEach( function ( file ) {
                    fd.append( 'photos[]', file );
                } );

                setLoading( gSubmitBtn, true );
                if ( gProgressWrap && newFiles.length > 0 ) {
                    gProgressWrap.style.display = 'block';
                    if ( gProgressText ) gProgressText.textContent = 'Uploading ' + newFiles.length + ' photo' + ( newFiles.length > 1 ? 's' : '' ) + '...';
                    if ( gProgressPct ) gProgressPct.textContent = '0%';
                    if ( gProgressBar ) gProgressBar.style.width = '0%';
                }

                var xhr = new XMLHttpRequest();
                xhr.open( 'POST', ajaxUrl, true );
                xhr.upload.onprogress = function ( ev ) {
                    if ( ev.lengthComputable && gProgressWrap && newFiles.length > 0 ) {
                        var pct = Math.round( ( ev.loaded / ev.total ) * 100 );
                        if ( gProgressPct ) gProgressPct.textContent = pct + '%';
                        if ( gProgressBar ) gProgressBar.style.width = pct + '%';
                    }
                };
                xhr.onload = function () {
                    setLoading( gSubmitBtn, false );
                    resetUploadProgress();
                    var res = null;
                    try { res = JSON.parse( xhr.responseText ); } catch ( err ) {}
                    if ( res && res.success ) {
                        closeGalleryModal();
                        radmToast( ( res.data && res.data.message ) || 'Gallery saved!', 'success' );
                        loadEventGalleries( true );
                    } else {
                        radmToast( ( res && res.data && res.data.message ) || 'Failed to save gallery.', 'error' );
                    }
                };
                xhr.onerror = function () {
                    setLoading( gSubmitBtn, false );
                    resetUploadProgress();
                    radmToast( 'Network error while saving gallery.', 'error' );
                };
                xhr.send( fd );
            } );
        }

        // ── Delete Confirmation Modal (Single Photo OR Entire Gallery) ──
        function openGalleryDeleteModal( opts ) {
            if ( !gDelOverlay ) return;
            pendingDelete = opts;
            if ( opts.mode === 'gallery' ) {
                if ( gDelHeading ) gDelHeading.textContent = 'Delete Gallery';
                if ( gDelTitle ) gDelTitle.textContent = '"' + ( opts.title || 'this gallery' ) + '"';
                if ( gDelDesc ) gDelDesc.textContent = 'This will permanently delete the entire event gallery and remove it from the website.';
            } else {
                if ( gDelHeading ) gDelHeading.textContent = 'Delete Photo';
                if ( gDelTitle ) gDelTitle.textContent = '"' + ( opts.title || 'this photo' ) + '"';
                if ( gDelDesc ) gDelDesc.textContent = 'Are you sure you want to remove this photo from the gallery?';
            }
            gDelOverlay.setAttribute( 'aria-hidden', 'false' );
            gDelOverlay.classList.add( 'radm-modal-open' );
        }

        function closeGalleryDeleteModal() {
            if ( !gDelOverlay ) return;
            gDelOverlay.classList.remove( 'radm-modal-open' );
            gDelOverlay.setAttribute( 'aria-hidden', 'true' );
            pendingDelete = null;
        }

        if ( gDelCancelBtn ) gDelCancelBtn.addEventListener( 'click', closeGalleryDeleteModal );
        if ( gDelCloseBtn )  gDelCloseBtn.addEventListener( 'click', closeGalleryDeleteModal );
        if ( gDelOverlay ) {
            gDelOverlay.addEventListener( 'click', function ( e ) {
                if ( e.target === gDelOverlay ) closeGalleryDeleteModal();
            } );
        }

        function decCounter( el ) {
            if ( !el ) return;
            el.textContent = String( Math.max( 0, ( parseInt( el.textContent, 10 ) || 0 ) - 1 ) );
        }

        if ( gDelConfirmBtn ) {
            gDelConfirmBtn.addEventListener( 'click', function () {
                if ( !pendingDelete ) return;
                var target = pendingDelete;
                setLoading( gDelConfirmBtn, true );

                if ( target.mode === 'gallery' ) {
                    ajaxPost( 'radm_delete_gallery_album', { album_id: target.galleryId }, function ( res ) {
                        setLoading( gDelConfirmBtn, false );
                        closeGalleryDeleteModal();
                        if ( res.success ) {
                            if ( gModalOverlay && gModalOverlay.classList.contains( 'radm-modal-open' ) && String( gIdInput ? gIdInput.value : '' ) === String( target.galleryId ) ) {
                                closeGalleryModal();
                            }
                            var card = document.querySelector( '.radm-gallery-card[data-id="' + target.galleryId + '"]' );
                            var st = card ? card.getAttribute( 'data-status' ) : 'publish';
                            decCounter( countAllEl );
                            decCounter( st === 'publish' ? countPubEl : countDraftEl );
                            allGalleries = allGalleries.filter( function ( g ) { return parseInt( g.id, 10 ) !== parseInt( target.galleryId, 10 ); } );
                            if ( card ) {
                                card.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
                                card.style.opacity = '0';
                                card.style.transform = 'scale(0.92)';
                                setTimeout( function () {
                                    renderGalleriesGrid();
                                }, 210 );
                            } else {
                                renderGalleriesGrid();
                            }
                            radmToast( ( res.data && res.data.message ) || 'Gallery deleted.', 'success' );
                        } else {
                            radmToast( ( res.data && res.data.message ) || 'Failed to delete gallery.', 'error' );
                        }
                    } );
                    return;
                }

                // Single photo deletion
                if ( target.isSaved && target.galleryId > 0 ) {
                    ajaxPost( 'radm_delete_gallery_photo', {
                        gallery_id:    target.galleryId,
                        attachment_id: target.attachmentId || 0,
                        ry_gallery_id: target.ryGalleryId || 0
                    }, function ( res ) {
                        setLoading( gDelConfirmBtn, false );
                        closeGalleryDeleteModal();
                        if ( res.success ) {
                            modalPhotos = modalPhotos.filter( function ( p ) { return p.uid !== target.photoUid; } );
                            if ( activeCoverUid === target.photoUid ) activeCoverUid = '';
                            if ( res.data && res.data.gallery ) {
                                var updatedGal = res.data.gallery;
                                if ( updatedGal.cover_attachment_id ) {
                                    activeCoverUid = 'att_' + updatedGal.cover_attachment_id;
                                }
                                var gIdx = allGalleries.findIndex( function ( g ) { return parseInt( g.id, 10 ) === parseInt( updatedGal.id, 10 ); } );
                                if ( gIdx !== -1 ) allGalleries[ gIdx ] = updatedGal;
                                renderGalleriesGrid();
                            }
                            renderModalPhotos();
                            radmToast( 'Photo deleted immediately.', 'success' );
                        } else {
                            radmToast( ( res.data && res.data.message ) || 'Failed to delete photo.', 'error' );
                        }
                    } );
                } else {
                    setLoading( gDelConfirmBtn, false );
                    closeGalleryDeleteModal();
                    var removed = modalPhotos.find( function ( p ) { return p.uid === target.photoUid; } );
                    if ( removed && removed.kind === 'new_file' && removed.thumb && removed.thumb.indexOf( 'blob:' ) === 0 ) {
                        try { URL.revokeObjectURL( removed.thumb ); } catch ( err ) {}
                    }
                    modalPhotos = modalPhotos.filter( function ( p ) { return p.uid !== target.photoUid; } );
                    if ( activeCoverUid === target.photoUid ) activeCoverUid = '';
                    renderModalPhotos();
                    radmToast( 'Photo removed.', 'success' );
                }
            } );
        }

        /* ── Homepage Hero Slider & Key Moments Tabs ─────────────────── */
        var colTabsWrap   = document.getElementById( 'radm-gallery-collection-tabs' );
        var eventsPanelEl = document.getElementById( 'radm-gallery-events-panel' );
        var heroPanelEl   = document.getElementById( 'radm-gallery-hero-panel' );
        var momentsPanelEl= document.getElementById( 'radm-gallery-moments-panel' );
        var heroCountEl   = document.getElementById( 'radm-hm-count-hero' );
        var momentsCountEl= document.getElementById( 'radm-hm-count-moments' );

        function setGalleryCollectionTab( colKey, updateUrl ) {
            var valid = [ 'events', 'hero-slider', 'key-moments' ].indexOf( colKey ) !== -1 ? colKey : 'events';
            if ( colTabsWrap ) {
                colTabsWrap.querySelectorAll( '.radm-gcol-tab' ).forEach( function ( btn ) {
                    var active = btn.getAttribute( 'data-collection' ) === valid;
                    btn.classList.toggle( 'is-active', active );
                    btn.setAttribute( 'aria-selected', active ? 'true' : 'false' );
                } );
            }
            if ( eventsPanelEl )  eventsPanelEl.style.display  = valid === 'events' ? '' : 'none';
            if ( heroPanelEl )    heroPanelEl.style.display    = valid === 'hero-slider' ? '' : 'none';
            if ( momentsPanelEl ) momentsPanelEl.style.display = valid === 'key-moments' ? '' : 'none';

            if ( updateUrl && window.history && window.history.replaceState ) {
                var u = new URL( window.location.href );
                u.searchParams.set( 'tab', valid );
                window.history.replaceState( {}, '', u.toString() );
            }
        }

        if ( colTabsWrap ) {
            colTabsWrap.addEventListener( 'click', function ( e ) {
                var btn = e.target.closest( '.radm-gcol-tab' );
                if ( ! btn ) return;
                setGalleryCollectionTab( btn.getAttribute( 'data-collection' ) || 'events', true );
            } );
        }

        function createHomepageMediaManager( cfg ) {
            var items = [];
            var replaceIdx = -1;
            var dragSrcIdx = -1;

            function syncCounter() {
                if ( cfg.countEl ) cfg.countEl.textContent = String( items.length );
            }

            function saveCollection( silent ) {
                if ( cfg.saveBtn ) setLoading( cfg.saveBtn, true );
                radmPost( 'radm_save_homepage_media', {
                    collection: cfg.collection,
                    items: JSON.stringify( items )
                } ).then( function ( res ) {
                    if ( cfg.saveBtn ) setLoading( cfg.saveBtn, false );
                    if ( res.success && res.data ) {
                        items = Array.isArray( res.data.items ) ? res.data.items : items;
                        renderItems();
                        if ( ! silent ) {
                            radmToast( res.data.message || 'Saved!', 'success' );
                        }
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to save images.', 'error' );
                    }
                } ).catch( function () {
                    if ( cfg.saveBtn ) setLoading( cfg.saveBtn, false );
                    radmToast( 'Network error while saving images.', 'error' );
                } );
            }

            function clearDragIndicators() {
                if ( ! cfg.gridEl ) return;
                cfg.gridEl.querySelectorAll( '.radm-hm-card' ).forEach( function ( c ) {
                    c.classList.remove( 'is-dragging', 'is-drop-before', 'is-drop-after' );
                } );
            }

            function renderItems() {
                syncCounter();
                if ( ! cfg.gridEl ) return;
                if ( ! items.length ) {
                    cfg.gridEl.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:38px 20px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;">'
                        + '<p style="margin:0 0 8px;font-size:14px;font-weight:600;color:var(--radm-text);">No images added yet</p>'
                        + '<p style="margin:0;font-size:12.5px;color:var(--radm-text-muted);">Upload images or choose from the Media Library above.</p>'
                        + '</div>';
                    return;
                }

                var html = '';
                items.forEach( function ( item, idx ) {
                    var thumb = item.thumb_url || item.url || '';
                    html += '<div class="radm-hm-card" draggable="true" data-idx="' + idx + '">'
                        + '<div class="radm-hm-card-thumb">'
                        + '<img src="' + esc( thumb ) + '" alt="' + esc( item.alt || item.title || '' ) + '" loading="lazy">'
                        + '<span class="radm-hm-order-badge">#' + ( idx + 1 ) + '</span>'
                        + '<span class="radm-hm-drag-badge" title="Drag to reorder">:: Drag</span>'
                        + '</div>'
                        + '<div class="radm-hm-card-body">'
                        + '<input type="text" class="radm-input radm-hm-title-input" data-idx="' + idx + '" value="' + esc( item.title || '' ) + '" placeholder="Caption / Alt title..." />'
                        + '<div class="radm-hm-card-actions">'
                        + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-hm-action="replace-file" data-idx="' + idx + '">Replace</button>'
                        + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-hm-action="replace-lib" data-idx="' + idx + '">Library</button>'
                        + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-hm-action="move-up" data-idx="' + idx + '"' + ( idx === 0 ? ' disabled' : '' ) + ' title="Move left / up">&larr;</button>'
                        + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-hm-action="move-down" data-idx="' + idx + '"' + ( idx === items.length - 1 ? ' disabled' : '' ) + ' title="Move right / down">&rarr;</button>'
                        + '<button type="button" class="radm-btn radm-btn-danger radm-hm-btn" data-hm-action="delete" data-idx="' + idx + '" style="margin-left:auto;">Delete</button>'
                        + '</div>'
                        + '</div>'
                        + '</div>';
                } );
                cfg.gridEl.innerHTML = html;
            }

            function uploadSingleFile( file ) {
                var fd = new FormData();
                fd.append( 'action', 'radm_direct_image_upload' );
                fd.append( 'nonce', nonce );
                fd.append( 'image_file', file );
                return fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
                    .then( function ( r ) { return r.json(); } );
            }

            function handleMultipleUpload( fileList ) {
                var files = Array.prototype.slice.call( fileList || [] ).filter( function ( f ) {
                    return f && ( ! f.type || f.type.indexOf( 'image/' ) === 0 );
                } );
                if ( ! files.length ) return;

                radmToast( 'Uploading ' + files.length + ' image(s)...', 'info' );
                var addedCount = 0;
                var lastErrMsg = '';
                var chain = Promise.resolve();
                files.forEach( function ( file ) {
                    chain = chain.then( function () {
                        return uploadSingleFile( file ).then( function ( res ) {
                            if ( res && res.success && res.data && res.data.url ) {
                                items.push( {
                                    attachment_id: parseInt( res.data.attachment_id || 0, 10 ) || 0,
                                    url: res.data.url,
                                    thumb_url: res.data.thumb_url || res.data.url,
                                    title: res.data.filename ? res.data.filename.replace( /\.[^.]+$/, '' ) : '',
                                    alt: ''
                                } );
                                addedCount++;
                            } else if ( res && res.data && res.data.message ) {
                                lastErrMsg = res.data.message;
                            }
                        } );
                    } );
                } );

                chain.then( function () {
                    if ( addedCount > 0 ) {
                        renderItems();
                        saveCollection( false );
                    } else {
                        radmToast( lastErrMsg || 'Failed to upload selected image(s).', 'error' );
                    }
                } ).catch( function () {
                    radmToast( 'Upload failed. Please try again.', 'error' );
                } );
            }

            if ( cfg.uploadBtn && cfg.fileInput ) {
                cfg.uploadBtn.addEventListener( 'click', function () { cfg.fileInput.click(); } );
                cfg.fileInput.addEventListener( 'change', function () {
                    var picked = cfg.fileInput.files ? Array.prototype.slice.call( cfg.fileInput.files ) : [];
                    cfg.fileInput.value = '';
                    if ( picked.length ) {
                        handleMultipleUpload( picked );
                    }
                } );
            }

            if ( cfg.dropzoneEl ) {
                cfg.dropzoneEl.addEventListener( 'dragover', function ( e ) {
                    e.preventDefault();
                    cfg.dropzoneEl.classList.add( 'is-dragover' );
                } );
                cfg.dropzoneEl.addEventListener( 'dragleave', function () {
                    cfg.dropzoneEl.classList.remove( 'is-dragover' );
                } );
                cfg.dropzoneEl.addEventListener( 'drop', function ( e ) {
                    e.preventDefault();
                    cfg.dropzoneEl.classList.remove( 'is-dragover' );
                    if ( e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length ) {
                        handleMultipleUpload( e.dataTransfer.files );
                    }
                } );
            }

            if ( cfg.pickLibBtn ) {
                cfg.pickLibBtn.addEventListener( 'click', function () {
                    window.radmOpenDbMediaPicker( null, null, null, null, function ( selected ) {
                        var list = Array.isArray( selected ) ? selected : ( selected && selected.url ? [ selected ] : [] );
                        if ( ! list.length ) return;
                        list.forEach( function ( s ) {
                            items.push( {
                                attachment_id: parseInt( s.attachment_id || s.id || 0, 10 ) || 0,
                                url: s.url,
                                thumb_url: s.thumb_url || s.thumb || s.url,
                                title: s.title || '',
                                alt: s.title || ''
                            } );
                        } );
                        renderItems();
                        saveCollection( false );
                    }, { multiple: true } );
                } );
            }

            if ( cfg.replaceInput ) {
                cfg.replaceInput.addEventListener( 'change', function () {
                    if ( replaceIdx < 0 || ! cfg.replaceInput.files || ! cfg.replaceInput.files[0] ) return;
                    var targetIdx = replaceIdx;
                    var file = cfg.replaceInput.files[0];
                    cfg.replaceInput.value = '';
                    replaceIdx = -1;
                    radmToast( 'Uploading replacement image...', 'info' );
                    uploadSingleFile( file ).then( function ( res ) {
                        if ( res && res.success && res.data && items[ targetIdx ] ) {
                            items[ targetIdx ].attachment_id = parseInt( res.data.attachment_id || 0, 10 ) || 0;
                            items[ targetIdx ].url = res.data.url;
                            items[ targetIdx ].thumb_url = res.data.thumb_url || res.data.url;
                            renderItems();
                            saveCollection( false );
                        } else {
                            radmToast( ( res && res.data && res.data.message ) || 'Replacement upload failed.', 'error' );
                        }
                    } );
                } );
            }

            if ( cfg.gridEl ) {
                cfg.gridEl.addEventListener( 'input', function ( e ) {
                    var inp = e.target.closest( '.radm-hm-title-input' );
                    if ( ! inp ) return;
                    var idx = parseInt( inp.getAttribute( 'data-idx' ) || '-1', 10 );
                    if ( items[ idx ] ) {
                        items[ idx ].title = inp.value;
                        items[ idx ].alt = inp.value;
                    }
                } );

                cfg.gridEl.addEventListener( 'click', function ( e ) {
                    var btn = e.target.closest( '[data-hm-action]' );
                    if ( ! btn ) return;
                    var action = btn.getAttribute( 'data-hm-action' );
                    var idx = parseInt( btn.getAttribute( 'data-idx' ) || '-1', 10 );
                    if ( idx < 0 || ! items[ idx ] ) return;

                    if ( action === 'replace-file' && cfg.replaceInput ) {
                        replaceIdx = idx;
                        cfg.replaceInput.click();
                    } else if ( action === 'replace-lib' ) {
                        window.radmOpenDbMediaPicker( null, null, null, null, function ( selected ) {
                            var picked = Array.isArray( selected ) ? selected[0] : selected;
                            if ( picked && picked.url && items[ idx ] ) {
                                items[ idx ].attachment_id = parseInt( picked.attachment_id || picked.id || 0, 10 ) || 0;
                                items[ idx ].url = picked.url;
                                items[ idx ].thumb_url = picked.thumb_url || picked.thumb || picked.url;
                                if ( ! items[ idx ].title && picked.title ) items[ idx ].title = picked.title;
                                renderItems();
                                saveCollection( false );
                            }
                        }, { multiple: false } );
                    } else if ( action === 'move-up' && idx > 0 ) {
                        var tmpUp = items[ idx - 1 ];
                        items[ idx - 1 ] = items[ idx ];
                        items[ idx ] = tmpUp;
                        renderItems();
                        saveCollection( false );
                    } else if ( action === 'move-down' && idx < items.length - 1 ) {
                        var tmpDn = items[ idx + 1 ];
                        items[ idx + 1 ] = items[ idx ];
                        items[ idx ] = tmpDn;
                        renderItems();
                        saveCollection( false );
                    } else if ( action === 'delete' ) {
                        items.splice( idx, 1 );
                        renderItems();
                        saveCollection( false );
                    }
                } );

                cfg.gridEl.addEventListener( 'dragstart', function ( e ) {
                    var card = e.target.closest( '.radm-hm-card' );
                    if ( ! card ) return;
                    if ( e.target && e.target.tagName === 'INPUT' ) {
                        e.preventDefault();
                        return;
                    }
                    dragSrcIdx = parseInt( card.getAttribute( 'data-idx' ) || '-1', 10 );
                    card.classList.add( 'is-dragging' );
                    if ( e.dataTransfer ) {
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData( 'text/plain', String( dragSrcIdx ) );
                    }
                } );

                cfg.gridEl.addEventListener( 'dragover', function ( e ) {
                    if ( dragSrcIdx < 0 ) return;
                    var card = e.target.closest( '.radm-hm-card' );
                    if ( ! card ) return;
                    e.preventDefault();
                    clearDragIndicators();
                    var rect = card.getBoundingClientRect();
                    var before = ( e.clientX - rect.left ) < ( rect.width / 2 );
                    card.classList.add( before ? 'is-drop-before' : 'is-drop-after' );
                } );

                cfg.gridEl.addEventListener( 'drop', function ( e ) {
                    if ( dragSrcIdx < 0 ) return;
                    var card = e.target.closest( '.radm-hm-card' );
                    e.preventDefault();
                    var targetIdx = card ? parseInt( card.getAttribute( 'data-idx' ) || '-1', 10 ) : -1;
                    var rect = card ? card.getBoundingClientRect() : null;
                    var before = rect ? ( ( e.clientX - rect.left ) < ( rect.width / 2 ) ) : true;
                    clearDragIndicators();
                    if ( targetIdx < 0 || dragSrcIdx === targetIdx ) {
                        dragSrcIdx = -1;
                        return;
                    }
                    var moved = items.splice( dragSrcIdx, 1 )[0];
                    if ( targetIdx > dragSrcIdx ) targetIdx--;
                    var insertAt = before ? targetIdx : targetIdx + 1;
                    items.splice( insertAt, 0, moved );
                    dragSrcIdx = -1;
                    renderItems();
                    saveCollection( false );
                } );

                cfg.gridEl.addEventListener( 'dragend', function () {
                    dragSrcIdx = -1;
                    clearDragIndicators();
                } );
            }

            if ( cfg.saveBtn ) {
                cfg.saveBtn.addEventListener( 'click', function () {
                    saveCollection( false );
                } );
            }

            return {
                setItems: function ( list ) {
                    items = Array.isArray( list ) ? list.slice() : [];
                    renderItems();
                }
            };
        }

        var heroMgr = createHomepageMediaManager( {
            collection: 'hero_slider',
            gridEl: document.getElementById( 'radm-hero-grid' ),
            countEl: heroCountEl,
            dropzoneEl: document.getElementById( 'radm-hero-dropzone' ),
            uploadBtn: document.getElementById( 'radm-hero-upload-btn' ),
            pickLibBtn: document.getElementById( 'radm-hero-pick-lib-btn' ),
            saveBtn: document.getElementById( 'radm-hero-save-btn' ),
            fileInput: document.getElementById( 'radm-hero-file-input' ),
            replaceInput: document.getElementById( 'radm-hero-replace-input' )
        } );

        var momentsMgr = createHomepageMediaManager( {
            collection: 'key_moments',
            gridEl: document.getElementById( 'radm-moments-grid' ),
            countEl: momentsCountEl,
            dropzoneEl: document.getElementById( 'radm-moments-dropzone' ),
            uploadBtn: document.getElementById( 'radm-moments-upload-btn' ),
            pickLibBtn: document.getElementById( 'radm-moments-pick-lib-btn' ),
            saveBtn: document.getElementById( 'radm-moments-save-btn' ),
            fileInput: document.getElementById( 'radm-moments-file-input' ),
            replaceInput: document.getElementById( 'radm-moments-replace-input' )
        } );

        radmPost( 'radm_get_homepage_media', {} ).then( function ( res ) {
            if ( res.success && res.data ) {
                heroMgr.setItems( res.data.hero_slider || [] );
                momentsMgr.setItems( res.data.key_moments || [] );
            }
        } );

    } // end radm-gallery

    /* ═══════════════════════════════════════════════════════════════════
       ROLES & MODULE ACCESS MANAGER (TAG MULTI-SELECT & CENTER RESTRICTIONS)
       ═══════════════════════════════════════════════════════════════════ */
    if ( curPage === 'radm-roles' || document.getElementById( 'radm-roles-users-tbody' ) ) {

        var rolesUsersTbody  = document.getElementById( 'radm-roles-users-tbody' );
        var rolesUsersSearch = document.getElementById( 'radm-roles-users-search' );
        var rolesRoleFilter  = document.getElementById( 'radm-roles-filter-select' );
        
        // User Access Modal Elements
        var uaOverlay       = document.getElementById( 'radm-user-access-overlay' );
        var uaModalClose    = document.getElementById( 'radm-ua-modal-close' );
        var uaModalCancel   = document.getElementById( 'radm-ua-modal-cancel-btn' );
        var uaModalDeleteBtn= document.getElementById( 'radm-ua-modal-delete-btn' );
        var uaForm          = document.getElementById( 'radm-user-access-form' );
        var uaUserIdInput   = document.getElementById( 'radm-ua-user-id' );
        var uaTitle         = document.getElementById( 'radm-ua-modal-title' );
        var uaSubtitle      = document.getElementById( 'radm-ua-modal-subtitle' );
        var uaRoleSelect    = document.getElementById( 'radm-ua-role' );
        var uaSaveBtn       = document.getElementById( 'radm-ua-modal-save-btn' );
        var uaSaveText      = document.getElementById( 'radm-ua-save-text' );

        // Center Restrictions Elements
        var uaCenterToggle  = document.getElementById( 'radm-ua-restrict-center-toggle' );
        var uaCentersWrap   = document.getElementById( 'radm-ua-centers-wrapper' );
        var uaCenterChecks  = document.querySelectorAll( 'input[name="radm_ua_center_check"]' );

        // Create User Modal Elements
        var cuOverlay       = document.getElementById( 'radm-create-user-overlay' );
        var cuOpenBtn       = document.getElementById( 'radm-open-create-user-btn' );
        var cuCloseBtn      = document.getElementById( 'radm-create-user-close' );
        var cuCancelBtn     = document.getElementById( 'radm-create-user-cancel' );
        var cuForm          = document.getElementById( 'radm-create-user-form' );
        var cuRoleSelect    = document.getElementById( 'radm-cu-role' );
        var cuCenterToggle  = document.getElementById( 'radm-cu-restrict-center-toggle' );
        var cuCentersWrap   = document.getElementById( 'radm-cu-centers-wrapper' );
        var cuCenterChecks  = document.querySelectorAll( 'input[name="radm_cu_center_check"]' );

        // Local state
        var allUsersList    = [];
        var allModulesMap   = {};
        var assignableMap   = {};
        var allRolesMap     = {};
        var customRolesMap  = {};

        function getRoleAssignableDefaults( roleKey ) {
            var roleInfo = allRolesMap && allRolesMap[ roleKey ] ? allRolesMap[ roleKey ] : null;
            if ( roleKey === 'administrator' ) {
                return Object.keys( assignableMap );
            }
            if ( roleInfo && Array.isArray( roleInfo.assignable_modules ) ) {
                return roleInfo.assignable_modules.slice();
            }
            if ( roleKey === 'radm_admin' ) {
                return [ 'dashboard', 'registrations_forms', 'gallery', 'whatsapp', 'pages', 'news', 'centers' ];
            }
            if ( roleKey === 'radm_gallery' ) {
                return [ 'dashboard', 'gallery' ];
            }
            if ( roleKey === 'radm_center_admin' ) {
                return [ 'dashboard', 'registrations_forms' ];
            }
            return [ 'dashboard' ];
        }

        function createModuleMultiSelect( cfg ) {
            var state       = [];
            var wrapEl      = document.getElementById( cfg.wrapId );
            var boxEl       = document.getElementById( cfg.boxId );
            var dropdownEl  = document.getElementById( cfg.dropdownId );
            var searchEl    = document.getElementById( cfg.searchId );
            var selectAllEl = document.getElementById( cfg.selectAllId );
            var clearAllEl  = document.getElementById( cfg.clearAllId );
            var checkboxes  = document.querySelectorAll( 'input[name="' + cfg.checkboxName + '"]' );

            function render() {
                if ( !boxEl ) return;
                boxEl.innerHTML = '';
                if ( !state.length ) {
                    boxEl.innerHTML = '<span class="radm-tag-placeholder">Select modules (tick to allow, untick to block)...</span>';
                } else {
                    state.forEach( function ( key ) {
                        var label = ( assignableMap[ key ] && assignableMap[ key ].label )
                            || ( allModulesMap[ key ] && allModulesMap[ key ].label )
                            || key;
                        var tag = document.createElement( 'span' );
                        tag.className = 'radm-tag-pill';
                        tag.dataset.key = key;
                        tag.innerHTML = esc( label ) + '<button type="button" class="radm-tag-remove-btn" title="Remove">&times;</button>';
                        boxEl.appendChild( tag );
                    } );
                }
                checkboxes.forEach( function ( cb ) {
                    cb.checked = ( state.indexOf( cb.value ) !== -1 );
                } );
            }

            function toggle( show ) {
                if ( !dropdownEl ) return;
                if ( typeof show === 'boolean' ) {
                    dropdownEl.style.display = show ? 'block' : 'none';
                } else {
                    var isHidden = ( dropdownEl.style.display === 'none' || !dropdownEl.style.display );
                    dropdownEl.style.display = isHidden ? 'block' : 'none';
                }
                if ( boxEl ) {
                    if ( dropdownEl.style.display === 'block' ) {
                        boxEl.classList.add( 'is-focused' );
                        if ( searchEl ) searchEl.focus();
                    } else {
                        boxEl.classList.remove( 'is-focused' );
                    }
                }
            }

            if ( boxEl ) {
                boxEl.addEventListener( 'click', function ( e ) {
                    var removeBtn = e.target.closest( '.radm-tag-remove-btn' );
                    if ( removeBtn ) {
                        e.stopPropagation();
                        var pill = removeBtn.closest( '.radm-tag-pill' );
                        if ( pill && pill.dataset.key ) {
                            var k = pill.dataset.key;
                            state = state.filter( function ( m ) { return m !== k; } );
                            render();
                        }
                        return;
                    }
                    toggle();
                } );
            }

            document.addEventListener( 'click', function ( e ) {
                if ( wrapEl && !e.target.closest( '#' + cfg.wrapId ) ) {
                    toggle( false );
                }
            } );

            checkboxes.forEach( function ( cb ) {
                cb.addEventListener( 'change', function () {
                    var val = this.value;
                    if ( this.checked ) {
                        if ( state.indexOf( val ) === -1 ) state.push( val );
                    } else {
                        state = state.filter( function ( m ) { return m !== val; } );
                    }
                    render();
                } );
            } );

            if ( searchEl ) {
                searchEl.addEventListener( 'input', function () {
                    var sq = this.value.trim().toLowerCase();
                    dropdownEl.querySelectorAll( '.radm-tag-opt-row' ).forEach( function ( row ) {
                        var title = row.querySelector( '.radm-tag-opt-title' );
                        var text = title ? title.textContent.toLowerCase() : '';
                        row.style.display = ( !sq || text.indexOf( sq ) !== -1 ) ? 'flex' : 'none';
                    } );
                } );
            }

            if ( selectAllEl ) {
                selectAllEl.addEventListener( 'click', function () {
                    state = Object.keys( assignableMap );
                    render();
                } );
            }

            if ( clearAllEl ) {
                clearAllEl.addEventListener( 'click', function () {
                    state = [];
                    render();
                } );
            }

            return {
                getSelected: function () { return state.slice(); },
                setSelected: function ( list ) { state = Array.isArray( list ) ? list.slice() : []; render(); },
                close: function () { toggle( false ); },
                render: render,
            };
        }

        var uaModPicker = createModuleMultiSelect( {
            wrapId:       'radm-ua-mods-multiselect',
            boxId:        'radm-ua-mods-tags-container',
            dropdownId:   'radm-ua-mods-dropdown',
            searchId:     'radm-ua-mods-search',
            selectAllId:  'radm-ua-select-all-mods',
            clearAllId:   'radm-ua-clear-all-mods',
            checkboxName: 'radm_ua_mod_check',
        } );

        var cuModPicker = createModuleMultiSelect( {
            wrapId:       'radm-cu-mods-multiselect',
            boxId:        'radm-cu-mods-tags-container',
            dropdownId:   'radm-cu-mods-dropdown',
            searchId:     'radm-cu-mods-search',
            selectAllId:  'radm-cu-select-all-mods',
            clearAllId:   'radm-cu-clear-all-mods',
            checkboxName: 'radm_cu_mod_check',
        } );

        function syncRoleDropdowns() {
            var roleKeys = Object.keys( allRolesMap );
            if ( !roleKeys.length ) return;

            if ( rolesRoleFilter ) {
                var curVal = rolesRoleFilter.value;
                var optHtml = '<option value="">All Roles</option>';
                roleKeys.forEach( function ( rk ) {
                    optHtml += '<option value="' + esc( rk ) + '">' + esc( allRolesMap[ rk ].name ) + '</option>';
                } );
                rolesRoleFilter.innerHTML = optHtml;
                if ( curVal ) rolesRoleFilter.value = curVal;
            }

            var cuRoleSelect = document.getElementById( 'radm-cu-role' );
            if ( cuRoleSelect && cuRoleSelect.tagName === 'SELECT' ) {
                var curCuVal = cuRoleSelect.value || 'radm_admin';
                var cuOptHtml = '';
                roleKeys.forEach( function ( rk ) {
                    var isSys = allRolesMap[ rk ].is_system ? '(System)' : '(Custom)';
                    cuOptHtml += '<option value="' + esc( rk ) + '">' + esc( allRolesMap[ rk ].name ) + ' ' + isSys + '</option>';
                } );
                cuRoleSelect.innerHTML = cuOptHtml;
                if ( curCuVal ) cuRoleSelect.value = curCuVal;
            }

            if ( uaRoleSelect ) {
                var curUaVal = uaRoleSelect.value;
                var uaOptHtml = '';
                roleKeys.forEach( function ( rk ) {
                    var isSys = allRolesMap[ rk ].is_system ? '(System)' : '(Custom)';
                    uaOptHtml += '<option value="' + esc( rk ) + '">' + esc( allRolesMap[ rk ].name ) + ' ' + isSys + '</option>';
                } );
                uaRoleSelect.innerHTML = uaOptHtml;
                if ( curUaVal ) uaRoleSelect.value = curUaVal;
            }
        }

        function loadStaffUsers() {
            if ( !rolesUsersTbody ) return;
            rolesUsersTbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--radm-text-muted);"><div class="radm-spinner" style="margin:0 auto 10px;"></div>Loading staff users...</td></tr>';

            ajaxPost( 'radm_get_staff_users', {}, function ( res ) {
                if ( !res.success ) {
                    rolesUsersTbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:30px;color:#ef4444;">Failed to load staff users.</td></tr>';
                    return;
                }

                allUsersList   = res.data.users || [];
                allModulesMap  = res.data.all_modules || {};
                assignableMap  = res.data.assignable_modules || {};
                allRolesMap    = res.data.all_roles || {};
                customRolesMap = res.data.custom_roles || {};
                syncRoleDropdowns();
                renderUsersTable();
                renderCustomRolesTable();
            } );
        }

        function renderUsersTable() {
            if ( !rolesUsersTbody ) return;

            var q = ( rolesUsersSearch ? rolesUsersSearch.value.trim().toLowerCase() : '' );
            var r = ( rolesRoleFilter ? rolesRoleFilter.value : '' );

            var filtered = allUsersList.filter( function ( u ) {
                var matchQ = ( !q || u.name.toLowerCase().indexOf( q ) !== -1 || u.email.toLowerCase().indexOf( q ) !== -1 || ( u.username && u.username.toLowerCase().indexOf( q ) !== -1 ) );
                var matchR = ( !r || u.role === r );
                return matchQ && matchR;
            } );

            if ( !filtered.length ) {
                rolesUsersTbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--radm-text-muted);">No staff users match your search criteria.</td></tr>';
                return;
            }

            var html = '';
            filtered.forEach( function ( u, idx ) {
                var initial = ( u.name ? u.name.charAt( 0 ).toUpperCase() : 'U' );
                
                // Role Badge
                var roleClass = 'radm-badge--open';
                if ( u.role === 'administrator' ) roleClass = 'radm-badge--open';
                else if ( u.role === 'radm_admin' ) roleClass = 'radm-badge--pending';
                else if ( u.role === 'radm_gallery' ) roleClass = 'radm-badge--confirmed';
                else if ( u.role === 'radm_center_admin' ) roleClass = 'radm-badge--attended';

                // Modules Tags
                var modsHtml = '';
                if ( u.is_super_admin ) {
                    var totalModCnt = Object.keys( assignableMap ).length || 9;
                    modsHtml = '<span class="radm-tag-pill" style="background:#f0fdf4;color:#166534;border-color:#bbf7d0;">👑 Full Access (All ' + totalModCnt + ' Modules)</span>';
                } else if ( u.module_items && u.module_items.length ) {
                    modsHtml = '<div class="radm-module-tags-list">';
                    u.module_items.forEach( function ( mi ) {
                        modsHtml += '<span class="radm-tag-pill radm-tag-pill--sm">' + esc( mi.label ) + '</span>';
                    } );
                    modsHtml += '</div>';
                } else {
                    modsHtml = '<span style="color:var(--radm-text-muted);font-size:12px;">No modules assigned</span>';
                }

                // Center Scope
                var centerHtml = '';
                if ( u.restrict_center && u.centers && u.centers.length ) {
                    centerHtml = '<span style="font-size:12px;color:#1e293b;font-weight:600;">📍 ' + esc( u.centers.join( ', ' ) ) + '</span>';
                } else {
                    centerHtml = '<span style="font-size:12px;color:var(--radm-text-muted);">All Centers</span>';
                }

                // Actions 3-dots Menu
                var deleteItemHtml = '<button type="button" class="radm-card-menu-item radm-card-menu-item--delete" data-action="delete-user" data-id="' + u.id + '">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>'
                    + ' Delete User'
                    + '</button>';

                html += '<tr data-user-id="' + u.id + '">'
                    + '<td style="text-align:center;color:var(--radm-text-muted);font-weight:500;">' + ( idx + 1 ) + '</td>'
                    + '<td>'
                    + '<div style="display:flex;align-items:center;gap:10px;">'
                    + '<div style="width:34px;height:34px;border-radius:50%;background:#e8f5e9;color:#2E7D32;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0;">' + initial + '</div>'
                    + '<div>'
                    + '<strong style="display:block;color:var(--radm-text);font-size:13.5px;">' + esc( u.name ) + ( u.is_self ? ' <span style="font-size:11px;font-weight:600;color:var(--radm-green-primary);background:#e8f5e9;padding:1px 6px;border-radius:10px;">You</span>' : '' ) + '</strong>'
                    + '<span style="font-size:12px;color:var(--radm-text-muted);">' + esc( u.email ) + ( u.username ? ' &bull; @' + esc( u.username ) : '' ) + '</span>'
                    + '</div>'
                    + '</div>'
                    + '</td>'
                    + '<td><span class="radm-badge ' + roleClass + '">' + esc( u.role_label ) + '</span></td>'
                    + '<td>' + modsHtml + '</td>'
                    + '<td>' + centerHtml + '</td>'
                    + '<td style="text-align:right;">'
                    + '<div class="radm-card-actions-wrap" style="display:inline-block;">'
                    + '<button type="button" class="radm-card-more-btn" title="User Actions">•••</button>'
                    + '<div class="radm-card-dropdown">'
                    + '<button type="button" class="radm-card-menu-item" data-action="edit-user-access" data-id="' + u.id + '">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>'
                    + ' Edit Access</button>'
                    + '<button type="button" class="radm-card-menu-item" data-action="reset-user-pwd" data-id="' + u.id + '">'
                    + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>'
                    + ' Reset Password</button>'
                    + deleteItemHtml
                    + '</div>'
                    + '</div>'
                    + '</td>'
                    + '</tr>';
            } );

            rolesUsersTbody.innerHTML = html;
        }

        // Search & Filter listeners
        if ( rolesUsersSearch ) rolesUsersSearch.addEventListener( 'input', renderUsersTable );
        if ( rolesRoleFilter  ) rolesRoleFilter.addEventListener( 'change', renderUsersTable );

        // Role change auto-defaults (dynamic across system and custom roles)
        function applyRoleDefaults( roleKey, picker, centerToggle, centersWrap, centerChecks ) {
            var roleInfo = allRolesMap && allRolesMap[ roleKey ] ? allRolesMap[ roleKey ] : null;
            picker.setSelected( getRoleAssignableDefaults( roleKey ) );
            if ( centerToggle ) {
                centerToggle.checked = roleKey === 'administrator' ? false : !!( roleInfo && roleInfo.restrict_center );
            }
            if ( centerChecks ) {
                var roleCenters = ( roleInfo && Array.isArray( roleInfo.centers ) ) ? roleInfo.centers : [];
                centerChecks.forEach( function ( ccb ) {
                    ccb.checked = ( roleKey !== 'administrator' ) && roleCenters.indexOf( ccb.value ) !== -1;
                } );
            }
            if ( centersWrap && centerToggle ) {
                centersWrap.style.display = centerToggle.checked ? 'block' : 'none';
            }
        }

        if ( uaRoleSelect ) {
            uaRoleSelect.addEventListener( 'change', function () {
                applyRoleDefaults( this.value, uaModPicker, uaCenterToggle, uaCentersWrap, uaCenterChecks );
            } );
        }

        if ( cuRoleSelect && cuRoleSelect.tagName === 'SELECT' ) {
            cuRoleSelect.addEventListener( 'change', function () {
                applyRoleDefaults( this.value, cuModPicker, cuCenterToggle, cuCentersWrap, cuCenterChecks );
            } );
        }

        // Center toggle listeners
        if ( uaCenterToggle ) {
            uaCenterToggle.addEventListener( 'change', function () {
                if ( uaCentersWrap ) {
                    uaCentersWrap.style.display = this.checked ? 'block' : 'none';
                }
            } );
        }
        if ( cuCenterToggle ) {
            cuCenterToggle.addEventListener( 'change', function () {
                if ( cuCentersWrap ) {
                    cuCentersWrap.style.display = this.checked ? 'block' : 'none';
                }
            } );
        }

        // ── Open User Access Modal ──────────────────────────────────────
        function openUserAccessModal( userId ) {
            var user = allUsersList.find( function ( u ) { return u.id === parseInt( userId, 10 ); } );
            if ( !user || !uaOverlay ) return;

            if ( uaUserIdInput ) uaUserIdInput.value = user.id;
            if ( uaTitle ) uaTitle.textContent = 'Edit Module Access: ' + user.name;
            if ( uaSubtitle ) uaSubtitle.textContent = user.email;
            if ( uaRoleSelect ) uaRoleSelect.value = user.role;

            if ( uaModalDeleteBtn ) {
                uaModalDeleteBtn.dataset.id = user.id;
                uaModalDeleteBtn.style.display = user.is_self ? 'none' : 'inline-flex';
            }

            uaModPicker.setSelected( Array.isArray( user.modules ) ? user.modules : [] );

            // Center Restrictions
            var isRestricted = !!user.restrict_center;
            if ( uaCenterToggle ) uaCenterToggle.checked = isRestricted;
            if ( uaCentersWrap ) uaCentersWrap.style.display = isRestricted ? 'block' : 'none';

            var assignedCenters = user.centers || [];
            if ( uaCenterChecks ) {
                uaCenterChecks.forEach( function ( ccb ) {
                    ccb.checked = ( assignedCenters.indexOf( ccb.value ) !== -1 );
                } );
            }

            uaModPicker.close();
            uaOverlay.setAttribute( 'aria-hidden', 'false' );
            uaOverlay.classList.add( 'radm-modal-open' );
        }

        function closeUserAccessModal() {
            if ( !uaOverlay ) return;
            uaOverlay.classList.remove( 'radm-modal-open' );
            uaOverlay.setAttribute( 'aria-hidden', 'true' );
            uaModPicker.close();
        }

        if ( uaModalClose ) uaModalClose.addEventListener( 'click', closeUserAccessModal );
        if ( uaModalCancel ) uaModalCancel.addEventListener( 'click', closeUserAccessModal );
        if ( uaModalDeleteBtn ) {
            uaModalDeleteBtn.addEventListener( 'click', function () {
                var uid = this.dataset.id;
                closeUserAccessModal();
                if ( uid ) openDeleteUserModal( uid );
            } );
        }

        // ── Delete Staff User Confirmation Modal ────────────────────────
        var delUserOverlay    = document.getElementById( 'radm-delete-user-overlay' );
        var delUserCloseBtn   = document.getElementById( 'radm-del-user-close' );
        var delUserCancelBtn  = document.getElementById( 'radm-del-user-cancel-btn' );
        var delUserConfirmBtn = document.getElementById( 'radm-del-user-confirm-btn' );
        var delUserNameEl     = document.getElementById( 'radm-del-user-name' );
        var pendingDelUserId  = null;

        function openDeleteUserModal( userId ) {
            var user = allUsersList.find( function ( u ) { return u.id === parseInt( userId, 10 ); } );
            if ( !user || !delUserOverlay ) return;

            if ( user.is_self ) {
                radmToast( 'You cannot delete your own logged-in Super Admin account.', 'warning' );
                return;
            }

            pendingDelUserId = user.id;
            if ( delUserNameEl ) delUserNameEl.textContent = user.name + ' (' + user.email + ')';

            delUserOverlay.setAttribute( 'aria-hidden', 'false' );
            delUserOverlay.classList.add( 'radm-modal-open' );
        }

        function closeDeleteUserModal() {
            if ( !delUserOverlay ) return;
            delUserOverlay.classList.remove( 'radm-modal-open' );
            delUserOverlay.setAttribute( 'aria-hidden', 'true' );
            pendingDelUserId = null;
        }

        if ( delUserCloseBtn ) delUserCloseBtn.addEventListener( 'click', closeDeleteUserModal );
        if ( delUserCancelBtn ) delUserCancelBtn.addEventListener( 'click', closeDeleteUserModal );
        if ( delUserOverlay ) {
            delUserOverlay.addEventListener( 'click', function ( e ) {
                if ( e.target === delUserOverlay ) closeDeleteUserModal();
            } );
        }

        if ( delUserConfirmBtn ) {
            delUserConfirmBtn.addEventListener( 'click', function () {
                if ( !pendingDelUserId ) return;
                var uid = pendingDelUserId;

                setLoading( delUserConfirmBtn, true );
                ajaxPost( 'radm_delete_staff_user', { user_id: uid }, function ( res ) {
                    setLoading( delUserConfirmBtn, false );
                    closeDeleteUserModal();

                    if ( res.success ) {
                        radmToast( res.data.message || 'Staff user deleted successfully.', 'success' );
                        var tr = document.querySelector( 'tr[data-user-id="' + uid + '"]' );
                        if ( tr ) {
                            tr.style.transition = 'opacity 0.25s, transform 0.25s';
                            tr.style.opacity = '0';
                            tr.style.transform = 'scale(0.96)';
                            setTimeout( function () {
                                loadStaffUsers();
                            }, 280 );
                        } else {
                            loadStaffUsers();
                        }
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to delete user.', 'error' );
                    }
                } );
            } );
        }

        // ── 3-Dots Kebab & Actions Click Delegation ─────────────────────
        function closeAllRolesCardDropdowns() {
            document.querySelectorAll( '.radm-roles-table .radm-card-dropdown.is-open' ).forEach( function ( d ) {
                d.classList.remove( 'is-open' );
                d.style.position = '';
                d.style.top = '';
                d.style.left = '';
                d.style.right = '';
                d.style.zIndex = '';
            } );
            document.querySelectorAll( '.radm-roles-table .radm-card-more-btn.is-active' ).forEach( function ( b ) { b.classList.remove( 'is-active' ); } );
        }

        document.addEventListener( 'click', function ( e ) {
            var moreBtn = e.target.closest( '.radm-roles-table .radm-card-more-btn' );
            if ( moreBtn ) {
                e.stopPropagation();
                var menu = moreBtn.nextElementSibling;
                var isOpen = menu && menu.classList.contains( 'is-open' );
                closeAllRolesCardDropdowns();
                if ( menu && !isOpen ) {
                    menu.classList.add( 'is-open' );
                    moreBtn.classList.add( 'is-active' );
                    var rect = moreBtn.getBoundingClientRect();
                    var estH = menu.offsetHeight || 120;
                    var estW = menu.offsetWidth || 170;
                    menu.style.position = 'fixed';
                    menu.style.zIndex   = '99999';
                    var spaceBelow = window.innerHeight - rect.bottom;
                    if ( spaceBelow < estH + 12 && rect.top > estH + 12 ) {
                        menu.style.top = Math.max( 10, rect.top - estH - 6 ) + 'px';
                    } else {
                        menu.style.top = Math.min( window.innerHeight - estH - 10, rect.bottom + 6 ) + 'px';
                    }
                    menu.style.left  = Math.max( 10, Math.min( rect.right - estW, window.innerWidth - estW - 10 ) ) + 'px';
                    menu.style.right = 'auto';
                }
                return;
            }

            if ( !e.target.closest( '.radm-roles-table .radm-card-dropdown' ) ) {
                closeAllRolesCardDropdowns();
            }

            // Edit User Access inside dropdown
            var editBtn = e.target.closest( '[data-action="edit-user-access"]' );
            if ( editBtn ) {
                closeAllRolesCardDropdowns();
                var uid = editBtn.dataset.id;
                if ( uid ) openUserAccessModal( uid );
                return;
            }

            // Reset User Password inside dropdown
            var rpBtn = e.target.closest( '[data-action="reset-user-pwd"]' );
            if ( rpBtn ) {
                closeAllRolesCardDropdowns();
                var rpUid = rpBtn.dataset.id;
                if ( rpUid ) openResetPwdModal( rpUid );
                return;
            }

            // Delete User inside dropdown
            var delBtn = e.target.closest( '[data-action="delete-user"]' );
            if ( delBtn ) {
                closeAllRolesCardDropdowns();
                var dUid = delBtn.dataset.id;
                if ( dUid ) openDeleteUserModal( dUid );
                return;
            }
        } );

        // ── Save User Access Form Submission ────────────────────────────
        if ( uaForm ) {
            uaForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();

                var uid = uaUserIdInput ? parseInt( uaUserIdInput.value, 10 ) : 0;
                if ( !uid ) return;

                var centers = [];
                if ( uaCenterChecks ) {
                    uaCenterChecks.forEach( function ( ccb ) {
                        if ( ccb.checked ) centers.push( ccb.value );
                    } );
                }

                var payload = {
                    user_id: uid,
                    role: uaRoleSelect ? uaRoleSelect.value : '',
                    modules: JSON.stringify( uaModPicker.getSelected() ),
                    restrict_center: ( uaCenterToggle && uaCenterToggle.checked ) ? 1 : 0,
                    centers: JSON.stringify( centers )
                };

                if ( uaSaveBtn ) {
                    uaSaveBtn.disabled = true;
                    if ( uaSaveText ) uaSaveText.textContent = 'Saving...';
                }

                ajaxPost( 'radm_save_user_access', payload, function ( res ) {
                    if ( uaSaveBtn ) {
                        uaSaveBtn.disabled = false;
                        if ( uaSaveText ) uaSaveText.textContent = 'Save Access Permissions';
                    }

                    if ( res.success ) {
                        radmToast( res.data.message || 'Access permissions updated successfully!', 'success' );
                        closeUserAccessModal();
                        loadStaffUsers();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to update access.', 'error' );
                    }
                } );
            } );
        }

        // ── Create Staff User Modal Logic ───────────────────────────────
        function openCreateUserModal() {
            if ( !cuOverlay ) return;
            if ( cuForm ) cuForm.reset();
            cuModPicker.setSelected( [] );
            if ( cuCenterToggle ) cuCenterToggle.checked = false;
            if ( cuCentersWrap ) cuCentersWrap.style.display = 'none';
            if ( cuCenterChecks ) {
                cuCenterChecks.forEach( function ( ccb ) { ccb.checked = false; } );
            }
            cuModPicker.close();
            cuOverlay.setAttribute( 'aria-hidden', 'false' );
            cuOverlay.classList.add( 'radm-modal-open' );
            var nameInput = document.getElementById( 'radm-cu-name' );
            if ( nameInput ) nameInput.focus();
        }

        function closeCreateUserModal() {
            if ( !cuOverlay ) return;
            cuOverlay.classList.remove( 'radm-modal-open' );
            cuOverlay.setAttribute( 'aria-hidden', 'true' );
            cuModPicker.close();
        }

        if ( cuOpenBtn ) cuOpenBtn.addEventListener( 'click', openCreateUserModal );
        if ( cuCloseBtn ) cuCloseBtn.addEventListener( 'click', closeCreateUserModal );
        if ( cuCancelBtn ) cuCancelBtn.addEventListener( 'click', closeCreateUserModal );

        if ( cuForm ) {
            cuForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();

                var nameEl  = document.getElementById( 'radm-cu-name' );
                var emailEl = document.getElementById( 'radm-cu-email' );
                var userEl  = document.getElementById( 'radm-cu-username' );
                var passEl  = document.getElementById( 'radm-cu-password' );
                var roleEl  = document.getElementById( 'radm-cu-role' );

                var cuCenters = [];
                if ( cuCenterChecks ) {
                    cuCenterChecks.forEach( function ( ccb ) {
                        if ( ccb.checked ) cuCenters.push( ccb.value );
                    } );
                }
                var cuMods = cuModPicker.getSelected();
                if ( !cuMods.length && ( !roleEl || roleEl.value !== 'administrator' ) ) {
                    radmToast( 'Please select at least one accessible module.', 'warning' );
                    return;
                }

                var payload = {
                    name:            nameEl ? nameEl.value.trim() : '',
                    email:           emailEl ? emailEl.value.trim() : '',
                    username:        userEl ? userEl.value.trim() : '',
                    password:        passEl ? passEl.value : '',
                    role:            roleEl ? roleEl.value : 'radm_admin',
                    modules:         JSON.stringify( cuMods ),
                    restrict_center: ( cuCenterToggle && cuCenterToggle.checked ) ? 1 : 0,
                    centers:         JSON.stringify( cuCenters ),
                };

                if ( /\s/.test( payload.username ) ) {
                    radmToast( 'Username cannot contain spaces.', 'error' );
                    return;
                }
                if ( payload.password.length < 6 ) {
                    radmToast( 'Password must be at least 6 characters.', 'error' );
                    return;
                }

                var submitBtn = document.getElementById( 'radm-create-user-submit' );
                if ( submitBtn ) submitBtn.disabled = true;

                ajaxPost( 'radm_create_staff_user', payload, function ( res ) {
                    if ( submitBtn ) submitBtn.disabled = false;
                    if ( res.success ) {
                        radmToast( res.data.message || 'Staff user created successfully!', 'success' );
                        closeCreateUserModal();
                        loadStaffUsers();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to create user.', 'error' );
                    }
                } );
            } );
        }

        // ── Reset User Password Modal Logic (Super Admin) ──────────────
        var rpOverlay    = document.getElementById( 'radm-reset-password-overlay' );
        var rpCloseBtn   = document.getElementById( 'radm-reset-pwd-close' );
        var rpCancelBtn  = document.getElementById( 'radm-reset-pwd-cancel' );
        var rpForm       = document.getElementById( 'radm-reset-password-form' );
        var rpUserIdIn   = document.getElementById( 'radm-rp-user-id' );
        var rpUserNameEl = document.getElementById( 'radm-rp-user-name' );
        var rpUserEmailEl= document.getElementById( 'radm-rp-user-email' );
        var rpUserInitEl = document.getElementById( 'radm-rp-user-initial' );
        var rpNewPassIn  = document.getElementById( 'radm-rp-new-password' );
        var rpConfPassIn = document.getElementById( 'radm-rp-confirm-password' );
        var rpGenBtn     = document.getElementById( 'radm-rp-generate-btn' );
        var rpSubmitBtn  = document.getElementById( 'radm-reset-pwd-submit' );
        var rpSubmitText = document.getElementById( 'radm-reset-pwd-submit-text' );

        function openResetPwdModal( userId ) {
            var user = allUsersList.find( function ( u ) { return u.id === parseInt( userId, 10 ); } );
            if ( !user || !rpOverlay ) return;

            if ( rpUserIdIn ) rpUserIdIn.value = user.id;
            if ( rpUserNameEl ) rpUserNameEl.textContent = user.name;
            if ( rpUserEmailEl ) rpUserEmailEl.textContent = user.email;
            if ( rpUserInitEl ) rpUserInitEl.textContent = user.name ? user.name.charAt( 0 ).toUpperCase() : 'U';
            if ( rpNewPassIn ) rpNewPassIn.value = '';
            if ( rpConfPassIn ) rpConfPassIn.value = '';

            rpOverlay.setAttribute( 'aria-hidden', 'false' );
            rpOverlay.classList.add( 'radm-modal-open' );
            if ( rpNewPassIn ) rpNewPassIn.focus();
        }

        function closeResetPwdModal() {
            if ( !rpOverlay ) return;
            rpOverlay.classList.remove( 'radm-modal-open' );
            rpOverlay.setAttribute( 'aria-hidden', 'true' );
        }

        if ( rpCloseBtn ) rpCloseBtn.addEventListener( 'click', closeResetPwdModal );
        if ( rpCancelBtn ) rpCancelBtn.addEventListener( 'click', closeResetPwdModal );

        if ( rpGenBtn ) {
            rpGenBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*';
                var pass = '';
                for ( var i = 0; i < 12; i++ ) {
                    pass += chars.charAt( Math.floor( Math.random() * chars.length ) );
                }
                if ( rpNewPassIn ) {
                    rpNewPassIn.value = pass;
                    rpNewPassIn.type = 'text';
                }
                if ( rpConfPassIn ) {
                    rpConfPassIn.value = pass;
                    rpConfPassIn.type = 'text';
                }
                radmToast( 'Strong password generated!', 'info' );
            } );
        }

        if ( rpForm ) {
            rpForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();
                var uid = rpUserIdIn ? parseInt( rpUserIdIn.value, 10 ) : 0;
                var nPass = rpNewPassIn ? rpNewPassIn.value : '';
                var cPass = rpConfPassIn ? rpConfPassIn.value : '';

                if ( !uid || !nPass || !cPass ) {
                    radmToast( 'All password fields are compulsory.', 'warning' );
                    return;
                }

                if ( nPass.length < 6 ) {
                    radmToast( 'Password must be at least 6 characters long.', 'warning' );
                    return;
                }

                if ( nPass !== cPass ) {
                    radmToast( 'Password and confirmation do not match.', 'error' );
                    return;
                }

                if ( rpSubmitBtn ) rpSubmitBtn.disabled = true;
                if ( rpSubmitText ) rpSubmitText.textContent = 'Resetting...';

                ajaxPost( 'radm_admin_reset_user_password', {
                    user_id: uid,
                    new_password: nPass,
                    confirm_password: cPass
                }, function ( res ) {
                    if ( rpSubmitBtn ) rpSubmitBtn.disabled = false;
                    if ( rpSubmitText ) rpSubmitText.textContent = 'Reset Password';

                    if ( res.success ) {
                        radmToast( res.data.message || 'Password reset successfully!', 'success' );
                        closeResetPwdModal();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to reset password.', 'error' );
                    }
                } );
            } );
        }

        // ── Sub-tabs Switching Logic ────────────────────────────────────
        var tabBtnStaffUsers   = document.getElementById( 'radm-tab-staff-users' );
        var tabBtnCustomRoles  = document.getElementById( 'radm-tab-custom-roles' );
        var tabPaneStaffUsers  = document.getElementById( 'radm-tab-pane-staff-users' );
        var tabPaneCustomRoles = document.getElementById( 'radm-tab-pane-custom-roles' );

        function switchRolesTab( tabKey ) {
            if ( tabKey === 'custom-roles' ) {
                if ( tabBtnCustomRoles ) {
                    tabBtnCustomRoles.classList.add( 'is-active' );
                    tabBtnCustomRoles.style.background = '#e8f5e9';
                    tabBtnCustomRoles.style.color = '#2E7D32';
                    tabBtnCustomRoles.style.border = 'none';
                }
                if ( tabBtnStaffUsers ) {
                    tabBtnStaffUsers.classList.remove( 'is-active' );
                    tabBtnStaffUsers.style.background = '#fff';
                    tabBtnStaffUsers.style.color = 'var(--radm-text)';
                    tabBtnStaffUsers.style.border = '1px solid var(--radm-border)';
                }
                if ( tabPaneStaffUsers ) tabPaneStaffUsers.style.display = 'none';
                if ( tabPaneCustomRoles ) tabPaneCustomRoles.style.display = 'block';
            } else {
                if ( tabBtnStaffUsers ) {
                    tabBtnStaffUsers.classList.add( 'is-active' );
                    tabBtnStaffUsers.style.background = '#e8f5e9';
                    tabBtnStaffUsers.style.color = '#2E7D32';
                    tabBtnStaffUsers.style.border = 'none';
                }
                if ( tabBtnCustomRoles ) {
                    tabBtnCustomRoles.classList.remove( 'is-active' );
                    tabBtnCustomRoles.style.background = '#fff';
                    tabBtnCustomRoles.style.color = 'var(--radm-text)';
                    tabBtnCustomRoles.style.border = '1px solid var(--radm-border)';
                }
                if ( tabPaneStaffUsers ) tabPaneStaffUsers.style.display = 'block';
                if ( tabPaneCustomRoles ) tabPaneCustomRoles.style.display = 'none';
            }
        }

        if ( tabBtnStaffUsers ) {
            tabBtnStaffUsers.addEventListener( 'click', function () { switchRolesTab( 'staff-users' ); } );
        }
        if ( tabBtnCustomRoles ) {
            tabBtnCustomRoles.addEventListener( 'click', function () { switchRolesTab( 'custom-roles' ); } );
        }

        // ── Custom Roles Table Rendering & Management ───────────────────
        var rolesListTbody = document.getElementById( 'radm-roles-list-tbody' );

        function renderCustomRolesTable() {
            if ( !rolesListTbody ) return;
            var roleKeys = Object.keys( allRolesMap );
            if ( !roleKeys.length ) {
                rolesListTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--radm-text-muted);">No roles configured.</td></tr>';
                return;
            }

            var html = '';
            roleKeys.forEach( function ( rKey, idx ) {
                var rInfo = allRolesMap[ rKey ];
                var isSystem = !!rInfo.is_system;

                // User count
                var userCount = allUsersList.filter( function ( u ) { return u.role === rKey; } ).length;

                // Modules Tags
                var modTags = '';
                var rModList = Array.isArray( rInfo.assignable_modules ) ? rInfo.assignable_modules : ( rInfo.modules || [] );
                if ( rKey === 'administrator' ) {
                    var totalModCntR = Object.keys( assignableMap ).length || 9;
                    modTags = '<span class="radm-tag-pill" style="background:#f0fdf4;color:#166534;border-color:#bbf7d0;">👑 Full Access (All ' + totalModCntR + ' Modules)</span>';
                } else if ( rModList.length ) {
                    modTags = '<div class="radm-module-tags-list">';
                    rModList.forEach( function ( mk ) {
                        var mLabel = ( assignableMap[ mk ] && assignableMap[ mk ].label )
                            || ( allModulesMap[ mk ] && allModulesMap[ mk ].label )
                            || mk;
                        modTags += '<span class="radm-tag-pill radm-tag-pill--sm">' + esc( mLabel ) + '</span>';
                    } );
                    modTags += '</div>';
                } else {
                    modTags = '<span style="color:var(--radm-text-muted);font-size:12px;">No modules</span>';
                }

                // Scope
                var scopeText = '';
                if ( rInfo.restrict_center && rInfo.centers && rInfo.centers.length ) {
                    scopeText = '<span style="font-size:12px;color:#1e293b;font-weight:600;">📍 ' + esc( rInfo.centers.join( ', ' ) ) + '</span>';
                } else {
                    scopeText = '<span style="font-size:12px;color:var(--radm-text-muted);">All Centers</span>';
                }

                // Action
                var actionHtml = '';
                if ( isSystem ) {
                    actionHtml = '<span class="radm-badge radm-badge--draft" style="font-size:11px;background:#f1f5f9;color:#64748b;border-color:#e2e8f0;">System Protected</span>';
                } else {
                    actionHtml = '<button type="button" class="radm-btn radm-btn-danger radm-btn--sm" data-action="delete-custom-role" data-slug="' + esc( rKey ) + '" data-name="' + esc( rInfo.name ) + '" style="background:#fee2e2;color:#dc2626;border-color:#fecaca;padding:4px 10px;font-size:12px;">'
                        + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13" style="vertical-align:middle;margin-right:2px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>'
                        + ' Delete</button>';
                }

                html += '<tr>'
                    + '<td style="text-align:center;color:var(--radm-text-muted);font-weight:500;">' + ( idx + 1 ) + '</td>'
                    + '<td><strong style="color:var(--radm-text);font-size:13.5px;">' + esc( rInfo.name ) + '</strong></td>'
                    + '<td><code style="font-size:12px;background:#f8fafc;padding:2px 6px;border-radius:4px;border:1px solid #e2e8f0;">' + esc( rKey ) + '</code></td>'
                    + '<td>' + modTags + '</td>'
                    + '<td>' + scopeText + '</td>'
                    + '<td style="text-align:center;"><span class="radm-badge radm-badge--open" style="font-weight:700;">' + userCount + '</span></td>'
                    + '<td style="text-align:right;">' + actionHtml + '</td>'
                    + '</tr>';
            } );

            rolesListTbody.innerHTML = html;
        }

        // Delete Custom Role delegation
        if ( rolesListTbody ) {
            rolesListTbody.addEventListener( 'click', function ( e ) {
                var delRoleBtn = e.target.closest( '[data-action="delete-custom-role"]' );
                if ( delRoleBtn ) {
                    var rSlug = delRoleBtn.getAttribute( 'data-slug' );
                    var rName = delRoleBtn.getAttribute( 'data-name' );
                    if ( !rSlug ) return;

                    if ( !confirm( 'Are you sure you want to delete custom role "' + rName + '"?\n\nAny users currently assigned this role will be reassigned to Subscriber.' ) ) {
                        return;
                    }

                    delRoleBtn.disabled = true;
                    ajaxPost( 'radm_delete_custom_role', { role_slug: rSlug }, function ( res ) {
                        if ( res.success ) {
                            radmToast( res.data.message || 'Custom role deleted successfully.', 'success' );
                            loadStaffUsers();
                        } else {
                            delRoleBtn.disabled = false;
                            radmToast( ( res.data && res.data.message ) || 'Failed to delete custom role.', 'error' );
                        }
                    } );
                }
            } );
        }

        // ── Create Custom Role Modal Logic ──────────────────────────────
        var crOverlay     = document.getElementById( 'radm-create-role-overlay' );
        var crOpenBtn     = document.getElementById( 'radm-open-create-role-btn' );
        var crCloseBtn    = document.getElementById( 'radm-create-role-close' );
        var crCancelBtn   = document.getElementById( 'radm-create-role-cancel' );
        var crForm        = document.getElementById( 'radm-create-role-form' );
        var crNameIn      = document.getElementById( 'radm-cr-name' );
        var crSlugIn      = document.getElementById( 'radm-cr-slug' );
        var crSelectAllBtn= document.getElementById( 'radm-cr-select-all-mods' );
        var crClearAllBtn = document.getElementById( 'radm-cr-clear-all-mods' );
        var crModChecks   = document.querySelectorAll( 'input[name="radm_cr_mod_check"]' );
        var crCenterToggle= document.getElementById( 'radm-cr-restrict-center-toggle' );
        var crCentersWrap = document.getElementById( 'radm-cr-centers-wrapper' );
        var crCenterChecks= document.querySelectorAll( 'input[name="radm_cr_center_check"]' );
        var crSubmitBtn   = document.getElementById( 'radm-create-role-submit' );
        var crSubmitText  = document.getElementById( 'radm-create-role-submit-text' );

        function openCreateRoleModal() {
            if ( !crOverlay ) return;
            if ( crForm ) crForm.reset();
            if ( crCentersWrap ) crCentersWrap.style.display = 'none';
            if ( crModChecks ) {
                crModChecks.forEach( function ( cb ) {
                    cb.checked = ( cb.value === 'dashboard' );
                } );
            }
            crOverlay.setAttribute( 'aria-hidden', 'false' );
            crOverlay.classList.add( 'radm-modal-open' );
            if ( crNameIn ) crNameIn.focus();
        }

        function closeCreateRoleModal() {
            if ( !crOverlay ) return;
            crOverlay.classList.remove( 'radm-modal-open' );
            crOverlay.setAttribute( 'aria-hidden', 'true' );
        }

        if ( crOpenBtn ) crOpenBtn.addEventListener( 'click', openCreateRoleModal );
        if ( crCloseBtn ) crCloseBtn.addEventListener( 'click', closeCreateRoleModal );
        if ( crCancelBtn ) crCancelBtn.addEventListener( 'click', closeCreateRoleModal );

        if ( crSelectAllBtn ) {
            crSelectAllBtn.addEventListener( 'click', function () {
                if ( crModChecks ) crModChecks.forEach( function ( cb ) { cb.checked = true; } );
            } );
        }
        if ( crClearAllBtn ) {
            crClearAllBtn.addEventListener( 'click', function () {
                if ( crModChecks ) crModChecks.forEach( function ( cb ) { cb.checked = false; } );
            } );
        }

        if ( crCenterToggle ) {
            crCenterToggle.addEventListener( 'change', function () {
                if ( crCentersWrap ) crCentersWrap.style.display = this.checked ? 'block' : 'none';
            } );
        }

        if ( crForm ) {
            crForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();
                var rName = crNameIn ? crNameIn.value.trim() : '';
                var rSlug = crSlugIn ? crSlugIn.value.trim() : '';

                if ( !rName ) {
                    radmToast( 'Role Display Name is compulsory.', 'warning' );
                    return;
                }

                var selectedMods = [];
                if ( crModChecks ) {
                    crModChecks.forEach( function ( cb ) {
                        if ( cb.checked ) selectedMods.push( cb.value );
                    } );
                }

                if ( !selectedMods.length ) {
                    radmToast( 'Please select at least one module access right.', 'warning' );
                    return;
                }

                var selectedCenters = [];
                if ( crCenterChecks ) {
                    crCenterChecks.forEach( function ( ccb ) {
                        if ( ccb.checked ) selectedCenters.push( ccb.value );
                    } );
                }

                if ( crSubmitBtn ) crSubmitBtn.disabled = true;
                if ( crSubmitText ) crSubmitText.textContent = 'Creating...';

                ajaxPost( 'radm_create_custom_role', {
                    role_name: rName,
                    role_slug: rSlug,
                    modules: JSON.stringify( selectedMods ),
                    restrict_center: ( crCenterToggle && crCenterToggle.checked ) ? 1 : 0,
                    centers: JSON.stringify( selectedCenters )
                }, function ( res ) {
                    if ( crSubmitBtn ) crSubmitBtn.disabled = false;
                    if ( crSubmitText ) crSubmitText.textContent = 'Create Role';

                    if ( res.success ) {
                        radmToast( res.data.message || 'Custom role created successfully!', 'success' );
                        closeCreateRoleModal();
                        loadStaffUsers();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to create custom role.', 'error' );
                    }
                } );
            } );
        }

        // Initialize Load
        loadStaffUsers();

    } // end radm-roles

    /* ═══════════════════════════════════════════════════════════════════
       SETTINGS PAGE (ORGANIZATION SETTINGS ONLY)
       ═══════════════════════════════════════════════════════════════════ */
    if ( curPage === 'radm-settings' || document.getElementById( 'radm-org-settings-form' ) ) {

        // Organization Settings Form
        var orgForm        = document.getElementById( 'radm-org-settings-form' );
        var orgNameInput   = document.getElementById( 'radm-org-name' );
        var orgLogoInput   = document.getElementById( 'radm-org-logo-url' );
        var orgLogoImg     = document.getElementById( 'radm-logo-img-preview' );
        var changeLogoBtn  = document.getElementById( 'radm-change-logo-btn' );
        var contactEmailIn = document.getElementById( 'radm-contact-email' );
        var saveOrgBtn     = document.getElementById( 'radm-save-org-btn' );
        var saveOrgText    = document.getElementById( 'radm-save-org-text' );

        // In-Portal Media Picker for Logo
        if ( changeLogoBtn ) {
            changeLogoBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                window.radmOpenDbMediaPicker(
                    'radm-org-logo-url',
                    null,
                    null,
                    null,
                    function ( attachment ) {
                        if ( attachment && attachment.url ) {
                            if ( orgLogoInput ) orgLogoInput.value = attachment.url;
                            if ( orgLogoImg ) orgLogoImg.src = attachment.url;
                            radmToast( 'Logo selected. Click "Save Changes" to apply.', 'success' );
                        }
                    }
                );
            } );
        }

        // Save Org Settings Submission
        if ( orgForm ) {
            orgForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();

                var payload = {
                    org_name:      orgNameInput ? orgNameInput.value.trim() : '',
                    org_logo:      orgLogoInput ? orgLogoInput.value.trim() : '',
                    contact_email: contactEmailIn ? contactEmailIn.value.trim() : '',
                };

                if ( saveOrgBtn ) {
                    saveOrgBtn.disabled = true;
                    if ( saveOrgText ) saveOrgText.textContent = 'Saving...';
                }

                ajaxPost( 'radm_save_org_settings', payload, function ( res ) {
                    if ( saveOrgBtn ) {
                        saveOrgBtn.disabled = false;
                        if ( saveOrgText ) saveOrgText.textContent = 'Save Changes';
                    }

                    if ( res.success ) {
                        radmToast( res.data.message || 'Organization settings saved successfully!', 'success' );
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to save settings.', 'error' );
                    }
                } );
            } );
        }

    } // end radm-settings

    /* ── Show / Hide Password Toggle ──────────────────────────────────── */
    document.addEventListener( 'click', function ( e ) {
        var toggleBtn = e.target.closest( '.radm-pwd-toggle-btn' );
        if ( toggleBtn ) {
            e.preventDefault();
            var targetId = toggleBtn.getAttribute( 'data-target' );
            var input = targetId ? document.getElementById( targetId ) : null;
            if ( input ) {
                var isPass = input.type === 'password';
                input.type = isPass ? 'text' : 'password';
                toggleBtn.style.color = isPass ? 'var(--radm-green-primary)' : 'var(--radm-text-muted)';
            }
        }
    } );

    /* ── ESC closes any modal ─────────────────────────────────────────── */
    document.addEventListener( 'keydown', function ( e ) {
        if ( e.key === 'Escape' ) {
            if ( typeof closeParticipantModal === 'function' ) closeParticipantModal();
            if ( typeof closeDelModal === 'function' ) closeDelModal();
            if ( typeof closeEditEventModal === 'function' ) closeEditEventModal();
            if ( typeof closeGalleryModal === 'function' ) closeGalleryModal();
            if ( typeof closeGalleryDeleteModal === 'function' ) closeGalleryDeleteModal();
            if ( typeof closeWizardModal === 'function' ) closeWizardModal();
            if ( typeof closeViewModal === 'function' ) closeViewModal();
            if ( typeof closeDeleteModal === 'function' ) closeDeleteModal();
            if ( typeof closeUserAccessModal === 'function' ) closeUserAccessModal();
            if ( typeof closeDeleteUserModal === 'function' ) closeDeleteUserModal();
            if ( typeof closeCreateUserModal === 'function' ) closeCreateUserModal();
            if ( typeof closeResetPwdModal === 'function' ) closeResetPwdModal();
            if ( typeof closeCreateRoleModal === 'function' ) closeCreateRoleModal();
            if ( typeof radmCloseMediaPickerModal === 'function' ) radmCloseMediaPickerModal();
            if ( typeof radmDismissOrphanModal === 'function' ) radmDismissOrphanModal();
        }
    } );

    /* ══════════════════════════════════════════════════════════════════════════
       UNIVERSAL IN-PORTAL MEDIA PICKER & ORPHAN DELETION CONTROLLER
       ══════════════════════════════════════════════════════════════════════════ */
    window.radmMediaPickerState = {
        targetUrlId: null,
        targetAttId: null,
        targetPrevId: null,
        targetOldAttId: null,
        onSelectCallback: null,
        selectedItem: null,
        selectedItems: [],
        multiple: false,
        items: [],
        page: 1,
        search: ''
    };

    window.radmOrphanState = {
        attachmentId: 0,
        filename: '',
        onComplete: null
    };

    window.radmOpenDbMediaPicker = function(urlInputId, attInputId, previewId, oldAttInputId, onSelectCallback, options) {
        var isMultiple = !!(options && options.multiple);
        window.radmMediaPickerState.targetUrlId       = urlInputId;
        window.radmMediaPickerState.targetAttId       = attInputId;
        window.radmMediaPickerState.targetPrevId      = previewId;
        window.radmMediaPickerState.targetOldAttId    = oldAttInputId;
        window.radmMediaPickerState.onSelectCallback  = onSelectCallback || null;
        window.radmMediaPickerState.selectedItem      = null;
        window.radmMediaPickerState.selectedItems     = [];
        window.radmMediaPickerState.multiple          = isMultiple;

        var modal = document.getElementById('radm-db-media-picker-modal');
        if (!modal) return;

        var selectBtn = document.getElementById('radm-media-picker-select-btn');
        if (selectBtn) {
            selectBtn.disabled = true;
            selectBtn.textContent = isMultiple ? 'Add Selected Photos' : 'Use Selected Image';
        }

        var infoEl = document.getElementById('radm-media-picker-info');
        if (infoEl) infoEl.innerHTML = isMultiple ? '<span>Click one or more images to select</span>' : '<span>Click an image to select</span>';

        modal.classList.add('radm-modal-open');
        modal.setAttribute('aria-hidden', 'false');

        radmLoadDbMediaItems('');
    };

    window.radmCloseMediaPickerModal = function() {
        var modal = document.getElementById('radm-db-media-picker-modal');
        if (modal) {
            modal.classList.remove('radm-modal-open');
            modal.setAttribute('aria-hidden', 'true');
        }
    };

    window.radmTriggerPickerUpload = function() {
        var fileIn = document.getElementById('radm-universal-file-input');
        if (fileIn) {
            fileIn.value = '';
            fileIn.click();
        }
    };

    window.radmUploadFromLocal = function(urlInputId, attInputId, previewId, oldAttInputId, onSelectCallback) {
        window.radmMediaPickerState.targetUrlId       = urlInputId;
        window.radmMediaPickerState.targetAttId       = attInputId;
        window.radmMediaPickerState.targetPrevId      = previewId;
        window.radmMediaPickerState.targetOldAttId    = oldAttInputId;
        window.radmMediaPickerState.onSelectCallback  = onSelectCallback || null;

        var fileIn = document.getElementById('radm-universal-file-input');
        if (fileIn) {
            fileIn.value = '';
            fileIn.click();
        }
    };

    window.radmHandleUniversalFileSelect = function(fileInput) {
        if (!fileInput.files || !fileInput.files[0]) return;
        var file = fileInput.files[0];

        radmToast('Uploading image directly to database…', 'info');

        var fd = new FormData();
        fd.append('action', 'radm_direct_image_upload');
        fd.append('image_file', file);
        if (window.RADMConfig && window.RADMConfig.nonce) {
            fd.append('nonce', window.RADMConfig.nonce);
        }

        fetch((window.RADMConfig && window.RADMConfig.ajaxUrl) || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success && res.data) {
                radmToast('Image uploaded and registered in database!', 'success');
                var data = res.data;

                // Apply to targeted form fields
                radmApplySelectedMedia({
                    id: data.attachment_id,
                    url: data.url,
                    thumb: data.thumb_url || data.url,
                    filename: data.filename,
                    title: data.filename
                });

                // If media picker modal is open, refresh grid
                var modal = document.getElementById('radm-db-media-picker-modal');
                if (modal && modal.classList.contains('radm-modal-open')) {
                    radmLoadDbMediaItems('');
                }
            } else {
                radmToast((res.data && res.data.message) || 'Image upload failed.', 'error');
            }
        })
        .catch(function() {
            radmToast('Network error during image upload.', 'error');
        });
    };

    function radmLoadDbMediaItems(searchQuery) {
        var grid = document.getElementById('radm-media-picker-grid');
        var loading = document.getElementById('radm-media-picker-loading');
        var empty = document.getElementById('radm-media-picker-empty');
        if (!grid) return;

        grid.innerHTML = '';
        if (loading) loading.style.display = 'block';
        if (empty) empty.style.display = 'none';

        var fd = new FormData();
        fd.append('action', 'radm_get_db_images');
        fd.append('search', searchQuery || '');
        fd.append('per_page', '36');
        if (window.RADMConfig && window.RADMConfig.nonce) {
            fd.append('nonce', window.RADMConfig.nonce);
        }

        fetch((window.RADMConfig && window.RADMConfig.ajaxUrl) || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (loading) loading.style.display = 'none';
            if (res.success && res.data && res.data.items) {
                var items = res.data.items;
                window.radmMediaPickerState.items = items;

                if (!items.length) {
                    if (empty) empty.style.display = 'block';
                    return;
                }

                items.forEach(function(item) {
                    var el = document.createElement('div');
                    el.className = 'radm-media-grid-item';
                    el.setAttribute('data-id', item.id);
                    el.innerHTML =
                        '<img class="radm-grid-thumb" src="' + escAttr(item.thumb || item.url) + '" alt="' + escAttr(item.title) + '" loading="lazy" />' +
                        '<div class="radm-grid-title" title="' + escAttr(item.title || item.filename) + '">' + escHtml(item.title || item.filename) + '</div>' +
                        '<div class="radm-grid-check">✓</div>';

                    el.addEventListener('click', function() {
                        var selectBtn = document.getElementById('radm-media-picker-select-btn');
                        var infoEl = document.getElementById('radm-media-picker-info');
                        if (window.radmMediaPickerState.multiple) {
                            var existingIdx = window.radmMediaPickerState.selectedItems.findIndex(function(s) {
                                return String(s.id) === String(item.id);
                            });
                            if (existingIdx !== -1) {
                                window.radmMediaPickerState.selectedItems.splice(existingIdx, 1);
                                el.classList.remove('is-selected');
                            } else {
                                window.radmMediaPickerState.selectedItems.push(item);
                                el.classList.add('is-selected');
                            }
                            var cnt = window.radmMediaPickerState.selectedItems.length;
                            if (selectBtn) selectBtn.disabled = (cnt === 0);
                            if (infoEl) infoEl.innerHTML = cnt > 0 ? '<strong>' + cnt + ' photo' + (cnt > 1 ? 's' : '') + ' selected</strong>' : '<span>Click one or more images to select</span>';
                        } else {
                            document.querySelectorAll('.radm-media-grid-item').forEach(function(c) {
                                c.classList.remove('is-selected');
                            });
                            el.classList.add('is-selected');
                            window.radmMediaPickerState.selectedItem = item;
                            if (selectBtn) selectBtn.disabled = false;
                            if (infoEl) {
                                infoEl.innerHTML = '<strong>' + escHtml(item.filename) + '</strong> ' + (item.dimensions ? '<span>(' + escHtml(item.dimensions) + ')</span>' : '');
                            }
                        }
                    });

                    // Double click to instantly select and confirm
                    el.addEventListener('dblclick', function() {
                        if (window.radmMediaPickerState.multiple) {
                            window.radmMediaPickerState.selectedItems = [item];
                        } else {
                            window.radmMediaPickerState.selectedItem = item;
                        }
                        radmConfirmMediaPickerSelection();
                    });

                    grid.appendChild(el);
                });
            } else {
                if (empty) empty.style.display = 'block';
            }
        })
        .catch(function() {
            if (loading) loading.style.display = 'none';
            if (empty) empty.style.display = 'block';
        });
    }

    var pickerSearchInput = document.getElementById('radm-media-picker-search');
    if (pickerSearchInput) {
        var pTimer = null;
        pickerSearchInput.addEventListener('input', function() {
            clearTimeout(pTimer);
            var q = this.value;
            pTimer = setTimeout(function() {
                radmLoadDbMediaItems(q);
            }, 300);
        });
    }

    window.radmConfirmMediaPickerSelection = function() {
        var state = window.radmMediaPickerState;
        if (state.multiple) {
            if (!state.selectedItems || !state.selectedItems.length) return;
            if (typeof state.onSelectCallback === 'function') {
                state.onSelectCallback(state.selectedItems.slice());
            }
            radmCloseMediaPickerModal();
            return;
        }
        var item = state.selectedItem;
        if (!item) return;

        radmApplySelectedMedia(item);
        radmCloseMediaPickerModal();
    };

    function radmApplySelectedMedia(item) {
        var state = window.radmMediaPickerState;

        if (state.targetUrlId) {
            var urlIn = document.getElementById(state.targetUrlId);
            if (urlIn) urlIn.value = item.url;
        }

        if (state.targetAttId) {
            var attIn = document.getElementById(state.targetAttId);
            if (attIn) attIn.value = item.id;
        }

        if (state.targetPrevId) {
            var prevWrap = document.getElementById(state.targetPrevId);
            if (prevWrap) {
                prevWrap.style.display = 'flex';
                var img = prevWrap.querySelector('img');
                if (img) img.src = item.url;
                var nameEl = prevWrap.querySelector('.radm-image-preview-name');
                if (nameEl) nameEl.textContent = item.filename || item.title || 'Selected Image';
                var urlEl = prevWrap.querySelector('.radm-image-preview-url');
                if (urlEl) urlEl.textContent = item.url;
            }
        }

        if (typeof state.onSelectCallback === 'function') {
            state.onSelectCallback(item);
        }
    }

    window.radmClearSelectedImage = function(urlInputId, attInputId, previewId) {
        if (urlInputId) {
            var u = document.getElementById(urlInputId);
            if (u) u.value = '';
        }
        if (attInputId) {
            var a = document.getElementById(attInputId);
            if (a) a.value = '0';
        }
        if (previewId) {
            var p = document.getElementById(previewId);
            if (p) p.style.display = 'none';
        }
    };

    // ── Orphan Image Detection and Cleanup Prompt ──────────────────────────────
    window.radmCheckAndPromptOrphan = function(oldAttId, currentPostId, callback) {
        oldAttId = parseInt(oldAttId, 10) || 0;
        currentPostId = parseInt(currentPostId, 10) || 0;

        if (!oldAttId || oldAttId <= 0) {
            if (typeof callback === 'function') callback();
            return;
        }

        var fd = new FormData();
        fd.append('action', 'radm_check_attachment_usage');
        fd.append('attachment_id', oldAttId);
        fd.append('current_post_id', currentPostId);
        if (window.RADMConfig && window.RADMConfig.nonce) {
            fd.append('nonce', window.RADMConfig.nonce);
        }

        fetch((window.RADMConfig && window.RADMConfig.ajaxUrl) || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success && res.data && !res.data.is_used) {
                // Image is completely unused anywhere else! Prompt for deletion
                window.radmOrphanState.attachmentId = oldAttId;
                window.radmOrphanState.filename     = res.data.filename || ('image #' + oldAttId);
                window.radmOrphanState.onComplete   = callback;

                var fNameEl = document.getElementById('radm-orphan-filename');
                if (fNameEl) fNameEl.textContent = window.radmOrphanState.filename;

                var modal = document.getElementById('radm-orphan-delete-modal');
                if (modal) {
                    modal.classList.add('radm-modal-open');
                    modal.setAttribute('aria-hidden', 'false');
                }
            } else {
                // In use elsewhere or check failed; safely proceed
                if (typeof callback === 'function') callback();
            }
        })
        .catch(function() {
            if (typeof callback === 'function') callback();
        });
    };

    window.radmDismissOrphanModal = function() {
        var modal = document.getElementById('radm-orphan-delete-modal');
        if (modal) {
            modal.classList.remove('radm-modal-open');
            modal.setAttribute('aria-hidden', 'true');
        }
        if (typeof window.radmOrphanState.onComplete === 'function') {
            window.radmOrphanState.onComplete();
        }
    };

    window.radmExecuteOrphanDelete = function() {
        var attId = window.radmOrphanState.attachmentId;
        var btn = document.getElementById('radm-orphan-delete-btn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Deleting…';
        }

        var fd = new FormData();
        fd.append('action', 'radm_delete_attachment');
        fd.append('attachment_id', attId);
        if (window.RADMConfig && window.RADMConfig.nonce) {
            fd.append('nonce', window.RADMConfig.nonce);
        }

        fetch((window.RADMConfig && window.RADMConfig.ajaxUrl) || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Delete from Storage';
            }
            radmToast('Unused previous image deleted from server storage.', 'success');
            radmDismissOrphanModal();
        })
        .catch(function() {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Delete from Storage';
            }
            radmDismissOrphanModal();
        });
    };

    function escHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function escAttr(str) {
        if (!str) return '';
        return String(str).replace(/"/g, '&quot;');
    }

    /* ── 12-Hour AM/PM Time Helpers & Picker Sync ─────────────────────── */
    window.radmFormatTime12h = function ( raw ) {
        var s = String( raw || '' ).trim();
        if ( ! s ) return '';
        var m = s.match( /^(\d{1,2})[:\.](\d{2})(?::\d{2})?\s*(AM|PM|NOON)?$/i );
        if ( ! m ) return '';
        var h = parseInt( m[1], 10 );
        var min = parseInt( m[2], 10 );
        if ( isNaN( h ) || isNaN( min ) || min < 0 || min > 59 ) return '';
        var minStr = ( min < 10 ? '0' : '' ) + min;
        var ampm = m[3] ? m[3].toUpperCase() : '';
        if ( ampm === 'NOON' ) {
            return ( h === 12 && min === 0 ) ? '12:00 PM' : '';
        }
        if ( ampm ) {
            if ( h < 1 || h > 12 ) return '';
            return h + ':' + minStr + ' ' + ampm;
        }
        if ( h < 0 || h > 23 ) return '';
        var period = h >= 12 ? 'PM' : 'AM';
        var h12 = h % 12;
        if ( h12 === 0 ) h12 = 12;
        return h12 + ':' + minStr + ' ' + period;
    };

    window.radmTime12hToMinutes = function ( raw ) {
        var t12 = window.radmFormatTime12h( raw );
        var m = t12.match( /^(\d{1,2}):(\d{2})\s+(AM|PM)$/ );
        if ( ! m ) return -1;
        var h = parseInt( m[1], 10 );
        var min = parseInt( m[2], 10 );
        if ( m[3] === 'AM' ) {
            if ( h === 12 ) h = 0;
        } else if ( h !== 12 ) {
            h += 12;
        }
        return h * 60 + min;
    };

    window.radmSyncTimePicker12h = function ( el ) {
        var wrap = el ? el.closest( '.radm-time12-picker' ) : null;
        if ( ! wrap ) return '';
        var hEl = wrap.querySelector( '.radm-time12-hour' );
        var mEl = wrap.querySelector( '.radm-time12-min' );
        var aEl = wrap.querySelector( '.radm-time12-ampm' );
        var hid = wrap.querySelector( '.radm-time12-hidden' );
        if ( aEl && aEl.value === 'NOON' ) {
            if ( el === aEl ) {
                if ( hEl ) hEl.value = '12';
                if ( mEl ) mEl.value = '00';
            } else if ( ( hEl && hEl.value !== '12' ) || ( mEl && mEl.value !== '00' ) ) {
                aEl.value = 'PM';
            }
        }
        var period = aEl && aEl.value === 'NOON' ? 'PM' : ( aEl ? aEl.value : 'AM' );
        var val = ( hEl ? hEl.value : '6' ) + ':' + ( mEl ? mEl.value : '00' ) + ' ' + period;
        if ( hid ) hid.value = val;
        return val;
    };

    window.radmSetTimePicker12h = function ( hiddenId, rawVal, fallback ) {
        var hid = document.getElementById( hiddenId );
        if ( ! hid ) return;
        var norm = window.radmFormatTime12h( rawVal ) || window.radmFormatTime12h( fallback || '6:00 AM' ) || '6:00 AM';
        hid.value = norm;
        var wrap = hid.closest( '.radm-time12-picker' );
        if ( ! wrap ) return;
        var m = norm.match( /^(\d{1,2}):(\d{2})\s+(AM|PM)$/ );
        if ( ! m ) return;
        var hEl = wrap.querySelector( '.radm-time12-hour' );
        var mEl = wrap.querySelector( '.radm-time12-min' );
        var aEl = wrap.querySelector( '.radm-time12-ampm' );
        if ( hEl ) hEl.value = String( parseInt( m[1], 10 ) );
        if ( mEl ) {
            var hasOpt = Array.prototype.some.call( mEl.options, function ( o ) { return o.value === m[2]; } );
            if ( ! hasOpt ) {
                var opt = document.createElement( 'option' );
                opt.value = m[2];
                opt.textContent = m[2];
                mEl.appendChild( opt );
            }
            mEl.value = m[2];
        }
        if ( aEl ) aEl.value = ( m[1] === '12' && m[2] === '00' && m[3] === 'PM' ) ? 'NOON' : m[3];
    };

    window.radmBuildTimePicker12hHtml = function ( roleClass, value, ariaPrefix ) {
        var norm = window.radmFormatTime12h( value ) || '6:00 AM';
        var m = norm.match( /^(\d{1,2}):(\d{2})\s+(AM|PM)$/ );
        var defH = m ? parseInt( m[1], 10 ) : 6;
        var defMin = m ? m[2] : '00';
        var defAmpm = m ? m[3] : 'AM';
        if ( defH === 12 && defMin === '00' && defAmpm === 'PM' ) defAmpm = 'NOON';
        var hOpts = '';
        for ( var h = 1; h <= 12; h++ ) {
            hOpts += '<option value="' + h + '"' + ( h === defH ? ' selected' : '' ) + '>' + h + '</option>';
        }
        var minValues = [];
        for ( var i = 0; i < 60; i += 5 ) {
            minValues.push( ( i < 10 ? '0' : '' ) + i );
        }
        if ( minValues.indexOf( defMin ) === -1 ) {
            minValues.push( defMin );
            minValues.sort();
        }
        var mOpts = '';
        minValues.forEach( function ( ms ) {
            mOpts += '<option value="' + ms + '"' + ( ms === defMin ? ' selected' : '' ) + '>' + ms + '</option>';
        } );
        var pfx = esc( ariaPrefix || 'Time' );
        return '<div class="radm-time12-picker ' + esc( roleClass || '' ) + '">'
            + '<input type="hidden" class="radm-time12-hidden" value="' + esc( norm ) + '" />'
            + '<select class="radm-select radm-time12-hour" aria-label="' + pfx + ' Hour" onchange="radmSyncTimePicker12h(this)">' + hOpts + '</select>'
            + '<span class="radm-time12-sep" aria-hidden="true">:</span>'
            + '<select class="radm-select radm-time12-min" aria-label="' + pfx + ' Minute" onchange="radmSyncTimePicker12h(this)">' + mOpts + '</select>'
            + '<select class="radm-select radm-time12-ampm" aria-label="' + pfx + ' AM, Noon, or PM" onchange="radmSyncTimePicker12h(this)">'
            + '<option value="AM"' + ( defAmpm === 'AM' ? ' selected' : '' ) + '>AM</option>'
            + '<option value="NOON"' + ( defAmpm === 'NOON' ? ' selected' : '' ) + '>Noon</option>'
            + '<option value="PM"' + ( defAmpm === 'PM' ? ' selected' : '' ) + '>PM</option>'
            + '</select>'
            + '</div>';
    };

    /* ── Responsive Collapsible Sidebar ───────────────────────────────── */
    ( function initResponsiveSidebar() {
        var portal   = document.getElementById( 'radm-portal' ) || document.querySelector( '.radm-portal' );
        var sidebar  = document.getElementById( 'radm-sidebar' ) || document.querySelector( '.radm-sidebar' );
        var toggle   = document.getElementById( 'radm-sidebar-toggle' );
        var closeBtn = document.getElementById( 'radm-sidebar-close' );
        var backdrop = document.getElementById( 'radm-sidebar-backdrop' );
        if ( ! portal || ! sidebar || ! toggle ) return;

        var mqDrawer = window.matchMedia( '(max-width: 1120px)' );
        var STORAGE_KEY = 'radm_sidebar_collapsed';

        function syncSidebarAria() {
            var isDrawer = mqDrawer.matches;
            var expanded = isDrawer
                ? portal.classList.contains( 'is-sidebar-open' )
                : ! portal.classList.contains( 'is-sidebar-collapsed' );
            toggle.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
        }

        function closeDrawer() {
            portal.classList.remove( 'is-sidebar-open' );
            syncSidebarAria();
        }

        function applyMode() {
            if ( mqDrawer.matches ) {
                portal.classList.remove( 'is-sidebar-collapsed' );
                portal.classList.remove( 'is-sidebar-open' );
            } else {
                portal.classList.remove( 'is-sidebar-open' );
                if ( localStorage.getItem( STORAGE_KEY ) === '1' ) {
                    portal.classList.add( 'is-sidebar-collapsed' );
                } else {
                    portal.classList.remove( 'is-sidebar-collapsed' );
                }
            }
            syncSidebarAria();
        }

        applyMode();

        // Ensure active sidebar item or sub-item is scrolled into view on load
        var activeNav = sidebar.querySelector( '.radm-nav-sub-item.active' ) || sidebar.querySelector( '.radm-nav-item.active' );
        if ( activeNav && typeof activeNav.scrollIntoView === 'function' ) {
            requestAnimationFrame( function () {
                activeNav.scrollIntoView( { block: 'nearest' } );
            } );
        }
        if ( typeof mqDrawer.addEventListener === 'function' ) {
            mqDrawer.addEventListener( 'change', applyMode );
        } else if ( typeof mqDrawer.addListener === 'function' ) {
            mqDrawer.addListener( applyMode );
        }

        toggle.addEventListener( 'click', function () {
            if ( mqDrawer.matches ) {
                portal.classList.toggle( 'is-sidebar-open' );
            } else {
                var collapsed = portal.classList.toggle( 'is-sidebar-collapsed' );
                try {
                    localStorage.setItem( STORAGE_KEY, collapsed ? '1' : '0' );
                } catch ( e ) {}
            }
            syncSidebarAria();
        } );

        if ( closeBtn ) {
            closeBtn.addEventListener( 'click', closeDrawer );
        }
        if ( backdrop ) {
            backdrop.addEventListener( 'click', closeDrawer );
        }
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && mqDrawer.matches && portal.classList.contains( 'is-sidebar-open' ) ) {
                closeDrawer();
            }
        } );
        sidebar.addEventListener( 'click', function ( e ) {
            var dropBtn = e.target.closest( '.radm-nav-dropdown-btn' );
            if ( dropBtn ) {
                e.preventDefault();
                var group = dropBtn.closest( '.radm-nav-group' );
                var subEl = group ? group.querySelector( '.radm-nav-sub' ) : null;
                if ( group && subEl ) {
                    var nextOpen = ! group.classList.contains( 'is-open' );
                    group.classList.toggle( 'is-open', nextOpen );
                    subEl.hidden = ! nextOpen;
                    dropBtn.setAttribute( 'aria-expanded', nextOpen ? 'true' : 'false' );
                }
                return;
            }
            if ( mqDrawer.matches && e.target.closest( 'a' ) ) {
                closeDrawer();
            }
        } );
    } )();

    /* ═══════════════════════════════════════════════════════════════════
       ANNOUNCEMENTS MODULE CONTROLLER (Dashboard, Form, Poster & Preview)
       ═══════════════════════════════════════════════════════════════════ */
    if ( curPage === 'radm-announcements' || document.getElementById( 'radm-ann-table' ) ) {
        var annTbody       = document.getElementById( 'radm-ann-tbody' );
        var annStatusTabs  = document.getElementById( 'radm-ann-status-tabs' );
        var annSearchInput = document.getElementById( 'radm-ann-search-input' );
        var annCreateBtn   = document.getElementById( 'radm-ann-create-btn' );

        var annOverlay     = document.getElementById( 'radm-ann-modal-overlay' );
        var annModalTitle  = document.getElementById( 'radm-ann-modal-title' );
        var annModalClose  = document.getElementById( 'radm-ann-modal-close' );
        var annModalCancel = document.getElementById( 'radm-ann-modal-cancel' );
        var annForm        = document.getElementById( 'radm-ann-form' );
        var annSaveBtn     = document.getElementById( 'radm-ann-save-btn' );
        var annPreviewBtn  = document.getElementById( 'radm-ann-preview-btn' );

        var annIdIn        = document.getElementById( 'radm-ann-id' );
        var annTitleIn     = document.getElementById( 'radm-ann-title' );
        var annDescIn      = document.getElementById( 'radm-ann-desc' );
        var annEvDateIn    = document.getElementById( 'radm-ann-event-date' );
        var annEvTimeIn    = document.getElementById( 'radm-ann-event-time' );
        var annCtaLinkIn   = document.getElementById( 'radm-ann-cta-link' );
        var annStartDtIn   = document.getElementById( 'radm-ann-start-dt' );
        var annEndDtIn     = document.getElementById( 'radm-ann-end-dt' );
        var annPriorityIn  = document.getElementById( 'radm-ann-priority' );
        var annFreqIn      = document.getElementById( 'radm-ann-frequency' );
        var annActiveIn    = document.getElementById( 'radm-ann-active-toggle' );

        var annPosterIdIn  = document.getElementById( 'radm-ann-poster-id' );
        var annPosterUrlIn = document.getElementById( 'radm-ann-poster-url' );
        var annPosterImg   = document.getElementById( 'radm-ann-poster-img' );
        var annPosterPh    = document.getElementById( 'radm-ann-poster-placeholder' );
        var annPosterFile  = document.getElementById( 'radm-ann-poster-file' );
        var annUploadBtn   = document.getElementById( 'radm-ann-upload-poster-btn' );
        var annLibBtn      = document.getElementById( 'radm-ann-lib-poster-btn' );
        var annRemoveBtn   = document.getElementById( 'radm-ann-remove-poster-btn' );

        var annPrevOverlay = document.getElementById( 'radm-ann-preview-overlay' );
        var annPrevClose   = document.getElementById( 'radm-ann-preview-close' );
        var annDelOverlay  = document.getElementById( 'radm-ann-delete-overlay' );
        var annDelTitle    = document.getElementById( 'radm-ann-delete-title' );
        var annDelClose    = document.getElementById( 'radm-ann-delete-close' );
        var annDelCancel   = document.getElementById( 'radm-ann-delete-cancel' );
        var annDelConfirm  = document.getElementById( 'radm-ann-delete-confirm' );

        var annList        = [];
        var annFilter      = 'all';
        var annSearch      = '';
        var annDeleteId    = 0;

        function setPosterPreview( url, attId ) {
            if ( annPosterIdIn )  annPosterIdIn.value  = String( attId || 0 );
            if ( annPosterUrlIn ) annPosterUrlIn.value = url || '';
            if ( url ) {
                if ( annPosterImg ) { annPosterImg.src = url; annPosterImg.style.display = 'block'; }
                if ( annPosterPh )  annPosterPh.style.display = 'none';
                if ( annRemoveBtn ) annRemoveBtn.style.display = 'inline-flex';
            } else {
                if ( annPosterImg ) { annPosterImg.src = ''; annPosterImg.style.display = 'none'; }
                if ( annPosterPh )  annPosterPh.style.display = 'flex';
                if ( annRemoveBtn ) annRemoveBtn.style.display = 'none';
            }
        }

        function updateAnnCounts( counts ) {
            if ( ! counts ) return;
            [ 'all', 'active', 'scheduled', 'inactive', 'expired' ].forEach( function ( k ) {
                var el = document.getElementById( 'radm-acount-' + k );
                if ( el ) el.textContent = String( counts[ k ] || 0 );
            } );
        }

        function renderAnnouncements() {
            if ( ! annTbody ) return;
            if ( ! annList.length ) {
                annTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:48px 20px;color:var(--radm-text-muted);">'
                    + '<div style="font-size:15px;font-weight:600;color:var(--radm-text);margin-bottom:6px;">No announcements found</div>'
                    + '<div style="font-size:13px;margin-bottom:14px;">Create an announcement to display a monthly yoga batch or event pop-up on the homepage.</div>'
                    + '</td></tr>';
                return;
            }

            var badgeMap = {
                active:    { cls: 'radm-badge--green',     label: 'Active' },
                scheduled: { cls: 'radm-badge--scheduled', label: 'Scheduled' },
                inactive:  { cls: 'radm-badge--inactive',  label: 'Inactive' },
                expired:   { cls: 'radm-badge--expired',   label: 'Expired' }
            };

            var html = '';
            annList.forEach( function ( a ) {
                var b = badgeMap[ a.status ] || badgeMap.inactive;
                var thumb = a.poster_thumb || a.poster_url || '';
                var thumbHtml = thumb
                    ? '<img src="' + esc( thumb ) + '" alt="' + esc( a.title ) + '" style="width:54px;height:54px;object-fit:cover;border-radius:8px;border:1px solid var(--radm-border);display:block;" />'
                    : '<div style="width:54px;height:54px;border-radius:8px;background:#f1f5f9;border:1px solid var(--radm-border);display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:11px;">No Img</div>';

                var subMeta = [];
                if ( a.event_date_fmt ) subMeta.push( 'Event: ' + a.event_date_fmt );
                if ( a.event_time )     subMeta.push( a.event_time );
                subMeta.push( 'Freq: ' + ( a.frequency || 'session' ).replace( /_/g, ' ' ) );

                html += '<tr data-ann-id="' + a.id + '">'
                    + '<td>' + thumbHtml + '</td>'
                    + '<td><strong style="font-size:14px;color:var(--radm-text);display:block;">' + esc( a.title ) + '</strong>'
                    + '<span style="font-size:12px;color:var(--radm-text-muted);">' + esc( subMeta.join( ' · ' ) ) + '</span></td>'
                    + '<td style="font-size:12.5px;">' + esc( a.start_fmt || 'Immediate' ) + '</td>'
                    + '<td style="font-size:12.5px;">' + esc( a.end_fmt || 'No End Date' ) + '</td>'
                    + '<td><span class="radm-badge ' + b.cls + '">' + esc( b.label ) + '</span></td>'
                    + '<td><span class="radm-badge" style="background:#f8fafc;color:var(--radm-text);border:1px solid var(--radm-border);">' + esc( a.priority ) + '</span></td>'
                    + '<td style="text-align:right;"><div class="radm-action-group" style="justify-content:flex-end;gap:6px;">'
                    + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-ann-act="toggle" data-id="' + a.id + '">' + ( a.is_active ? 'Deactivate' : 'Activate' ) + '</button>'
                    + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-ann-act="preview" data-id="' + a.id + '">Preview</button>'
                    + '<button type="button" class="radm-btn radm-btn-outline radm-hm-btn" data-ann-act="edit" data-id="' + a.id + '">Edit</button>'
                    + '<button type="button" class="radm-btn radm-btn-danger radm-hm-btn" data-ann-act="delete" data-id="' + a.id + '">Delete</button>'
                    + '</div></td>'
                    + '</tr>';
            } );
            annTbody.innerHTML = html;
        }

        function loadAnnouncements() {
            radmPost( 'radm_get_announcements', {
                status: annFilter,
                search: annSearch
            } ).then( function ( res ) {
                if ( res.success && res.data ) {
                    annList = res.data.announcements || [];
                    updateAnnCounts( res.data.counts );
                    renderAnnouncements();
                } else {
                    radmToast( ( res.data && res.data.message ) || 'Failed to load announcements.', 'error' );
                }
            } );
        }

        function openAnnModal( item ) {
            if ( ! annOverlay ) return;
            var isEdit = !!( item && item.id );
            if ( annModalTitle ) annModalTitle.textContent = isEdit ? 'Edit Announcement' : 'Create New Announcement';
            if ( annIdIn )       annIdIn.value       = isEdit ? String( item.id ) : '0';
            if ( annTitleIn )    annTitleIn.value    = isEdit ? ( item.title || '' ) : '';
            if ( annDescIn )     annDescIn.value     = isEdit ? ( item.description || '' ) : '';
            if ( annEvDateIn )   annEvDateIn.value   = isEdit ? ( item.event_date || '' ) : '';
            if ( annEvTimeIn )   annEvTimeIn.value   = isEdit ? ( item.event_time || '' ) : '';
            if ( annCtaLinkIn )  annCtaLinkIn.value  = isEdit ? ( item.cta_link || '' ) : '';
            if ( annStartDtIn )  annStartDtIn.value  = isEdit ? ( item.start_datetime || '' ) : '';
            if ( annEndDtIn )    annEndDtIn.value    = isEdit ? ( item.end_datetime || '' ) : '';
            if ( annPriorityIn ) annPriorityIn.value = isEdit ? String( item.priority ) : '10';
            if ( annFreqIn )     annFreqIn.value     = isEdit ? ( item.frequency || 'every_visit' ) : 'every_visit';
            if ( annActiveIn )   annActiveIn.checked = isEdit ? !!item.is_active : true;
            setPosterPreview( isEdit ? ( item.poster_url || '' ) : '', isEdit ? ( item.poster_id || 0 ) : 0 );
            annOverlay.classList.add( 'radm-modal-open' );
            annOverlay.setAttribute( 'aria-hidden', 'false' );
        }

        function closeAnnModal() {
            if ( ! annOverlay ) return;
            annOverlay.classList.remove( 'radm-modal-open' );
            annOverlay.setAttribute( 'aria-hidden', 'true' );
        }

        function openAnnPreview( data ) {
            if ( ! annPrevOverlay ) return;
            var pImg  = document.getElementById( 'radm-ann-prev-img' );
            var pTit  = document.getElementById( 'radm-ann-prev-title' );
            var pMeta = document.getElementById( 'radm-ann-prev-meta' );
            var pDesc = document.getElementById( 'radm-ann-prev-desc' );
            var pCta  = document.getElementById( 'radm-ann-prev-cta' );

            if ( pImg ) {
                if ( data.poster_url ) {
                    pImg.src = data.poster_url;
                    pImg.style.display = 'block';
                } else {
                    pImg.style.display = 'none';
                }
            }
            if ( pTit )  pTit.textContent  = data.title || 'Announcement Preview';
            if ( pDesc ) pDesc.textContent = data.description || '';
            if ( pMeta ) {
                var pills = '';
                if ( data.event_date ) pills += '<span class="radm-badge radm-badge--green">' + esc( data.event_date ) + '</span>';
                if ( data.event_time ) pills += '<span class="radm-badge radm-badge--scheduled">' + esc( data.event_time ) + '</span>';
                pMeta.innerHTML = pills;
            }
            if ( pCta ) {
                if ( data.cta_link ) {
                    pCta.href = data.cta_link;
                    pCta.style.display = 'inline-flex';
                } else {
                    pCta.style.display = 'none';
                }
            }
            annPrevOverlay.classList.add( 'radm-modal-open' );
            annPrevOverlay.setAttribute( 'aria-hidden', 'false' );
        }

        if ( annPrevClose ) {
            annPrevClose.addEventListener( 'click', function () {
                annPrevOverlay.classList.remove( 'radm-modal-open' );
                annPrevOverlay.setAttribute( 'aria-hidden', 'true' );
            } );
        }
        if ( annPrevOverlay ) {
            annPrevOverlay.addEventListener( 'click', function ( e ) {
                if ( e.target === annPrevOverlay ) {
                    annPrevOverlay.classList.remove( 'radm-modal-open' );
                    annPrevOverlay.setAttribute( 'aria-hidden', 'true' );
                }
            } );
        }

        if ( annCreateBtn )   annCreateBtn.addEventListener( 'click', function () { openAnnModal( null ); } );
        if ( annModalClose )  annModalClose.addEventListener( 'click', closeAnnModal );
        if ( annModalCancel ) annModalCancel.addEventListener( 'click', closeAnnModal );
        if ( annOverlay ) {
            annOverlay.addEventListener( 'click', function ( e ) {
                if ( e.target === annOverlay ) closeAnnModal();
            } );
        }

        if ( annPreviewBtn ) {
            annPreviewBtn.addEventListener( 'click', function () {
                openAnnPreview( {
                    title:       annTitleIn ? annTitleIn.value : '',
                    description: annDescIn ? annDescIn.value : '',
                    poster_url:  annPosterUrlIn ? annPosterUrlIn.value : '',
                    event_date:  annEvDateIn ? annEvDateIn.value : '',
                    event_time:  annEvTimeIn ? annEvTimeIn.value : '',
                    cta_link:    annCtaLinkIn ? annCtaLinkIn.value : ''
                } );
            } );
        }

        if ( annUploadBtn && annPosterFile ) {
            annUploadBtn.addEventListener( 'click', function () { annPosterFile.click(); } );
            annPosterFile.addEventListener( 'change', function () {
                if ( ! annPosterFile.files || ! annPosterFile.files[0] ) return;
                var fd = new FormData();
                fd.append( 'action', 'radm_direct_image_upload' );
                fd.append( 'nonce', nonce );
                fd.append( 'image_file', annPosterFile.files[0] );
                annPosterFile.value = '';
                radmToast( 'Uploading poster...', 'info' );
                fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
                    .then( function ( r ) { return r.json(); } )
                    .then( function ( res ) {
                        if ( res.success && res.data ) {
                            setPosterPreview( res.data.url, res.data.attachment_id );
                            radmToast( 'Poster uploaded.', 'success' );
                        } else {
                            radmToast( ( res.data && res.data.message ) || 'Poster upload failed.', 'error' );
                        }
                    } );
            } );
        }

        if ( annLibBtn ) {
            annLibBtn.addEventListener( 'click', function () {
                window.radmOpenDbMediaPicker( null, null, null, null, function ( selected ) {
                    var picked = Array.isArray( selected ) ? selected[0] : selected;
                    if ( picked && picked.url ) {
                        setPosterPreview( picked.url, picked.attachment_id || picked.id || 0 );
                    }
                }, { multiple: false } );
            } );
        }

        if ( annRemoveBtn ) {
            annRemoveBtn.addEventListener( 'click', function () { setPosterPreview( '', 0 ); } );
        }

        if ( annForm ) {
            annForm.addEventListener( 'submit', function ( e ) {
                e.preventDefault();
                setLoading( annSaveBtn, true );
                radmPost( 'radm_save_announcement', {
                    announcement_id: annIdIn ? annIdIn.value : '0',
                    title:           annTitleIn ? annTitleIn.value : '',
                    description:     annDescIn ? annDescIn.value : '',
                    poster_id:       annPosterIdIn ? annPosterIdIn.value : '0',
                    poster_url:      annPosterUrlIn ? annPosterUrlIn.value : '',
                    event_date:      annEvDateIn ? annEvDateIn.value : '',
                    event_time:      annEvTimeIn ? annEvTimeIn.value : '',
                    cta_link:        annCtaLinkIn ? annCtaLinkIn.value : '',
                    start_datetime:  annStartDtIn ? annStartDtIn.value : '',
                    end_datetime:    annEndDtIn ? annEndDtIn.value : '',
                    priority:        annPriorityIn ? annPriorityIn.value : '10',
                    frequency:       annFreqIn ? annFreqIn.value : 'session',
                    is_active:       ( annActiveIn && annActiveIn.checked ) ? '1' : ''
                } ).then( function ( res ) {
                    setLoading( annSaveBtn, false );
                    if ( res.success ) {
                        closeAnnModal();
                        radmToast( ( res.data && res.data.message ) || 'Announcement saved!', 'success' );
                        loadAnnouncements();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to save announcement.', 'error' );
                    }
                } ).catch( function () {
                    setLoading( annSaveBtn, false );
                    radmToast( 'Network error while saving announcement.', 'error' );
                } );
            } );
        }

        if ( annStatusTabs ) {
            annStatusTabs.addEventListener( 'click', function ( e ) {
                var tab = e.target.closest( '.radm-gallery-tab' );
                if ( ! tab ) return;
                annStatusTabs.querySelectorAll( '.radm-gallery-tab' ).forEach( function ( b ) { b.classList.remove( 'is-active' ); } );
                tab.classList.add( 'is-active' );
                annFilter = tab.getAttribute( 'data-status' ) || 'all';
                loadAnnouncements();
            } );
        }

        if ( annSearchInput ) {
            annSearchInput.addEventListener( 'input', function () {
                annSearch = annSearchInput.value.trim();
                loadAnnouncements();
            } );
        }

        if ( annTbody ) {
            annTbody.addEventListener( 'click', function ( e ) {
                var btn = e.target.closest( '[data-ann-act]' );
                if ( ! btn ) return;
                var act = btn.getAttribute( 'data-ann-act' );
                var id  = parseInt( btn.getAttribute( 'data-id' ) || '0', 10 );
                var obj = annList.find( function ( x ) { return x.id === id; } );

                if ( act === 'edit' && obj ) {
                    openAnnModal( obj );
                } else if ( act === 'preview' && obj ) {
                    openAnnPreview( {
                        title: obj.title,
                        description: obj.description,
                        poster_url: obj.poster_url,
                        event_date: obj.event_date_fmt || obj.event_date,
                        event_time: obj.event_time,
                        cta_link: obj.cta_link
                    } );
                } else if ( act === 'toggle' && id ) {
                    radmPost( 'radm_toggle_announcement_status', { announcement_id: id } ).then( function ( res ) {
                        if ( res.success ) {
                            radmToast( ( res.data && res.data.message ) || 'Updated.', 'success' );
                            loadAnnouncements();
                        } else {
                            radmToast( ( res.data && res.data.message ) || 'Failed to update status.', 'error' );
                        }
                    } );
                } else if ( act === 'delete' && id ) {
                    annDeleteId = id;
                    if ( annDelTitle ) annDelTitle.textContent = obj ? '"' + obj.title + '"' : 'this announcement';
                    if ( annDelOverlay ) {
                        annDelOverlay.classList.add( 'radm-modal-open' );
                        annDelOverlay.setAttribute( 'aria-hidden', 'false' );
                    }
                }
            } );
        }

        function closeAnnDelModal() {
            annDeleteId = 0;
            if ( annDelOverlay ) {
                annDelOverlay.classList.remove( 'radm-modal-open' );
                annDelOverlay.setAttribute( 'aria-hidden', 'true' );
            }
        }
        if ( annDelClose )  annDelClose.addEventListener( 'click', closeAnnDelModal );
        if ( annDelCancel ) annDelCancel.addEventListener( 'click', closeAnnDelModal );
        if ( annDelConfirm ) {
            annDelConfirm.addEventListener( 'click', function () {
                if ( ! annDeleteId ) return;
                radmPost( 'radm_delete_announcement', { announcement_id: annDeleteId } ).then( function ( res ) {
                    closeAnnDelModal();
                    if ( res.success ) {
                        radmToast( ( res.data && res.data.message ) || 'Announcement deleted.', 'success' );
                        loadAnnouncements();
                    } else {
                        radmToast( ( res.data && res.data.message ) || 'Failed to delete announcement.', 'error' );
                    }
                } );
            } );
        }

        loadAnnouncements();
    }

} )();





