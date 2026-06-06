<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Media {

    use PLS_Guardrail_Aware;

    private $options;
    private $media_guardrail_adjustments = array();

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        // Safe Mode Check (v1.3.1)
        if ( PLS_Util::is_safe_mode() ) {
            return;
        }

        $guardrail = $this->get_guardrail_decision( 'media_output_transform' );
        if ( 'deny' === $guardrail['decision'] ) {
            return;
        }

        if ( ! empty( $guardrail['adjustments'] ) && is_array( $guardrail['adjustments'] ) ) {
            $this->media_guardrail_adjustments = $guardrail['adjustments'];
        }

        // 1. WebP, AVIF & Compression (Upload)
        if ( ! empty( $this->options['webp_upload'] ) || ! empty( $this->options['avif_upload'] ) || ! empty( $this->options['lossy_compression'] ) ) {
            add_filter( 'wp_generate_attachment_metadata', [ $this, 'process_image_upload' ], 10, 2 );
        }

        // 2. Disable Big Images
        if ( ! empty( $this->options['disable_big_images'] ) ) {
            add_filter( 'intermediate_image_sizes_advanced', [ $this, 'remove_large_sizes' ] );
        }

        // 3. Auto Dimensions
        if ( ! empty( $this->options['auto_img_dimensions'] ) ) {
            add_filter( 'the_content', [ $this, 'add_img_dimensions' ], 15 );
        }

        // 4. Video Lazyload
        if ( ! empty( $this->options['video_lazyload'] ) ) {
            add_filter( 'the_content', [ $this, 'lazyload_videos' ], 20 );
            add_action( 'wp_footer', [ $this, 'print_video_lazyload_script' ] );
        }

        // 5. Adaptive Images (Srcset)
        if ( ! empty( $this->options['adaptive_images'] ) ) {
            add_filter( 'max_srcset_image_width', [ $this, 'boost_srcset_width' ] );
        }

        // 6. WebP Adaptive (Picture tags)
        if ( ! empty( $this->options['webp_adaptive'] ) ) {
            add_filter( 'the_content', [ $this, 'convert_to_picture_tags' ], 20 );
        }

        // Advanced Media Group
        if ( ! empty( $this->options['lazyload_css_bg'] ) ) {
            add_action( 'wp_footer', [ $this, 'lazyload_css_background_script' ] );
        }

        if ( ! empty( $this->options['auto_add_alt'] ) ) {
            add_filter( 'the_content', [ $this, 'auto_add_alt_tags' ], 20 );
            add_filter( 'wp_get_attachment_image_attributes', [ $this, 'dynamic_alt_fallback' ], 10, 2 );
        }

        if ( ! empty( $this->options['cdn_rewrite'] ) ) {
            if ( defined( 'PLS_USE_LEGACY_BUFFER' ) && PLS_USE_LEGACY_BUFFER ) {
                add_filter( 'template_redirect', [ $this, 'start_cdn_buffer' ] );
            } else {
                PLS_Html_Pipeline::add_transform( [ $this, 'rewrite_cdn_url' ], 20 );
            }
        }

        // Srcset Pro (v1.3.4)
        if ( ! empty( $this->options['srcset_pro'] ) ) {
            add_filter( 'wp_calculate_image_sizes', [ $this, 'optimize_image_sizes_attribute' ], 10, 5 );
            add_action( 'wp_footer', [ $this, 'print_srcset_analyzer_script' ] );
        }
    }

    // --- Srcset Pro (v1.3.4) ---
    public function optimize_image_sizes_attribute( $sizes, $size, $image_src, $image_meta, $attachment_id ) {
        // Default WP sizes is often "(max-width: 709px) 85vw, (max-width: 909px) 67vw, (max-width: 1362px) 62vw, 840px"
        // We want to make it smarter based on common breakpoints or learned data.

        // For now, let's implement a high-performance standard:
        // Mobile: 100vw, Tablet: 50vw, Desktop: max-content
        $new_sizes = '(max-width: 480px) 100vw, (max-width: 1024px) 50vw, ' . $size[0] . 'px';
        return $new_sizes;
    }

    public function print_srcset_analyzer_script() {
        if ( is_admin() || ! current_user_can( 'manage_options' ) ) return;
        ?>
        <script id="pls-srcset-pro-analyzer">
        (function() {
            window.addEventListener('load', function() {
                const images = document.querySelectorAll('img[srcset]');
                const reports = [];
                images.forEach(img => {
                    const displayWidth = img.clientWidth;
                    const naturalWidth = img.naturalWidth;
                    const ratio = naturalWidth / displayWidth;

                    if (ratio > 3) {
                        reports.push({
                            src: img.src.split('/').pop(),
                            display: displayWidth,
                            actual: naturalWidth,
                            waste: Math.round((ratio - 1) * 100) + '%'
                        });
                    }
                });
                if (reports.length > 0) {
                    console.warn('PLS Optimize: Oversized images detected!', reports);
                }
            });
        })();
        </script>
        <?php
    }

    /**
     * Unified Image Processor: WebP + Compression
     */
    public function process_image_upload( $metadata, $attachment_id ) {
        $file = get_attached_file( $attachment_id );
        if ( ! $file || ! file_exists( $file ) ) {
            return $metadata;
        }

        $quality = ! empty( $this->options['lossy_compression'] ) ? 60 : 80;

        // 1. Convert to WebP
        if ( ! empty( $this->options['webp_upload'] ) && function_exists( 'imagewebp' ) ) {
            $this->create_webp( $file, $quality );
        }

        // 1b. Convert to AVIF
        if ( ! empty( $this->options['avif_upload'] ) && function_exists( 'imageavif' ) ) {
            $this->create_avif( $file, $quality );
        }

        // Sizes
        if ( ( ! empty( $this->options['webp_upload'] ) || ! empty( $this->options['avif_upload'] ) ) && isset( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
            $dirname = dirname( $file );
            foreach ( $metadata['sizes'] as $size ) {
                if ( isset( $size['file'] ) ) {
                    if ( ! empty( $this->options['webp_upload'] ) && function_exists( 'imagewebp' ) ) {
                        $this->create_webp( $dirname . '/' . $size['file'], $quality );
                    }
                    if ( ! empty( $this->options['avif_upload'] ) && function_exists( 'imageavif' ) ) {
                        $this->create_avif( $dirname . '/' . $size['file'], $quality );
                    }
                }
            }
        }

        // 2. Lossy Compression (Original Override)
        // Only if enabled AND not a WebP file itself (don't re-compress)
        // This is a destructive operation on original upload!
        if ( ! empty( $this->options['lossy_compression'] ) ) {
            // We only compress JPGs for now as PNG compression is resource intensive
            $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
            if ( in_array( $ext, ['jpg', 'jpeg'] ) ) {
                $img = @imagecreatefromjpeg( $file );
                if ( $img ) {
                    @imagejpeg( $img, $file, $quality );
                    imagedestroy( $img );
                }
            }
        }

        return $metadata;
    }

    private function create_webp( $file, $quality = 80 ) {
        if ( ! file_exists( $file ) ) return;
        $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
        if ( $ext === 'webp' ) return;
        if ( ! in_array( $ext, ['jpg', 'jpeg', 'png'], true ) ) return;

        $dest = preg_replace( '/\.' . preg_quote( $ext, '/' ) . '$/i', '.webp', $file );
        PLS_Image_Converter::to_webp( $file, $dest, $quality );
    }

    private function create_avif( $file, $quality = 80 ) {
        if ( ! file_exists( $file ) || ! function_exists( 'imageavif' ) ) return;
        $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
        if ( $ext === 'avif' ) return;
        if ( ! in_array( $ext, ['jpg', 'jpeg', 'png'], true ) ) return;

        $dest = preg_replace( '/\.' . preg_quote( $ext, '/' ) . '$/i', '.avif', $file );
        PLS_Image_Converter::to_avif( $file, $dest, $quality );
    }

    public function remove_large_sizes( $sizes ) {
        unset( $sizes['1536x1536'] );
        unset( $sizes['2048x2048'] );
        return $sizes;
    }

    public function add_img_dimensions( $content ) {
        if ( is_admin() ) return $content;
        return $content;
    }

    /**
     * Lazyload Videos (YouTube, Vimeo)
     */
    public function lazyload_videos( $content ) {
        if ( is_admin() ) return $content;

        // Regex for YouTube and Vimeo
        $patterns = [
            'youtube' => '/<iframe[^>]+src=[\'"](?:https?:)?\/\/(?:www\.)?(?:youtube\.com\/embed\/|youtu\.be\/)([\w\-]+)[\'"][^>]*><\/iframe>/i',
            'vimeo'   => '/<iframe[^>]+src=[\'"](?:https?:)?\/\/(?:player\.)?vimeo\.com\/video\/(\d+)[\'"][^>]*><\/iframe>/i'
        ];

        foreach ( $patterns as $provider => $regex ) {
            if ( preg_match_all( $regex, $content, $matches ) ) {
                foreach ( $matches[0] as $key => $iframe ) {
                    $id = $matches[1][$key];
                    $placeholder = $this->get_video_placeholder( $provider, $id, $iframe );
                    $content = str_replace( $iframe, $placeholder, $content );
                }
            }
        }
        return $content;
    }

    private function get_video_placeholder( $provider, $id, $iframe_html ) {
        // Extract dimensions
        $width = '100%'; $height = '315px';
        if ( preg_match( '/width=[\'"](\d+)[\'"]/', $iframe_html, $w ) ) $width = $w[1] . 'px';
        if ( preg_match( '/height=[\'"](\d+)[\'"]/', $iframe_html, $h ) ) $height = $h[1] . 'px';

        $thumb = '';
        if ( $provider === 'youtube' ) {
            $thumb = "https://i.ytimg.com/vi/$id/hqdefault.jpg";
        } elseif ( $provider === 'vimeo' ) {
            // Vimeo thumb requires API, fallback to a colored div or generic image
            $thumb = ''; // We'll handle this in CSS or generic placeholder
        }

        // Responsive Styles (v1.3.1 Fix)
        $style = "width:$width; max-width:100%; height:auto; aspect-ratio:16/9; background:#000; position:relative; cursor:pointer; display:block;";
        if ( $thumb ) $style .= " background-image:url($thumb); background-size:cover; background-position:center;";

        $html = '<div class="pls-video-lazy" data-provider="' . $provider . '" data-id="' . $id . '" style="' . $style . '">';
        $html .= '<div class="pls-play-btn"></div>';
        $html .= '</div>';

        return $html;
    }

    public function print_video_lazyload_script() {
        ?>
        <style>
            .pls-play-btn {
                position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
                width: 68px; height: 48px; background: rgba(33,33,33,0.8); border-radius: 12px;
                display: flex; align-items: center; justify-content: center;
                transition: background 0.3s;
            }
            .pls-play-btn:before {
                content: ''; border-style: solid; border-width: 10px 0 10px 20px;
                border-color: transparent transparent transparent #fff;
            }
            .pls-video-lazy:hover .pls-play-btn { background: #f00; }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var vids = document.querySelectorAll('.pls-video-lazy');
            vids.forEach(function(v) {
                v.addEventListener('click', function() {
                    var p = v.getAttribute('data-provider');
                    var id = v.getAttribute('data-id');
                    var iframe = document.createElement('iframe');
                    var src = '';
                    if(p === 'youtube') src = 'https://www.youtube.com/embed/' + id + '?autoplay=1';
                    if(p === 'vimeo') src = 'https://player.vimeo.com/video/' + id + '?autoplay=1';

                    iframe.setAttribute('src', src);
                    iframe.setAttribute('width', v.style.width);
                    iframe.setAttribute('height', v.style.height);
                    iframe.setAttribute('frameborder', '0');
                    iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
                    iframe.setAttribute('allowfullscreen', '');
                    iframe.style.width = '100%';
                    iframe.style.height = '100%';

                    v.parentNode.replaceChild(iframe, v);
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Boost Max Srcset Width
     */
    public function boost_srcset_width( $max_width ) {
        return 2560; // Increase default from 1600/2048 to support larger screens
    }

    /**
     * Convert IMG to PICTURE tags (Adaptive WebP)
     */
    public function convert_to_picture_tags( $content ) {
        if ( is_admin() ) return $content;

        if ( ! empty( $this->media_guardrail_adjustments['skip_output_transform'] ) ) {
            return $content;
        }

        // Don't process if already inside <picture> (basic check)
        // Find <img> tags
        return preg_replace_callback( '/<img([^>]+)src=[\'"]([^\'"]+)\.(jpg|jpeg|png)[\'"]([^>]*)>/i', function( $matches ) {
            $attrs = $matches[1] . $matches[4]; // Combine pre and post src attributes
            $base_url = $matches[2];
            $ext = $matches[3];
            $webp_url = $base_url . '.webp';
            $original_url = $base_url . '.' . $ext;

            // Optional: Check if WebP exists via simple header check or assumption?
            // Checking file_exists for every image on frontend is slow.
            // We assume if this feature is on, WebP generation is also on.
            // Or we just output code and let browser decide (404 if missing is bad).
            // Better strategy: Only do this for local images where we can check existence?
            // For performance, we'll blindly assume WebP exists if it's a local upload.
            // To be safer, we should only do this if we are sure.
            // Let's rely on standard practice: <source srcset="image.webp" type="image/webp">

            return '<picture>' .
                   '<source srcset="' . $webp_url . '" type="image/webp">' .
                   '<img src="' . $original_url . '" ' . $attrs . '>' .
                   '</picture>';
        }, $content );
    }

    public function lazyload_css_background_script() {
        ?>
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            if ("IntersectionObserver" in window) {
                var lazyBgObserver = new IntersectionObserver(function(entries, observer) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("visible");
                            lazyBgObserver.unobserve(entry.target);
                        }
                    });
                });
                document.querySelectorAll(".lazy-bg").forEach(function(bg) {
                    lazyBgObserver.observe(bg);
                });
            }
        });
        </script>
        <style>
            .lazy-bg { background-image: none !important; }
            .lazy-bg.visible { background-image: inherit !important; transition: opacity 0.3s; }
        </style>
        <?php
    }

    public function auto_add_alt_tags( $content ) {
        if ( is_admin() || empty($content) ) return $content;
        $title = esc_attr( get_the_title() );
        $count = 0;

        // 1. Add Alt to images missing the attribute entirely
        $content = preg_replace_callback( '/<img(?![^>]*\balt=)([^>]*?)>/i', function( $matches ) use ( $title, &$count ) {
            $count++;
            $alt_text = ( $count > 1 ) ? "$title - " . sprintf( __( 'image %d', 'pls-optimize' ), $count ) : $title;
            return '<img alt="' . esc_attr( $alt_text ) . '" ' . ltrim($matches[1]) . '>';
        }, $content );

        // 2. Fix empty Alt attributes: alt="" or alt=''
        $content = preg_replace_callback( '/\balt=([\'"])([\'"])/i', function( $matches ) use ( $title, &$count ) {
            $count++;
            $alt_text = ( $count > 1 ) ? "$title - " . sprintf( __( 'image %d', 'pls-optimize' ), $count ) : $title;
            return 'alt="' . esc_attr( $alt_text ) . '"';
        }, $content );

        return $content;
    }

    /**
     * Dynamic Alt Fallback (v1.3.0)
     */
    public function dynamic_alt_fallback( $attr, $attachment ) {
        if ( empty( $attr['alt'] ) ) {
            $title = get_the_title( $attachment->ID );
            if ( empty( $title ) ) {
                $title = get_the_title(); // Fallback to current post title
            }
            $attr['alt'] = esc_attr( $title );
        }
        return $attr;
    }

    // Legacy only (PLS_USE_LEGACY_BUFFER) — remove after staging sign-off of PLS_Html_Pipeline.
    public function start_cdn_buffer() {
        ob_start( [ $this, 'rewrite_cdn_url' ] );
    }

    public function rewrite_cdn_url( $content ) {
        $cdn_url = untrailingslashit( $this->options['cdn_rewrite'] );
        $site_url = untrailingslashit( get_home_url() );

        if ( empty( $cdn_url ) || $cdn_url == $site_url ) {
            return $content;
        }

        $extensions = [ 'png', 'jpg', 'jpeg', 'gif', 'webp', 'css', 'js', 'pdf', 'mp4', 'svg' ];
        $ext_str = implode( '|', $extensions );

        // 1. Basic Src/Href Rewrite
        $regex = '#(' . preg_quote( $site_url ) . ')/(wp-content|wp-includes)/([^"\']+\.(' . $ext_str . '))#i';
        $content = preg_replace( $regex, $cdn_url . '/$2/$3', $content );

        // 2. Background CSS Rewrite (if enabled)
        if ( ! empty( $this->options['bg_cdn_rewrite'] ) ) {
            // Match url('...') or url("...") or url(...)
            // We need to catch relative paths or absolute paths in CSS
            // This is tricky on full HTML output.
            // We specifically target inline styles: style="..."

            $content = preg_replace_callback( '/style=[\'"](.*?)[\'"]/i', function($matches) use ($cdn_url, $site_url) {
                $style = $matches[1];
                // Replace site_url in style
                $style = str_replace( $site_url . '/wp-content', $cdn_url . '/wp-content', $style );
                return 'style="' . $style . '"';
            }, $content );
        }

        return $content;
    }
}
