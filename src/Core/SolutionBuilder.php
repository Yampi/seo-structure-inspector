<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class SolutionBuilder {

	/**
	 * Build complete HTML solution card for a given check.
	 */
	public static function build( string $check_id, string $module, string $fallback_desc = '', string $html = '', array $details = [], array $evidence = [] ): string {
		$check_id_original = $check_id;
		$check_id = self::normalize_check_id( $check_id );

		$user_snippet = null;
		if ( ( ! empty( $html ) || ! empty( $details ) || ! empty( $evidence ) ) && class_exists( '\BaloaStructureAuditorSEO\Core\SnippetExtractor' ) ) {
			$user_snippet = SnippetExtractor::extract( $check_id_original, $html, $details, $evidence );
		}

		$term = Bookman::get_term( $check_id_original ) ?: Bookman::get_term( $check_id );
		$how_steps = self::get_structured_action_steps( $check_id_original, $module, $term, $fallback_desc, $details );
		$context   = self::get_resolution_context( $check_id, $module, $details );

		if ( $term ) {
			return self::format_solution(
				$term['name'],
				! empty( $fallback_desc ) ? $fallback_desc : $term['short_definition'],
				$term['example_good'] ?? '',
				$user_snippet,
				$term['why_it_matters'] ?? '',
				$how_steps,
				$term['source_name'] ?? '',
				$term['source_url'] ?? '',
				[ 'term_id' => $check_id_original, 'module' => $module ],
				$context,
				$evidence
			);
		}

		$title = ! empty( $fallback_desc ) ? __( 'Recommended action: ', 'baloa-structure-auditor-seo' ) . CheckCatalog::display_name( $check_id_original ) : __( 'Solution: ', 'baloa-structure-auditor-seo' ) . CheckCatalog::display_name( $check_id_original );
		$why_default = __( 'Resolving this technical issue improves the semantic understanding of the content, improves the user experience and strengthens citability in search engines and Artificial Intelligence.', 'baloa-structure-auditor-seo' );

		return self::format_solution(
			$title,
			! empty( $fallback_desc ) ? esc_html( $fallback_desc ) : __( 'This item needs technical attention to meet indexability standards.', 'baloa-structure-auditor-seo' ),
			'',
			$user_snippet,
			$why_default,
			$how_steps,
			__( 'Web Standards Guide', 'baloa-structure-auditor-seo' ),
			'https://developers.google.com/search/docs',
			[ 'term_id' => $check_id_original, 'module' => $module ],
			$context,
			$evidence
		);
	}

	/**
	 * Normalizes check ID aliases and strips dynamic variants.
	 */
	public static function normalize_check_id( string $check_id ): string {
		$check_id = SnippetExtractor::normalize_id( $check_id );
		$mappings = [
			'images_empty_alt'       => 'images_missing_alt',
			'schema_json_ld_valid'   => 'schema_present',
			'llms_full_txt_present'  => 'llms_txt_present',
			'twitter_incomplete'     => 'twitter_card',
		];
		foreach ( $mappings as $prefix => $target ) {
			if ( str_starts_with( $check_id, $prefix ) || $check_id === $prefix ) {
				return $target;
			}
		}
		return $check_id;
	}

	/**
	 * Generates structured 3-phase action steps (Localize -> Implement -> Validate).
	 */
	public static function get_structured_action_steps( string $check_id, string $module, ?array $term = null, string $fallback_desc = '', array $details = [] ): array {
		$id = self::normalize_check_id( $check_id );

		// 0. Data-driven steps when live page details are available.
		$dynamic = self::build_dynamic_steps( $id, $details );
		if ( ! empty( $dynamic ) ) {
			return $dynamic;
		}

		// 1. Check if dedicated steps exist for common checks
		$steps_map = self::get_action_steps_catalog();
		if ( isset( $steps_map[ $id ] ) ) {
			return $steps_map[ $id ];
		}
		if ( isset( $steps_map[ $check_id ] ) ) {
			return $steps_map[ $check_id ];
		}

		// 2. Check if CheckCatalog provides custom steps
		if ( class_exists( '\BaloaStructureAuditorSEO\Core\CheckCatalog' ) ) {
			$presented = CheckCatalog::present( [ 'id' => $id, 'severity' => 'warning' ] );
			if ( is_array( $presented ) && ! empty( $presented['how'] ) && count( $presented['how'] ) > 1 ) {
				return $presented['how'];
			}
		}

		// 3. Fallback: Build structured 3-step guidance tailored by module
		$rec = ( $term && ! empty( $term['recommendation'] ) ) ? $term['recommendation'] : $fallback_desc;
		return self::build_module_fallback_steps( $module, $id, $rec );
	}

	/**
	 * Builds steps from real page details when available.
	 */
	private static function build_dynamic_steps( string $id, array $details ): array {
		$headings = $details['heading_order'] ?? [];
		if ( 'heading_order' === $id && is_array( $headings ) && ! empty( $headings ) ) {
			return self::build_heading_order_steps( $headings );
		}
		return [];
	}

	private static function build_heading_order_steps( array $headings ): array {
		$skip = self::find_heading_skip( $headings );
		if ( empty( $skip ) ) {
			return [];
		}

		$off      = $skip['offending'];
		$prev     = $skip['previous'];
		$expected = 'h' . (int) $skip['expected'];

		return [
			sprintf(
				/* translators: 1: offending tag, 2: heading text, 3: css selector, 4: previous tag */
				__( 'Step 1 (Locate): Find the <%1$s> "%2$s" (selector: %3$s). It breaks the sequence because the previous heading is <%4$s>.', 'baloa-structure-auditor-seo' ),
				$off['tag'],
				$off['text'],
				$off['selector'],
				$prev['tag']
			),
			sprintf(
				/* translators: 1: offending tag, 2: expected tag, 3: previous tag, 4: previous text */
				__( 'Step 2 (Implement): Change that <%1$s> to <%2$s>, the correct level after <%3$s> "%4$s". Keep its text and classes.', 'baloa-structure-auditor-seo' ),
				$off['tag'],
				$expected,
				$prev['tag'],
				$prev['text']
			),
			__( 'Step 3 (Validate): Save the changes and analyze the URL again in the Structural SEO module to confirm no skipped levels remain.', 'baloa-structure-auditor-seo' ),
		];
	}

	private static function find_heading_skip( array $headings ): array {
		$level_map = [ 'h1' => 1, 'h2' => 2, 'h3' => 3 ];
		$prev      = null;

		foreach ( $headings as $heading ) {
			$tag   = strtolower( (string) ( $heading['tag'] ?? '' ) );
			$level = $level_map[ $tag ] ?? null;
			if ( $level === null ) {
				continue;
			}
			if ( $prev !== null && $level > $prev['level'] + 1 ) {
				return [
					'offending' => self::heading_info( $heading ),
					'previous'  => $prev,
					'expected'  => $prev['level'] + 1,
				];
			}
			$prev = [
				'level' => $level,
				'tag'   => $tag,
				'text'  => trim( (string) ( $heading['text'] ?? '' ) ),
			];
		}

		return [];
	}

	private static function heading_info( array $heading ): array {
		return [
			'tag'      => strtolower( (string) ( $heading['tag'] ?? '' ) ),
			'text'     => trim( (string) ( $heading['text'] ?? '' ) ),
			'selector' => trim( (string) ( $heading['css_selector'] ?? '' ) ) ?: __( 'not available', 'baloa-structure-auditor-seo' ),
		];
	}

	/**
	 * Catalog of hand-crafted 3-phase action steps for audit checks.
	 */
	private static function get_action_steps_catalog(): array {
		return [
			'single_h1' => [
				__( 'Step 1 (Locate): Open the post or page in the block editor (Gutenberg) or inspect your theme template (header.php / single.php).', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Make sure the document title is the only <h1> heading. Turn any other H1 in the content into <h2> or <h3>.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Save the changes and analyze the page again with Baloa Structure Auditor to check that the H1 count is exactly 1.', 'baloa-structure-auditor-seo' ),
			],
			'heading_hierarchy' => [
				__( 'Step 1 (Locate): Open the block outline in the WordPress editor (list icon in the top bar).', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Organize the headings sequentially (H1 -> H2 -> H3). Do not skip levels, such as going from H1 to H3 without an H2 first.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Review the heading tree in the Structural SEO module and confirm the hierarchy is continuous.', 'baloa-structure-auditor-seo' ),
			],
			'has_main' => [
				__( 'Step 1 (Locate): Open your active theme\'s template file (e.g. page.php, single.php or index.php).', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Wrap the central content block in a <main role="main">...</main> tag, excluding the header and footer.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Inspect the DOM with Ctrl+U and analyze the URL again to verify the <main> tag is present.', 'baloa-structure-auditor-seo' ),
			],
			'has_footer' => [
				__( 'Step 1 (Locate): Open your theme\'s footer.php file or the footer block in your template builder.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Place the secondary links, legal notices and copyright inside a semantic <footer>...</footer> tag.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the URL again to confirm the semantic footer is detected correctly.', 'baloa-structure-auditor-seo' ),
			],
			'semantic_tags' => [
				__( 'Step 1 (Locate): Identify generic divs with structural classes (.sidebar, .post-body, .nav) in your page builder or template.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Replace the container divs with HTML5 semantic tags: <article> for the post, <nav> for menus, <aside> for the sidebar and <section> for topic sections.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the URL again to verify the enriched semantic tree passes the audit.', 'baloa-structure-auditor-seo' ),
			],
			'has_paragraphs' => [
				__( 'Step 1 (Locate): Review the post text in the editor for excessive line breaks (<br><br>) used instead of paragraphs.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Put each idea or block of text in its own <p>...</p> paragraph tag.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Check readability and the typographic structure in the Content module.', 'baloa-structure-auditor-seo' ),
			],
			'meta_title' => [
				__( 'Step 1 (Locate): Go to the post\'s SEO settings panel (the Baloa SEO metabox or your installed SEO plugin).', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Write a clear, descriptive title of 30 to 60 characters that puts the main topic first and invites the click.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Watch the character bar in the editor and analyze again to check the length is in the optimal range.', 'baloa-structure-auditor-seo' ),
			],
			'meta_description' => [
				__( 'Step 1 (Locate): Open the page\'s SEO metabox in the sidebar or at the bottom of the WordPress editor.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Write a clear summary of 120 to 155 characters that sums up the content\'s value with a relevant call to action.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Update the page and analyze it again to confirm the meta description meter turns to a passing state (green).', 'baloa-structure-auditor-seo' ),
			],
			'meta_canonical' => [
				__( 'Step 1 (Locate): Review the page\'s Advanced SEO section or the header.php file.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Add a <link rel="canonical" href="https://yourdomain.com/clean-url/" /> tag with the final preferred URL.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Inspect the source code with Ctrl+U and verify there is only one canonical tag pointing to the correct URL.', 'baloa-structure-auditor-seo' ),
			],
			'meta_robots' => [
				__( 'Step 1 (Locate): Go to Settings -> Reading in WordPress and check that the "Discourage search engines" box is unchecked.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Add <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1"> to the <head> of your public pages.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the URL again and check that there are no accidental noindex headers.', 'baloa-structure-auditor-seo' ),
			],
			'meta_viewport' => [
				__( 'Step 1 (Locate): Open your child theme\'s header.php file or the custom header section.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Add <meta name="viewport" content="width=device-width, initial-scale=1.0"> inside the <head> element.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the URL again to check that mobile adaptability is verified.', 'baloa-structure-auditor-seo' ),
			],
			'images_missing_alt' => [
				__( 'Step 1 (Locate): Review the list of images flagged in the Images module or open the WordPress Media Library.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Give each representative image in the content a descriptive, concise "Alternative text" (alt attribute).', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the URL again to check that 100% of the images have a valid alt attribute.', 'baloa-structure-auditor-seo' ),
			],
			'images_empty_alt' => [
				__( 'Step 1 (Locate): Review the images with alt="" detected on the page.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): If the image conveys information, add its description in the ALT field. If it is purely decorative, keep the attribute empty.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze again to check the accessibility and image SEO status.', 'baloa-structure-auditor-seo' ),
			],
			'images_missing_lazy_loading' => [
				__( 'Step 1 (Locate): Find the images in the lower part of the body in the post editor.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Make sure the images have loading="lazy" (native in WordPress) and do not preload off-screen images.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Check the load performance and LCP speed.', 'baloa-structure-auditor-seo' ),
			],
			'schema_present' => [
				__( 'Step 1 (Locate): Open the Schema Generator in the Optimization Center or your structured data plugin.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Inject a valid JSON-LD block (Article, WebPage, Organization, LocalBusiness or Product) in the head or footer of the document.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Validate the code with Google\'s official Rich Results Test (search.google.com/test/rich-results) and analyze the URL again.', 'baloa-structure-auditor-seo' ),
			],
			'llms_txt_present' => [
				__( 'Step 1 (Locate): Create a plain text file named llms.txt in your web server\'s root directory (public_html or the domain root).', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Write a Markdown map with your project\'s name, a concise description and links to the main pages and resources.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Visit https://yourdomain.com/llms.txt in your browser and check that it responds with a 200 OK code.', 'baloa-structure-auditor-seo' ),
			],
			'twitter_card' => [
				__( 'Step 1 (Locate): Open the Social Media settings in the page editor or in Baloa SEO\'s global settings.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Set the twitter:card (summary_large_image), twitter:title and twitter:description meta tags and upload a recommended 1200x630px image.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the Metatags module again and check the interactive social preview.', 'baloa-structure-auditor-seo' ),
			],
			'og_incomplete' => [
				__( 'Step 1 (Locate): Review the Open Graph settings in the social optimization sidebar.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Fill in all the key properties: og:title, og:description, og:image, og:url and og:type (article or website).', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Validate the card in the Facebook Sharing Debugger or analyze the Metatags module in the plugin again.', 'baloa-structure-auditor-seo' ),
			],
			'cwv_lcp' => [
				__( 'Step 1 (Locate): Identify the LCP element (hero header image or H1 title) in the Core Web Vitals report.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Add a preload directive in the <head>: <link rel="preload" href="/hero-image.webp" as="image" fetchpriority="high"> and reduce the image\'s weight.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Measure the LCP score again with the PageSpeed API (target: under 2.5 seconds).', 'baloa-structure-auditor-seo' ),
			],
			'aeo_snippet_length' => [
				__( 'Step 1 (Locate): Find the first paragraph or introductory section after the main H1 heading in your post.', 'baloa-structure-auditor-seo' ),
				__( 'Step 2 (Implement): Add a direct answer (TL;DR block) of 40 to 60 words that directly answers the user\'s key question.', 'baloa-structure-auditor-seo' ),
				__( 'Step 3 (Validate): Analyze the Citability & AEO module again to confirm the optimized passage qualifies for featured AI answers.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	/**
	 * Build dynamic fallback steps based on module.
	 */
	private static function build_module_fallback_steps( string $module, string $check_id, string $recommendation = '' ): array {
		$clean_rec = $recommendation ?: __( 'Apply the recommended technical guidelines for this item.', 'baloa-structure-auditor-seo' );

		switch ( $module ) {
			case 'html':
				return [
					__( 'Step 1 (Locate): Open your WordPress theme template or the page\'s Gutenberg block editor.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Inspect the resulting DOM tree and analyze the URL again with Baloa Structure Auditor.', 'baloa-structure-auditor-seo' ),
				];
			case 'metatags':
				return [
					__( 'Step 1 (Locate): Open the post\'s SEO metabox or header settings in WordPress.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Check the snippet preview and analyze the page again.', 'baloa-structure-auditor-seo' ),
				];
			case 'schema':
				return [
					__( 'Step 1 (Locate): Open the Schema Generator in the Optimization Center or your header.php file.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Validate the JSON-LD block with Google Rich Results Test and analyze it again.', 'baloa-structure-auditor-seo' ),
				];
			case 'images':
				return [
					__( 'Step 1 (Locate): Open the Media Library or select the post\'s images in the editor.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Analyze the Images module again to confirm they all pass the audit.', 'baloa-structure-auditor-seo' ),
				];
			case 'links':
				return [
					__( 'Step 1 (Locate): Review the page\'s links in the WordPress visual editor.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Check the HTTP response of the links and analyze the URL again.', 'baloa-structure-auditor-seo' ),
				];
			case 'aeo':
			case 'llms':
				return [
					__( 'Step 1 (Locate): Review the quick-answer structure and the AI visibility files (/llms.txt or headers).', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Analyze the AI Visibility module again and check the semantic clarity for LLMs.', 'baloa-structure-auditor-seo' ),
				];
			default:
				return [
					__( 'Step 1 (Locate): Go to the WordPress admin panel or the corresponding template file.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Step 2 (Implement): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Step 3 (Validate): Save the changes and run a new analysis to confirm the fix.', 'baloa-structure-auditor-seo' ),
				];
		}
	}

	/**
	 * Returns the resolution context (files, risks, consequences, rollback).
	 */
	public static function get_resolution_context( string $check_id, string $module, array $details = [] ): array {
		$catalog = self::get_context_catalog();
		if ( isset( $catalog[ $check_id ] ) ) {
			return $catalog[ $check_id ];
		}
		$by_module = self::get_module_context_catalog();
		return $by_module[ $module ] ?? $by_module['default'];
	}

	private static function get_context_catalog(): array {
		return array_merge(
			self::get_structure_contexts(),
			self::get_seo_meta_contexts(),
			self::get_media_cwv_contexts(),
			self::get_schema_aeo_geo_contexts()
		);
	}

	private static function get_structure_contexts(): array {
		return [
			'single_h1' => [
				'fuente_datos' => __( 'The main title of your WordPress post or page (the top "Add title" field in Gutenberg).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Google, Bing and AI models identify the page\'s central topic without ambiguity, concentrating all the topical relevance.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Multiple H1s scatter the semantic hierarchy; 0 H1s force crawlers to infer the topic, reducing indexing accuracy.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Gutenberg editor (make sure the content headings are H2/H3 and only the title is H1), or turn on Baloa\'s H1 ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'If your CSS styles the h1 tag instead of classes, changing an inner H1 to H2 may change its visual size.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Undo with Ctrl+Z in the block editor or turn off the fix from Baloa\'s Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'heading_hierarchy' => [
				'fuente_datos' => __( 'The hierarchical structure of your sections (H2 for main topics, H3 for subsections of that H2).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It lets screen readers and AI RAG indexers split the content into logical entities and paragraphs.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Skipping levels (e.g. from H1 to H3 without an H2) breaks the semantic navigation tree and makes it harder for AIs to extract direct answers.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Open the list view in the Gutenberg editor (icon with 3 bars) to find the skipped levels and adjust them sequentially.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'The heading\'s font size or weight may change according to the active theme\'s CSS rules.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Reassign the previous level in the block toolbar in the editor.', 'baloa-structure-auditor-seo' ),
			],
			'heading_order' => [
				'fuente_datos' => __( 'The document\'s sequential reading flow from the start to the footer.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It ensures the content is interpreted in the intended order by both human users and automated crawlers.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Out-of-order headings break the WCAG accessibility guidelines and make AI-generated summaries harder.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The post\'s block editor or the active theme\'s template (single.php, page.php).', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Margins or spacing in the layout may change if the theme uses rigid selectors.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Undo with Ctrl+Z or restore the original level in the block.', 'baloa-structure-auditor-seo' ),
			],
			'has_main' => [
				'fuente_datos' => __( 'The main, exclusive body of the article, excluding navigation headers, sidebars and footers.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It lets Google and LLM crawlers ignore the template noise and focus processing on your valuable text.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Without <main>, bots have to guess where your content starts, risking snippets polluted with menu or widget text.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Theme template (singular.php / index.php), or turn on Baloa\'s Semantic Container ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None, if the tag does not include width-restricting CSS classes.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from Baloa\'s Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'has_footer' => [
				'fuente_datos' => __( 'Legal links, copyright, privacy notice and secondary closing links.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It formally marks off the peripheral links so search engines do not dilute the relevance of the central content.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Search engines may interpret legal texts or cookie notices as part of the main article.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Your child theme\'s footer.php, or turn on Baloa\'s Semantic Footer ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from Baloa\'s Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'semantic_tags' => [
				'fuente_datos' => __( 'The document\'s modular structure (<article> for the post, <nav> for menus, <aside> for widgets).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It replaces generic "divitis" with HTML5 semantic meaning that readers and bots universally recognize.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Overusing nested divs with no semantic role makes processing more expensive and hurts accessibility.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Theme template, or turn on Baloa\'s Semantic ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Check that the page builder\'s CSS rules target classes and not bare <div> elements.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Revert the changes in the editor or template.', 'baloa-structure-auditor-seo' ),
			],
			'has_paragraphs' => [
				'fuente_datos' => __( 'The sentences and ideas of your explanatory content, organized into blocks of text.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It makes reading on mobile easier, respects responsive typography and allows key passages to be indexed.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Using multiple line breaks (<br><br>) instead of paragraphs (<p>) breaks the typographic flow and throws off the spacing.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Gutenberg editor: separate each idea with Enter so WordPress creates independent paragraph blocks.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Undo with Ctrl+Z in the block editor.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_seo_meta_contexts(): array {
		return [
			'meta_title' => [
				'fuente_datos' => __( 'Your main keyword + the direct benefit or brand name (50-60 characters).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It is the blue link shown on Google\'s results page and the on-page factor with the most influence on CTR.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Missing, very short (<30 chars.) or truncated (>60 chars.) titles usually get fewer clicks in the results.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The post\'s SEO metabox (Baloa, Yoast or Rank Math), or turn on Baloa\'s Meta Title ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'If you have more than one SEO plugin printing titles, turn the feature off in one of them to avoid duplicates.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Restore the original title in the SEO metabox or from the Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'meta_description' => [
				'fuente_datos' => __( 'A commercial, persuasive summary of 120-155 characters that explains why the post is worth reading.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It turns impressions into clicks on Google and serves as the basis for Perplexity and Google AI to build answers.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'If it is empty, Google will pick a random excerpt from the content that may include out-of-context passages.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The post\'s SEO metabox in the editor, or turn on Baloa\'s Meta Description ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Edit the field in the post\'s metabox or revert from the Baloa panel.', 'baloa-structure-auditor-seo' ),
			],
			'meta_canonical' => [
				'fuente_datos' => __( 'The article\'s final, clean canonical URL (without ?utm, ?ref or ?p=123 parameters).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It consolidates all link authority on a single official address and prevents duplicate content problems.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Without a canonical, tracking parameters from social networks can dilute authority and cause deindexing.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'WordPress outputs it automatically through wp_head; if your theme left it out, turn on Baloa\'s Canonical ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Make sure the canonical URL points to this same post (except for voluntary syndicated republications).', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from the Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'meta_robots' => [
				'fuente_datos' => __( 'The crawling and indexing directives (index, follow, max-image-preview:large, max-snippet:-1).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It tells Google and AIs they may index the page and show large images in Discover and featured snippets.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'An accidental noindex directive removes the page from Google\'s results and from AI assistants\' citations.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Settings > Reading in WordPress (general) or in the post\'s advanced SEO settings.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Do not check "Discourage search engines" in the WordPress Settings if you want organic traffic.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Check that the discourage search engines box in Settings > Reading is unchecked.', 'baloa-structure-auditor-seo' ),
			],
			'meta_viewport' => [
				'fuente_datos' => __( 'The standard responsive instruction: width=device-width, initial-scale=1.0.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It automatically adapts the content to the mobile screen, a required foundation of Mobile-First Indexing.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Without viewport, phones show the site as if it were desktop, zoomed out with tiny text.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Your theme\'s header.php, or turn on Baloa\'s Meta Viewport ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from Rollback.', 'baloa-structure-auditor-seo' ),
			],
			'og_incomplete' => [
				'fuente_datos' => __( 'Your post\'s Featured Image (min. 1200x630 px) and the title/summary optimized for social networks.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'When the link is shared on WhatsApp, LinkedIn, Facebook, Slack or Telegram, it generates a rich, professional preview.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'If it is missing, messaging apps show a plain link or a broken image, and the link gets fewer clicks.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Set a "Featured image" in the post\'s side panel, or turn on Baloa\'s Social ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Use images with a 1.91:1 aspect ratio (e.g. 1200x630) to avoid unwanted cropping on social networks.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Upload a new featured image to the Media Library.', 'baloa-structure-auditor-seo' ),
			],
			'twitter_card' => [
				'fuente_datos' => __( 'Card type (summary_large_image) along with the title and image optimized for the X (Twitter) social network.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It shows a large visual card on X instead of a plain text link without an image.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Posts on X without an interactive card go unnoticed in the feed, with a noticeably lower CTR.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The SEO sidebar in the editor, or turn on Baloa\'s Twitter Card ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from the Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_media_cwv_contexts(): array {
		return [
			'images_missing_alt' => [
				'fuente_datos' => __( 'A concise description of what the image shows (imagine describing it to someone over the phone).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It lets people with visual impairments understand the image through screen readers, and ranks in Google Images.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'It does not meet WCAG 2.2 criterion 1.1.1, which some accessibility regulations require.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Gutenberg editor: select the image and type in "Alternative text (ALT)" in the right side panel, or use Baloa\'s ALT ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Do not repeat the exact same keyword on every photo, to avoid looking like keyword stuffing.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Change the alternative text from the Media Library or in the image block.', 'baloa-structure-auditor-seo' ),
			],
			'images_dimensions' => [
				'fuente_datos' => __( 'The image\'s intrinsic width and height in pixels (available in the Media Library).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'The browser reserves the exact space before downloading the image, keeping the layout stable (CLS = 0.00).', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Images without width/height attributes make the content jump while loading and worsen the CLS metric in Google PageSpeed.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Use native image blocks in Gutenberg, or turn on Baloa\'s Image Dimensions ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None; modern WordPress CSS keeps responsiveness with height: auto.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from Baloa\'s Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'cwv_lcp' => [
				'fuente_datos' => __( 'The main or hero image visible on the article\'s first screen, above the fold.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It tells the browser to prioritize the immediate download of the main image, cutting up to 1-2 seconds of LCP time.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Lazy-loading the hero image is a performance anti-pattern that triggers Core Web Vitals warnings.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Baloa automatically exempts the first image from lazy load and gives it fetchpriority="high" on the frontend.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Never preload more than one image, or you will saturate the user\'s mobile connection.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Review the image optimization settings in the panel.', 'baloa-structure-auditor-seo' ),
			],
			'links_internal_nofollow' => [
				'fuente_datos' => __( 'The internal links in your content that point to other pages on your own domain.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It lets PageRank and authority flow freely between your website\'s pages.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Putting nofollow on internal links destroys the distribution of your own authority and isolates pages from search bots.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Block editor: select the link, click edit and uncheck the "Add nofollow" option, or use Baloa\'s Links ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None. Internal links on the same site should be dofollow by default.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Check the attribute again in the editor if it was intentional.', 'baloa-structure-auditor-seo' ),
			],
			'links_broken' => [
				'fuente_datos' => __( 'The destination URLs of the hyperlinks in the article body.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It ensures smooth navigation without 404 error pages for your visitors and crawlers.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Broken links cause immediate frustration, increase the bounce rate and signal poor maintenance to Google.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Open the post in the editor and update or remove the faulty URL flagged in the report.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Check that the new destination URL is published and responds with an HTTP 200 OK code.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Undo the change in the block editor.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_schema_aeo_geo_contexts(): array {
		return [
			'schema_present' => [
				'fuente_datos' => __( 'The article\'s official metadata: title, author, publication date, featured image and your site\'s logo.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It delivers your content in machine language (JSON-LD) to qualify for rich results on Google and citations in AIs.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Without Schema, your content competes at a visual disadvantage on the results page and is less likely to be indexed as a verified entity.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Baloa SEO\'s Schema Generator, or turn on the Article / Breadcrumbs Schema ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Do not duplicate identical blocks if you already use an SEO plugin that outputs Schema without errors.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the AutoFix from Baloa\'s Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'schema_breadcrumbs' => [
				'fuente_datos' => __( 'The post\'s hierarchical path: Home > Category > Subcategory > Post Title.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It shows the interactive breadcrumb trail directly in the Google search result.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Instead of a clean breadcrumb trail, Google shows the raw URL, which is usually less appealing to users.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Turn on Baloa\'s Breadcrumb Schema ⚡ AutoFix to generate the JSON-LD automatically from your taxonomy.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the Schema from the Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'aeo_snippet_length' => [
				'fuente_datos' => __( 'A direct 40 to 60-word summary that clearly answers the main question raised in the post.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'The best format for Google featured snippets, Google AI Overviews and Perplexity.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Rambling paragraphs or scattered answers lead AIs to pick more concise competitors as their source.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Add a "Quick Answer" or "Key Points" block under the H1 in Gutenberg, or use the AEO TL;DR ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Avoid answers longer than 75 words, or they will be considered too long for direct snippets.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Edit or delete the block in the WordPress editor.', 'baloa-structure-auditor-seo' ),
			],
			'geo_meta_position' => [
				'fuente_datos' => __( 'Google Maps: search for your business address, right-click the marker and copy the numerical latitude and longitude.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Provides optional geographic metadata in HTML. For Google Search and Maps Local Pack, prioritize LocalBusiness Schema and your Google Business Profile.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Google does not use geo.position as a ranking factor; if you are an online/global business, you can safely ignore this tag.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Baloa SEO menu > Settings > GEO Variables, or via LocalBusiness Schema.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Only relevant for businesses with a physical customer service location.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Delete the coordinates in the Baloa settings or revert from Rollback.', 'baloa-structure-auditor-seo' ),
			],
			'llms_txt_present' => [
				'fuente_datos' => __( 'The site\'s name, its description and Markdown links to the 5-10 most relevant pages on your site.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Provides a clean Markdown index for developers and AI tools that support the experimental llms.txt proposal.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Optional: major search engines do not currently require llms.txt for ranking or indexing, though some AI developer tools read it when present.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The /llms.txt generator in the Baloa SEO menu, or the llms.txt ⚡ AutoFix.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Do not include links to restricted-access pages or shopping carts.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Delete or update the file from the Baloa panel.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_module_context_catalog(): array {
		return [
			'html' => [
				'fuente_datos' => __( 'The block structure in the WordPress editor or your active theme\'s template files.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It creates a clean, accessible semantic tree that helps search engines and screen readers understand it quickly.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Disorganized structures make accurate indexing harder and worsen usability on mobile.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Gutenberg block editor, visual builder (Elementor/Bricks) or child theme template.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'If you change theme PHP files, always do it in a child theme so you do not lose changes with future updates.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Undo with Ctrl+Z in the editor or restore the file from a backup.', 'baloa-structure-auditor-seo' ),
			],
			'metatags' => [
				'fuente_datos' => __( 'Keywords, persuasive titles and descriptive summaries of your content.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It controls exactly how your link appears in search results and on social networks, maximizing CTR.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Missing or duplicated metadata confuses search engines and usually gets fewer clicks from the results.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The SEO sidebar in the post or the active SEO plugin (Baloa, Yoast, Rank Math).', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Avoid turning on overrides in several plugins at once so you do not duplicate tags.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Delete the override or revert from the Rollback tab.', 'baloa-structure-auditor-seo' ),
			],
			'schema' => [
				'fuente_datos' => __( 'Official information about your entity, author, date and content type (article, product, service, business, etc.).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It enables rich results with stars, author and breadcrumbs on Google and strengthens citations in AIs.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Without Schema, your Google result competes at a visual disadvantage without rich formatting.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'The Schema Generator in Baloa SEO or the structured data generator of your active plugin.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Always validate the JSON-LD block with Google\'s official Rich Results tool.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Turn off the generated Schema block in the Baloa panel.', 'baloa-structure-auditor-seo' ),
			],
			'images' => [
				'fuente_datos' => __( 'The WordPress Media Library or the image blocks inserted in the content.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It improves ranking in Google Images and meets WCAG accessibility standards.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Images without a description reduce accessibility and do not meet the WCAG guidelines.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Media Library (Media > Library) or the block settings panel in the editor.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'None.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Change the descriptive text in the Media Library.', 'baloa-structure-auditor-seo' ),
			],
			'default' => [
				'fuente_datos' => __( 'The WordPress admin panel or the post\'s corresponding technical settings.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'It ensures compliance with the standards recommended by Google Search Central and the W3C.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Ignoring this technical aspect weakens your organic ranking and the user experience.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'WordPress dashboard or the post\'s block editor.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Make settings changes in a staging environment first if you are not sure.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Restore the previous setting or undo the last action from the editor.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function render_context_section( array $context ): string {
		if ( empty( $context ) ) {
			return '';
		}

		$labels = [
			'fuente_datos' => __( 'Where do I get this data?', 'baloa-structure-auditor-seo' ),
			'como_ayuda'   => __( 'How does it help you?', 'baloa-structure-auditor-seo' ),
			'como_afecta'  => __( 'How does not having it affect you?', 'baloa-structure-auditor-seo' ),
			'archivos'     => __( 'Where and how to edit it in WordPress', 'baloa-structure-auditor-seo' ),
			'riesgos'      => __( 'Risks to consider', 'baloa-structure-auditor-seo' ),
			'puede_pasar'  => __( 'What can happen', 'baloa-structure-auditor-seo' ),
			'si_falla'     => __( 'If something fails / how to roll back', 'baloa-structure-auditor-seo' ),
		];

		$html  = '<div class="baloa-solution-section baloa-solution-context">';
		$html .= '<div class="baloa-solution-section-title">';
		$html .= '<strong>' . esc_html__( 'How to fix it (WordPress)', 'baloa-structure-auditor-seo' ) . '</strong></div>';
		$html .= '<dl class="baloa-context-list">';

		foreach ( $labels as $key => $label ) {
			if ( empty( $context[ $key ] ) ) {
				continue;
			}
			$html .= '<dt>' . esc_html( $label ) . '</dt>';
			$html .= '<dd>' . esc_html( (string) $context[ $key ] ) . '</dd>';
		}

		$html .= '</dl></div>';
		return $html;
	}

	/**
	 * Formats a solution block into structured HTML.
	 */
	public static function format_solution(
		string $title,
		string $desc,
		string $example,
		?string $user_snippet = null,
		?string $why = null,
		array $how_steps = [],
		string $source_name = '',
		string $source_url = '',
		array $extra_meta = [],
		array $context = [],
		array $evidence = []
	): string {
		$html  = '<div class="baloa-solution-card">';
		
		// Header title and description
		$html .= '<div class="baloa-solution-header">';
		$html .= '<h4 class="baloa-solution-title">' . esc_html( $title ) . '</h4>';
		$html .= '<p class="baloa-solution-desc">' . esc_html( $desc ) . '</p>';
		$html .= '</div>';

		// Strategic Impact / Why it matters
		if ( $why !== null && $why !== '' ) {
			$html .= '<div class="baloa-solution-section baloa-solution-why">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">💡</span> <strong>' . esc_html__( 'Why it matters (Impact)', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$html .= '<p class="baloa-solution-why-text">' . esc_html( $why ) . '</p>';
			$html .= '</div>';
		}

		// Step-by-Step Action Roadmap
		if ( ! empty( $how_steps ) ) {
			$html .= '<div class="baloa-solution-section baloa-solution-how">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">🛠️</span> <strong>' . esc_html__( 'Action Plan and Solution Steps', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$html .= '<div class="baloa-solution-steps-list">';
			
			$step_idx = 1;
			foreach ( $how_steps as $step ) {
				$html .= '<div class="baloa-action-step-item">';
				$html .= '<span class="baloa-step-badge">' . $step_idx . '</span>';
				$html .= '<div class="baloa-step-content">' . esc_html( $step ) . '</div>';
				$html .= '</div>';
				$step_idx++;
			}
			$html .= '</div>';
			$html .= '</div>';
		}

		// Detected snippet in current page
		if ( $user_snippet !== null && $user_snippet !== '' ) {
			$html .= '<div class="baloa-solution-section baloa-solution-detected">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">⚠️</span> <strong>' . esc_html__( 'Code or content found on your page', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$evidence_html = SnippetExtractor::evidence_html( $evidence );
			if ( '' !== $evidence_html ) {
				$html .= $evidence_html;
			} else {
				$html .= '<div class="baloa-code-block-wrap">';
				$html .= '<pre class="baloa-solution-code"><code>' . esc_html( $user_snippet ) . '</code></pre>';
				$html .= '</div>';
			}
			$html .= '</div>';
		}

		// Un valor calculado para esta página manda sobre el ejemplo genérico.
		$suggested = (string) ( $evidence['suggested'] ?? '' );
		$example   = '' !== $suggested ? $suggested : $example;

		// Suggested Code Implementation
		if ( $example !== '' ) {
			$html .= '<div class="baloa-solution-section baloa-solution-example">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">✨</span> <strong>' . ( '' !== $suggested ? esc_html__( 'It should look like this (calculated for your page)', 'baloa-structure-auditor-seo' ) : esc_html__( 'Suggested Code or Configuration', 'baloa-structure-auditor-seo' ) ) . '</strong>';
			$html .= '</div>';
			$html .= '<div class="baloa-code-block-wrap">';
			$html .= '<pre class="baloa-solution-code"><code>' . esc_html( $example ) . '</code></pre>';
			$html .= '</div>';
			$html .= '</div>';
		}

		// Resolution context (where to edit, risks, what can happen, how to revert)
		$html .= self::render_context_section( $context );

		// Official Source / Reference
		if ( $source_url !== '' ) {
			$label = $source_name !== '' ? $source_name : __( 'Official documentation', 'baloa-structure-auditor-seo' );
			$html .= '<div class="baloa-solution-footer">';
			$html .= '<span class="baloa-footer-lbl">' . esc_html__( 'Technical reference:', 'baloa-structure-auditor-seo' ) . '</span> ';
			$html .= '<a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener noreferrer" class="baloa-solution-source-link">';
			$html .= esc_html( $label ) . ' ↗';
			$html .= '</a>';
			$html .= '</div>';
		}

		$html .= '</div>';
		return $html;
	}
}

