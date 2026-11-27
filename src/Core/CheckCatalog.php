<?php
declare(strict_types=1);


namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class CheckCatalog {
    public static function present( array $check ): ?array {
        $id       = (string) ( $check['id'] ?? '' );
        $severity = (string) ( $check['severity'] ?? '' );
        $context  = is_array( $check['context'] ?? null ) ? $check['context'] : [];

        if ( $id === '' ) return null;

        // Dynamic structural check: heading order skip (heading_order_0, heading_order_1...)
        if ( 'heading_order' === SnippetExtractor::normalize_id( $id ) ) {
            return self::present_heading_order( $check, $context );
        }

        $schema_prefix = self::present_schema_prefix( $id, $context );
        if ( $schema_prefix !== null ) {
            return $schema_prefix;
        }

        // Entradas del Bookman marcadas con 'data_first': manda el texto propio del check (con datos de la página);
        // el Bookman aporta el «por qué» (y el ejemplo, que el ensamblador lee aparte).
        $term       = Bookman::get_term( $id );
        $data_first = is_array( $term ) && ! empty( $term['data_first'] );

        if ( ! $data_first ) {
            $from_bookman = self::present_from_bookman( $id, $severity, $check );
            if ( $from_bookman !== null ) {
                return $from_bookman;
            }
        }

        $presented = self::present_own( $id, $severity, $context, $check );
        if ( $data_first && is_array( $presented ) && ! empty( $term['why_it_matters'] ) ) {
            $presented['why'] = $term['why_it_matters'];
        }

        return $presented;
    }

    private static function present_own( string $id, string $severity, array $context, array $check ): ?array {
        return match ( $id ) {
            'single_body' => self::present_single_body( $severity, $context ),
            'single_h1' => self::present_single_h1( $severity, $context ),
            'heading_hierarchy' => self::present_heading_hierarchy( $severity, $context ),
            'has_footer' => self::present_has_footer( $severity, $context ),
            'has_main' => self::present_has_main( $severity, $context ),
            'semantic_tags' => self::present_semantic_tags( $severity, $context ),
            'has_paragraphs' => self::present_has_paragraphs( $severity, $context ),
            'article_in_section' => [
                'title'   => __('Semantic content grouping', 'baloa-structure-auditor-seo'),
                'problem' => __('<article> inside <section> detected.', 'baloa-structure-auditor-seo'),
                'why'     => __('Semantic grouping improves structure for accessibility, crawling, and AI extraction.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ],

            'meta_title' => self::present_meta_title( $severity, $context ),
            'meta_description' => self::present_meta_description( $severity, $context ),
            'meta_canonical' => self::present_meta_canonical( $severity, $context ),
            'meta_robots' => self::present_meta_robots( $severity, $context ),
            'meta_viewport' => self::present_meta_viewport( $severity, $context ),
            'og_incomplete' => self::present_og_incomplete( $severity, $context ),
            'twitter_card' => self::present_twitter_card( $severity, $context ),
            'twitter_incomplete' => self::present_twitter_incomplete( $severity, $context ),

            'schema_present' => self::present_schema_present( $severity, $context ),
            'schema_json_ld_valid' => self::present_schema_json_ld_valid( $severity, $context ),
            'schema_microdata' => self::present_schema_microdata( $severity, $context ),
            'ai_crawlers_wildcard_blocked' => self::present_ai_crawlers_wildcard( $severity, $context ),
            'html_dom_depth' => self::present_html_dom_depth( $severity, $context ),
            'html_text_ratio' => self::present_html_text_ratio( $severity, $context ),
            'html_render_blocking' => self::present_html_render_blocking( $severity, $context ),
            'schema_entity_graph' => self::present_schema_entity_graph( $severity, $context ),
            'links_equity_loss' => self::present_links_equity_loss( $severity, $context ),
            'links_anchor_diversity' => self::present_links_anchor_diversity( $severity, $context ),
            'image_cls_prevention' => self::present_image_cls_prevention( $severity, $context ),
            'image_semantic_alt' => self::present_image_semantic_alt( $severity, $context ),
            'meta_ctr_power_words' => self::present_meta_ctr_power_words( $severity, $context ),
            'meta_ctr_cta' => self::present_meta_ctr_cta( $severity, $context ),
            'meta_intent_sync' => self::present_meta_intent_sync( $severity, $context ),
            'readability_ai_chunking' => self::present_readability_ai_chunking( $severity, $context ),
            'readability_gunning_fog' => self::present_readability_gunning_fog( $severity, $context ),
            'aeo_chunkability_score' => self::present_aeo_chunkability_score( $severity, $context ),
            'aeo_unbacked_claims' => self::present_aeo_unbacked_claims( $severity, $context ),
            'aeo_speakable_schema' => self::present_aeo_speakable_schema( $severity, $context ),
            'aeo_fact_tables' => self::present_aeo_fact_tables( $severity, $context ),
            'aeo_smart_sourcing' => self::present_aeo_smart_sourcing( $severity, $context ),
            'content_signals_present' => self::present_content_signals( $severity, $context, $check ),
            'agent_link_headers' => self::present_agent_link_headers( $severity, $context, $check ),
            'markdown_negotiation' => self::present_markdown_negotiation( $severity, $context, $check ),
            'agent_well_known_endpoints' => self::present_agent_well_known( $severity, $context, $check ),
            'ai_pay_per_crawl_402' => self::present_pay_per_crawl( $severity, $context, $check ),
            default => self::present_from_bookman( $id, $severity, $check ) ?? self::present_unknown( $id, $severity, $context, $check ),
        };
    }

    /**
     * Nombre visible (en español) de un check. Fuente única para listas, informes y tablas:
     * nunca devuelve el ID ni su versión con ucwords ("Html Dom Depth").
     */
    public static function display_name( string $id ): string {
        $id    = trim( $id );
        $names = self::get_display_names();
        if ( isset( $names[ $id ] ) ) {
            return $names[ $id ];
        }

        $dynamic = self::get_dynamic_display_name( $id );
        if ( null !== $dynamic ) {
            return $dynamic;
        }

        $base  = SnippetExtractor::normalize_id( $id );
        $terms = Bookman::get_terms();
        foreach ( array_unique( [ $id, $base ] ) as $candidate ) {
            if ( isset( $names[ $candidate ] ) ) {
                return $names[ $candidate ];
            }
            if ( ! empty( $terms[ $candidate ]['name'] ) ) {
                return (string) $terms[ $candidate ]['name'];
            }
            if ( Bookman::has_plain_language( $candidate ) ) {
                return Bookman::get_plain_language( $candidate )['plain_title'];
            }
        }

        return __( 'Technical check', 'baloa-structure-auditor-seo' );
    }

    /**
     * Nombre legible de un rastreador de IA a partir del sufijo de su ID (p. ej. "gptbot_openai_chatgpt").
     */
    public static function crawler_bot_label( string $suffix ): string {
        $suffix = trim( strtolower( $suffix ), '_' );
        $slug   = static fn( string $t ): string => trim( strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '_', $t ) ), '_' );
        $bots   = class_exists( '\BaloaStructureAuditorSEO\Free\Analyzers\LLMsChecker' ) ? \BaloaStructureAuditorSEO\Free\Analyzers\LLMsChecker::AI_CRAWLERS : [];
        foreach ( $bots as $bot => $label ) {
            if ( $suffix === $slug( "{$bot} ({$label})" ) || $suffix === $slug( (string) $bot ) ) {
                return "{$bot} ({$label})";
            }
        }
        return '' !== $suffix ? str_replace( '_', ' ', $suffix ) : __( 'AI crawler', 'baloa-structure-auditor-seo' );
    }

    /**
     * Nombres en español de checks sin término Bookman o cuyo título de catálogo está en inglés o es genérico.
     *
     * @return array<string,string>
     */
    private static function get_display_names(): array {
        return [
            'agent_link_headers'           => __( 'HTTP Link headers for AI agents', 'baloa-structure-auditor-seo' ),
            'agent_well_known_endpoints'   => __( 'AI agent discovery endpoints (/.well-known/)', 'baloa-structure-auditor-seo' ),
            'ai_pay_per_crawl_402'         => __( 'Pay Per Crawl policy (HTTP 402)', 'baloa-structure-auditor-seo' ),
            'ai_crawlers_wildcard_blocked' => __( 'AI crawlers blocked by the general rule (*) in robots.txt', 'baloa-structure-auditor-seo' ),
            'ai_crawlers_unlisted'         => __( 'AI crawlers without their own rule in robots.txt', 'baloa-structure-auditor-seo' ),
            'content_signals_present'      => __( 'AI content use signals (Content Signals in robots.txt)', 'baloa-structure-auditor-seo' ),
            'geo_authoritative_citations'  => __( 'Quotes from reliable sources', 'baloa-structure-auditor-seo' ),
            'geo_citation_readiness'       => __( 'Citability score (plugin criterion)', 'baloa-structure-auditor-seo' ),
            'geo_data_density'             => __( 'Quantitative data in the text', 'baloa-structure-auditor-seo' ),
            'geo_freshness_signals'        => __( 'Content update date', 'baloa-structure-auditor-seo' ),
            'geo_structured_tables'        => __( 'Data tables with headers', 'baloa-structure-auditor-seo' ),
            'gsc_not_indexed'              => __( 'Page not indexed on Google (Search Console)', 'baloa-structure-auditor-seo' ),
            'html_dom_depth'               => __( 'DOM depth and size', 'baloa-structure-auditor-seo' ),
            'html_render_blocking'         => __( 'Render-blocking resources', 'baloa-structure-auditor-seo' ),
            'html_text_ratio'              => __( 'Text-to-HTML ratio', 'baloa-structure-auditor-seo' ),
            'image_cls_prevention'         => __( 'Image dimensions to prevent layout shifts (CLS)', 'baloa-structure-auditor-seo' ),
            'image_semantic_alt'           => __( 'Quality of image alternative text (ALT)', 'baloa-structure-auditor-seo' ),
            'links_anchor_diversity'       => __( 'Link text variety (anchor text)', 'baloa-structure-auditor-seo' ),
            'links_equity_loss'            => __( 'External links on the page', 'baloa-structure-auditor-seo' ),
            'markdown_negotiation'         => __( 'Markdown version for AI agents (Accept: text/markdown)', 'baloa-structure-auditor-seo' ),
            'meta_canonical'               => __( 'Canonical URL (rel="canonical")', 'baloa-structure-auditor-seo' ),
            'meta_ctr_cta'                 => __( 'Call to action in the meta description', 'baloa-structure-auditor-seo' ),
            'meta_ctr_power_words'         => __( 'Eye-catching words in the title', 'baloa-structure-auditor-seo' ),
            'meta_intent_sync'             => __( 'Consistency between the title and the H1', 'baloa-structure-auditor-seo' ),
            'meta_robots'                  => __( 'Meta robots (page indexing)', 'baloa-structure-auditor-seo' ),
            'meta_viewport'                => __( 'Meta viewport (mobile adaptation)', 'baloa-structure-auditor-seo' ),
            'narrative_intro_missing'      => __( 'Introduction that presents the topic', 'baloa-structure-auditor-seo' ),
            'og_incomplete'                => __( 'Open Graph tags (social media preview)', 'baloa-structure-auditor-seo' ),
            'readability_ai_chunking'      => __( 'Block structure for AI (lists and tables)', 'baloa-structure-auditor-seo' ),
            'schema_entity_graph'          => __( 'Schema entity graph (connected @id)', 'baloa-structure-auditor-seo' ),
            'schema_microdata'             => __( 'Microdata in the HTML', 'baloa-structure-auditor-seo' ),
            'structure_single_h1'          => __( 'A single H1 on the page', 'baloa-structure-auditor-seo' ),
            'twitter_card'                 => __( 'Twitter Card (twitter:card)', 'baloa-structure-auditor-seo' ),
            'twitter_incomplete'           => __( 'Incomplete Twitter Card tags', 'baloa-structure-auditor-seo' ),
            'seogeoaeo_json_ld'            => __( 'JSON-LD structured data (SEO/GEO/AEO summary)', 'baloa-structure-auditor-seo' ),
            'seogeoaeo_llms_txt'           => __( 'llms.txt file (SEO/GEO/AEO summary)', 'baloa-structure-auditor-seo' ),
        ];
    }

    /**
     * Nombres de los IDs con prefijo dinámico (crawler_*, schema_field_*, og_*, twitter_*, claim_*, rec_*…).
     */
    private static function get_dynamic_display_name( string $id ): ?string {
        foreach ( [
            'crawler_allowed_'  => __( 'AI crawler allowed: %s', 'baloa-structure-auditor-seo' ),
            'crawler_blocked_'  => __( 'AI crawler blocked in robots.txt: %s', 'baloa-structure-auditor-seo' ),
            'crawler_unlisted_' => __( 'AI crawler without its own rule in robots.txt: %s', 'baloa-structure-auditor-seo' ),
        ] as $prefix => $format ) {
            if ( str_starts_with( $id, $prefix ) ) {
                return sprintf( $format, self::crawler_bot_label( substr( $id, strlen( $prefix ) ) ) );
            }
        }
        if ( str_starts_with( $id, 'schema_field_' ) ) {
            $parts = explode( '_', substr( $id, 13 ), 2 );
            /* translators: %s: propiedad de schema.org */
            return sprintf( __( 'Recommended Schema property: %s', 'baloa-structure-auditor-seo' ), $parts[1] ?? $parts[0] );
        }
        if ( str_starts_with( $id, 'schema_complete_' ) ) {
            /* translators: %s: tipo de schema.org */
            return sprintf( __( 'Recommended fields of the %s Schema', 'baloa-structure-auditor-seo' ), substr( $id, 16 ) );
        }
        if ( str_starts_with( $id, 'heading_order_' ) ) {
            return (string) ( Bookman::get_terms()['heading_order']['name'] ?? __( 'Heading order', 'baloa-structure-auditor-seo' ) );
        }
        if ( str_starts_with( $id, 'og_' ) ) {
            $prop = str_replace( '_', ':', str_starts_with( $id, 'og_og_' ) ? substr( $id, 3 ) : $id );
            /* translators: %s: propiedad Open Graph */
            return sprintf( __( 'Open Graph property: %s', 'baloa-structure-auditor-seo' ), $prop );
        }
        if ( str_starts_with( $id, 'twitter_' ) ) {
            /* translators: %s: etiqueta de Twitter */
            return sprintf( __( 'Twitter tag: %s', 'baloa-structure-auditor-seo' ), str_replace( '_', ':', $id ) );
        }
        if ( 1 === preg_match( '/^claim(_|$)/', $id ) ) {
            return __( 'Claim without a verifiable source', 'baloa-structure-auditor-seo' );
        }
        if ( str_starts_with( $id, 'rec_' ) && strlen( $id ) > 4 ) {
            /* translators: %s: nombre del check */
            return sprintf( __( 'Recommendation: %s', 'baloa-structure-auditor-seo' ), self::display_name( substr( $id, 4 ) ) );
        }
        if ( str_starts_with( $id, 'cwv_cat_' ) ) {
            $cats = [
                'performance'    => __( 'Performance', 'baloa-structure-auditor-seo' ),
                'accessibility'  => __( 'Accessibility', 'baloa-structure-auditor-seo' ),
                'best_practices' => __( 'Best practices', 'baloa-structure-auditor-seo' ),
                'seo'            => 'SEO',
            ];
            $cat = substr( $id, 8 );
            /* translators: %s: categoría de Lighthouse */
            return sprintf( __( 'Lighthouse category: %s', 'baloa-structure-auditor-seo' ), $cats[ $cat ] ?? str_replace( '_', ' ', $cat ) );
        }
        return null;
    }

    private static function present_from_bookman( string $id, string $severity, array $check ): ?array {
        $term = \BaloaStructureAuditorSEO\Core\Bookman::get_term( $id );
        if ( ! $term ) {
            return null;
        }

        if ( ! empty( $check['message'] ) ) {
            $problem = $check['message'];
        } elseif ( $severity === 'pass' ) {
            /* translators: %s: Short definition of the term. */
            $problem = sprintf( __( 'Passed: %s', 'baloa-structure-auditor-seo' ), $term['short_definition'] );
        } else {
            $problem = $term['recommendation'];
        }

        // La recomendación concreta del check (con datos de la página) prevalece sobre la genérica de Bookman.
        $own_rec = is_string( $check['recommendation'] ?? null ) ? trim( $check['recommendation'] ) : '';

        return [
            'title'   => $term['name'],
            'problem' => $problem,
            'why'     => $term['why_it_matters'],
            'how'     => [ '' !== $own_rec ? $own_rec : $term['recommendation'] ],
        ];
    }

    private static function present_schema_prefix( string $id, array $context ): ?array {
        if ( str_starts_with( $id, 'schema_field_' ) ) {
            $parts = explode( '_', $id );
            $field = (string) ( $context['field'] ?? end( $parts ) );
            $type  = (string) ( $context['type'] ?? 'WebPage' );
            return self::build_schema_field_presentation( $type, $field );
        }
        if ( str_starts_with( $id, 'schema_complete_' ) ) {
            $type = (string) ( $context['type'] ?? 'WebPage' );
            return [
                'title'   => __( 'Schema completeness', 'baloa-structure-auditor-seo' ),
                'problem' => sprintf( __( 'Schema %s: recommended fields complete.', 'baloa-structure-auditor-seo' ), $type ),
                'why'     => __( 'A complete Schema block improves eligibility for rich results.', 'baloa-structure-auditor-seo' ),
                'how'     => [],
            ];
        }
        return null;
    }

    private static function build_schema_field_presentation( string $type, string $field ): array {
        /* translators: %s: propiedad de schema.org */
        $title = sprintf( __( 'Recommended Schema property: %s', 'baloa-structure-auditor-seo' ), $field );
        if ( $field === 'url' ) {
            return [
                'title'   => $title,
                'problem' => sprintf( __( 'The Schema entity "%s" does not include the "url" property (the entity\'s canonical web address).', 'baloa-structure-auditor-seo' ), $type ),
                'why'     => __( 'The "url" property is the canonical identifier in JSON-LD. It lets Google and AIs link the entity to the official website.', 'baloa-structure-auditor-seo' ),
                'how'     => [ sprintf( __( 'Add `"url": "https://yourdomain.com%s"` inside the JSON-LD object of the "%s" entity.', 'baloa-structure-auditor-seo' ), ( $type === 'WebPage' ? '/' : '/recurso/' ), $type ) ],
            ];
        }
        return [
            'title'   => $title,
            'problem' => sprintf( __( 'The Schema entity "%s" does not include the recommended property "%s".', 'baloa-structure-auditor-seo' ), $type, $field ),
            'why'     => __( 'Filling in recommended properties prevents warnings in Search Console and improves the entity\'s indexing.', 'baloa-structure-auditor-seo' ),
            'how'     => [ sprintf( __( 'Add the "%s" property with its value inside the JSON-LD object of "%s".', 'baloa-structure-auditor-seo' ), $field, $type ) ],
        ];
    }

    private static function present_unknown( string $id, string $severity, array $context, array $check ): array {
        $crawler = self::present_dynamic_crawler( $id, $severity, $context );
        if ( $crawler !== null ) {
            return $crawler;
        }

        $title   = self::display_name( $id );
        $message = (string) ( $check['message'] ?? $context['message'] ?? '' );
        if ( $message !== '' ) {
            $problem = $message;
        } elseif ( $severity === 'pass' ) {
            /* translators: %s: Title of the check that passed. */
            $problem = sprintf( __( 'The "%s" check passed.', 'baloa-structure-auditor-seo' ), $title );
        } else {
            /* translators: %s: Title of the check with an issue. */
            $problem = sprintf( __( 'An area for improvement was found in: %s.', 'baloa-structure-auditor-seo' ), $title );
        }

        return [
            'title'   => $title,
            'problem' => $problem,
            'why'     => __( 'This item is part of your site\'s structural audit and affects visibility in search engines and artificial intelligence.', 'baloa-structure-auditor-seo' ),
            'how'     => [],
        ];
    }

    private static function present_heading_order( array $check, array $context ): array {
        $expected = 'h2';
        $off_tag  = '';
        $prev_tag = '';
        $text     = '';

        $message = (string) ( $check['message'] ?? '' );
        if ( preg_match( '/<(h[1-6])>\s*after\s*<h([1-6])>/i', $message, $m ) ) {
            $off_tag  = strtolower( $m[1] );
            $prev_tag = 'h' . (int) $m[2];
            $expected = 'h' . ( (int) $m[2] + 1 );
        }
        if ( preg_match( '/[—\-]\s*"?(.*?)"?\s*$/u', $message, $t ) ) {
            $text = trim( $t[1], " \t\n\r\0\x0B\"—”" );
        }

        $problem = ( $off_tag !== '' && $prev_tag !== '' )
            ? sprintf(
                /* translators: 1: offending heading tag, 2: previous heading tag, 3: expected heading tag, 4: heading text */
                __( '<%1$s> appears after <%2$s> without an intermediate <%3$s>. Affected heading: "%4$s".', 'baloa-structure-auditor-seo' ),
                $off_tag,
                $prev_tag,
                $expected,
                $text
            )
            : __( 'The heading sequence skips a level (for example H1 -> H3 without an intermediate H2).', 'baloa-structure-auditor-seo' );

        return [
            'title'   => __( 'Consecutive heading order (skipped level)', 'baloa-structure-auditor-seo' ),
            'problem' => $problem,
            'why'     => __( 'Search engines and AI split content using heading levels; a skipped level attaches a subtitle to the wrong context and breaks the entity hierarchy.', 'baloa-structure-auditor-seo' ),
            'how'     => [
                __( 'Step 1 (Locate): Open the post in the block editor and turn on the outline view (list icon).', 'baloa-structure-auditor-seo' ),
                /* translators: 1: offending heading tag, 2: expected heading tag */
                sprintf( __( 'Step 2 (Implement): Change the flagged <%1$s> into <%2$s> to restore the sequence.', 'baloa-structure-auditor-seo' ), $off_tag !== '' ? $off_tag : 'h3', $expected ),
                __( 'Step 3 (Validate): Analyze the URL again in the Structural SEO module and confirm no skipped levels remain.', 'baloa-structure-auditor-seo' ),
            ],
        ];
    }

    private static function present_single_body( string $severity, array $context ): array {
        $count = (int) ( $context['count'] ?? 0 );

        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Valid HTML body', 'baloa-structure-auditor-seo'),
                'problem' => __('Exactly one <body> tag was found.', 'baloa-structure-auditor-seo'),
                'why'     => __('Valid HTML reduces crawler confusion and prevents rendering edge cases.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Valid HTML body', 'baloa-structure-auditor-seo'),
            /* translators: %d: Number of body tags found. */
            'problem' => sprintf( __('Found %d <body> tags (should be 1).', 'baloa-structure-auditor-seo'), $count ),
            'why'     => __('Duplicate <body> tags confuse crawlers and AI bots, causing indexing errors and broken rendering on mobile devices.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Edit your theme\'s header.php and footer.php to ensure only ONE <body> opening and closing tag exists across all template files.', 'baloa-structure-auditor-seo'),
                __('If using a page builder (Elementor, Divi), check the theme builder templates for duplicate body wrappers.', 'baloa-structure-auditor-seo'),
                __('Verify your child theme is not accidentally injecting a second <body> via a hook or filter.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_single_h1( string $severity, array $context ): array {
        $count = (int) ( $context['count'] ?? 0 );

        if ( $severity === 'pass' ) {
            $value = (string) ( $context['value'] ?? '' );
            if ( $value !== '' ) {
                /* translators: %s: Title or content of the H1 heading. */
                $problem = sprintf( __('Exactly one <h1> was found: "%s".', 'baloa-structure-auditor-seo'), $value );
            } else {
                $problem = __('Exactly one <h1> was found.', 'baloa-structure-auditor-seo');
            }
            return [
                'title'   => __('Single H1', 'baloa-structure-auditor-seo'),
                'problem' => $problem,
                'why'     => __('The H1 is a primary on-page topic signal used by search engines and AI systems to understand what the page is about.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        if ( $count <= 0 ) {
            $texts = is_array( $context['texts'] ?? null ) ? $context['texts'] : [];
            $sample = ! empty( $texts ) ? ' "' . implode( '", "', array_slice( $texts, 0, 3 ) ) . '"' : '';
            return [
                'title'   => __('Single H1', 'baloa-structure-auditor-seo'),
                'problem' => __('No <h1> heading was found on the page.', 'baloa-structure-auditor-seo'),
                'why'     => __('Without a clear main heading, relevance signals are weaker and it is harder for crawlers and AI to summarize the page.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('In your WordPress editor, set the main title block to "Heading 1" (H1) level.', 'baloa-structure-auditor-seo'),
                    __('If using a theme that hides the H1, edit single.php or page.php and add: <h1><?php the_title(); ?></h1>.', 'baloa-structure-auditor-seo'),
                    __('Use <h2>/<h3> for section headings inside the content, not additional <h1> tags.', 'baloa-structure-auditor-seo'),
                ],
            ];
        }

        $texts = is_array( $context['texts'] ?? null ) ? $context['texts'] : [];
        $sample = ! empty( $texts ) ? ': "' . implode( '", "', array_slice( $texts, 0, 3 ) ) . '"' : '';
        return [
            'title'   => __('Single H1', 'baloa-structure-auditor-seo'),
            /* translators: 1: Number of H1 tags found. 2: Sample of H1 texts. */
            'problem' => sprintf( __('Found %1$d <h1> tags%2$s (should be 1).', 'baloa-structure-auditor-seo'), $count, $sample ),
            'why'     => __('Multiple H1 tags dilute topic focus. Search engines and AI struggle to determine the primary topic of your page.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Keep one <h1> for the main page title only.', 'baloa-structure-auditor-seo'),
                __('Convert other H1 tags into <h2> or <h3> depending on the hierarchy: edit the heading block in WordPress and select a lower level.', 'baloa-structure-auditor-seo'),
                __('In your theme\'s single.php, check that only the post title outputs as H1, not widget titles or logo text.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_heading_hierarchy( string $severity, array $context ): array {
        if ( $severity === 'pass' ) {
            $count = (int) ( $context['h2_count'] ?? 0 );
            return [
                'title'   => __('Heading hierarchy', 'baloa-structure-auditor-seo'),
                /* translators: %d: Number of H2 headings detected. */
                'problem' => sprintf( __('<h2> headings detected (%d).', 'baloa-structure-auditor-seo'), $count ),
                'why'     => __('A logical hierarchy helps crawlers and AI segment content into understandable sections.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        $h3_count = (int) ( $context['h3_count'] ?? 0 );
        return [
            'title'   => __('Heading hierarchy', 'baloa-structure-auditor-seo'),
            'problem' => $h3_count > 0
                ? __('There are <h3> headings without any preceding <h2> headings (broken hierarchy).', 'baloa-structure-auditor-seo')
                : __('Heading hierarchy has issues.', 'baloa-structure-auditor-seo'),
            'why'     => __('Skipping heading levels reduces structural clarity, which can harm SEO and AI extraction.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Structure headings in order: H1 → H2 → H3 without skipping levels.', 'baloa-structure-auditor-seo'),
                __('If you need a sub-section under an H1, start with an H2.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_has_footer( string $severity, array $context ): array {
        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Semantic footer', 'baloa-structure-auditor-seo'),
                'problem' => __('A <footer> element was found.', 'baloa-structure-auditor-seo'),
                'why'     => __('Semantic landmarks improve accessibility and document structure for crawlers.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Semantic footer', 'baloa-structure-auditor-seo'),
            'problem' => __('No <footer> element was found.', 'baloa-structure-auditor-seo'),
            'why'     => __('Without semantic landmarks, page structure is less explicit for accessibility tools and crawlers, and footer links may be misinterpreted as main content.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Edit footer.php of your theme: wrap the entire footer area in <footer>...</footer> tags.', 'baloa-structure-auditor-seo'),
                __('If using a page builder, set the footer section container to use the HTML5 semantic tag "Footer" instead of "DIV".', 'baloa-structure-auditor-seo'),
                __('Do NOT wrap the entire <body> content in <footer> — only the bottom section with copyright, legal links, and secondary navigation.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_has_main( string $severity, array $context ): array {
        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Main content landmark', 'baloa-structure-auditor-seo'),
                'problem' => __('A <main> element was found.', 'baloa-structure-auditor-seo'),
                'why'     => __('The <main> landmark helps crawlers and AI identify the primary content versus navigation and boilerplate.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Main content landmark', 'baloa-structure-auditor-seo'),
            'problem' => __('No <main> element was found.', 'baloa-structure-auditor-seo'),
            'why'     => __('When the main content is not clearly delimited, AI and crawlers may misinterpret navigation or footer content as part of the main topic.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Edit your theme\'s header.php: close <header> and open <main> before the content loop.', 'baloa-structure-auditor-seo'),
                __('Edit footer.php: close </main> before opening <footer>.', 'baloa-structure-auditor-seo'),
                __('In page builders (Elementor/Gutenberg): wrap the content blocks in a Container/Group and assign it role="main" or use a semantic HTML5 element.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_semantic_tags( string $severity, array $context ): array {
        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Semantic sections', 'baloa-structure-auditor-seo'),
                'problem' => __('Semantic tags (<section> and/or <article>) were detected.', 'baloa-structure-auditor-seo'),
                'why'     => __('Semantic chunking helps crawlers and AI segment and interpret content more accurately.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Semantic sections', 'baloa-structure-auditor-seo'),
            'problem' => __('No <section> or <article> elements were detected.', 'baloa-structure-auditor-seo'),
            'why'     => __('Without semantic blocks, pages are harder to process into meaningful chunks for search engines and AI systems.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Wrap related content blocks in <section> or <article>.', 'baloa-structure-auditor-seo'),
                __('Use headings inside those blocks to reinforce structure.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_has_paragraphs( string $severity, array $context ): array {
        $count = (int) ( $context['count'] ?? 0 );

        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Paragraph structure', 'baloa-structure-auditor-seo'),
                /* translators: %d: Number of paragraph tags detected. */
                'problem' => sprintf( __('<p> tags detected (%d).', 'baloa-structure-auditor-seo'), $count ),
                'why'     => __('Paragraph markup makes content easier to parse for SEO, accessibility, and AI extraction.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Paragraph structure', 'baloa-structure-auditor-seo'),
            'problem' => __('No <p> tags were found.', 'baloa-structure-auditor-seo'),
            'why'     => __('If content is not marked up as paragraphs, it becomes harder to process and can reduce readability signals and extraction quality.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Use <p> tags for body text instead of plain text nodes or generic containers.', 'baloa-structure-auditor-seo'),
                __('Ensure your editor/page builder outputs semantic paragraph markup.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_meta_title( string $severity, array $context ): array {
        $length = (int) ( $context['length'] ?? 0 );
        $value  = (string) ( $context['value'] ?? '' );

        return match ( $severity ) {
            'error' => [
                'title'   => __('Title tag', 'baloa-structure-auditor-seo'),
                'problem' => __('The <title> tag is missing.', 'baloa-structure-auditor-seo'),
                'why'     => __('The title tag is one of the strongest on-page relevance signals and is shown in search results.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('Add a unique, descriptive title between 30 and 60 characters.', 'baloa-structure-auditor-seo'),
                    __('Include the primary keyword and a clear value proposition.', 'baloa-structure-auditor-seo'),
                ],
            ],
            'warning' => [
                'title'   => __('Title tag', 'baloa-structure-auditor-seo'),
                'problem' => $value !== ''
                    /* translators: 1: Title length in characters, 2: Actual title text content. */
                    ? sprintf( __('The <title> length is not optimal (%1$d characters): "%2$s".', 'baloa-structure-auditor-seo'), $length, $value )
                    /* translators: %d: Title length in characters. */
                    : sprintf( __('The <title> length is not optimal (%d characters).', 'baloa-structure-auditor-seo'), $length ),
                'why'     => __('Very short titles miss context; very long titles may be truncated in search results.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('Keep the title between 30 and 60 characters.', 'baloa-structure-auditor-seo'),
                    __('Front-load the important terms.', 'baloa-structure-auditor-seo'),
                ],
            ],
            default => [
                'title'   => __('Title tag', 'baloa-structure-auditor-seo'),
                'problem' => $value !== ''
                    /* translators: 1: Title length in characters, 2: Actual title text content. */
                    ? sprintf( __('The <title> looks good (%1$d characters): "%2$s".', 'baloa-structure-auditor-seo'), $length, $value )
                    /* translators: %d: Title length in characters. */
                    : sprintf( __('The <title> looks good (%d characters).', 'baloa-structure-auditor-seo'), $length ),
                'why'     => __('A well-formed title improves relevance and click-through rate.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ],
        };
    }

    private static function present_meta_description( string $severity, array $context ): array {
        $length = (int) ( $context['length'] ?? 0 );
        $value  = (string) ( $context['value'] ?? '' );

        return match ( $severity ) {
            'error' => [
                'title'   => __('Meta description', 'baloa-structure-auditor-seo'),
                'problem' => __('The meta description is missing.', 'baloa-structure-auditor-seo'),
                'why'     => __('While not a direct ranking factor, meta descriptions strongly affect CTR and are often used by AI systems to summarize pages.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('Add a meta description between 70 and 155 characters.', 'baloa-structure-auditor-seo'),
                    __('Include the primary keyword and a clear benefit or call to action.', 'baloa-structure-auditor-seo'),
                ],
            ],
            'warning' => [
                'title'   => __('Meta description', 'baloa-structure-auditor-seo'),
                /* translators: %d: Meta description length in characters. */
                'problem' => sprintf( __('The meta description length is not optimal (%d characters).', 'baloa-structure-auditor-seo'), $length ),
                'why'     => __('Very short descriptions miss persuasion; very long ones may be truncated.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('Keep it between 70 and 155 characters.', 'baloa-structure-auditor-seo'),
                    __('Make it descriptive and specific to the page.', 'baloa-structure-auditor-seo'),
                ],
            ],
            default => [
                'title'   => __('Meta description', 'baloa-structure-auditor-seo'),
                /* translators: %d: Meta description length in characters. */
                'problem' => sprintf( __('The meta description looks good (%d characters).', 'baloa-structure-auditor-seo'), $length ),
                'why'     => __('A good meta description improves click-through rate and snippet quality.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ],
        };
    }

    private static function present_meta_canonical( string $severity, array $context ): array {
        $value = (string) ( $context['value'] ?? '' );
        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Canonical URL', 'baloa-structure-auditor-seo'),
                /* translators: %s: Canonical URL. */
                'problem' => $value !== '' ? sprintf( __('The canonical URL is set: %s', 'baloa-structure-auditor-seo'), $value ) : __('The canonical URL is set.', 'baloa-structure-auditor-seo'),
                'why'     => __('The canonical URL groups duplicate URLs and makes sure the correct version is indexed.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Canonical URL', 'baloa-structure-auditor-seo'),
            'problem' => __('No canonical URL found (<link rel="canonical">).', 'baloa-structure-auditor-seo'),
            'why'     => __('Without a canonical URL, search engines may index variants of the URL you do not want and split the ranking between them.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Add a canonical tag that points to the page\'s main URL.', 'baloa-structure-auditor-seo'),
                __('Check that it matches the final URL, after redirects.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_meta_robots( string $severity, array $context ): array {
        $value = (string) ( $context['value'] ?? '' );

        return match ( $severity ) {
            'error' => [
                'title'   => __('Robots meta', 'baloa-structure-auditor-seo'),
                'problem' => $value !== ''
                    /* translators: %s: Directives found in robots meta tag. */
                    ? sprintf( __('The meta robots contains "noindex": %s', 'baloa-structure-auditor-seo'), $value )
                    : __('The meta robots contains "noindex".', 'baloa-structure-auditor-seo'),
                'why'     => __('Pages with noindex do not appear in search results, and AI crawlers usually ignore them.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('Remove "noindex" if this page should appear in search engines.', 'baloa-structure-auditor-seo'),
                    __('Check that another plugin or the theme template is not adding it.', 'baloa-structure-auditor-seo'),
                ],
            ],
            'warning' => [
                'title'   => __('Robots meta', 'baloa-structure-auditor-seo'),
                'problem' => __('The meta robots is missing (by default it is read as index, follow).', 'baloa-structure-auditor-seo'),
                'why'     => __('Stating it explicitly avoids doubts and accidental indexing problems.', 'baloa-structure-auditor-seo'),
                'how'     => [
                    __('Add the <meta name="robots" content="index, follow"> tag if appropriate.', 'baloa-structure-auditor-seo'),
                ],
            ],
            default => [
                'title'   => __('Robots meta', 'baloa-structure-auditor-seo'),
                /* translators: %s: Robots meta tag value. */
                'problem' => $value !== '' ? sprintf( __('The meta robots is set: %s', 'baloa-structure-auditor-seo'), $value ) : __('The meta robots is set.', 'baloa-structure-auditor-seo'),
                'why'     => __('Correct directives make search engines crawl and index your content the way you want.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ],
        };
    }

    private static function present_meta_viewport( string $severity, array $context ): array {
        $value = (string) ( $context['value'] ?? '' );

        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Viewport meta', 'baloa-structure-auditor-seo'),
                /* translators: %s: Viewport meta tag content. */
                'problem' => $value !== '' ? sprintf( __('The meta viewport is set: %s', 'baloa-structure-auditor-seo'), $value ) : __('The meta viewport is set.', 'baloa-structure-auditor-seo'),
                'why'     => __('The meta viewport is needed for the page to display well on mobile, and that affects SEO.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Viewport meta', 'baloa-structure-auditor-seo'),
            'problem' => __('The meta viewport is missing.', 'baloa-structure-auditor-seo'),
            'why'     => __('Without it, the page may display poorly on mobile, which worsens the experience and the ranking.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Add the <meta name="viewport" content="width=device-width, initial-scale=1"> tag.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_og_incomplete( string $severity, array $context ): array {
        $missing = is_array( $context['missing'] ?? null ) ? $context['missing'] : [];

        return [
            'title'   => __('Open Graph tags', 'baloa-structure-auditor-seo'),
            'problem' => ! empty( $missing )
                /* translators: %s: Comma-separated list of missing Open Graph properties. */
                ? sprintf( __('Open Graph is incomplete. Missing: %s.', 'baloa-structure-auditor-seo'), implode( ', ', $missing ) )
                : __('Open Graph is incomplete.', 'baloa-structure-auditor-seo'),
            'why'     => __('Open Graph tags control how the page appears when shared and can provide extra context for some AI systems.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Add og:title, og:description, og:image, og:type, and og:url.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_twitter_card( string $severity, array $context ): array {
        $value = (string) ( $context['value'] ?? '' );

        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Twitter Card', 'baloa-structure-auditor-seo'),
                /* translators: %s: Twitter Card card type value. */
                'problem' => $value !== '' ? sprintf( __('The Twitter Card is set: %s', 'baloa-structure-auditor-seo'), $value ) : __('The Twitter Card is set.', 'baloa-structure-auditor-seo'),
                'why'     => __('It controls how your content looks when shared on X/Twitter.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Twitter Card', 'baloa-structure-auditor-seo'),
            'problem' => __('The Twitter Card tag (twitter:card) is missing.', 'baloa-structure-auditor-seo'),
            'why'     => __('Without it, the sharing preview may be incomplete and attract fewer clicks.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Add the <meta name="twitter:card" content="summary_large_image"> tag.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_twitter_incomplete( string $severity, array $context ): array {
        $missing = is_array( $context['missing'] ?? null ) ? $context['missing'] : [];

        return [
            'title'   => __('Twitter meta tags', 'baloa-structure-auditor-seo'),
            'problem' => ! empty( $missing )
                /* translators: %s: Comma-separated list of missing Twitter meta tags. */
                ? sprintf( __('Twitter meta tags are incomplete. Missing: %s.', 'baloa-structure-auditor-seo'), implode( ', ', $missing ) )
                : __('Twitter meta tags are incomplete.', 'baloa-structure-auditor-seo'),
            'why'     => __('Completing Twitter meta improves share previews and consistency across platforms.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Add twitter:title, twitter:description, and twitter:image.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_schema_present( string $severity, array $context ): array {
        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Schema.org presence', 'baloa-structure-auditor-seo'),
                'problem' => __('Schema.org markup was detected.', 'baloa-structure-auditor-seo'),
                'why'     => __('Schema markup improves eligibility for rich results and helps AI systems understand the content type.', 'baloa-structure-auditor-seo'),
                'how'     => [],
            ];
        }

        return [
            'title'   => __('Schema.org presence', 'baloa-structure-auditor-seo'),
            'problem' => __('No Schema.org markup was detected (no JSON-LD and no microdata).', 'baloa-structure-auditor-seo'),
            'why'     => __('Without Schema, your content is less likely to qualify for rich results (stars, FAQs, recipes) and harder for AI systems to classify and cite.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Add JSON-LD structured data to your page header. In WordPress, use a SEO plugin (Yoast, RankMath) or this plugin\'s Auto-Fix feature.', 'baloa-structure-auditor-seo'),
                __('Start with the schema type matching your content: Article for blog posts, Product for e-commerce, FAQPage for Q&A pages, LocalBusiness for physical stores.', 'baloa-structure-auditor-seo'),
                __('Place the JSON-LD <script type="application/ld+json"> block inside <head> or just before </body>.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_schema_json_ld_valid( string $severity, array $context ): array {
        return [
            'title'   => __('JSON-LD validity', 'baloa-structure-auditor-seo'),
            'problem' => __('JSON-LD was found but could not be parsed (invalid JSON).', 'baloa-structure-auditor-seo'),
            'why'     => __('Invalid JSON-LD is ignored by search engines and AI crawlers.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Validate your JSON-LD with Google Rich Results Test.', 'baloa-structure-auditor-seo'),
                __('Fix syntax errors such as missing quotes, trailing commas, or broken braces.', 'baloa-structure-auditor-seo'),
            ],
        ];
    }

    private static function present_schema_microdata( string $severity, array $context ): array {
        $types = is_array( $context['types'] ?? null ) ? $context['types'] : [];
        return [
            'title'   => __('Microdata detected', 'baloa-structure-auditor-seo'),
            'problem' => ! empty( $types )
                /* translators: %s: Comma-separated list of Schema types found in Microdata. */
                ? sprintf( __('Microdata detected: %s', 'baloa-structure-auditor-seo'), implode( ', ', $types ) )
                : __('Microdata detected.', 'baloa-structure-auditor-seo'),
            'why'     => __('Microdata can provide structured information for crawlers, but JSON-LD is typically easier to maintain.', 'baloa-structure-auditor-seo'),
            'how'     => [],
        ];
    }

    // -- AI Crawler consolidated warning ------------------------------------

    private static function present_ai_crawlers_wildcard( string $severity, array $context ): array {
        $count      = (int) ( $context['blocked_count'] ?? 0 );
        $bots       = is_array( $context['blocked_bots'] ?? null ) ? $context['blocked_bots'] : [];
        $directives = (string) ( $context['allow_directives'] ?? '' );

        $bot_list = ! empty( $bots ) ? implode( ', ', $bots ) : __('Several AI crawlers', 'baloa-structure-auditor-seo');

        return [
            'title'   => __('AI crawlers blocked by a general rule', 'baloa-structure-auditor-seo'),
            'problem' => sprintf(
                /* translators: 1: Count of blocked AI crawlers, 2: List of blocked bots. */
                __('%1$d AI crawler(s) are indirectly blocked by a general (*) Disallow rule in robots.txt: %2$s.', 'baloa-structure-auditor-seo'),
                $count,
                $bot_list
            ),
            'why'     => __('A general "User-agent: * / Disallow: /" rule keeps AI crawlers from reading your content: search engines and AI search crawlers cannot access your pages, and your visibility drops sharply.', 'baloa-structure-auditor-seo'),
            'how'     => [
                __('Use the Auto-Fix or copy the Allow directives shown below and paste them into your robots.txt BEFORE the general Disallow rule.', 'baloa-structure-auditor-seo'),
                __('Each directive explicitly allows access for a specific AI crawler.', 'baloa-structure-auditor-seo'),
                __('After editing it, check that your robots.txt is visible at yourdomain.com/robots.txt.', 'baloa-structure-auditor-seo'),
            ],
            'context' => [
                'allow_directives' => $directives,
            ],
        ];
    }

    private static function present_dynamic_crawler( string $id, string $severity, array $context ): ?array {
        if ( str_starts_with( $id, 'crawler_blocked_' ) || str_starts_with( $id, 'crawler_unlisted_' ) || str_starts_with( $id, 'crawler_allowed_' ) ) {
            $bot = (string) ( $context['bot'] ?? '' );

            if ( $severity === 'pass' ) {
                return [
                    'title'   => self::display_name( $id ),
                    /* translators: %s: AI crawler name. */
                    'problem' => $bot !== '' ? sprintf( __( 'AI crawler allowed: %s', 'baloa-structure-auditor-seo' ), $bot ) : __( 'The AI crawler is allowed access.', 'baloa-structure-auditor-seo' ),
                    'why'     => __( 'AI search bots need to read your site to cite you; training bots (GPTBot, ClaudeBot, Google-Extended) only collect content to train models.', 'baloa-structure-auditor-seo' ),
                    'how'     => [],
                ];
            }

            $is_blocked = str_starts_with( $id, 'crawler_blocked_' );
            if ( $is_blocked && 'training' === ( $context['purpose'] ?? '' ) ) {
                return [
                    'title'   => self::display_name( $id ),
                    /* translators: %s: AI crawler name. */
                    'problem' => sprintf( __( 'Training bot blocked in robots.txt: %s. This is informational.', 'baloa-structure-auditor-seo' ), $bot ),
                    'why'     => __( 'This bot only collects content to train AI models. Blocking it does not affect appearing in its searches: that depends on its search bot.', 'baloa-structure-auditor-seo' ),
                    'how'     => [ __( 'Nothing needs to change if you do not want it to train on your content.', 'baloa-structure-auditor-seo' ) ],
                ];
            }
            return [
                'title'   => self::display_name( $id ),
                'problem' => $bot !== ''
                    ? ( $is_blocked 
                        /* translators: %s: AI crawler name. */
                        ? sprintf( __( 'AI crawler explicitly blocked in robots.txt: %s', 'baloa-structure-auditor-seo' ), $bot ) 
                        /* translators: %s: AI crawler name. */
                        : sprintf( __( 'AI crawler without an explicit rule in robots.txt: %s', 'baloa-structure-auditor-seo' ), $bot ) )
                    : __( 'An AI crawler access problem was detected.', 'baloa-structure-auditor-seo' ),
                'why'     => __( 'If the bot is used to search or answer (such as PerplexityBot), blocking it removes you from that AI\'s answers. If it is only used to train models, it does not affect your visibility.', 'baloa-structure-auditor-seo' ),
                'how'     => [
                    __( 'Review and manually adjust the corresponding User-agent rules in your robots.txt file.', 'baloa-structure-auditor-seo' ),
                ],
            ];
        }

        return null;
    }

    private static function present_html_dom_depth( string $severity, array $context ): array {
        $depth     = (int) ( $context['depth'] ?? 0 );
        $nodes     = (int) ( $context['nodes'] ?? 0 );
        $max_depth = (int) ( $context['max_depth'] ?? 32 );
        $max_nodes = (int) ( $context['max_nodes'] ?? 1400 );
        return [
            'title'   => __('DOM depth', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                /* translators: 1: DOM depth, 2: depth limit, 3: element count, 4: element limit. */
                ? sprintf( __('DOM size is fine: %1$d levels deep (limit %2$d) and %3$d elements (limit %4$d).', 'baloa-structure-auditor-seo'), $depth, $max_depth, $nodes, $max_nodes )
                /* translators: 1: DOM depth, 2: depth limit, 3: element count, 4: element limit. */
                : sprintf( __('The DOM is too large: %1$d levels deep (limit %2$d) and %3$d elements (limit %4$d).', 'baloa-structure-auditor-seo'), $depth, $max_depth, $nodes, $max_nodes ),
            'why'     => __('A very deep DOM or one with too many elements delays rendering and worsens Core Web Vitals. The limits are Lighthouse\'s.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Remove unnecessary nested containers in your page builder.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_html_text_ratio( string $severity, array $context ): array {
        $ratio = $context['ratio'] ?? 0;
        return [
            'title'   => __('Text-HTML Ratio', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? sprintf( __('Text ratio is adequate (%.2f%%).', 'baloa-structure-auditor-seo'), $ratio )
                /* translators: %.2f: text to HTML ratio percentage. */
                : sprintf( __('Low text ratio (%.2f%%). Informational: it does not affect the score.', 'baloa-structure-auditor-seo'), $ratio ),
            'why'     => __('Google does not use the text/HTML ratio for ranking. A low ratio only indicates a lot of layout code, which can make the page heavier.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('If you want to make the page lighter, remove layout HTML that adds nothing (empty containers, unused widgets).', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_html_render_blocking( string $severity, array $context ): array {
        $js_count  = (int) ( $context['js_count'] ?? 0 );
        $css_count = (int) ( $context['css_count'] ?? 0 );
        $js_files  = is_array( $context['js_files'] ?? null ) ? $context['js_files'] : [];
        $css_files = is_array( $context['css_files'] ?? null ) ? $context['css_files'] : [];
        $why       = __('Blocking resources keep the page from being shown to the user quickly, affecting First Contentful Paint (FCP).', 'baloa-structure-auditor-seo');

        if ( $severity === 'pass' ) {
            return [
                'title'   => __('Render Blocking', 'baloa-structure-auditor-seo'),
                'problem' => __('There are no synchronous scripts in the head or multiple CSS sheets blocking rendering.', 'baloa-structure-auditor-seo'),
                'why'     => $why,
                'how'     => [],
            ];
        }

        $parts = [];
        $how   = [];
        if ( $js_count > 0 ) {
            $parts[] = sprintf(
                /* translators: 1: number of scripts, 2: file names. */
                _n( '%1$d synchronous script in the head (%2$s)', '%1$d synchronous scripts in the head (%2$s)', $js_count, 'baloa-structure-auditor-seo' ),
                $js_count,
                implode( ', ', $js_files )
            );
            $how[] = __('JS: add "defer" (or "async" if the script does not depend on others) to the scripts in the head, or move them to the end of the body.', 'baloa-structure-auditor-seo');
        }
        if ( $css_count > 0 ) {
            $parts[] = sprintf(
                /* translators: 1: number of stylesheets, 2: file names. */
                __('%1$d CSS sheets blocking rendering (%2$s)', 'baloa-structure-auditor-seo'),
                $css_count,
                implode( ', ', $css_files )
            );
            $how[] = __('CSS: inline the critical CSS (what is visible on load) and load the rest later, or combine the sheets into one.', 'baloa-structure-auditor-seo');
        }

        return [
            'title'   => __('Render Blocking', 'baloa-structure-auditor-seo'),
            /* translators: %s: list of blocking resources found. */
            'problem' => sprintf( __('Resources blocking the initial render: %s.', 'baloa-structure-auditor-seo'), implode( '; ', $parts ) ),
            'why'     => $why,
            'how'     => $how,
        ];
    }

    private static function present_schema_entity_graph( string $severity, array $context ): array {
        $entities = (int) ( $context['entities'] ?? 0 );
        return [
            'title'   => __('Connected Schema entities (@id)', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                /* translators: %d: number of connected entities. */
                ? sprintf( __('The Schema entities are connected in an @graph (%d entities).', 'baloa-structure-auditor-seo'), $entities )
                : __('The Schema entities are not connected to each other with @id. This is informational: Google does not require it.', 'baloa-structure-auditor-seo'),
            'why'     => __('With @id, each entity (the page, the article, the author) has an identifier and the others can refer to it.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('Give each entity an @id and use it to refer to that entity from the others; for example, make the Article\'s author point to the Person\'s @id.', 'baloa-structure-auditor-seo') ],
        ];
    }


    private static function present_links_equity_loss( string $severity, array $context ): array {
        $ext = $context['external'] ?? 0;
        $int = $context['internal'] ?? 0;
        return [
            'title'   => __('External links', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                /* translators: 1: external links, 2: internal links. */
                ? sprintf( __('External links: %1$d; internal: %2$d.', 'baloa-structure-auditor-seo'), $ext, $int )
                /* translators: 1: external links, 2: internal links. */
                : sprintf( __('The page has %1$d followed external links and %2$d internal ones. This is informational: linking to other sites is not a problem for Google.', 'baloa-structure-auditor-seo'), $ext, $int ),
            'why'     => __('Google says that linking to useful sources does no harm; what it asks is to mark paid links and user links.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Check that paid links carry rel="sponsored" and links from comments or forums carry rel="ugc". Use nofollow only when you do not trust the linked page.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_links_anchor_diversity( string $severity, array $context ): array {
        $anchors = is_array( $context['anchors'] ?? null ) ? $context['anchors'] : [];
        $labels  = [];
        foreach ( $anchors as $a ) {
            /* translators: 1: anchor text, 2: number of times it is used. */
            $labels[] = sprintf( __('"%1$s" (%2$d times)', 'baloa-structure-auditor-seo'), (string) ( $a['text'] ?? '' ), (int) ( $a['count'] ?? 0 ) );
        }
        $terms = ! empty( $labels ) ? implode( ', ', $labels ) : (string) ( $context['terms'] ?? '' );
        return [
            'title'   => __('Anchor Text Over-optimization', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('Good semantic variety in anchor texts.', 'baloa-structure-auditor-seo')
                /* translators: %s: repeated anchor texts with their counts. */
                : sprintf( __('The same link text is repeated more than 10 times (plugin criterion): %s.', 'baloa-structure-auditor-seo'), $terms ),
            'why'     => __('Google asks for descriptive link text and warns that stuffing keywords into it is spam. Generic texts such as "Read more" do not count.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Write a short text on each link that says where it leads, in natural words and without repeating the same keyword phrase.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_image_cls_prevention( string $severity, array $context ): array {
        $missing = $context['missing'] ?? 0;
        return [
            'title'   => __('CLS Prevention in Images', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('The images declare their dimensions to prevent CLS.', 'baloa-structure-auditor-seo')
                : sprintf( __('There are %d images without explicit "width" and "height" attributes.', 'baloa-structure-auditor-seo'), $missing ),
            'why'     => __('Not reserving space for the image causes a "layout shift" (Cumulative Layout Shift) when it finishes loading, and worsens the CLS metric of Core Web Vitals.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Add width="..." height="..." to every <img> tag in your HTML or editor.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_image_semantic_alt( string $severity, array $context ): array {
        $why = __('A very long or repetitive ALT does not describe the image and does not help search engines or screen readers, which read it in full with no way to skip it.', 'baloa-structure-auditor-seo');

        if ( $severity === 'pass' ) {
            return [
                'title'   => __('ALT Attribute Semantics', 'baloa-structure-auditor-seo'),
                'problem' => __('Clean ALT attribute context.', 'baloa-structure-auditor-seo'),
                'why'     => $why,
                'how'     => [],
            ];
        }

        $describe = static function ( $images, int $total ): string {
            $labels = [];
            foreach ( is_array( $images ) ? $images : [] as $img ) {
                /* translators: 1: image file name, 2: first words of the ALT, 3: word count. */
                $labels[] = sprintf( __('%1$s ("%2$s", %3$d words)', 'baloa-structure-auditor-seo'), (string) ( $img['src'] ?? '' ), (string) ( $img['alt'] ?? '' ), (int) ( $img['words'] ?? 0 ) );
            }
            $rest = $total - count( $labels );
            /* translators: %d: number of images not listed. */
            return implode( '; ', $labels ) . ( $rest > 0 ? sprintf( __(' and %d more', 'baloa-structure-auditor-seo'), $rest ) : '' );
        };

        $stuffed   = (int) ( $context['stuffed'] ?? 0 );
        $long      = (int) ( $context['long'] ?? 0 );
        $max_words = (int) ( $context['max_words'] ?? 25 );
        $parts     = [];
        $how       = [];

        if ( $stuffed > 0 ) {
            /* translators: 1: number of images, 2: list of images. */
            $parts[] = sprintf( __('Keyword stuffing in the ALT (the same word repeated) in %1$d image(s): %2$s.', 'baloa-structure-auditor-seo'), $stuffed, $describe( $context['stuffed_images'] ?? [], $stuffed ) );
            $how[]   = __('Remove the repetitions and describe what the image shows in a natural sentence.', 'baloa-structure-auditor-seo');
        }
        if ( $long > 0 ) {
            /* translators: 1: word limit, 2: number of images, 3: list of images. */
            $parts[] = sprintf( __('ALT too long (more than %1$d words) in %2$d image(s): %3$s.', 'baloa-structure-auditor-seo'), $max_words, $long, $describe( $context['long_images'] ?? [], $long ) );
            $how[]   = __('Shorten the ALT to a brief description of the image. If the long text comes from a caption (for example, an Instagram feed), check the plugin option that copies it into the ALT.', 'baloa-structure-auditor-seo');
        }

        return [
            'title'   => __('ALT Attribute Semantics', 'baloa-structure-auditor-seo'),
            'problem' => implode( ' ', $parts ),
            'why'     => $why,
            'how'     => $how,
        ];
    }

    private static function present_meta_ctr_power_words( string $severity, array $context ): array {
        $words = $context['words'] ?? [];
        $brackets = $context['brackets'] ?? false;
        
        if ( $severity === 'pass' ) {
            $msg = __('The title includes eye-catching words or a concrete fact.', 'baloa-structure-auditor-seo');
        } else {
            $msg = __('The title does not include a concrete benefit or an eye-catching fact.', 'baloa-structure-auditor-seo');
        }
        
        return [
            'title'   => __('Eye-catching words in the title', 'baloa-structure-auditor-seo'),
            'problem' => $msg,
            'why'     => __('A title with a benefit or a concrete fact stands out better among the search results and can get more clicks.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Include a concrete benefit or a real fact from the page in the title (price, timeframe, area). If you mention a year, make it the year of the last update.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_meta_ctr_cta( string $severity, array $context ): array {
        $ctas = $context['ctas'] ?? [];
        return [
            'title'   => __('Call to Action (Description)', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('The meta description includes a clear CTA.', 'baloa-structure-auditor-seo')
                : __('No action verbs (CTAs) were found in the meta description.', 'baloa-structure-auditor-seo'),
            'why'     => __('A passive description does not invite the user to click. Adding an imperative verb improves the conversion rate from search results.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('End your description with the action you expect from the reader, for example "Book an appointment", "See prices" or "Read the steps".', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_meta_intent_sync( string $severity, array $context ): array {
        $sim = (int) round( (float) ( $context['similarity'] ?? 0 ) );
        $identical = $context['identical'] ?? false;
        $title = trim( (string) ( $context['title'] ?? '' ) );
        $h1    = trim( (string) ( $context['h1'] ?? '' ) );
        /* translators: 1: page title, 2: page H1 */
        $pair  = sprintf( __( 'Title: "%1$s" / H1: "%2$s".', 'baloa-structure-auditor-seo' ), $title, '' !== $h1 ? $h1 : __( '(no H1)', 'baloa-structure-auditor-seo' ) );

        if ( $identical ) {
            $msg = __( 'The H1 and the title are identical.', 'baloa-structure-auditor-seo' ) . ' ' . $pair;
            $how = __( 'Keep the same idea in both, but vary one: for example, keep the brand and what you offer in the title, and put the same thing in other words or with the main benefit in the H1.', 'baloa-structure-auditor-seo' );
        } elseif ( $severity === 'pass' ) {
            /* translators: %d: similarity percentage */
            $msg = sprintf( __( 'The title and the H1 are aligned (similarity: %d%%).', 'baloa-structure-auditor-seo' ), $sim ) . ' ' . $pair;
            $how = __( 'Keep that alignment if you change either of them.', 'baloa-structure-auditor-seo' );
        } elseif ( '' === $h1 ) {
            $msg = __( 'The page has no H1 to compare the title with.', 'baloa-structure-auditor-seo' ) . ' ' . $pair;
            $how = __( 'Add a visible H1 that repeats, in other words, what the title promises.', 'baloa-structure-auditor-seo' );
        } else {
            /* translators: %d: similarity percentage */
            $msg = sprintf( __( 'The title and the H1 say different things (similarity: %d%%).', 'baloa-structure-auditor-seo' ), $sim ) . ' ' . $pair;
            $how = __( 'Align the two: make the H1 repeat, in other words, the main topic the title promises (what you offer and, if relevant, where), so that people arriving from Google confirm they are in the right place.', 'baloa-structure-auditor-seo' );
        }

        return [
            'title'   => __('Intent Sync (Title vs H1)', 'baloa-structure-auditor-seo'),
            'problem' => $msg,
            'why'     => __('The title earns the click (CTR), while the H1 confirms the user has arrived at the right place (bounce rate). They should not be 100% identical, so they cover more long-tail variations, but they must be closely aligned.', 'baloa-structure-auditor-seo'),
            'how'     => [ $how ],
        ];
    }

    private static function present_readability_ai_chunking( string $severity, array $context ): array {
        $chunks = (int) ( $context['chunks'] ?? 0 );
        if ( $severity === 'pass' ) {
            /* translators: %d: number of lists, tables and highlighted texts. */
            $problem = sprintf( __('Organized text: %d lists, tables or highlighted texts.', 'baloa-structure-auditor-seo'), $chunks );
        } elseif ( 0 === $chunks ) {
            $problem = __('There are no lists, tables or highlighted text. This is informational.', 'baloa-structure-auditor-seo');
        } else {
            /* translators: %d: number of lists, tables and highlighted texts. */
            $problem = sprintf( _n('There is %d list, table or highlighted text. This is informational.', 'There are %d lists, tables or highlighted texts. This is informational.', $chunks, 'baloa-structure-auditor-seo'), $chunks );
        }
        return [
            'title'   => __('Text organization (lists and tables)', 'baloa-structure-auditor-seo'),
            'problem' => $problem,
            'why'     => __('Google asks for text that is easy to read and well organized, in paragraphs and sections with headings. No format guarantees appearing in featured snippets.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('Organize the text into paragraphs and sections with headings; use lists or tables when the content calls for them (steps, options, comparisons).', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_readability_gunning_fog( string $severity, array $context ): array {
        $score = $context['score'] ?? 0;

        if ( $severity === 'pass' ) {
            /* translators: %d: Gunning Fog index. */
            $msg = sprintf( __('Gunning Fog index of ~%d: easy to read (the plugin warns above 12).', 'baloa-structure-auditor-seo'), $score );
        } elseif ( $severity === 'warning' ) {
            /* translators: %d: Gunning Fog index. */
            $msg = sprintf( __('High Gunning Fog index (~%d). The plugin warns above 12.', 'baloa-structure-auditor-seo'), $score );
        } else {
            /* translators: %d: Gunning Fog index. */
            $msg = sprintf( __('Very high Gunning Fog index (~%d). The plugin flags it as an error above 16.', 'baloa-structure-auditor-seo'), $score );
        }

        return [
            'title'   => __('Fog Index (Gunning Fog)', 'baloa-structure-auditor-seo'),
            'problem' => $msg,
            'why'     => __('The index estimates the years of education needed to understand the text, from sentence length and words of three or more syllables. The limits of 12 and 16 are the plugin\'s criterion.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('Write short sentences with one idea each, and use the common word instead of the fancy one (for example, use instead of utilize).', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_aeo_chunkability_score( string $severity, array $context ): array {
        $ratio = $context['ratio'] ?? 0;
        $items = array_filter( (array) ( $context['items'] ?? [] ), 'is_string' );
        $list  = [] !== $items
            /* translators: %s: list of headings */
            ? ' ' . sprintf( __( 'For example: %s.', 'baloa-structure-auditor-seo' ), implode( ', ', array_map( static fn( $h ) => sprintf( /* translators: %s: texto citado de la página */ __( '"%s"', 'baloa-structure-auditor-seo' ), $h ), $items ) ) )
            : '';
        $problem = $severity === 'pass'
            ? sprintf( __('Excellent chunkability for AI (%d%% of subheadings with a self-contained direct answer).', 'baloa-structure-auditor-seo'), $ratio )
            : sprintf( __('Vague answer structure (%d%% ratio). The first paragraphs do not give direct answers.', 'baloa-structure-auditor-seo'), $ratio ) . $list;
        return [
            'title'   => __('RAG Structure & Inverted Pyramid', 'baloa-structure-auditor-seo'),
            'problem' => 'info' === $severity
                ? $problem . ' ' . __( 'Opportunity: apply it on your service or blog pages.', 'baloa-structure-auditor-seo' )
                : $problem,
            'why'     => __('Engines such as Google AI Overviews and Perplexity look for 40-80-word passages placed right under topic headings that answer decisively.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Write the main answer in the first two sentences after each H2/H3 and then go deeper.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_aeo_unbacked_claims( string $severity, array $context ): array {
        $count = $context['count'] ?? 0;
        return [
            'title'   => __('Factual Claims without an Official Source', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('Claims and statistics backed with attributions.', 'baloa-structure-auditor-seo')
                : sprintf( __('%d claim(s) or quantitative data without links to official sources were found.', 'baloa-structure-auditor-seo'), $count ),
            'why'     => __('LLMs and search engines check the reliability of answers by discarding content with unsupported statistics.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Link your data, figures or claims to verifiable primary sources (official organizations, research studies, standards or documentation).', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_aeo_speakable_schema( string $severity, array $context ): array {
        return [
            'title'   => __('Speakable Markup for Voice Assistants', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('SpeakableSpecification Schema configured.', 'baloa-structure-auditor-seo')
                : __('No Speakable markup for voice synthesizers and AI assistants.', 'baloa-structure-auditor-seo'),
            'why'     => __('It lets Google Assistant, Siri and Alexa identify which passages of the article should be read aloud as a spoken answer.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Add SpeakableSpecification to your JSON-LD, pointing to the CSS selectors of your key paragraphs.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_aeo_fact_tables( string $severity, array $context ): array {
        return [
            'title'   => __('Factual Data Tables', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('Structured data tables present.', 'baloa-structure-auditor-seo')
                : __('No tables were found to summarize comparison data.', 'baloa-structure-auditor-seo'),
            'why'     => __('<table> tables with <th> make it easier for LLMs to extract direct comparison data for their tabular answers.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('If you compare products, services or regulations, organize them in a clear table.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_aeo_smart_sourcing( string $severity, array $context ): array {
        $sources = $context['sources_count'] ?? 0;
        $glossary = $context['glossary_count'] ?? 0;
        return [
            'title'   => __('Source and Glossary Curation', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? sprintf( __('Curator active: %d official sources and %d glossary terms identified.', 'baloa-structure-auditor-seo'), $sources, $glossary )
                : __('Source and glossary curator available.', 'baloa-structure-auditor-seo'),
            'why'     => __('Linking both to top-authority external sources and to terms in your own internal glossary maximizes E-E-A-T and user retention.', 'baloa-structure-auditor-seo'),
            'how'     => [ __('Review the Semantic Curator table and add the suggested links with one click.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_content_signals( string $severity, array $context, array $check ): array {
        $signals = $context['signals'] ?? '';
        return [
            'title'   => __('AI content use signals (Content Signals in robots.txt)', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                /* translators: %s: Content-Signal values. */
                ? sprintf( __('Content-Signal line declared in robots.txt (%s).', 'baloa-structure-auditor-seo'), $signals )
                : __('No Content-Signal line in robots.txt. This is informational.', 'baloa-structure-auditor-seo'),
            'why'     => __('Content Signals is a Cloudflare proposal, not a standard: it lets you state whether you accept your content being used for search, AI answers or training.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('Optional: set it up in the plugin settings or add to robots.txt, for example, "Content-Signal: search=yes, ai-input=yes, ai-train=no".', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_agent_link_headers( string $severity, array $context, array $check ): array {
        return [
            'title'   => __('HTTP Link header (RFC 8288)', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                ? __('The site sends an HTTP Link header that announces llms.txt or the sitemap.', 'baloa-structure-auditor-seo')
                : __('No HTTP Link header announcing llms.txt or the sitemap. This is informational.', 'baloa-structure-auditor-seo'),
            'why'     => __('The Link header (RFC 8288) lets you announce related resources without reading the HTML. No AI company documents that its agents use it to find llms.txt.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('Optional: turn it on in the plugin settings if you want to announce llms.txt and the sitemap.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_markdown_negotiation( string $severity, array $context, array $check ): array {
        $tokens = $context['tokens'] ?? '';
        return [
            'title'   => __('Markdown response for agents (Accept: text/markdown)', 'baloa-structure-auditor-seo'),
            'problem' => $severity === 'pass'
                /* translators: %s: estimated tokens. */
                ? sprintf( __('The site responds in Markdown when asked (tokens: %s).', 'baloa-structure-auditor-seo'), $tokens ?: __( 'calculated', 'baloa-structure-auditor-seo' ) )
                : __('The site does not respond in Markdown when asked (Accept: text/markdown). This is informational.', 'baloa-structure-auditor-seo'),
            'why'     => __('According to Cloudflare, some agents (such as Claude Code) request Markdown with "Accept: text/markdown" because it is shorter than HTML. AI companies do not document it.', 'baloa-structure-auditor-seo'),
            'how'     => $severity === 'pass' ? [] : [ __('Optional: turn on Markdown Negotiation in the plugin settings.', 'baloa-structure-auditor-seo') ],
        ];
    }

    private static function present_agent_well_known( string $severity, array $context, array $check ): array {
        $found = implode( ', ', (array) ( $context['found'] ?? [] ) );
        return [
            'title'   => __( 'AI agent discovery endpoints (/.well-known/)', 'baloa-structure-auditor-seo' ),
            'problem' => 'pass' === $severity
                /* translators: %s: active /.well-known/ paths */
                ? sprintf( __( 'Active discovery endpoints for AI agents: %s.', 'baloa-structure-auditor-seo' ), $found )
                : __( 'No /.well-known/ discovery endpoints for AI agents were found. This is informational.', 'baloa-structure-auditor-seo' ),
            'why'     => __( 'Cloudflare Agent Readiness checks /.well-known/api-catalog (RFC 9727), /.well-known/search and /.well-known/mcp.json so AI agents can discover APIs and query site content without scraping HTML.', 'baloa-structure-auditor-seo' ),
            'how'     => 'pass' === $severity ? [] : [ __( 'Optional: enable /.well-known/api-catalog and /.well-known/search in the plugin settings.', 'baloa-structure-auditor-seo' ) ],
        ];
    }

    private static function present_pay_per_crawl( string $severity, array $context, array $check ): array {
        return [
            'title'   => __( 'Pay Per Crawl policy (HTTP 402)', 'baloa-structure-auditor-seo' ),
            'problem' => __( 'The server responded with HTTP 402 Payment Required to an AI agent request.', 'baloa-structure-auditor-seo' ),
            'why'     => __( 'HTTP 402 is used by Pay Per Crawl policies (such as Cloudflare) to monetize automated AI crawler access.', 'baloa-structure-auditor-seo' ),
            'how'     => [],
        ];
    }
}
