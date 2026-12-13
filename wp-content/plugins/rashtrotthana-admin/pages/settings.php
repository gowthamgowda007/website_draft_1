<?php
/**
 * Rashtrotthana Admin Portal — Settings Page
 * Organization Settings
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

radm_portal_header( 'Settings', 'Manage organization branding and global contact details' );

$org_name      = get_option( 'radm_org_name', get_option( 'blogname', 'Rashtrotthana Yoga' ) );
$contact_email = get_option( 'radm_contact_email', get_option( 'admin_email', 'info@rashtrotthanayoga.org' ) );
$default_logo  = get_template_directory_uri() . '/assets/images/rashtrotthana-group-logo.png';
$org_logo      = get_option( 'radm_org_logo', $default_logo );
?>

<div style="max-width: 760px;">
    <!-- ══════════════════════════════════════════════════════════════════
         ORGANIZATION SETTINGS
         ══════════════════════════════════════════════════════════════════ -->
    <div class="radm-settings-card">
        
        <div class="radm-settings-header">
            <div class="radm-settings-title-group">
                <div class="radm-settings-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                        <rect x="4" y="2" width="16" height="20" rx="2" ry="2"/>
                        <path d="M9 22v-4h6v4"/>
                        <path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/>
                        <path d="M8 10h.01"/><path d="M16 10h.01"/><path d="M12 10h.01"/>
                        <path d="M8 14h.01"/><path d="M16 14h.01"/><path d="M12 14h.01"/>
                    </svg>
                </div>
                <div>
                    <h2 class="radm-settings-title">Organization Settings</h2>
                    <p class="radm-settings-subtitle">Manage your organization's basic information. These details will be used across the system.</p>
                </div>
            </div>
        </div>

        <form id="radm-org-settings-form" style="display: flex; flex-direction: column; gap: 20px;">
            
            <div class="radm-form-group">
                <label class="radm-label">Organization Name <span style="color:#ef4444;">*</span></label>
                <input type="text" id="radm-org-name" class="radm-input" value="<?php echo esc_attr( $org_name ); ?>" required />
            </div>

            <div class="radm-form-group">
                <label class="radm-label">Logo <span style="color:#ef4444;">*</span></label>
                <div class="radm-logo-upload-wrap">
                    <div class="radm-logo-preview-box" id="radm-logo-preview-wrap">
                        <img id="radm-logo-img-preview" src="<?php echo esc_url( $org_logo ); ?>" alt="Organization Logo" />
                    </div>
                    <div class="radm-logo-upload-controls">
                        <input type="hidden" id="radm-org-logo-url" value="<?php echo esc_attr( $org_logo ); ?>" />
                        <button type="button" class="radm-btn radm-btn-outline" id="radm-change-logo-btn" style="font-size: 13px; font-weight: 600; padding: 7px 14px; display: inline-flex; align-items: center; gap: 6px;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            Change Logo
                        </button>
                        <span style="font-size: 12px; color: var(--radm-text-muted); line-height: 1.4;">
                            Recommended size: 300 x 300 px PNG or JPG (Max 2MB)
                        </span>
                    </div>
                </div>
            </div>

            <div class="radm-form-group">
                <label class="radm-label">Contact Email <span style="color:#ef4444;">*</span></label>
                <input type="email" id="radm-contact-email" class="radm-input" value="<?php echo esc_attr( $contact_email ); ?>" required />
            </div>

            <div style="margin-top: 10px;">
                <button type="submit" class="radm-btn radm-btn-primary" id="radm-save-org-btn" style="padding: 10px 22px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span id="radm-save-org-text">Save Changes</span>
                </button>
            </div>

        </form>

    </div>
</div>

<?php radm_portal_footer(); ?>
