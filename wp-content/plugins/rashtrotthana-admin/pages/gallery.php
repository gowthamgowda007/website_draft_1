<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$active_gallery_tab = sanitize_key( $_GET['tab'] ?? 'events' );
if ( ! in_array( $active_gallery_tab, [ 'events', 'hero-slider', 'key-moments' ], true ) ) {
    $active_gallery_tab = 'events';
}

radm_portal_header( 'Gallery', 'Manage Event Galleries, Homepage Hero Slider images, and Homepage Key Moments.' );
?>

<!-- ── Top Breadcrumb Bar ─────────────────────────────────────────── -->
<div class="radm-page-topbar" style="margin-bottom: 14px;">
    <nav class="radm-breadcrumb">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-dashboard' ) ); ?>">Home</a>
        <span class="sep">&gt;</span>
        <span class="current">Gallery</span>
    </nav>
</div>

<!-- ── Gallery Section Switcher Tabs ───────────────────────────────── -->
<div class="radm-gallery-collection-tabs" id="radm-gallery-collection-tabs" role="tablist" aria-label="Gallery Categories">
    <button type="button" role="tab" class="radm-gcol-tab <?php echo $active_gallery_tab === 'events' ? 'is-active' : ''; ?>"
            data-collection="events" aria-selected="<?php echo $active_gallery_tab === 'events' ? 'true' : 'false'; ?>">
        Event Gallery
    </button>
    <button type="button" role="tab" class="radm-gcol-tab <?php echo $active_gallery_tab === 'hero-slider' ? 'is-active' : ''; ?>"
            data-collection="hero-slider" aria-selected="<?php echo $active_gallery_tab === 'hero-slider' ? 'true' : 'false'; ?>">
        Homepage Hero Slider <span class="radm-gcol-count" id="radm-hm-count-hero">0</span>
    </button>
    <button type="button" role="tab" class="radm-gcol-tab <?php echo $active_gallery_tab === 'key-moments' ? 'is-active' : ''; ?>"
            data-collection="key-moments" aria-selected="<?php echo $active_gallery_tab === 'key-moments' ? 'true' : 'false'; ?>">
        Homepage Key Moments <span class="radm-gcol-count" id="radm-hm-count-moments">0</span>
    </button>
</div>

<!-- ══ PANEL 1: EVENT GALLERY ════════════════════════════════════════ -->
<div class="radm-gcol-panel" id="radm-gallery-events-panel" <?php echo $active_gallery_tab !== 'events' ? 'style="display:none;"' : ''; ?>>
<!-- ── Gallery Top Controls (Status Filter, Search & Create Gallery) ──── -->
<div class="radm-gallery-top-row">
    <div class="radm-gallery-tabs" id="radm-gallery-status-tabs">
        <button type="button" class="radm-gallery-tab is-active" data-status="all">
            All (<span id="radm-gcount-all">0</span>)
        </button>
        <button type="button" class="radm-gallery-tab" data-status="publish">
            Published (<span id="radm-gcount-publish">0</span>)
        </button>
        <button type="button" class="radm-gallery-tab" data-status="draft">
            Draft (<span id="radm-gcount-draft">0</span>)
        </button>
    </div>

    <div class="radm-gallery-top-right">
        <div class="radm-search-wrap">
            <svg class="radm-search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="radm-gallery-search-input" class="radm-input radm-gallery-search"
                   placeholder="Search by event name or date..." />
        </div>

        <button type="button" class="radm-btn radm-btn-primary radm-open-upload-btn" id="radm-create-gallery-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                <line x1="12" y1="5" x2="12" y2="19"/>
                <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Create Gallery
        </button>
    </div>
</div>

<!-- ── Event Galleries Grid ───────────────────────────────────────── -->
<div class="radm-gallery-grid-wrap">
    <div class="radm-gallery-grid" id="radm-gallery-grid">
        <div class="radm-gallery-loading" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: var(--radm-text-muted);">
            <div class="radm-spinner" style="margin: 0 auto 12px;"></div>
            Loading galleries...
        </div>
    </div>
</div>
</div><!-- /#radm-gallery-events-panel -->

<!-- ══ PANEL 2: HOMEPAGE HERO SLIDER ════════════════════════════════ -->
<div class="radm-gcol-panel radm-hm-panel" id="radm-gallery-hero-panel" <?php echo $active_gallery_tab !== 'hero-slider' ? 'style="display:none;"' : ''; ?>>
    <div class="radm-card" style="padding: 22px;">
        <div class="radm-hm-header">
            <div>
                <h2 style="margin:0 0 4px; font-size:18px; color:var(--radm-text);">Homepage Hero Slider</h2>
                <p style="margin:0; font-size:13px; color:var(--radm-text-muted);">Upload, replace, delete, and drag-and-drop to reorder the rotating images shown at the top of the homepage.</p>
            </div>
            <div class="radm-hm-header-actions">
                <button type="button" class="radm-btn radm-btn-outline" id="radm-hero-pick-lib-btn">Choose from Media Library</button>
                <button type="button" class="radm-btn radm-btn-primary" id="radm-hero-upload-btn">+ Upload Images</button>
                <button type="button" class="radm-btn radm-btn-success" id="radm-hero-save-btn">Save Slider</button>
            </div>
        </div>
        <input type="file" id="radm-hero-file-input" accept="image/*" multiple style="display:none;" />
        <input type="file" id="radm-hero-replace-input" accept="image/*" style="display:none;" />
        <div class="radm-hm-dropzone" id="radm-hero-dropzone">
            <span>Drag &amp; drop multiple images here to add to the Homepage Hero Slider</span>
        </div>
        <div class="radm-hm-grid" id="radm-hero-grid">
            <div style="grid-column:1/-1;text-align:center;padding:36px;color:var(--radm-text-muted);">Loading Hero Slider images...</div>
        </div>
    </div>
</div>

<!-- ══ PANEL 3: HOMEPAGE KEY MOMENTS ════════════════════════════════ -->
<div class="radm-gcol-panel radm-hm-panel" id="radm-gallery-moments-panel" <?php echo $active_gallery_tab !== 'key-moments' ? 'style="display:none;"' : ''; ?>>
    <div class="radm-card" style="padding: 22px;">
        <div class="radm-hm-header">
            <div>
                <h2 style="margin:0 0 4px; font-size:18px; color:var(--radm-text);">Homepage Key Moments</h2>
                <p style="margin:0; font-size:13px; color:var(--radm-text-muted);">Manage and reorder the photos shown in the Moments of Inspiration section near the bottom of the homepage.</p>
            </div>
            <div class="radm-hm-header-actions">
                <button type="button" class="radm-btn radm-btn-outline" id="radm-moments-pick-lib-btn">Choose from Media Library</button>
                <button type="button" class="radm-btn radm-btn-primary" id="radm-moments-upload-btn">+ Upload Images</button>
                <button type="button" class="radm-btn radm-btn-success" id="radm-moments-save-btn">Save Key Moments</button>
            </div>
        </div>
        <input type="file" id="radm-moments-file-input" accept="image/*" multiple style="display:none;" />
        <input type="file" id="radm-moments-replace-input" accept="image/*" style="display:none;" />
        <div class="radm-hm-dropzone" id="radm-moments-dropzone">
            <span>Drag &amp; drop multiple images here to add to Homepage Key Moments</span>
        </div>
        <div class="radm-hm-grid" id="radm-moments-grid">
            <div style="grid-column:1/-1;text-align:center;padding:36px;color:var(--radm-text-muted);">Loading Key Moments images...</div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════
     CREATE / EDIT GALLERY MODAL (Event Name, Event Date, Multiple Photos)
     ══════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-gallery-modal-overlay" aria-hidden="true">
    <div class="radm-modal radm-modal--gallery" style="max-width: 720px; width: 94%;">

        <div class="radm-modal-header">
            <h3 id="radm-gallery-modal-title">Create Gallery</h3>
            <button type="button" class="radm-modal-close" id="radm-gallery-modal-close" aria-label="Close modal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <form id="radm-gallery-form" method="post" enctype="multipart/form-data">
            <input type="hidden" id="radm-gmedia-id" name="gallery_id" value="0" />
            <input type="hidden" id="radm-gcover-att-id" value="0" />
            <input type="hidden" id="radm-gcover-new-index" value="-1" />

            <div class="radm-modal-body" style="max-height: 74vh; overflow-y: auto;">

                <!-- Event Name & Event Date (Only Gallery Metadata Fields) -->
                <div class="radm-modal-grid-event">
                    <div class="radm-form-group">
                        <label class="radm-label" for="radm-gevent-name">Event Name <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="radm-gevent-name" name="event_name" class="radm-input"
                               placeholder="e.g. International Yoga Day 2026" required />
                    </div>

                    <div class="radm-form-group">
                        <label class="radm-label" for="radm-gevent-date">Event Date <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="radm-gevent-date" name="event_date" class="radm-input" required />
                        <span id="radm-gevent-date-hint" style="display:none; font-size:11.5px; color:var(--radm-text-muted); margin-top:4px;"></span>
                    </div>
                </div>

                <!-- Multiple Photo Upload Dropzone -->
                <div class="radm-form-group" style="margin-bottom: 14px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; gap:8px; flex-wrap:wrap;">
                        <label class="radm-label" style="margin-bottom:0;">
                            Photos <small style="font-weight:400; color:var(--radm-text-muted);">(Upload multiple photos &amp; click a photo to set as Cover)</small>
                        </label>
                        <span id="radm-gphoto-total-badge" style="font-size:12px; font-weight:600; color:#C2410C; background:#FFF7ED; padding:2px 9px; border-radius:999px; border:1px solid #FED7AA;">0 photos</span>
                    </div>

                    <div class="radm-media-uploader-box" id="radm-guploader-box">
                        <div class="radm-gupload-prompt" id="radm-gupload-prompt" style="padding: 6px 0;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="34" height="34" style="color: #EA580C; margin-bottom: 6px;">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                            <p style="font-size: 13.5px; font-weight: 600; margin: 0 0 4px; color: var(--radm-text);">Drag &amp; drop multiple photos here</p>
                            <p style="font-size: 12px; color: var(--radm-text-muted); margin: 0 0 12px;">Select multiple images at once from your device or WordPress Media Library</p>

                            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                                <button type="button" class="radm-btn radm-btn-primary" id="radm-gbrowse-btn" style="padding: 7px 15px; font-size: 13px; margin: 0;">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14" style="margin-right: 4px;">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="17 8 12 3 7 8"/>
                                        <line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    Add Photos from Device
                                </button>
                                <input type="file" id="radm-gfile-input" name="photos[]" accept="image/*" multiple style="display: none;" />
                                <button type="button" class="radm-btn radm-btn-outline" id="radm-gpick-media-btn" style="padding: 7px 14px; font-size: 13px;">
                                    Choose from Media Library
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Photo Preview + Cover Photo Selection Grid -->
                    <div id="radm-gmulti-wrap" style="display: none; margin-top: 14px;">
                        <div class="radm-gmulti-preview-grid" id="radm-gmulti-preview-grid"></div>
                    </div>

                    <!-- Upload Progress Bar -->
                    <div id="radm-gupload-progress" style="display:none; margin-top:12px; padding:10px 12px; background:#f8fafc; border:1px solid var(--radm-border); border-radius:8px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; font-weight:600; margin-bottom:6px; color:var(--radm-text);">
                            <span id="radm-gupload-progress-text">Uploading gallery photos...</span>
                            <span id="radm-gupload-progress-pct">0%</span>
                        </div>
                        <div style="width:100%; height:7px; background:#e2e8f0; border-radius:999px; overflow:hidden;">
                            <div id="radm-gupload-progress-bar" style="width:0%; height:100%; background:#EA580C; transition:width 0.25s ease;"></div>
                        </div>
                    </div>
                </div>

                <!-- Visibility Status (Defaults to Published for Save & Publish workflow) -->
                <div class="radm-form-group" style="margin-top: 6px;">
                    <label class="radm-label" for="radm-gstatus">Visibility</label>
                    <select id="radm-gstatus" name="status" class="radm-input">
                        <option value="publish">Published (Visible on Website)</option>
                        <option value="draft">Draft (Hidden from Website)</option>
                    </select>
                </div>

            </div><!-- /.radm-modal-body -->

            <div class="radm-modal-footer" style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                <button type="button" class="radm-btn radm-btn-danger" id="radm-gmodal-delete-album-btn" style="display:none; background:#fef2f2; color:#dc2626; border:1px solid #fecaca;">
                    Delete Gallery
                </button>
                <div style="display:flex; gap:10px; margin-left:auto;">
                    <button type="button" class="radm-btn radm-btn-outline" id="radm-gallery-modal-cancel">Cancel</button>
                    <button type="submit" class="radm-btn radm-btn-primary" id="radm-gallery-modal-submit">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="15" height="15">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span id="radm-gsubmit-text">Save &amp; Publish</span>
                    </button>
                </div>
            </div>
        </form>

    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════
     DELETE CONFIRMATION MODAL (Individual Photo OR Entire Gallery)
     ══════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-gdelete-modal-overlay" aria-hidden="true" style="z-index: 10050;">
    <div class="radm-modal radm-modal--sm">
        <div class="radm-modal-header">
            <h3 id="radm-gdelete-modal-heading">Delete Photo</h3>
            <button type="button" class="radm-modal-close" id="radm-gdelete-modal-close" aria-label="Close modal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <div class="radm-modal-body">
            <p>Are you sure you want to delete <strong id="radm-gdelete-title">this photo</strong>?</p>
            <p id="radm-gdelete-modal-desc" style="color:var(--radm-text-muted); font-size:13px; margin-top:6px;">This action will remove it immediately from the gallery.</p>
        </div>
        <div class="radm-modal-footer">
            <button type="button" class="radm-btn radm-btn-outline" id="radm-gdelete-cancel-btn">Cancel</button>
            <button type="button" class="radm-btn radm-btn-danger" id="radm-gdelete-confirm-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/>
                </svg>
                Yes, Delete
            </button>
        </div>
    </div>
</div>

<?php radm_portal_footer(); ?>
