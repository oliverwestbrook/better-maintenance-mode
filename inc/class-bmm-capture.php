<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Captures a page's header/footer (wp_ajax_bmm_capture) to pre-fill the HTML fields.
 * Best-effort, theme-dependent. Admin-only; the result is reviewed before saving.
 */
class BMM_Capture {

    /** Hook the AJAX action. */
    public function register() {
        add_action( 'wp_ajax_bmm_capture', array( $this, 'handle' ) );
    }

    /** Fetch the URL, extract + clean the header/footer, return them as HTML. */
    public function handle() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'bmm_capture', 'nonce' );

        $url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
        if ( ! $url || ! preg_match( '#^https?://#i', $url ) ) {
            wp_send_json_error( array( 'message' => 'Enter a valid http(s) URL.' ), 400 );
        }

        $opts = array(
            'strip_scripts' => $this->flag( 'strip_scripts' ),
            'strip_menu'    => $this->flag( 'strip_menu' ),
            'strip_search'  => $this->flag( 'strip_search' ),
            'keep_contact'  => $this->flag( 'keep_contact' ),
        );

        $response = wp_remote_get( $url, array(
            'timeout'     => 15,
            'redirection' => 3,
            'user-agent'  => 'BetterMaintenanceMode/' . BMM_VERSION . ' (' . home_url( '/' ) . ')',
        ) );
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => 'Could not fetch that URL: ' . $response->get_error_message() ), 400 );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $html = wp_remote_retrieve_body( $response );
        if ( $code < 200 || $code >= 400 || '' === trim( $html ) ) {
            wp_send_json_error( array( 'message' => 'That URL returned no usable HTML (HTTP ' . $code . ').' ), 400 );
        }
        if ( ! class_exists( 'DOMDocument' ) ) {
            wp_send_json_error( array( 'message' => 'PHP DOM extension is unavailable on this server.' ), 500 );
        }

        $result = $this->extract( $html, $url, $opts );
        if ( '' === $result['header'] && '' === $result['footer'] ) {
            wp_send_json_error( array( 'message' => "Couldn't find a header or footer on that page. Try a different URL or paste the HTML yourself." ), 200 );
        }

        wp_send_json_success( $result );
    }

    /** @param string $key Field name. @return bool POSTed checkbox is "1". */
    protected function flag( $key ) {
        return isset( $_POST[ $key ] ) && '1' === $_POST[ $key ];
    }

    /**
     * Parse the page and return cleaned header/footer HTML.
     *
     * @param string $html     Page HTML.
     * @param string $base_url URL it came from (for resolving relative links).
     * @param array  $opts     strip_scripts / strip_menu / strip_search / keep_contact.
     * @return array{header:string,footer:string}
     */
    protected function extract( $html, $base_url, array $opts ) {
        $prev = libxml_use_internal_errors( true );
        $doc  = new DOMDocument();
        $doc->loadHTML( '<?xml encoding="UTF-8">' . $html );
        libxml_clear_errors();
        libxml_use_internal_errors( $prev );

        $xpath = new DOMXPath( $doc );

        // Stylesheets + inline styles from <head>, in document order, so it stays styled.
        $styles = '';
        $head   = $doc->getElementsByTagName( 'head' )->item( 0 );
        if ( $head ) {
            foreach ( $head->childNodes as $node ) {
                if ( ! ( $node instanceof DOMElement ) ) continue;
                $tag = strtolower( $node->tagName );
                if ( 'link' === $tag && false !== stripos( $node->getAttribute( 'rel' ), 'stylesheet' ) ) {
                    $href = $node->getAttribute( 'href' );
                    if ( '' !== $href ) {
                        $node->setAttribute( 'href', $this->absolutize( $href, $base_url ) );
                        $styles .= $doc->saveHTML( $node ) . "\n";
                    }
                } elseif ( 'style' === $tag ) {
                    $styles .= $doc->saveHTML( $node ) . "\n";
                }
            }
        }

        $header_el = $this->first_match( $xpath, array(
            '//header',
            '//*[@role="banner"]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," site-header ")]',
            '//*[@id="masthead"]',
            '//*[@id="header"]',
        ) );
        $footer_el = $this->first_match( $xpath, array(
            '//footer',
            '//*[@role="contentinfo"]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," site-footer ")]',
            '//*[@id="colophon"]',
            '//*[@id="footer"]',
        ) );

        $header = $header_el ? $this->clean( $header_el, $doc, $xpath, $base_url, $opts ) : '';
        $footer = $footer_el ? $this->clean( $footer_el, $doc, $xpath, $base_url, $opts ) : '';

        return array(
            'header' => trim( $styles . $header ),
            'footer' => trim( $footer ),
        );
    }

    /**
     * Apply the strip/keep options to one region and return its outer HTML.
     *
     * @return string
     */
    protected function clean( DOMElement $el, DOMDocument $doc, DOMXPath $xpath, $base_url, array $opts ) {
        if ( $opts['strip_scripts'] ) {
            $this->remove( $xpath->query( './/script', $el ) );
        }

        if ( $opts['strip_search'] ) {
            $this->remove( $xpath->query(
                './/form[@role="search"]'
                . ' | .//*[contains(concat(" ",normalize-space(@class)," ")," search-form ")]'
                . ' | .//*[contains(concat(" ",normalize-space(@class)," ")," wp-block-search ")]'
                . ' | .//form[.//input[@type="search"]]',
                $el
            ) );
        }

        if ( $opts['strip_menu'] ) {
            $navs = $this->to_array( $xpath->query(
                './/nav'
                . ' | .//*[@role="navigation"]'
                . ' | .//*[contains(concat(" ",normalize-space(@class)," ")," menu ")]'
                . ' | .//*[contains(concat(" ",normalize-space(@class)," ")," main-navigation ")]'
                . ' | .//*[contains(concat(" ",normalize-space(@class)," ")," wp-block-navigation ")]',
                $el
            ) );
            foreach ( $navs as $nav ) {
                if ( ! $nav->parentNode ) continue; // already removed via a nested match
                $kept = $opts['keep_contact'] ? $this->contact_links( $nav, $doc, $xpath, $base_url ) : null;
                if ( $kept ) {
                    $nav->parentNode->replaceChild( $kept, $nav );
                } else {
                    $nav->parentNode->removeChild( $nav );
                }
            }
        }

        $this->absolutize_tree( $el, $xpath, $base_url );

        return $doc->saveHTML( $el );
    }

    /**
     * Pull tel:/mailto:/external links out of a nav into a plain container, or null.
     *
     * @return DOMElement|null
     */
    protected function contact_links( DOMElement $nav, DOMDocument $doc, DOMXPath $xpath, $base_url ) {
        $site_host = wp_parse_url( $base_url, PHP_URL_HOST );
        $kept      = array();

        foreach ( $this->to_array( $xpath->query( './/a[@href]', $nav ) ) as $a ) {
            $href = trim( $a->getAttribute( 'href' ) );
            if ( '' === $href ) continue;

            $is_tel  = 0 === stripos( $href, 'tel:' );
            $is_mail = 0 === stripos( $href, 'mailto:' );
            $is_ext  = false;
            if ( ! $is_tel && ! $is_mail && preg_match( '#^https?://#i', $href ) ) {
                $host   = wp_parse_url( $href, PHP_URL_HOST );
                $is_ext = $host && $site_host && 0 !== strcasecmp( $host, $site_host );
            }
            if ( $is_tel || $is_mail || $is_ext ) {
                $clone = $a->cloneNode( true );
                if ( $is_ext ) {
                    $clone->setAttribute( 'href', $this->absolutize( $href, $base_url ) );
                }
                $kept[] = $clone;
            }
        }

        if ( ! $kept ) return null;

        $wrap = $doc->createElement( 'div' );
        $wrap->setAttribute( 'class', 'bmm-kept-links' );
        foreach ( $kept as $i => $clone ) {
            if ( $i > 0 ) $wrap->appendChild( $doc->createTextNode( ' ' ) );
            $wrap->appendChild( $clone );
        }
        return $wrap;
    }

    /** Rewrite relative href/src/srcset under $el to absolute URLs. */
    protected function absolutize_tree( DOMElement $el, DOMXPath $xpath, $base_url ) {
        foreach ( array( 'href', 'src' ) as $attr ) {
            foreach ( $this->to_array( $xpath->query( ".//*[@$attr]", $el ) ) as $node ) {
                $node->setAttribute( $attr, $this->absolutize( $node->getAttribute( $attr ), $base_url ) );
            }
        }
        foreach ( $this->to_array( $xpath->query( './/*[@srcset]', $el ) ) as $node ) {
            $out = array();
            foreach ( array_filter( array_map( 'trim', explode( ',', $node->getAttribute( 'srcset' ) ) ) ) as $candidate ) {
                $parts    = preg_split( '/\s+/', $candidate, 2 );
                $parts[0] = $this->absolutize( $parts[0], $base_url );
                $out[]    = implode( ' ', $parts );
            }
            $node->setAttribute( 'srcset', implode( ', ', $out ) );
        }
    }

    /**
     * Resolve a possibly-relative URL against the captured page's URL.
     *
     * @return string
     */
    protected function absolutize( $url, $base ) {
        $url = trim( $url );
        if ( '' === $url ) return $url;
        if ( preg_match( '#^(data:|tel:|mailto:|javascript:|\#)#i', $url ) ) return $url;
        if ( preg_match( '#^https?://#i', $url ) ) return $url;
        if ( 0 === strpos( $url, '//' ) ) {
            $scheme = wp_parse_url( $base, PHP_URL_SCHEME );
            return ( $scheme ? $scheme : 'https' ) . ':' . $url;
        }

        $b = wp_parse_url( $base );
        if ( empty( $b['scheme'] ) || empty( $b['host'] ) ) return $url;
        $origin = $b['scheme'] . '://' . $b['host'] . ( isset( $b['port'] ) ? ':' . $b['port'] : '' );

        if ( 0 === strpos( $url, '/' ) ) {
            return $origin . $url;
        }
        $path = isset( $b['path'] ) ? $b['path'] : '/';
        $dir  = preg_replace( '#/[^/]*$#', '/', $path );
        return $origin . $dir . $url;
    }

    /**
     * @param array $queries XPath expressions, first non-empty wins.
     * @return DOMElement|null
     */
    protected function first_match( DOMXPath $xpath, array $queries ) {
        foreach ( $queries as $q ) {
            $r = $xpath->query( $q );
            if ( $r && $r->length ) return $r->item( 0 );
        }
        return null;
    }

    /** Remove every node in a list (snapshotting first; the list is live). */
    protected function remove( $nodes ) {
        foreach ( $this->to_array( $nodes ) as $node ) {
            if ( $node->parentNode ) $node->parentNode->removeChild( $node );
        }
    }

    /** @return DOMNode[] A plain array snapshot of a (live) node list. */
    protected function to_array( $nodes ) {
        $out = array();
        if ( $nodes ) {
            foreach ( $nodes as $node ) $out[] = $node;
        }
        return $out;
    }
}
