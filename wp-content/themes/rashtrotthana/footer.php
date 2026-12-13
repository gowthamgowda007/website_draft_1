<?php
// Contact & social media details hardcoded as requested
$address = "No. 93/1, ‘Keshava Shilpa’, Kempegowda Nagar, Bengaluru – 560 004";
$phone   = "+91-96060 80778";
$email   = "yoga.coord@rashtrotthana.org";

$instagram_url = "https://www.instagram.com/rashtrotthana_yoga_official/";
$x_url         = "https://x.com/Rashtrotthana_P";
$youtube_url   = "https://www.youtube.com/channel/UCccixFI_2_JydCPQWBCYpPQ";

$whatsapp_num  = function_exists('get_field') ? (get_field('ry_whatsapp_number', 'option') ?: '+91 96060 44453') : '+91 96060 44453';
?>
<style>
.rs-footer { margin-top: 60px; }
.rs-footer-brand:after{content:none}
.rs-footer-brand{display:flex;flex-direction:column;align-items:flex-start;text-align:left}
.rs-footer-logo{display:inline-flex!important;align-items:center;width:auto!important;max-width:265px!important;height:auto!important;overflow:visible!important;margin:0 0 14px 0;background:rgba(255,255,255,.97);padding:10px 16px;border-radius:16px;box-shadow:0 8px 20px rgba(0,0,0,.16)}
.rs-footer-logo img{display:block;width:auto!important;max-width:232px!important;max-height:56px!important;height:auto!important;object-fit:contain}
.rs-footer-tagline{width:100%;margin:0 0 20px!important;text-align:left;color:#ffffff;font-size:0.98rem;line-height:1.55}
.rs-footer h3{color:#ffffff!important;font-weight:700!important;font-size:1.1rem!important;margin:0 0 14px!important}
.rs-footer a, .rs-footer p, .rs-footer span{color:#ffffff}
.rs-footer-contact-list{display:flex;flex-direction:column;gap:14px;margin:12px 0 22px;}
.rs-footer-contact-item{display:flex;align-items:flex-start;gap:12px;margin:0;}
.rs-footer-contact-icon{flex-shrink:0;width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.28);display:inline-flex;align-items:center;justify-content:center;color:#ffffff;margin-top:0;}
.rs-footer-contact-icon svg{width:16px;height:16px;fill:none;stroke:#ffffff;stroke-width:2.2;}
.rs-footer-contact-text{margin:0;line-height:1.5;font-size:0.95rem;color:#ffffff;}
.rs-footer-contact-link{display:inline!important;color:#ffffff!important;text-decoration:none;transition:color .2s ease,opacity .2s ease;font-size:0.95rem;line-height:1.5;}
.rs-footer-contact-link:hover{color:#e2ecd0!important;text-decoration:underline}
.rs-socials{justify-content:flex-start;width:100%;margin-top:6px;gap:12px;display:flex;}
.rs-socials a{display:inline-flex!important;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:#ffffff;color:#1b4d2c!important;transition:transform .2s ease,background .2s ease,box-shadow .2s ease;text-decoration:none;box-shadow:0 6px 14px rgba(0,0,0,.2)}
.rs-socials a:hover{transform:translateY(-2px);background:#e2ecd0;color:#12371f!important;box-shadow:0 8px 18px rgba(0,0,0,.28)}
.rs-socials svg{width:19px;height:19px;display:block}
.rs-socials svg[fill="none"]{fill:none!important;stroke:currentColor!important}
.rs-socials svg[fill="currentColor"]{fill:currentColor!important;stroke:none!important}
.rs-whatsapp-float{position:fixed;right:24px;bottom:24px;z-index:1090;display:flex;align-items:center;justify-content:center;width:58px;height:58px;border-radius:50%;background:linear-gradient(135deg,#25D366 0%,#1EBE5D 100%);color:#ffffff;border:3px solid #ffffff;box-shadow:0 10px 26px rgba(20,40,25,.22),0 4px 12px rgba(37,211,102,.32);transition:transform 220ms cubic-bezier(.34,1.56,.64,1),box-shadow 220ms ease;text-decoration:none;line-height:0}
.rs-whatsapp-float:hover{transform:translateY(-4px) scale(1.08);box-shadow:0 14px 30px rgba(20,40,25,.26),0 6px 18px rgba(37,211,102,.42)}
.rs-whatsapp-float svg{width:31px;height:31px;display:block;fill:#ffffff;flex-shrink:0;pointer-events:none}
@media(max-width:600px){.rs-whatsapp-float{right:14px;bottom:14px;width:50px;height:50px}.rs-whatsapp-float svg{width:26px;height:26px}}
</style>
<footer class="rs-footer">
    <div class="rs-container rs-footer-grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
        <div class="rs-footer-brand">
            <a class="rs-footer-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Rashtrotthana Parishat home">
                <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/rashtrotthana-logo.png?v=' . filemtime( get_template_directory() . '/assets/images/rashtrotthana-logo.png' ) ); ?>" alt="Rashtrotthana Yogic Sciences and Research Institute">
            </a>
            <p class="rs-footer-tagline">To create<br>Sustainable Healthy Society</p>
        </div>
        <div>
            <h3>Site Map</h3>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>">About Us</a>
            <a href="<?php echo esc_url( home_url( '/activities/' ) ); ?>">Activities</a>
            <a href="<?php echo esc_url( home_url( '/centers/' ) ); ?>">Centers</a>
            <a href="<?php echo esc_url( home_url( '/events/' ) ); ?>">Events</a>
            <a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>">Gallery</a>
            <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Us</a>
        </div>
        <div>
            <h3>Connect With Us</h3>
            <div class="rs-footer-contact-list">
                <div class="rs-footer-contact-item">
                    <span class="rs-footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                    </span>
                    <span class="rs-footer-contact-text"><?php echo esc_html( $address ); ?></span>
                </div>
                <div class="rs-footer-contact-item">
                    <span class="rs-footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                    </span>
                    <a href="tel:+919606080778" class="rs-footer-contact-link"><?php echo esc_html( $phone ); ?></a>
                </div>
                <div class="rs-footer-contact-item">
                    <span class="rs-footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="16" x="2" y="4" rx="2"/>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                        </svg>
                    </span>
                    <a href="mailto:<?php echo esc_attr( $email ); ?>" class="rs-footer-contact-link"><?php echo esc_html( $email ); ?></a>
                </div>
            </div>
            <h3 style="margin-top:20px;">Follow Us</h3>
            <div class="rs-socials" aria-label="Social media links">
                <a href="<?php echo esc_url( $instagram_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Follow us on Instagram">
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
                </a>
                <a href="<?php echo esc_url( $x_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Follow us on X (Twitter)">
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </a>
                <a href="<?php echo esc_url( $youtube_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Subscribe on YouTube">
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M21.6 7.2a2.8 2.8 0 0 0-2-2C17.8 4.7 12 4.7 12 4.7s-5.8 0-7.6.5a2.8 2.8 0 0 0-2 2C2 9 2 12 2 12s0 3 .4 4.8a2.8 2.8 0 0 0 2 2c1.8.5 7.6.5 7.6.5s5.8 0 7.6-.5a2.8 2.8 0 0 0 2-2C22 15 22 12 22 12s0-3-.4-4.8ZM10 15.5v-7l6 3.5-6 3.5Z"/></svg>
                </a>
            </div>
        </div>
    </div>
    <div class="rs-container rs-footer-bottom"><span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> Rashtrotthana Parishat. All Rights Reserved.</span><span>Privacy Policy &nbsp;|&nbsp; Terms &amp; Conditions</span></div>
</footer>
<a class="rs-whatsapp-float" href="https://wa.me/<?php echo esc_attr( preg_replace('/[^0-9]/', '', $whatsapp_num) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Contact us on WhatsApp">
    <svg viewBox="0 0 32 32" width="31" height="31" fill="currentColor" aria-hidden="true">
        <path d="M16.004 3.2c-7.062 0-12.8 5.738-12.8 12.8 0 2.256.592 4.458 1.716 6.398L3.1 28.8l6.584-1.726A12.745 12.745 0 0 0 16.004 28.8c7.062 0 12.8-5.738 12.8-12.8s-5.738-12.8-12.8-12.8zm0 23.418c-1.91 0-3.782-.514-5.418-1.484l-.388-.23-4.028 1.056 1.074-3.926-.252-.402a10.562 10.562 0 0 1-1.618-5.632c0-5.862 4.77-10.632 10.632-10.632 5.862 0 10.632 4.77 10.632 10.632 0 5.862-4.77 10.618-10.634 10.618zm5.83-7.954c-.32-.16-1.892-.934-2.186-1.04-.292-.106-.506-.16-.72.16-.214.32-.826 1.04-1.012 1.254-.186.214-.374.24-.694.08-.32-.16-1.35-.498-2.572-1.586-.95-.848-1.592-1.896-1.778-2.216-.186-.32-.02-.492.14-.652.144-.144.32-.374.48-.56.16-.186.214-.32.32-.534.106-.214.054-.4-.026-.56-.08-.16-.72-1.734-.986-2.374-.26-.624-.524-.54-.72-.55h-.614c-.214 0-.56.08-.854.4-.294.32-1.12 1.094-1.12 2.668 0 1.574 1.146 3.094 1.306 3.308.16.214 2.256 3.446 5.466 4.832.764.33 1.36.526 1.824.674.766.244 1.464.21 2.016.126.614-.092 1.892-.774 2.158-1.52.266-.748.266-1.388.186-1.522-.08-.134-.294-.214-.614-.374z"/>
    </svg>
</a>

<?php wp_footer(); ?>

</body>
</html>
