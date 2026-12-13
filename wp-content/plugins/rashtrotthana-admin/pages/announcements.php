<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

radm_portal_header( 'Announcements', 'Create and schedule homepage announcement pop-ups for batches, events, workshops, and camps.' );
?>

<div class="radm-page-topbar" style="margin-bottom: 16px;">
    <nav class="radm-breadcrumb">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-dashboard' ) ); ?>">Home</a>
        <span class="sep">&gt;</span>
        <span class="current">Announcements</span>
    </nav>
</div>

<!-- Top Filter & Create Controls -->
<div class="radm-gallery-top-row">
    <div class="radm-gallery-tabs" id="radm-ann-status-tabs">
        <button type="button" class="radm-gallery-tab is-active" data-status="all">All (<span id="radm-acount-all">0</span>)</button>
        <button type="button" class="radm-gallery-tab" data-status="active">Active (<span id="radm-acount-active">0</span>)</button>
        <button type="button" class="radm-gallery-tab" data-status="scheduled">Scheduled (<span id="radm-acount-scheduled">0</span>)</button>
        <button type="button" class="radm-gallery-tab" data-status="inactive">Inactive (<span id="radm-acount-inactive">0</span>)</button>
        <button type="button" class="radm-gallery-tab" data-status="expired">Expired (<span id="radm-acount-expired">0</span>)</button>
    </div>

    <div class="radm-gallery-top-right">
        <div class="radm-search-wrap">
            <svg class="radm-search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="radm-ann-search-input" class="radm-input radm-gallery-search" placeholder="Search announcements by title or event..." />
        </div>

        <button type="button" class="radm-btn radm-btn-primary" id="radm-ann-create-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Create New Announcement
        </button>
    </div>
</div>

<!-- Announcements Dashboard Table -->
<div class="radm-card">
    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-ann-table">
            <thead>
                <tr>
                    <th style="width:74px;">Poster</th>
                    <th>Announcement Title</th>
                    <th>Start Date &amp; Time</th>
                    <th>End Date &amp; Time</th>
                    <th style="width:110px;">Status</th>
                    <th style="width:90px;">Priority</th>
                    <th style="text-align:right; width:230px;">Actions</th>
                </tr>
            </thead>
            <tbody id="radm-ann-tbody">
                <tr>
                    <td colspan="7" style="text-align:center; padding:48px 20px; color:var(--radm-text-muted);">
                        <div class="radm-spinner" style="margin:0 auto 10px;"></div>
                        Loading announcements...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Create / Edit Announcement Modal -->
<div class="radm-modal-overlay" id="radm-ann-modal-overlay" aria-hidden="true">
    <div class="radm-modal radm-modal--center-lg" style="max-width: 820px; width: 95%;">
        <div class="radm-modal-header">
            <h3 id="radm-ann-modal-title">Create New Announcement</h3>
            <button type="button" class="radm-modal-close" id="radm-ann-modal-close" aria-label="Close modal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <form id="radm-ann-form" method="post">
            <input type="hidden" id="radm-ann-id" name="announcement_id" value="0" />
            <input type="hidden" id="radm-ann-poster-id" name="poster_id" value="0" />
            <input type="hidden" id="radm-ann-poster-url" name="poster_url" value="" />

            <div class="radm-modal-body" style="max-height:74vh; overflow-y:auto;">
                <div class="radm-ann-form-layout">
                    <!-- Left Column: Details & Scheduling -->
                    <div class="radm-ann-form-fields">
                        <div class="radm-form-group">
                            <label class="radm-label" for="radm-ann-title">Announcement Title <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="radm-ann-title" name="title" class="radm-input" placeholder="e.g. Monthly Beginners Yoga Batch - January 2027" required />
                        </div>

                        <div class="radm-form-group">
                            <label class="radm-label" for="radm-ann-desc">Description</label>
                            <textarea id="radm-ann-desc" name="description" class="radm-textarea" rows="3" placeholder="Short description of the batch, workshop, lecture, or camp..."></textarea>
                        </div>

                        <div class="radm-modal-grid-2">
                            <div class="radm-form-group">
                                <label class="radm-label" for="radm-ann-event-date">Event Date</label>
                                <input type="date" id="radm-ann-event-date" name="event_date" class="radm-input" />
                            </div>
                            <div class="radm-form-group">
                                <label class="radm-label" for="radm-ann-event-time">Event Time</label>
                                <input type="text" id="radm-ann-event-time" name="event_time" class="radm-input" placeholder="e.g. 6:30 AM – 8:00 AM" />
                            </div>
                        </div>

                        <div class="radm-form-group">
                            <label class="radm-label" for="radm-ann-cta-link">Registration or External Link</label>
                            <input type="url" id="radm-ann-cta-link" name="cta_link" class="radm-input" placeholder="https://example.com/register" />
                        </div>

                        <div class="radm-modal-grid-2">
                            <div class="radm-form-group">
                                <label class="radm-label" for="radm-ann-start-dt">Display Start Date &amp; Time</label>
                                <input type="datetime-local" id="radm-ann-start-dt" name="start_datetime" class="radm-input" />
                            </div>
                            <div class="radm-form-group">
                                <label class="radm-label" for="radm-ann-end-dt">Display End Date &amp; Time</label>
                                <input type="datetime-local" id="radm-ann-end-dt" name="end_datetime" class="radm-input" />
                            </div>
                        </div>

                        <div class="radm-modal-grid-2">
                            <div class="radm-form-group">
                                <label class="radm-label" for="radm-ann-priority">Display Priority <small style="font-weight:400; color:var(--radm-text-muted);">(Higher shows first)</small></label>
                                <input type="number" id="radm-ann-priority" name="priority" class="radm-input" value="10" min="0" max="9999" />
                            </div>
                            <div class="radm-form-group">
                                <label class="radm-label" for="radm-ann-frequency">Display Frequency</label>
                                <select id="radm-ann-frequency" name="frequency" class="radm-select">
                                    <option value="every_visit" selected>Every homepage visit (Default)</option>
                                    <option value="session">Once per browser session</option>
                                    <option value="daily">Once per day</option>
                                    <option value="once_per_visitor">Once per visitor for each announcement</option>
                                </select>
                            </div>
                        </div>

                        <div class="radm-form-group" style="margin-top:4px;">
                            <label class="radm-ann-active-toggle-wrap">
                                <input type="checkbox" id="radm-ann-active-toggle" name="is_active" value="1" checked />
                                <span class="radm-ann-toggle-slider" aria-hidden="true"></span>
                                <span class="radm-ann-toggle-label-text">Active (Show on homepage within scheduled dates)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Right Column: Poster Upload & Live Poster Preview -->
                    <div class="radm-ann-poster-col">
                        <label class="radm-label">Promotional Poster / Image</label>
                        <div class="radm-ann-poster-preview" id="radm-ann-poster-preview">
                            <div class="radm-ann-poster-placeholder" id="radm-ann-poster-placeholder">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="38" height="38" style="color:#94a3b8;">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                                </svg>
                                <span>No poster uploaded</span>
                            </div>
                            <img id="radm-ann-poster-img" src="" alt="Announcement poster preview" style="display:none;" />
                        </div>
                        <input type="file" id="radm-ann-poster-file" accept="image/*" style="display:none;" />
                        <div class="radm-ann-poster-actions">
                            <button type="button" class="radm-btn radm-btn-primary" id="radm-ann-upload-poster-btn" style="flex:1; justify-content:center;">Upload Poster</button>
                            <button type="button" class="radm-btn radm-btn-outline" id="radm-ann-lib-poster-btn" style="flex:1; justify-content:center;">Media Library</button>
                        </div>
                        <button type="button" class="radm-btn radm-btn-outline" id="radm-ann-remove-poster-btn" style="width:100%; justify-content:center; margin-top:6px; display:none;">Remove Poster</button>
                    </div>
                </div>
            </div>

            <div class="radm-modal-footer" style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                <button type="button" class="radm-btn radm-btn-outline" id="radm-ann-preview-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Preview Pop-up
                </button>
                <div style="display:flex; gap:10px; margin-left:auto;">
                    <button type="button" class="radm-btn radm-btn-outline" id="radm-ann-modal-cancel">Cancel</button>
                    <button type="submit" class="radm-btn radm-btn-primary" id="radm-ann-save-btn">Save Announcement</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Live Homepage Pop-up Preview Modal -->
<div class="radm-modal-overlay" id="radm-ann-preview-overlay" aria-hidden="true" style="z-index: 10040;">
    <div class="radm-modal" style="max-width: 560px; width: 94%; padding: 0; overflow: hidden; border-radius: 22px;">
        <div style="position:relative; background:#ffffff; padding:22px;">
            <button type="button" class="radm-modal-close" id="radm-ann-preview-close" aria-label="Close preview" style="position:absolute; top:14px; right:14px;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#ea580c; margin-bottom:8px;">Homepage Pop-up Preview</div>
            <div id="radm-ann-preview-poster-wrap" style="margin-bottom:14px; border-radius:14px; overflow:hidden; background:#f8fafc; max-height:300px; display:flex; align-items:center; justify-content:center;">
                <img id="radm-ann-prev-img" src="" alt="" style="width:100%; max-height:300px; object-fit:contain; display:none;" />
            </div>
            <h3 id="radm-ann-prev-title" style="margin:0 0 8px; font-size:20px; color:#1e293b;"></h3>
            <div id="radm-ann-prev-meta" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px;"></div>
            <p id="radm-ann-prev-desc" style="margin:0 0 16px; font-size:14px; color:#475569; line-height:1.55;"></p>
            <div id="radm-ann-prev-cta-wrap" style="display:flex; justify-content:flex-end; gap:10px;">
                <a id="radm-ann-prev-cta" href="#" target="_blank" rel="noopener noreferrer" class="radm-btn radm-btn-primary" style="display:none; text-decoration:none;">Register Now &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="radm-modal-overlay" id="radm-ann-delete-overlay" aria-hidden="true" style="z-index: 10050;">
    <div class="radm-modal radm-modal--sm">
        <div class="radm-modal-header">
            <h3>Delete Announcement</h3>
            <button type="button" class="radm-modal-close" id="radm-ann-delete-close" aria-label="Close modal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <div class="radm-modal-body">
            <p>Are you sure you want to delete <strong id="radm-ann-delete-title">this announcement</strong>?</p>
            <p style="color:var(--radm-text-muted); font-size:13px; margin-top:6px;">This will remove it from the website pop-up and admin dashboard.</p>
        </div>
        <div class="radm-modal-footer">
            <button type="button" class="radm-btn radm-btn-outline" id="radm-ann-delete-cancel">Cancel</button>
            <button type="button" class="radm-btn radm-btn-danger" id="radm-ann-delete-confirm">Yes, Delete</button>
        </div>
    </div>
</div>

<?php radm_portal_footer(); ?>
