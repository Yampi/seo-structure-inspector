<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\Bookman
 *
 * Centralized Glossary and Encyclopedic Dictionary for SEO/GEO/AEO parameters.
 * Provides easy-to-understand definitions, official references, and Good vs Bad examples.
 * Exposes hooks for dynamic extensibility.
 *
 * @package SEO_Structure_Inspector
 * @since   1.0.0
 */

namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class Bookman {

    /**
     * Master array of all terms tested by the plugin.
     */
    private static ?array $terms = null;

    /**
     * Get the list of all categories with their icons and display names.
     */
    public static function get_categories(): array {
        return [
            'html'        => [ 'name' => __( 'HTML Structure', 'baloa-structure-auditor-seo' ), 'icon' => 'wrench', 'desc' => __( 'Heading hierarchy, semantics and DOM.', 'baloa-structure-auditor-seo' ) ],
            'metatags'    => [ 'name' => __( 'Meta Tags & Social', 'baloa-structure-auditor-seo' ), 'icon' => 'tag', 'desc' => __( 'Titles, descriptions and social media cards.', 'baloa-structure-auditor-seo' ) ],
            'links'       => [ 'name' => __( 'Links', 'baloa-structure-auditor-seo' ), 'icon' => 'anchor', 'desc' => __( 'Internal connectivity, outbound and broken links.', 'baloa-structure-auditor-seo' ) ],
            'images'      => [ 'name' => __( 'Images', 'baloa-structure-auditor-seo' ), 'icon' => 'image', 'desc' => __( 'ALT accessibility, modern formats and stability.', 'baloa-structure-auditor-seo' ) ],
            'schema'      => [ 'name' => __( 'Schema & Entities', 'baloa-structure-auditor-seo' ), 'icon' => 'link', 'desc' => __( 'JSON-LD markup, types and semantic graph.', 'baloa-structure-auditor-seo' ) ],
            'readability' => [ 'name' => __( 'Readability & UX', 'baloa-structure-auditor-seo' ), 'icon' => 'book-open', 'desc' => __( 'Text clarity, sentence length and comprehension.', 'baloa-structure-auditor-seo' ) ],
            'aeo'         => [ 'name' => __( 'Citability & AEO', 'baloa-structure-auditor-seo' ), 'icon' => 'file-text', 'desc' => __( 'Ability to answer AI and voice engines.', 'baloa-structure-auditor-seo' ) ],
            'llms'        => [ 'name' => __( 'AI Visibility', 'baloa-structure-auditor-seo' ), 'icon' => 'globe', 'desc' => __( 'llms.txt protocols, AI robots and GEO presence.', 'baloa-structure-auditor-seo' ) ],
            'eeat'        => [ 'name' => __( 'Trust & E-E-A-T', 'baloa-structure-auditor-seo' ), 'icon' => 'shield-check', 'desc' => __( 'Authorship, transparency and editorial credibility.', 'baloa-structure-auditor-seo' ) ],
            'cwv'         => [ 'name' => __( 'Performance & CWV', 'baloa-structure-auditor-seo' ), 'icon' => 'zap', 'desc' => __( 'Core Web Vitals (LCP, CLS, INP) and load speed.', 'baloa-structure-auditor-seo' ) ],
            'keyword'     => [ 'name' => __( 'Target Keyword', 'baloa-structure-auditor-seo' ), 'icon' => 'key', 'desc' => __( 'Presence, density and prominence of the target keyword in the content.', 'baloa-structure-auditor-seo' ) ],
        ];
    }

    /**
     * Alias for get_terms() to retrieve all terms.
     *
     * @return array
     */
    public static function all(): array {
        return self::get_terms();
    }

    /**
     * Initialize and return all glossary terms.
     * Integrates standard WordPress filter 'baloa_structure_auditor_seo_bookman_terms' for full extensibility.
     */
    public static function get_terms(): array {
        if ( self::$terms !== null ) {
            return self::$terms;
        }

        $raw_terms = [
            // ==========================================
            // 1. SEO ESTRUCTURAL (html)
            // ==========================================
            'single_body' => [
                'name' => __( 'Single HTML body (<body>)', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Checks that the document contains exactly one <body> tag.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The <body> tag holds all the visible content of a website. The HTML specification requires a single <body> element in the whole document so that browsers and web crawlers interpret the DOM (Document Object Model) correctly.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C HTML Specification',
                'source_url' => 'https://www.w3.org/TR/html52/sections.html#the-body-element',
                'why_it_matters' => __( 'Having multiple bodies or broken <body> tags confuses search engines (such as Googlebot) and AI bots (such as GPTBot), which can break mobile rendering, weaken technical SEO and cause unexpected indexing delays.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<!DOCTYPE html>\n<html>\n  <head><title>Title</title></head>\n  <body>\n    <main>Main content</main>\n  </body>\n</html>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<body>\n  <header>Header</header>\n</body>\n<body>\n  <main>Duplicated content</main>\n</body>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make sure your theme\'s PHP templates (header.php and footer.php) open and close only one global <body> element.', 'baloa-structure-auditor-seo' )
            ],
            'single_h1' => [
                'name' => __( 'Single main heading (<h1>)', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Ensures there is a single, representative H1 on the page.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The H1 is the top-level semantic title of a web page. It explicitly tells people and crawlers what the page is about. There should be exactly one per page so the topic focus is not diluted.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data/article#technical-guidelines',
                'why_it_matters' => __( 'Without an H1 the site has no clear title for searches. On the other hand, using several H1s dilutes the main semantic signals and confuses AI summarizers, reducing the chances of being cited.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<h1>Main service in City: prices and timeframes</h1>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<h1>Home</h1>\n<h1>Special offer!</h1>\n<h1>Our Company</h1>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Use the H1 only for the title of the article or page. Turn any other secondary H1 into H2 or H3 tags.', 'baloa-structure-auditor-seo' )
            ],
            'heading_hierarchy' => [
                'name' => __( 'Hierarchy of headings', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Checks that headings are present and nested in a logical depth (H2 before H3).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Semantic heading markup (H1 -> H2 -> H3 -> H4) forms a hierarchical outline or table of contents. The main rule is not to break the hierarchy by placing lower levels before the higher levels exist (for example, an H3 with no preceding H2).', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Web Accessibility Initiative (WAI)',
                'source_url' => 'https://www.w3.org/WAI/tutorials/page-structure/headings/',
                'why_it_matters' => __( 'A clean hierarchy makes reading much easier for people who use screen readers. It also helps algorithms and LLMs index logical sections of the text, which strengthens featured generative answers (GEO).', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<h1>Main service</h1>\n  <h2>What is included</h2>\n    <h3>Basic option</h3>\n  <h2>Prices</h2>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<h1>Main service</h1>\n    <h3>Basic option</h3>\n  <h2>What is included</h2>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Organize headings like a book\'s table of contents. Do not jump from H1 straight to H3 without an H2.', 'baloa-structure-auditor-seo' )
            ],
            'heading_order' => [
                'name' => __( 'Consecutive heading order', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Makes sure no heading levels are skipped (e.g. H2 straight to H4).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Alongside the heading hierarchy, semantic order forbids skipping levels. Going from an H2 to an H4 without an H3 leaves a structural gap that breaks the reader\'s logical navigation.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Accessibility Guidelines (WCAG)',
                'source_url' => 'https://www.w3.org/TR/WCAG21/#section-headings',
                'why_it_matters' => __( 'Search engines and fast-reading AIs use these levels to break text into "Knowledge Graphs". If levels are skipped, the algorithm may attach a lower-level subheading to the wrong context.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<h2>Finance Section</h2>\n<h3>Saving Tips</h3>\n<h4>Saving at Home</h4>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<h2>Finance Section</h2>\n<h4>Saving at Home</h4>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Review the heading structure in the WordPress visual editor and make sure all headings follow a strict numerical sequence.', 'baloa-structure-auditor-seo' )
            ],
            'has_footer' => [
                'name' => __( 'Semantic footer (<footer>)', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Checks that a <footer> tag marks the bottom section.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The HTML5 semantic <footer> element defines the footer of a document or section. It usually includes authorship information, copyright, contact links and secondary navigation.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C HTML Sectioning Elements',
                'source_url' => 'https://www.w3.org/TR/html52/sections.html#the-footer-element',
                'why_it_matters' => __( 'Using universal semantic tags helps bots know exactly where the valuable content (main) ends and where repetitive corporate information (footer) begins.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<footer class=\"site-footer\">\n  <p>&copy; 2026 My Website. All rights reserved.</p>\n</footer>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<div class=\"footer-container-box\">\n  <p>&copy; 2026 My Website.</p>\n</div>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'If your theme uses generic divs in the footer, edit your theme\'s footer.php file to wrap that content in the semantic <footer> tag.', 'baloa-structure-auditor-seo' )
            ],
            'has_main' => [
                'name' => __( 'Main content area (<main>)', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Looks for a <main> tag that marks the core of the post.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The <main> tag wraps the page\'s unique, valuable content. It excludes sidebars, global menus and footers. It must be unique within the document.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C HTML5 Specification',
                'source_url' => 'https://www.w3.org/TR/html52/grouping-content.html#the-main-element',
                'why_it_matters' => __( 'AI crawlers (LLMs) and screen readers give priority to what is inside the <main> tag. If it does not exist, they have to guess where the real content starts.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<main id=\"main-content\">\n  <h1>My Blog Post</h1>\n  <p>Valuable content...</p>\n</main>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<div class=\"wrapper\">\n  <div class=\"content-area\">\n    <p>Text without a main semantic wrapper...</p>\n  </div>\n</div>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Wrap the central container of your post template (single.php) or page template (page.php) in the semantic <main> tag.', 'baloa-structure-auditor-seo' )
            ],
            'semantic_tags' => [
                'name' => __( 'Secondary semantic tagging', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Detects the use of additional semantic sections such as <section> and <article>.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The HTML5 <article> (standalone content) and <section> (thematic grouping) tags organize text into self-contained components of structured information.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'MDN Web Docs HTML Semantics',
                'source_url' => 'https://developer.mozilla.org/es/docs/Glossary/Semantics',
                'why_it_matters' => __( 'Using <section> and <article> consistently breaks up "div soup" and tells search engines and RAG models explicitly how to split the document to extract the best informative passages.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<article class=\"post-entry\">\n  <section class=\"intro\">Introduction...</section>\n  <section class=\"body\">Body...</section>\n</article>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<div class=\"post-entry\">\n  <div class=\"intro\">Introduction...</div>\n  <div class=\"body\">Body...</div>\n</div>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Structure the logical parts of your posts with semantic and content blocks, instead of building your theme only with divs.', 'baloa-structure-auditor-seo' )
            ],
            'has_paragraphs' => [
                'name' => __( 'Structured paragraphs (<p>)', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Makes sure plain text is properly wrapped in <p> blocks.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The <p> element represents a paragraph of text. Text content should never be served loose in the DOM or separated by several consecutive <br> tags without a logical paragraph container.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C HTML Paragraphs',
                'source_url' => 'https://www.w3.org/TR/html52/grouping-content.html#the-p-element',
                'why_it_matters' => __( 'Accessibility algorithms and natural language parsers (NLP/LLM) split text by paragraph elements (<p>). Loose line breaks prevent the text from being segmented correctly.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<p>This is the first paragraph of content.</p>\n<p>This is a second, separate block of text.</p>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'This is the first paragraph.<br><br>This is the second block in the same div.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Avoid pressing Shift+Enter repeatedly to fake paragraphs in your editor; use real paragraph blocks that output clean <p> tags.', 'baloa-structure-auditor-seo' )
            ],
            'article_in_section' => [
                'name' => __( 'Nested semantic grouping', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Checks that articles have internal divisions or <article>/<section> relationships.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Sets up a logical nested semantic relationship where the post\'s internal subsections or nested lists are structured with specific tags that complement each other.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'HTML5 Sectioning Specification',
                'source_url' => 'https://www.w3.org/TR/html52/sections.html#the-section-element',
                'why_it_matters' => __( 'Gives AIs a finer reading of the structural hierarchy when they process very data-dense pages.', 'baloa-structure-auditor-seo' ),
                'example_good' => "<section class=\"blog-list\">\n  <article class=\"card\">Post 1</article>\n  <article class=\"card\">Post 2</article>\n</section>",
                'example_bad' => "<div class=\"blog-list\">\n  <div class=\"card\">Post 1</div>\n  <div class=\"card\">Post 2</div>\n</div>",
                'recommendation' => __( 'In your blog listings, use <section> to wrap the post feed and <article> for each individual post card.', 'baloa-structure-auditor-seo' )
            ],
            'html_render_blocking' => [
                'name' => __( 'Render-blocking resources', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Detects scripts and stylesheets in the <head> that must be downloaded before the page can be painted.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Lighthouse flags <script> tags in the <head> without defer or async, and stylesheets without a media attribute that limits when they apply.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Chrome for Developers: Eliminate render-blocking resources', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developer.chrome.com/docs/lighthouse/performance/render-blocking-resources',
                'why_it_matters' => __( 'They delay the first thing the visitor sees.', 'baloa-structure-auditor-seo' ),
                'example_good' => "<script src=\"/js/app.js\" defer></script>\n<link rel=\"stylesheet\" href=\"/css/print.css\" media=\"print\">",
                'example_bad' => '<script src="/js/app.js"></script>',
                'recommendation' => __( 'Add defer or async to scripts that are not needed to display the page, inline only the essential CSS and load the rest later.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'html_dom_depth' => [
                'name' => __( 'DOM size', 'baloa-structure-auditor-seo' ),
                'category' => 'html',
                'short_definition' => __( 'Counts the HTML elements on the page.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Lighthouse warns from about 800 elements inside the <body> and flags it as an error from about 1,400.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Chrome for Developers: Avoid an excessive DOM size', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developer.chrome.com/docs/lighthouse/performance/dom-size',
                'why_it_matters' => __( 'A large DOM uses more memory and makes interaction slower.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Example: 20 products visible; the rest load when you click "Show more".', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Example: 600 products at once, duplicated menus and empty page-builder containers.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Create elements only when they are needed and remove unnecessary containers.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],

            // ==========================================
            // 2. GEO / LLMS (llms)
            // ==========================================
            'llms_txt_present' => [
                'name' => __( 'llms.txt file present', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Detects whether the standard llms.txt file exists in the root directory.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The llms.txt file is an emerging specification designed to give language models (LLMs) structured, concise information in Markdown format. It helps AIs quickly understand the general purpose of a site without crawling gigabytes of HTML.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'AI answer engines (GEO) give priority to sites that hand them clean information. A well-made llms.txt file makes it easier for AI tools to find your main pages.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "# Site Title\n\n> Short description useful for prompts...\n\n## Key sections\n- [Home](https://example.com/)", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[Empty file or redirected to a WordPress 404 page]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Apply the Auto-Fix: the plugin generates your-domain.com/llms.txt on every visit with your published pages, without you having to write anything.', 'baloa-structure-auditor-seo' )
            ],
            'llms_full_txt_present' => [
                'name' => __( 'llms-full.txt file present', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the extended content file llms-full.txt exists.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'As a complement to llms.txt, llms-full.txt offers a complete plain-text compilation of all the valuable content on the website. It is used to train AI agents or for in-depth contextual searches.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org Standard',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'Feeding AI agents the complete plain text prevents hallucinations when they answer questions about your brand or specialized services.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "# Full Site Content\n\nThis file gathers all the documentation...", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[No file configured or a redirect error]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Apply the Auto-Fix: the plugin generates your-domain.com/llms-full.txt on every visit with the full directory of your content.', 'baloa-structure-auditor-seo' )
            ],
            'robots_txt_present' => [
                'name' => __( 'robots.txt file present', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that an accessible robots.txt file exists.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'robots.txt is a voluntary exclusion protocol that tells search engines and bots which pages of the site they may crawl and which they may not.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Robots.txt',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/robots/intro',
                'why_it_matters' => __( 'Without a proper robots.txt, search engines may index system folders (such as wp-admin) or overload the web server with useless crawl requests.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nSitemap: https://example.com/sitemap_index.xml",
                'example_bad' => "User-agent: *\nDisallow: /",
                'recommendation' => __( 'Make sure robots.txt exists at the root of your domain and contains the correct path to your site\'s sitemap.', 'baloa-structure-auditor-seo' )
            ],
            'sitemap_present' => [
                'name' => __( 'XML sitemap present', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the site publishes an accessible XML sitemap.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The XML sitemap is the list of pages you want search engines to find. WordPress generates its own at /wp-sitemap.xml, and SEO plugins such as Yoast, Rank Math or AIOSEO replace it with theirs.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Sitemaps',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview',
                'why_it_matters' => __( 'Without a sitemap, search engines and AI agents only find the pages they reach by following links, and new pages take longer to appear.', 'baloa-structure-auditor-seo' ),
                'example_good' => "https://example.com/wp-sitemap.xml\n<sitemapindex>…</sitemapindex>",
                'example_bad' => __( '[sitemap.xml, sitemap_index.xml and wp-sitemap.xml return 404]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Turn on the WordPress sitemap or your SEO plugin\'s sitemap. There is no need to create another one: two sitemaps at once confuse search engines.', 'baloa-structure-auditor-seo' )
            ],
            'robots_sitemap_directive' => [
                'name' => __( 'Sitemap declared in robots.txt', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that robots.txt includes the Sitemap: line with the sitemap\'s address.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The Sitemap: directive in robots.txt is the standard way to tell any crawler where your sitemap is, without relying on it guessing or on Search Console.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Robots.txt',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/robots/create-robots-txt',
                'why_it_matters' => __( 'Search engines other than Google and AI agents read robots.txt to discover the sitemap. If it is not declared, they may not find it.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: *\nAllow: /\n\nSitemap: https://example.com/wp-sitemap.xml",
                'example_bad' => "User-agent: *\nAllow: /",
                'recommendation' => __( 'Add the "Sitemap:" line with your sitemap\'s address to robots.txt. If WordPress generates robots.txt, the Auto-Fix does it for you.', 'baloa-structure-auditor-seo' )
            ],
            'crawler_allowed_gptbot' => [
                'name' => __( 'GPTBot access allowed', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether the robots.txt directive allows or blocks OpenAI\'s crawler (ChatGPT).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'GPTBot is OpenAI\'s official crawler that gathers information from the web to train and improve models such as ChatGPT and to answer queries in real time.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'OpenAI Developer Documentation',
                'source_url' => 'https://platform.openai.com/docs/gptbot',
                'why_it_matters' => __( 'If you block GPTBot in robots.txt, ChatGPT will not know about your business, brand or articles, and you will never appear in its answers or recommendations.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: GPTBot\nAllow: /",
                'example_bad' => "User-agent: GPTBot\nDisallow: /",
                'recommendation' => __( 'Review your robots.txt and make sure there is no Disallow directive for GPTBot.', 'baloa-structure-auditor-seo' )
            ],
            'crawler_allowed_claudebot' => [
                'name' => __( 'ClaudeBot access allowed', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that Anthropic\'s crawler (Claude) is allowed.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'ClaudeBot is Anthropic\'s crawler designed to collect information from the web to feed the Claude AI and answer user queries.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Anthropic Support Guidelines',
                'source_url' => 'https://support.anthropic.com/en/articles/888888-claudebot',
                'why_it_matters' => __( 'Allowing ClaudeBot to crawl your website positions you as an authoritative source on Claude\'s AI platform, which has a very large business user base.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: ClaudeBot\nAllow: /",
                'example_bad' => "User-agent: ClaudeBot\nDisallow: /",
                'recommendation' => __( 'Avoid a Disallow directive for ClaudeBot in robots.txt if you want Claude users to discover your content.', 'baloa-structure-auditor-seo' )
            ],
            'crawler_allowed_google_extended' => [
                'name' => __( 'Google-Extended access allowed', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether Google is allowed to use your content to feed Gemini.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google-Extended is the token website owners use to control whether Google may use their sites\' content to train Gemini models and related generative AI APIs.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Google-Extended',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/google-common-crawlers',
                'why_it_matters' => __( 'Google-Extended only decides whether Google may use your content to train Gemini. Google states that it does not affect Search and is not a ranking signal.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: Google-Extended\nAllow: /",
                'example_bad' => "User-agent: Google-Extended\nDisallow: /",
                'recommendation' => __( 'Allow or block it depending on whether you want Google to train Gemini with your content; it does not change your presence in Search.', 'baloa-structure-auditor-seo' )
            ],
            'geo_meta_position' => [
                'name' => __( 'Geographic position (geo.position)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the geo.position meta tag exists and is valid.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The geo.position meta tag defines the precise geographic coordinates (latitude and longitude) of the website or the physical business it represents. This helps indexers and maps geolocate the entity.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Geotagging Guidelines',
                'source_url' => 'https://www.w3.org/2003/01/geo/',
                'why_it_matters' => __( 'It lets local search engines and AI answer engines place the business\'s physical coordinates exactly, boosting its visibility in local searches ("near me" searches) and on maps.', 'baloa-structure-auditor-seo' ),
                'example_good' => '<meta name="geo.position" content="40.416775;-3.70379">',
                'example_bad' => __( '<meta name="geo.position" content="latitude, longitude">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add a valid geo.position meta tag to your page\'s head, using decimal-point coordinates separated by a semicolon (latitude;longitude).', 'baloa-structure-auditor-seo' )
            ],
            'geo_meta_region' => [
                'name' => __( 'Geographic region (geo.region)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the geo.region meta tag is present in the document.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The geo.region meta tag specifies the political or territorial subdivision (country code and region or province) where the business or website is located (for example, "ES-M" for Madrid, Spain).', 'baloa-structure-auditor-seo' ),
                'source_name' => 'ISO 3166-2 standard',
                'source_url' => 'https://www.iso.org/obp/ui/#search',
                'why_it_matters' => __( 'It states the business\'s regional scope explicitly, so contextual AI answer algorithms and search engines can narrow down or boost results in specific areas.', 'baloa-structure-auditor-seo' ),
                'example_good' => '<meta name="geo.region" content="ES-M">',
                'example_bad' => __( '[No geo.region meta tag in the HTML]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add the <meta name="geo.region" content="country-region-code"> tag to the <head> of your site to reinforce regional geolocation.', 'baloa-structure-auditor-seo' )
            ],
            'geo_local_schema' => [
                'name' => __( 'Local Business Schema (LocalBusiness)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that LocalBusiness or similar structured data exists on the site.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Schema.org LocalBusiness structured markup (or specific organization types) provides key metadata about a physical business, such as its address, phone, opening hours and coordinates.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Schema.org LocalBusiness Type',
                'source_url' => 'https://schema.org/LocalBusiness',
                'why_it_matters' => __( 'It is the decisive factor for local SEO and GEO. Conversational AIs (such as ChatGPT, Gemini or Claude) extract LocalBusiness structured data to give instant, unambiguous contact answers.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "{\n  \"@context\": \"https://schema.org\",\n  \"@type\": \"LocalBusiness\",\n  \"name\": \"My Business\",\n  \"telephone\": \"+34 912 345 678\",\n  \"address\": {\n    \"@type\": \"PostalAddress\",\n    \"streetAddress\": \"Gran Via 12\"\n  }\n}", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[No JSON-LD block with LocalBusiness markup was found]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Generate and add LocalBusiness structured data that accurately includes the Name, Address and Phone.', 'baloa-structure-auditor-seo' )
            ],
            'geo_nap_consistency' => [
                'name' => __( 'NAP consistency (Name, Address, Phone)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the Schema data matches the information visible on the site.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The NAP principle (Name, Address, Phone) requires these three core business identifiers to match exactly between the Schema (JSON-LD) and the visible web content printed in the page\'s HTML body.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Local SEO Guide',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data/local-business',
                'why_it_matters' => __( 'Mismatches between the JSON data and the visible text (for example, a different or outdated phone number) confuse crawlers, damage algorithmic trust and can reduce trust in local results.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The same name and phone number in the Schema, in the widgets (reviews, maps) and in the visible text]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The Schema says "My Business" and the reviews widget says "My Business - Brand", or the Schema declares a phone number that is not shown on the page]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make sure the NAP information in the Local Business Schema appears identical and visible in the site\'s HTML body.', 'baloa-structure-auditor-seo' )
            ],
            'geo_tel_links' => [
                'name' => __( 'Phone links (tel:)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that tel: links dial a valid number, the same one declared in the business Schema.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'A tel: link opens the phone\'s dialer with the number in its href. Under the E.164 standard, an international number has at most 15 digits; if the href has extra digits (for example, an extension attached) or differs from the Schema phone, the call fails or goes to another number.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'ITU-T E.164 / RFC 3966 (tel URI)',
                'source_url' => 'https://www.rfc-editor.org/rfc/rfc3966',
                'why_it_matters' => __( 'It is the button a customer uses to call from their phone. A broken number loses calls and contradicts the business data that Google and AIs read.', 'baloa-structure-auditor-seo' ),
                'example_good' => '<a href="tel:+582127405210">0212 740 5210</a>',
                'example_bad' => __( '<a href="tel:+5821274052105213">0212 740 5210 to 5213</a>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Put only the main number in international format (+country code and number) in the href, and make it match the Schema phone.', 'baloa-structure-auditor-seo' )
            ],
            'geo_data_density' => [
                'name' => __( 'Quantitative data in the text', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Counts figures with units (%, €, kg…) and years in the content.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'An academic study on generative answer engines (GEO, KDD 2024) found that adding statistics to content improved its visibility in answers by 30% to 40%. Google does not ask for statistics, but it does ask for facts to be correct. The threshold of 3 data points per 500 words is this plugin\'s criterion; it is informational and does not lower the score.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Aggarwal et al.: GEO, Generative Engine Optimization (KDD 2024)', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://arxiv.org/abs/2311.09735',
                'why_it_matters' => __( 'Verifiable figures make the text more concrete and easier to cite.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'The plan covers up to [amount] in medical expenses and the consultation costs [price].', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'The plan covers many medical expenses and the consultation is affordable.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add whatever verifiable data you have (prices, timeframes, measured results), with its source.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'geo_authoritative_citations' => [
                'name' => __( 'Quotes from reliable sources', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether the content includes verbatim quotes marked with <blockquote>.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The HTML standard defines <blockquote> for reproducing text from another source, with the attribution outside the tag. The GEO study (KDD 2024) found that adding verbatim quotes and references to reliable sources improved visibility in generative answers. The tag alone adds nothing: what counts is citing reliable sources.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'WHATWG: HTML, the blockquote element', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://html.spec.whatwg.org/multipage/grouping-content.html#the-blockquote-element',
                'why_it_matters' => __( 'Citing reliable sources builds trust and makes it clear where each claim comes from.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<blockquote>\n  <p>Text quoted verbatim from the source.</p>\n</blockquote>\n<p>— Name of the expert or organization, <a href=\"https://source.example\">original document</a></p>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>According to the experts, this is the best.</p>  (without saying who or where)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Cite reliable sources or experts when they add value. If you copy a sentence verbatim, put it in <blockquote> with the attribution right after it (author and link).', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'geo_structured_tables' => [
                'name' => __( 'Data tables with headers', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether there is a table with headers (<th>) or a definition list (<dl>).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The W3C states that data tables should mark header cells with <th> so they can be understood, including with a screen reader, and that tables should not be used for layout. This is informational: it only makes sense when the page compares data.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'W3C WAI: Tables Tutorial', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://www.w3.org/WAI/tutorials/tables/',
                'why_it_matters' => __( 'A table with headers lets readers compare data at a glance.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<table>\n  <tr><th>Plan</th><th>Coverage</th><th>Price</th></tr>\n  <tr><td>Basic</td><td>Hospitalization</td><td>[price]</td></tr>\n</table>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>The basic plan covers hospitalization for [price] and the complete plan also covers consultations for [price]…</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'If the page compares data (prices, plans, features), present it in a table with <th> headers.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'geo_freshness_signals' => [
                'name' => __( 'Content update date', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether the page shows its date with <time datetime> or dateModified.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google recommends showing a visible date, with a label such as "Updated", and using the same date in datePublished or dateModified in the structured data. Its helpful content guidance also warns against changing the date without real changes. On the home page it is only an opportunity.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: Dates in search results', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/appearance/publication-dates',
                'why_it_matters' => __( 'Readers know whether the information is still current and Google can show the correct date.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<p>Updated on <time datetime=\"2026-11-10\">November 10, 2026</time></p>\n\"dateModified\": \"2026-11-10\"", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>Recently updated</p>  (no date or dateModified)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Show the last update date with <time datetime> and put the same date in dateModified. Change it only when the content really changes.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'geo_citation_readiness' => [
                'name' => __( 'Citability score (plugin criterion)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Adds points for lists, tables, direct definitions ("X is…") and figures, starting at 40.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The formula and the threshold of 70 are this plugin\'s criterion: no official source defines them. Google states that no special optimization is needed to appear in AI Overviews or AI Mode beyond SEO best practices. This is informational: it does not lower the score.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: AI features and your website', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/appearance/ai-features',
                'why_it_matters' => __( 'Text with clear definitions, lists and concrete data is easier to understand.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<p>Life insurance is a contract that pays a sum to your beneficiaries.</p>\n<ul>\n  <li>Coverage: [amount]</li>\n  <li>Term: [years]</li>\n</ul>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>There are many options and it all depends on each case, so the best thing is to ask.</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include direct definitions (for example, "X is…"), lists when you enumerate things and whatever verifiable data you have, with its source.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'ai_crawlers_wildcard_blocked' => [
                'name' => __( 'AI crawlers blocked by a general rule', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether a "User-agent: *" rule with "Disallow: /" blocks AI crawlers that have no rule of their own.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Under the robots.txt protocol, a crawler without its own group follows the "*" group. If that group blocks everything, search bots are left out too, including Googlebot.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'RFC 9309: Robots Exclusion Protocol',
                'source_url' => 'https://www.rfc-editor.org/rfc/rfc9309',
                'why_it_matters' => __( 'A general block keeps your site out of search engines and out of the AI answers that rely on them.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: OAI-SearchBot\nAllow: /\n\nUser-agent: *\nDisallow: /privado/",
                'example_bad' => "User-agent: *\nDisallow: /",
                'recommendation' => __( 'Add Allow rules for the bots you want to allow, or limit the general Disallow to private folders.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'ai_crawlers_unlisted' => [
                'name' => __( 'AI crawlers without their own rule in robots.txt', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Lists the AI crawlers that do not have their own group in robots.txt.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Under the robots.txt protocol, a crawler without its own group follows the "*" group. If that group does not block, they can get in. This is informational.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'RFC 9309: Robots Exclusion Protocol',
                'source_url' => 'https://www.rfc-editor.org/rfc/rfc9309',
                'why_it_matters' => __( 'A dedicated rule is only needed if you want to treat a bot differently from the rest.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: *\nAllow: /",
                'example_bad' => "User-agent: *\nDisallow: /",
                'recommendation' => __( 'Nothing needs to change. Add a rule for one of them only if you want to block or allow it differently from the rest.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'content_signals_present' => [
                'name' => __( 'AI content use signals (Content Signals in robots.txt)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether robots.txt includes a Content-Signal line.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Content Signals is a Cloudflare proposal (2025) that adds three signals to robots.txt: search, ai-input and ai-train. It is not a standard: the IETF has a working group on AI preferences that has only published drafts. This is informational.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Cloudflare: Content Signals Policy',
                'source_url' => 'https://blog.cloudflare.com/content-signals-policy/',
                'why_it_matters' => __( 'It lets you state whether you accept your content being used for search, AI answers or training.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: *\nContent-Signal: search=yes, ai-input=yes, ai-train=no\nAllow: /",
                'example_bad' => __( '(no Content-Signal line at all: you state no preferences)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Optional: set it up in the plugin settings if you want to state your preferences.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'agent_link_headers' => [
                'name' => __( 'HTTP Link header (RFC 8288)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether the site sends an HTTP Link header announcing llms.txt or the sitemap.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'RFC 8288 defines the Link header for announcing related resources. The service-doc relation (RFC 8631) is documentation meant for people, and sitemap is not registered with IANA. No AI company documents that its agents read it. This is informational.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'RFC 8288: Web Linking',
                'source_url' => 'https://www.rfc-editor.org/rfc/rfc8288',
                'why_it_matters' => __( 'It announces site resources without having to read the HTML.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Link: <https://yourdomain.com/llms.txt>; rel="service-doc"', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '(the HTTP response does not include any Link header)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Optional: turn it on in the plugin settings if you want to announce llms.txt and the sitemap.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'markdown_negotiation' => [
                'name' => __( 'Markdown response for agents (Accept: text/markdown)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether the site responds in Markdown when asked with "Accept: text/markdown".', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The text/markdown type is registered (RFC 7763). Cloudflare notes that some agents, such as Claude Code, request Markdown because it is shorter than HTML; AI companies do not document it. This is informational.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Cloudflare: Introducing Markdown for Agents',
                'source_url' => 'https://blog.cloudflare.com/markdown-for-agents/',
                'why_it_matters' => __( 'Serving Markdown reduces the text an agent has to process.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "GET /page\nAccept: text/markdown\n\n200 OK\nContent-Type: text/markdown", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "GET /page\nAccept: text/markdown\n\n200 OK\nContent-Type: text/html", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Optional: turn on Markdown Negotiation in the plugin settings.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'agent_well_known_endpoints' => [
                'name' => __( 'AI agent discovery endpoints (/.well-known/)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks whether the site exposes /.well-known/api-catalog, /.well-known/search or /.well-known/mcp.json.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Cloudflare Agent Readiness checks machine-readable discovery endpoints under /.well-known/ such as api-catalog (RFC 9727), Search for Agents (/.well-known/search) and MCP (/.well-known/mcp.json). This is informational.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Cloudflare: Agent Readiness & RFC 9727',
                'source_url' => 'https://isitagentready.com/',
                'why_it_matters' => __( 'It lets AI agents discover APIs and query site content directly in structured formats instead of scraping raw HTML.', 'baloa-structure-auditor-seo' ),
                'example_good' => "GET /.well-known/api-catalog -> 200 application/linkset+json\nGET /.well-known/search?q=pricing -> 200 text/markdown",
                'example_bad' => __( '(none of the /.well-known/ agent endpoints respond)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Optional: enable /.well-known/api-catalog and /.well-known/search in the plugin settings.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'ai_pay_per_crawl_402' => [
                'name' => __( 'Pay Per Crawl policy (HTTP 402)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Detects when a URL responds with HTTP 402 Payment Required to AI agent requests.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Pay Per Crawl uses HTTP 402 Payment Required to ask automated AI crawlers for payment before delivering content. This is informational.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Cloudflare: Pay Per Crawl',
                'source_url' => 'https://blog.cloudflare.com/',
                'why_it_matters' => __( 'Indicates that the site or CDN monetizes AI crawler access instead of serving content freely.', 'baloa-structure-auditor-seo' ),
                'example_good' => 'HTTP/1.1 402 Payment Required',
                'example_bad' => 'HTTP/1.1 403 Forbidden',
                'recommendation' => __( 'Informational notice: verify this matches your AI monetization policy.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],

            // ==========================================
            // 3. AEO / CONTENIDO (aeo)
            // ==========================================
            'aeo_question_headings' => [
                'name' => __( 'Question-style headings', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Detects headings written as direct questions that answer search queries.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Headings that start or end with a question mark structure the text to answer exact queries. They mirror the natural language people use when searching on Google and with voice assistants.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central',
                'source_url' => 'https://developers.google.com/search/docs/appearance/featured-snippets',
                'why_it_matters' => __( 'This technique is the fastest and most effective way to win Google featured snippets and to appear in AI conversational summaries, which try to match user questions with explicit answers.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<h2>What does the service include and how much does it cost?</h2>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<h2>General information about our service</h2>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add clear, engaging questions at the start of your main sections (H2 and H3).', 'baloa-structure-auditor-seo' )
            ],
            'aeo_faq_schema' => [
                'name' => __( 'FAQPage or QAPage Schema', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Detects whether there is JSON-LD structured data defining frequently asked questions.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The `FAQPage` Schema formally states in code that a page contains a list of frequently asked questions with their concise answers.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Schema.org FAQPage Type',
                'source_url' => 'https://schema.org/FAQPage',
                'why_it_matters' => __( 'Pages with FAQPage Schema are eligible for rich results with accordions on Google (today Google only shows them for official and health sites). It also helps LLMs read clear question-and-answer pairs.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "{\n  \"@context\": \"https://schema.org\",\n  \"@type\": \"FAQPage\",\n  \"mainEntity\": [{\n    \"@type\": \"Question\",\n    \"name\": \"...?\",\n    \"acceptedAnswer\": {\n      \"@type\": \"Answer\",\n      \"text\": \"...\"\n    }\n  }]\n}", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[No structured FAQPage Schema in the page\'s code]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'If your content has question sections, add the FAQPage markup manually or set up the FAQ page in the plugin Settings.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_qa_pairs' => [
                'name' => __( 'Question and answer pairs in the DOM', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Checks that a question (heading) is immediately followed by its answer (paragraph).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Audits that the DOM has a direct structure: a question heading (H2 or H3) followed right away by a short descriptive paragraph (<p>) that works as a concise, conclusive answer.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Search Engine Journal AEO Studies',
                'source_url' => 'https://www.searchenginejournal.com/answer-engine-optimization/',
                'why_it_matters' => __( 'Fast-extraction algorithms scan the DOM for this exact pattern to clip paragraphs and show them as quick answers (featured snippets) without reading the whole post.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<h2>How long does the service take?</h2>\n<p>The service is delivered within five business days.</p>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<h2>How long does the service take?</h2>\n<div class=\"advertising\">...</div>\n<p>Well, it is a complex question...</p>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Put the to-the-point answer in the first paragraph directly below the heading question.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_definitions' => [
                'name' => __( 'Direct defining sentences', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Looks for explicit language patterns that define concepts ("is a", "refers to").', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Analyzes whether the text uses unambiguous semantic definition structures, such as "X is...", "X is defined as..." or "X consists of...".', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Knowledge Graph Search API',
                'source_url' => 'https://developers.google.com/knowledge-graph',
                'why_it_matters' => __( 'Google\'s Knowledge Panels and AI summarizers rely on these direct sentences to define terms for users concisely.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<p><strong>Solar energy</strong> is a renewable resource obtained from the electromagnetic radiation coming from the Sun.</p>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>When we think about the sun and how it gives us light, we sometimes also think about ways to generate electricity for our homes.</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'When you introduce a key topic, use a short sentence that starts by defining it explicitly, dictionary-style.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_answer_lists' => [
                'name' => __( 'Structured answer lists', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Looks for ordered or unordered lists (ol/ul) right after a heading.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Detects whether bulleted lists (<ul>) or numbered lists (<ol>) are placed directly below a topic heading.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Featured Snippets - List Types',
                'source_url' => 'https://developers.google.com/search/docs/appearance/featured-snippets#snippet-types',
                'why_it_matters' => __( 'For tutorial or list-type searches, Google extracts these bullets to build ordered-list featured snippets. They are ideal for capturing highly qualified informational traffic.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<h2>Steps to request a quote</h2>\n<ol>\n  <li>Choose the service.</li>\n  <li>Fill in the contact form.</li>\n</ol>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<h2>How to request a quote</h2>\nFirst you have to choose the service. Then you have to find the contact form and fill it in...", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Use lists and bullets to enumerate steps, requirements, benefits or materials instead of writing long, dense paragraphs.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_snippet_length' => [
                'name' => __( 'Ideal snippet length (TL;DR)', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Looks for summary paragraphs with an optimal length of 40 to 60 words.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Measures whether the document has at least one concise paragraph with a total length of 40 to 60 words that sums up the main answer to a question.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'SEMrush Featured Snippets Research',
                'source_url' => 'https://www.semrush.com/blog/featured-snippets/',
                'why_it_matters' => __( 'The 40-60 word range is the usual length of the featured snippets Google clips and shows in its results.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<p>[Main service] is [what it is, in one sentence]. It is designed for [who it is for] and solves [what specific problem].</p>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>Our service is vital and helps you a lot. You should hire it today.</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include a "TL;DR" executive summary of about 50 words at the start of your article and frame it prominently.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_how_patterns' => [
                'name' => __( 'Instructional patterns in headings', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Detects instructional keywords in headings ("How to", "Guide", "Steps").', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Audits that the post has headings geared toward practical instruction, using trigger keywords such as "How to do X", "Guide to X" or "Steps to fix Y".', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - How-to Structured Data',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data/how-to',
                'why_it_matters' => __( 'Informational search intents are the most searched. These patterns increase how often the page appears in AI answer systems and direct tutorial searches.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<h2>Step-by-step guide to hiring the service</h2>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<h2>Considerations about the service</h2>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Use engaging, instructional titles that invite the user to learn how to complete a task step by step.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_chunkability_score' => [
                'name' => __( 'RAG Structure and Inverted Pyramid', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Evaluates whether H2/H3 subheadings open with concise, self-contained answers of 40 to 80 words.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Audits that the article\'s sections follow the inverted pyramid format: give the direct answer in the first paragraph after the heading, so AI retrieval systems (RAG) can extract semantically complete passages.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Nielsen Norman Group - Inverted Pyramid Writing',
                'source_url' => 'https://www.nngroup.com/articles/inverted-pyramids-in-cyberspace/',
                'why_it_matters' => __( 'AI engines such as Google AI Overviews and Perplexity reward texts that give immediate, straightforward answers at the start of each topic section.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<h2>What does the service include?</h2>\n<p>The service includes [what it includes], with a timeframe of [timeframe] and a price from [price].</p>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<h2>What does the service include?</h2>\n<p>Since the beginning of time, people have looked for solutions to their everyday problems...</p>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Put the concise, direct answer in the first two lines under each H2/H3 before developing the details.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_unbacked_claims' => [
                'name' => __( 'Unsourced Factual Claims and Statistics', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Detects percentages, figures or regulatory claims that have no link to primary sources.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Scans the text for numerical citations, mentions of decrees, laws or statistics that have no outbound attribution link to an official body.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Quality Rater Guidelines (E-E-A-T Sourcing)',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Generative engines apply strict trust filters. Content that backs its data with links to government sources, official gazettes or studies becomes highly citable.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<p>According to the <a href="https://official-body.example/report-2025">annual report of the industry\'s official body</a>, 85% of users...</p>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>Studies show that 85% of users prefer this service...</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Use the Semantic Source Curator to attach official links to your quantitative data and legal claims.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_speakable_schema' => [
                'name' => __( 'Speakable Schema (Voice Assistants)', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Checks for SpeakableSpecification markup for read-aloud by smart assistants.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The `SpeakableSpecification` markup in JSON-LD tells search engines which sections of the document are suitable for being read aloud by assistants such as Google Assistant or Alexa.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Schema.org SpeakableSpecification',
                'source_url' => 'https://schema.org/SpeakableSpecification',
                'why_it_matters' => __( 'It positions the content for voice searches and direct spoken answers on mobile devices and smart speakers.', 'baloa-structure-auditor-seo' ),
                'example_good' => "{\n  \"@type\": \"SpeakableSpecification\",\n  \"cssSelector\": [\".tldr-summary\", \"h1\"]\n}",
                'example_bad' => __( '[No SpeakableSpecification markup]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add the Speakable specification to your Article Schema, pointing to the summary or key paragraphs.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_fact_tables' => [
                'name' => __( 'Factual and Comparison Data Tables', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Evaluates whether comparison content includes structured <table> tables with <th> headers.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Audits the presence of machine-readable data tables with descriptive column headers to present comparisons, rates or specifications.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C HTML Table Specification',
                'source_url' => 'https://www.w3.org/TR/html52/tabular-data.html',
                'why_it_matters' => __( 'Structured tables are the format with the highest extraction rate for tabular answers in AI Overviews and Google featured snippets.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<table>\n  <thead><tr><th>Coverage Type</th><th>Deductible</th></tr></thead>\n  <tbody><tr><td>Full</td><td>10%</td></tr></tbody>\n</table>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>Full coverage has a 10% deductible, while partial coverage has 20%...</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Organize comparison data and specification lists in clean HTML tables with <th> headers.', 'baloa-structure-auditor-seo' )
            ],
            'aeo_smart_sourcing' => [
                'name' => __( 'Semantic Source and Glossary Curation', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Suggested links to laws, official bodies and internal glossary terms.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'AI-assisted inference engine that maps the content against the country\'s regulatory framework and cross-references terms with the site\'s glossary to suggest where to add citations and strategic links.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Knowledge Graph & Internal Entity Linking',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data',
                'why_it_matters' => __( 'Linking to top-tier government and educational sources together with the internal glossary builds a solid network of authority for search engines and AIs.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Citation of the Official Gazette or regulator with an outbound link + technical term linked to the internal glossary.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Article without supporting external links or links to concepts defined on the site.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Review the recommendations in the Semantic Curator panel and apply the suggested links.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 4. CORE WEB VITALS (cwv)
            // ==========================================
            'cwv_lcp' => [
                'name' => __( 'Largest Contentful Paint (LCP)', 'baloa-structure-auditor-seo' ),
                'category' => 'cwv',
                'short_definition' => __( 'Measures the perceived load speed of the main element (ideal: <2.5s).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'LCP measures how long it takes to render the largest text or image element visible on the user\'s screen. It marks the point where most of the page\'s main content has loaded.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev LCP',
                'source_url' => 'https://web.dev/lcp/',
                'why_it_matters' => __( 'A slow LCP frustrates users and increases instant bounces. Google considers it a critical ranking factor within Page Experience.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The header banner loads in an optimized way in 1.8 seconds]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[A huge uncompressed main image that takes 4.5 seconds to appear]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Compress your main images, use WebP/AVIF and preload the LCP image with the auto-fix injection.', 'baloa-structure-auditor-seo' )
            ],
            'cwv_cls' => [
                'name' => __( 'Cumulative Layout Shift (CLS)', 'baloa-structure-auditor-seo' ),
                'category' => 'cwv',
                'short_definition' => __( 'Measures the page\'s visual stability while it loads (ideal: <0.1).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'CLS measures how much unexpected layout shifting happens on the page while it is loading. It happens when visible elements move because of images without dimensions or slow fonts.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev CLS',
                'source_url' => 'https://web.dev/cls/',
                'why_it_matters' => __( 'A high CLS makes users tap the wrong buttons by accident or lose their place while reading, severely hurting mobile usability.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The page loads without the text or buttons moving a single pixel]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[An ad without explicit dimensions loads late and pushes all the text down]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Set explicit height and width dimensions on your images and reserve space with CSS for ad banners.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 5. SCHEMA MARKUP (schema)
            // ==========================================
            'schema_present' => [
                'name' => __( 'Schema.org presence', 'baloa-structure-auditor-seo' ),
                'category' => 'schema',
                'short_definition' => __( 'Checks that the page has at least one structured data block.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Schema.org markup provides a structured vocabulary for encoding the content of your web pages in a format machines understand perfectly. It is usually injected as JSON-LD code inside `', 'baloa-structure-auditor-seo' ) . '`&lt;script&gt;`' . '.',
                'source_name' => 'Schema.org',
                'source_url' => 'https://schema.org',
                'why_it_matters' => __( 'Without structured data, search engines have to infer the content type. Schema helps classify unambiguously whether the page is a Recipe, a Product for sale, an Organization or a News Article.', 'baloa-structure-auditor-seo' ),
                'example_good' => '<' . 'script type="application/ld+json">' . "\n" . '{' . "\n" . '  "@context": "https://schema.org",' . "\n" . '  "@type": "Article",' . "\n" . __( '  "headline": "Title"', 'baloa-structure-auditor-seo' ) . "\n" . '}' . "\n" . '<' . '/script>',
                'example_bad' => __( '[There is no JSON-LD markup block or microdata on the page]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Use the auto-fix to generate and inject the structured Schema block that matches the post\'s content.', 'baloa-structure-auditor-seo' )
            ],
            'schema_json_ld_valid' => [
                'name' => __( 'JSON-LD syntax validity', 'baloa-structure-auditor-seo' ),
                'category' => 'schema',
                'short_definition' => __( 'Ensures the JSON-LD code is syntactically correct and error-free.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Validates that the structured data script contains a well-formed JSON object, with double quotes, correct separating commas and properly closed braces.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Rich Results Test',
                'source_url' => 'https://search.google.com/test/rich-results',
                'why_it_matters' => __( 'JSON code with a single syntax error (such as a trailing comma or a broken quote) becomes completely unusable, which invalidates the whole Schema and keeps it from qualifying for rich results.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "{\n  \"@type\": \"WebPage\",\n  \"name\": \"Home\"\n}", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "{\n  \"@type\": \"WebPage\",\n  \"name\": \"Home\",  <-- Illegal trailing comma\n}", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Check the syntax of your structured data and fix any typos with the plugin\'s injector.', 'baloa-structure-auditor-seo' )
            ],
            'schema_duplicate_entities' => [
                'name' => __( 'Duplicated Schema entities (WebPage / WebSite)', 'baloa-structure-auditor-seo' ),
                'category' => 'schema',
                'short_definition' => __( 'Detects whether the page declares two or more different WebPage or WebSite entities.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Each page should be described by a single WebPage entity and the site by a single WebSite. When two plugins print their own Schema, repeated entities appear (often one without @id) that describe the same thing with different data.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central: Structured data general guidelines',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data/sd-policies',
                'why_it_matters' => __( 'With duplicated entities, Google and AIs do not know which one is right; they may mix data or ignore the properties you added to the extra one.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "{\n  \"@type\": \"WebPage\",\n  \"@id\": \"https://example.com/#webpage\",\n  \"url\": \"https://example.com/\",\n  \"speakable\": { \"@type\": \"SpeakableSpecification\", \"cssSelector\": [\"h1\"] }\n}", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "[{ \"@type\": \"WebPage\", \"@id\": \"https://example.com/#webpage\" },\n { \"@type\": \"WebPage\", \"speakable\": { ... } }]", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Keep one entity per type: remove the extra block or merge it into the main one using the same @id.', 'baloa-structure-auditor-seo' )
            ],
            'schema_entity_graph' => [
                'name' => __( 'Schema entities connected with @id', 'baloa-structure-auditor-seo' ),
                'category' => 'schema',
                'short_definition' => __( 'Checks whether the JSON-LD entities are in an @graph and linked to each other with @id.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'In JSON-LD, @id identifies each node so it can be referenced. For example, an article\'s author can point to the person already described instead of repeating it. Google does not require this format: it is good practice, not an error.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'W3C: JSON-LD 1.1, node identifiers', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://www.w3.org/TR/json-ld11/#node-identifiers',
                'why_it_matters' => __( 'Each item (the page, the article, the author) is described once and the others link to it, so it is clear how they relate.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "{\n  \"@context\": \"https://schema.org\",\n  \"@graph\": [\n    { \"@type\": \"Person\", \"@id\": \"https://example.com/#author\", \"name\": \"Jane Smith\" },\n    { \"@type\": \"Article\", \"headline\": \"Title\", \"author\": { \"@id\": \"https://example.com/#author\" } }\n  ]\n}", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "{ \"@type\": \"Article\", \"author\": { \"@type\": \"Person\", \"name\": \"Jane Smith\" } }\n{ \"@type\": \"Person\", \"name\": \"Jane Smith\" }   (two separate blocks, no @id)", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Give each entity an @id and use it to refer to that entity from the others, within the same @graph.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],

            // ==========================================
            // 6. METATAGS (metatags)
            // ==========================================
            'meta_title' => [
                'name' => __( 'Document title tag', 'baloa-structure-auditor-seo' ),
                'category' => 'metatags',
                'short_definition' => __( 'Measures the length and presence of the browser title (ideal: 30-60 characters).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The `<title>` tag defines the text shown in the browser tab and is the main title users click in Google search results.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Title Link',
                'source_url' => 'https://developers.google.com/search/docs/appearance/title-link',
                'why_it_matters' => __( 'It is the most important on-page SEO factor for earning the click. If it is too short, you waste informative space; if it goes over 60 characters, Google cuts it off with an ellipsis ("...").', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<title>Main service in City | Business name</title>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<title>Home</title>  (Too short)\n<title>Welcome to the official website of our business, where you will find absolutely everything we offer...</title> (Too long)", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Write engaging, descriptive titles of 45 to 55 characters, with the keyword near the start.', 'baloa-structure-auditor-seo' )
            ],
            'meta_intent_sync' => [
                'name' => __( 'Consistency between the title and the H1', 'baloa-structure-auditor-seo' ),
                'category' => 'metatags',
                'short_definition' => __( 'Checks that the <title> and the main visible title (H1) describe the same thing.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google creates the title shown in results from the <title>, the main visible title and the <h1> elements. If they do not match, it may rewrite it.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: Influence your title links', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/appearance/title-link',
                'why_it_matters' => __( 'This way Google shows the title you choose, and visitors find what they expected.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<title>Service name | Brand</title>\n<h1>Service name</h1>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "<title>Service name | Brand</title>\n<h1>Welcome</h1>", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make the H1 the page\'s main visible title and have it match the title in its essentials.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'meta_description' => [
                'name' => __( 'Meta Description (<meta name="description">)', 'baloa-structure-auditor-seo' ),
                'category' => 'metatags',
                'short_definition' => __( 'Ensures the description snippet has the right length (70-155 characters).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The meta description is an HTML tag in the head that summarizes the page\'s content. Google often shows it below the title link on the results page.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Snippets Control',
                'source_url' => 'https://developers.google.com/search/docs/appearance/snippet',
                'why_it_matters' => __( 'Although it does not directly influence rankings, a clear meta description can encourage more people to click. It also helps automatic AI summaries understand the topic quickly.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<meta name="description" content="Main service in City: what is included, prices and timeframes. Request a quote by phone or WhatsApp.">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<meta name="description" content="We make websites.">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Write a compelling summary of about 130 characters, with a persuasive call to action at the end.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 7. ENLACES E IMÁGENES (links)
            // ==========================================
            'links_broken_check' => [
                'name' => __( 'External link health (no 404 errors)', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Looks for dead or broken links that point to pages that do not exist.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Checks all outbound links to verify that they respond with a successful HTTP status code (200 OK) and not with a page not found error (404 Not Found).', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Link Checker Guidelines',
                'source_url' => 'https://validator.w3.org/docs/checklink.html',
                'why_it_matters' => __( 'Broken links send visitors to an error page, and the link\'s value never reaches a destination.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://example.com/prices/">See the service prices</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="https://example.com/page-deleted-years-ago">Read more</a>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Edit the article to remove the broken link or point it to an active, accurate source of information.', 'baloa-structure-auditor-seo' )
            ],
            'images_missing_alt' => [
                'name' => __( 'Missing alternative attribute on images (alt)', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Identifies images that have no descriptive alt property at all.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The `alt` attribute provides a text description of an image\'s content. It is read by screen readers used by people with visual impairments and by indexing bots.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Web Accessibility (alt property)',
                'source_url' => 'https://www.w3.org/WAI/tutorials/images/decision-tree/',
                'why_it_matters' => __( 'An image without alt is invisible to Google Images and hurts the site\'s accessibility (WCAG criterion 1.1.1). Multimodal AIs use this description to index your visual content.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="dog.jpg" alt="A Golden Retriever dog running across the grass in the park">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="dog.jpg">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Use the auto-fix to fill in your images\' alt fields dynamically, using the article title as an automatic fallback.', 'baloa-structure-auditor-seo' )
            ],
            'images_empty_alt' => [
                'name' => __( 'Empty alt attribute on images', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Detects images with an empty alt attribute (alt="").', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'An empty alt="" attribute is correct only for purely decorative images (backgrounds, decorative icons). If the image conveys information, it must include a description.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Web Accessibility Tutorials',
                'source_url' => 'https://www.w3.org/WAI/tutorials/images/decorative/',
                'why_it_matters' => __( 'If an image that carries content has an empty alt, it is ignored for accessibility and in Google\'s visual searches, losing visibility and indexability.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="diagram.png" alt="Diagram of the plugin\'s clean architecture">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="diagram.png" alt="">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add a precise, descriptive text if the image adds value to the article, or keep the alt empty if it is purely decorative.', 'baloa-structure-auditor-seo' )
            ],
            'images_generic_filename' => [
                'name' => __( 'Generic image file names', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Detects file names that are not descriptive (such as image001.jpg).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Image file names should be meaningful, descriptive and use hyphen-separated keywords instead of names generated automatically by cameras, screenshot tools or default uploads.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Images SEO Best Practices',
                'source_url' => 'https://developers.google.com/search/docs/appearance/google-images',
                'why_it_matters' => __( 'Google and semantic crawlers use the file name as the first clue about the image\'s topic. A generic name such as `dsc_123.jpg` loses all relevance in visual searches.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="main-service-city.jpg" alt="Main service in City">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="dsc_028392.jpg" alt="Main service in City">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Rename your files locally to a descriptive format before uploading them to your WordPress media library.', 'baloa-structure-auditor-seo' )
            ],
            'images_missing_lazy_loading' => [
                'name' => __( 'Missing lazy loading', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Looks for images without the loading="lazy" directive.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Lazy loading (`loading="lazy"`) delays downloading images that are not in the first screen until the user scrolls toward them.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'MDN Web Docs - Lazy Loading',
                'source_url' => 'https://developer.mozilla.org/es/docs/Web/Performance/Lazy_loading',
                'why_it_matters' => __( 'Without lazy loading, every image is downloaded when the page loads, slowing down Largest Contentful Paint (LCP) and using up data on mobile devices.', 'baloa-structure-auditor-seo' ),
                'example_good' => "<img src=\"banner.webp\" loading=\"lazy\" alt=\"...\">",
                'example_bad' => "<img src=\"banner.webp\" alt=\"...\">",
                'recommendation' => __( 'Add the loading="lazy" attribute to the images in the post body. WordPress 5.5+ does this by default, but make sure your page builder or theme does not turn it off.', 'baloa-structure-auditor-seo' )
            ],
            'images_webp_format' => [
                'name' => __( 'Use of modern image formats (WebP/AVIF)', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Checks whether images are in traditional formats (JPG/PNG).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Modern formats such as WebP and AVIF compress far better than PNG and JPG, greatly reducing file size with no noticeable loss of quality.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev - Use modern image formats',
                'source_url' => 'https://web.dev/uses-webp-images/',
                'why_it_matters' => __( 'Heavy traditional images are the main cause of slow load speed on mobile. Google takes load speed into account through Core Web Vitals.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="screenshot.webp" alt="...">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="screenshot.png" alt="...">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Convert your images to WebP or AVIF before uploading them, or use an automatic optimization plugin in WordPress to convert them on the fly.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 8. LEGIBILIDAD (readability)
            // ==========================================
            'readability_flesch' => [
                'name' => __( 'Readability Index (Fernández-Huerta)', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Evaluates how easy the text is to read and how complex its syntax is.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The Fernández-Huerta index is the Spanish adaptation of the Flesch formula: it measures complexity from the average sentence length and the number of syllables per word. A high score (>60) indicates fluent text that is easy for a broad audience to understand.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Fernández-Huerta (1959), Spanish adaptation of the Flesch Reading Ease', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://www.plainlanguage.gov/guidelines/words/use-simple-words/',
                'why_it_matters' => __( 'Overly dense, academic text tires today\'s readers and increases immediate page abandonment. Conversational AIs also prefer to cite clearly written answers.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<p>We explain the service in a few steps. First, you choose the option you need. Then, we send you the quote.</p> (Fluent and direct)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>The methodological implementation of the service presupposes the prior substantiation of the operational requirements inherent to the procedure.</p> (Unnecessarily complex)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Simplify your language. Write short sentences, avoid unnecessary jargon and use direct, everyday words.', 'baloa-structure-auditor-seo' )
            ],
            'readability_long_paragraphs' => [
                'name' => __( 'Overly long paragraphs ("Walls of text")', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Detects huge blocks of text without logical line breaks.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Identifies paragraphs with too many words or complex sentences in a row, with no paragraph break to give the reader a visual pause.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Plain Language Guidelines - Paragraphs',
                'source_url' => 'https://www.plainlanguage.gov/guidelines/design/keep-paragraphs-short/',
                'why_it_matters' => __( 'On mobile phone screens, a paragraph of more than 6 lines becomes an impenetrable "wall of text" that causes eye strain and makes users leave right away.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<p>Writing short paragraphs grabs attention. It helps users scan your site at a glance.</p>\n<p>Split your ideas into separate blocks of 3 sentences at most.</p>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>Writing for the web requires knowing how people behave because these days almost nobody reads word by word but instead they scan quickly and look for what matters which is why if you write endless paragraphs full of commas and without any pauses the person will simply go to another page that gives them the answer immediately and ready to digest...</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Limit your paragraphs to a maximum of 3 or 4 lines before adding a logical paragraph break.', 'baloa-structure-auditor-seo' )
            ],
            'readability_ai_chunking' => [
                'name' => __( 'Organizing the text into blocks', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Counts the lists, tables and highlighted text (bold) in the content.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google asks for text that is easy to read and well organized, breaking long content into paragraphs and sections with headings. It does not say that lists, tables or bold text give an advantage, and featured snippets cannot be triggered with any format. That is why this is informational: it does not lower the score.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: SEO Starter Guide', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/seo-starter-guide',
                'why_it_matters' => __( 'Well-organized text is easier to read and scan.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<h2>Requirements</h2>\n<ul>\n  <li>Valid ID card</li>\n  <li>Latest payment receipt</li>\n</ul>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>The requirements are a valid ID card, the latest payment receipt, proof of residence and a bank reference, all in one long paragraph without a heading.</p>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Organize the text into paragraphs and sections with headings; use lists or tables when the content calls for them (steps, options, comparisons).', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'readability_gunning_fog' => [
                'name' => __( 'Reading difficulty (Gunning Fog)', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Calculates the text\'s Gunning Fog index on English pages.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The index estimates the years of education needed to understand a text from the average sentence length and the percentage of words with three or more syllables. It is only calculated in English. The US federal plain language guidelines recommend one idea per sentence, short paragraphs and common words, but set no figure: the limits of 12 (warning) and 16 (error) are this plugin\'s criterion.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Digital.gov: Plain language guide, clear and short sentences', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://digital.gov/guides/plain-language/writing/clear-short',
                'why_it_matters' => __( 'Text with short sentences and common words is understood faster and is less tiring.', 'baloa-structure-auditor-seo' ),
                'example_good' => 'Use this form to apply. It takes about five minutes.',
                'example_bad' => 'Utilization of the aforementioned documentation is mandatory prior to the commencement of the application process.',
                'recommendation' => __( 'Write short sentences with one idea each, and use the common word instead of the fancy one (for example, use instead of utilize).', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],

            // ==========================================
            // 9. PALABRA CLAVE (keyword)
            // ==========================================
            'kw_density' => [
                'name' => __( 'Ideal keyword density', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Measures how often the keyword appears in the content as a percentage (ideal: 0.5% - 2.5%).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Calculates how many times the target keyword phrase appears relative to the total number of words in the post.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Keyword Stuffing avoidance',
                'source_url' => 'https://developers.google.com/search/docs/essentials/spam-policies#keyword-stuffing',
                'why_it_matters' => __( 'If the keyword appears too rarely, Google will not know the post specializes in it. If it appears too often (>3%), it becomes "keyword stuffing", a practice penalized by anti-spam algorithms.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[Natural use of the term "main service" about 8 times in a 1000-word text (0.8%)]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '"We offer the best main service because our main service improves your main service and makes your main service the best."', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Write naturally for people. Use synonyms and semantic variations of your keyword instead of repeating it word for word over and over.', 'baloa-structure-auditor-seo' )
            ],
            'kw_in_title' => [
                'name' => __( 'Keyword in the title tag', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks that the target keyword appears inside the `<title>` tag.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The title tag is one of the most important on-page relevance factors. Having the exact keyword reinforces the topic signal for indexing and ranking.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Title Tags',
                'source_url' => 'https://developers.google.com/search/docs/appearance/title-links',
                'why_it_matters' => __( 'Without the keyword in the title, Google has fewer signals to connect your page with the user\'s search intent.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<title>Main service in City | Business name</title>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<title>Welcome to our website</title> (no keyword)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include your target keyword naturally in the title tag, preferably near the start.', 'baloa-structure-auditor-seo' )
            ],
            'kw_in_h1' => [
                'name' => __( 'Keyword in the H1', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks that the target keyword appears in the page\'s H1 heading.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The H1 is the top-level semantic title. Having the keyword in the H1 reinforces the page\'s main topical relevance for that query.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Moz - H1 Tag Best Practices',
                'source_url' => 'https://moz.com/learn/seo/h1-tag',
                'why_it_matters' => __( 'The H1 is the strongest topic signal after the title. Without the keyword, relevance for the target search intent is diluted.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<h1>Main service in City</h1>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<h1>Welcome to my blog</h1> (no keyword)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include your keyword in the H1 naturally to reinforce topical relevance.', 'baloa-structure-auditor-seo' )
            ],
            'kw_in_meta_description' => [
                'name' => __( 'Keyword in the meta description', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks that the keyword appears in the page\'s meta description.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Although the meta description is not a direct ranking factor, the keyword matches the user\'s search term and Google highlights it in bold, which improves CTR.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Meta Description',
                'source_url' => 'https://developers.google.com/search/docs/appearance/snippet',
                'why_it_matters' => __( 'The keyword in the meta description improves CTR by visually matching the user\'s query in the search results.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<meta name="description" content="Main service in City: what is included, prices and how to request a quote.">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<meta name="description" content="General tips for your website.">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include your keyword in the meta description to improve relevance and CTR.', 'baloa-structure-auditor-seo' )
            ],
            'kw_in_first_paragraph' => [
                'name' => __( 'Keyword in the first paragraph', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks that the keyword appears in the first paragraph of the content (first 100 words).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Using the keyword early establishes topical relevance from the start, helping search engines and LLMs put the content in context quickly.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Backlinko - On-Page SEO',
                'source_url' => 'https://backlinko.com/on-page-seo',
                'why_it_matters' => __( 'Mentioning the keyword early reinforces topical relevance and improves the context for AI extraction.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<p>Business name\'s main service helps you [result] in City.</p>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>Welcome to our website, a place with lots of interesting things.</p> (keyword missing at the start)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Mention your keyword in the first 100 words of the content to reinforce early topical relevance.', 'baloa-structure-auditor-seo' )
            ],
            'kw_in_url' => [
                'name' => __( 'Keyword in the URL', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks that the keyword appears in the page\'s URL slug.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'URLs with the keyword are a small but consistent relevance signal. They also improve CTR when shown in search results.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - URL Structure',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/url-structure',
                'why_it_matters' => __( 'The keyword in the slug reinforces topical relevance and makes the URL easier to read for people and search engines.', 'baloa-structure-auditor-seo' ),
                'example_good' => 'https://example.com/servicio-principal-ciudad/',
                'example_bad' => 'https://example.com/?p=123',
                'recommendation' => __( 'Include your keyword in the URL slug (separated by hyphens) to reinforce relevance.', 'baloa-structure-auditor-seo' )
            ],
            'kw_in_alt' => [
                'name' => __( 'Keyword in image alt text', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks that the keyword appears in the alt attribute of at least one image.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Image alt text is indexable by Google Images and reinforces the page\'s topical relevance. The keyword in a descriptive alt improves visual indexing.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Image SEO',
                'source_url' => 'https://developers.google.com/search/docs/appearance/google-images',
                'why_it_matters' => __( 'The keyword in the alt improves relevance for image search and reinforces the page\'s topical context.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="main-service.jpg" alt="Main service in City">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="img123.jpg" alt="image">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include your keyword in the alt of a relevant image to reinforce topical relevance in image search.', 'baloa-structure-auditor-seo' )
            ],
            'kw_prominence' => [
                'name' => __( 'Keyword prominence in the title', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Measures whether the keyword appears in the first 3 words of the title tag.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'A keyword near the start of the title is a stronger relevance signal than at the end. Google gives more weight to words at the start of the title.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Moz - Title Tag SEO',
                'source_url' => 'https://moz.com/learn/seo/title-tag',
                'why_it_matters' => __( 'The keyword at the start of the title maximizes relevance for the target query and improves CTR in search results.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<title>Main service in City | Business name</title>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<title>Business name - Welcome to our website - Main service</title> (keyword at the end)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Move your keyword as far left as possible in the title tag to maximize relevance.', 'baloa-structure-auditor-seo' )
            ],
            'kw_lsi_coverage' => [
                'name' => __( 'LSI synonym coverage', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Measures the percentage of the keyword\'s synonyms and semantic variations (LSI) present in the content.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'LSI (Latent Semantic Indexing) refers to using terms semantically related to the main keyword. High coverage indicates topical depth.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Search Engine Journal - LSI Keywords',
                'source_url' => 'https://www.searchenginejournal.com/what-are-lsi-keywords/',
                'why_it_matters' => __( 'Using synonyms and semantic variations reinforces topical relevance without keyword stuffing and improves coverage of long-tail queries.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'For "main service": variants, synonyms and related terms your customers use when searching.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Always repeating the same phrase without synonyms or variations.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include semantic variations and synonyms of your keyword to reinforce topical relevance (LSI).', 'baloa-structure-auditor-seo' )
            ],
            'kw_cannibalization' => [
                'name' => __( 'Keyword cannibalization', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Detects whether other pages on your site use the same target keyword (internal competition).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Cannibalization happens when several URLs on the same domain compete for the same keyword. Google does not know which one to prioritize, and both may lose rankings.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Ahrefs - Keyword Cannibalization',
                'source_url' => 'https://ahrefs.com/blog/keyword-cannibalization/',
                'why_it_matters' => __( 'Cannibalization splits authority across several URLs and can cause none of them to rank well for the target keyword.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Each page has a unique, distinct keyword.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '3 pages on the same site optimized for "main service in City".', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Possible cannibalization: several URLs compete for the same keyword. Consider merging, redirecting or differentiating the search intent.', 'baloa-structure-auditor-seo' )
            ],
            'kw_entity_link' => [
                'name' => __( 'Keyword link with entities', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Checks whether the keyword is linked to an entity in the detected topical map.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The topical map builds topical authority by linking keywords with entities in the niche. If the keyword matches no entity, topical coverage is weak.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Koray Tuuberker - Topical Authority',
                'source_url' => 'https://www.searchenginenews.com/topical-authority/',
                'why_it_matters' => __( 'Linking the keyword with niche entities builds topical authority (topical map) and improves overall semantic relevance.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Keyword linked to the concepts of its topic (what it is, who it is for, where, how much it costs).', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Keyword with no link to the concepts of the detected topic.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Link your keyword with niche entities to build topical authority (topical map).', 'baloa-structure-auditor-seo' )
            ],
            'kw_ai_prompt' => [
                'name' => __( 'AI prompt for keyword rewriting', 'baloa-structure-auditor-seo' ),
                'category' => 'keyword',
                'short_definition' => __( 'Generates a ready-to-copy AI prompt that optimizes the content for the target keyword.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The structured AI prompt lets the user use their own AI provider (Gemini, OpenAI, Claude) to get rewriting recommendations focused on the keyword.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Baloa - AI Prompt Engineering',
                'source_url' => 'https://tecnicoelho.com',
                'why_it_matters' => __( 'The pre-structured prompt saves time and gets the best quality out of AI suggestions for keyword optimization.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'A ready prompt with the URL, keyword, search intent, LSI and suggested structure.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Asking the AI to "improve my page" without context or a keyword.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Copy the generated prompt and use it with your AI provider (Gemini, OpenAI or Claude) to get rewriting recommendations.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 10. IMÁGENES (images)
            // ==========================================
            'images_present' => [
                'name' => __( 'Images present', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Checks whether the page contains images to enrich the content.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Images complement the text, improving user engagement and letting web crawlers index the content in visual searches.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Image SEO',
                'source_url' => 'https://developers.google.com/search/docs/appearance/google-images',
                'why_it_matters' => __( 'An article without images may be less visually appealing and is less likely to appear in Google Images or Discover.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="my-sample-article.webp" alt="Image optimization example">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[No img tag was found in the page body]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add relevant, descriptive images to your content to improve the user experience and capture organic traffic.', 'baloa-structure-auditor-seo' )
            ],
            'images_missing_alt' => [
                'name' => __( 'Alt attribute missing on images', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Detects images that have no alt attribute set.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The alt attribute (alternative text) is essential for describing an image\'s content to search engines and accessibility tools (screen readers).', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Web Accessibility Initiative (WAI)',
                'source_url' => 'https://www.w3.org/WAI/tutorials/images/',
                'why_it_matters' => __( 'A missing alt attribute keeps people with visual impairments from understanding the image and dilutes the page\'s semantic relevance for search engines.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="laptop.jpg" alt="Silver laptop on a wooden desk">', 'baloa-structure-auditor-seo' ),
                'example_bad' => '<img src="computadora-portatil.jpg">',
                'recommendation' => __( 'Add a descriptive alt attribute to all the important images on the page.', 'baloa-structure-auditor-seo' )
            ],
            'images_empty_alt' => [
                'name' => __( 'Empty alt attribute on images', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Checks whether there are images with an empty alt attribute (alt="").', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Under the W3C standard, an empty alt attribute is valid only if the image is purely decorative and adds no information to the content.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Web Accessibility Tutorials',
                'source_url' => 'https://www.w3.org/WAI/tutorials/images/decorative/',
                'why_it_matters' => __( 'If an image provides context or relevant information and has an empty alt, search engines and screen readers will ignore it, losing topical relevance.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="decorative-icon.png" alt=""> (only if it is decorative)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="sales-chart-2026.png" alt=""> (incorrect if it shows data)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make sure informative images have descriptive text in their alt attribute. Leave the alt empty only for decorations or visual dividers.', 'baloa-structure-auditor-seo' )
            ],
            'images_generic_filename' => [
                'name' => __( 'Generic file names on images', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Detects file names with no semantic value (e.g. image01.jpg, dsc_9012.png).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The image file name is another relevance signal for Google. Descriptive names help the image and the article rank for relevant search terms.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Images SEO Best Practices',
                'source_url' => 'https://developers.google.com/search/docs/appearance/google-images#use-descriptive-filenames',
                'why_it_matters' => __( 'Names such as dsc_0283.jpg or image.png give no contextual information about the item, missing a key opportunity for organic ranking.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="main-service-city.jpg" alt="Main service in City">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="IMG_48123.jpg" alt="Main service in City">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Rename your image files to include hyphen-separated keywords before uploading them to WordPress.', 'baloa-structure-auditor-seo' )
            ],
            'images_missing_lazy_loading' => [
                'name' => __( 'Lazy loading not used', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Checks whether loading="lazy" is used on the site\'s images.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Lazy loading postpones downloading images that are not visible in the initial viewport until the user scrolls near them, improving load performance.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'MDN Web Docs - Browser-level lazy loading',
                'source_url' => 'https://developer.mozilla.org/en-US/docs/Web/Performance/Lazy_loading',
                'why_it_matters' => __( 'Loading every image at once slows down the page\'s perceived speed, hurting Core Web Vitals metrics such as LCP (Largest Contentful Paint).', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="long-image.jpg" loading="lazy" alt="Lazy loading example">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="long-image.jpg" alt="Without lazy loading">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add the loading="lazy" attribute to all secondary images or those below the initial fold.', 'baloa-structure-auditor-seo' )
            ],
            'images_webp_format' => [
                'name' => __( 'Modern image formats', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Checks whether optimized image formats (WebP or AVIF) are used.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Modern formats such as WebP and AVIF compress better than JPEG and PNG, producing noticeably smaller files without sacrificing image quality.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev - Use WebP images',
                'source_url' => 'https://web.dev/serve-images-webp/',
                'why_it_matters' => __( 'Serving heavy images in old formats (PNG/JPG) increases download time, uses more bandwidth and hurts the site\'s overall performance score.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="sales-chart.webp" alt="Sales chart in WebP">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="sales-chart.png" alt="Sales chart in heavy PNG">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Convert and upload your images in WebP or AVIF format to significantly improve load times.', 'baloa-structure-auditor-seo' )
            ],
            'image_cls_prevention' => [
                'name' => __( 'Images without reserved size', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Checks that each <img> declares width and height, or reserves its space with aspect-ratio in CSS.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'If the image does not state its size, the browser does not know how much space to reserve until it downloads it, and the content shifts when it appears. web.dev recommends always including the width and height attributes, or reserving the space with aspect-ratio.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'web.dev: Optimize Cumulative Layout Shift', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://web.dev/articles/optimize-cls',
                'why_it_matters' => __( 'It keeps the text from jumping while the page loads, which improves the CLS of Core Web Vitals.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="photo.jpg" width="640" height="360" alt="Description of the photo">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="photo.jpg" alt="Description of the photo">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add width and height with each image\'s real dimensions, or reserve its space with aspect-ratio in CSS.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'image_semantic_alt' => [
                'name' => __( 'Stuffed or overly long alternative text', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Detects alternative texts (alt) with a repeated word or with more than 25 words.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google asks for the alt to describe the image and warns that stuffing it with keywords worsens the experience and can make the site look like spam. The maximum of 25 words is a criterion of this plugin: Google sets no length.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: Image SEO best practices', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/appearance/google-images',
                'why_it_matters' => __( 'A descriptive alt helps Google and screen reader users understand the image; a stuffed one looks like spam.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<img src="puppy.jpg" alt="Dalmatian puppy playing with a ball">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<img src="puppy.jpg" alt="dog dogs puppy dog cheap food dog">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Describe what the image shows in a short sentence, without repeating keywords.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'images_with_alt' => [
                'name' => __( 'Images with correct alt', 'baloa-structure-auditor-seo' ),
                'category' => 'images',
                'short_definition' => __( 'Confirms the percentage of images that have their alternative text set.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Shows the proportion of images that meet the rule of having descriptive alt text.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Images SEO Guide',
                'source_url' => 'https://developers.google.com/search/docs/appearance/google-images',
                'why_it_matters' => __( 'Keeping 100% of images with descriptive alt text ensures the site\'s full accessibility and SEO potential.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'All the images on the page have their descriptive alt set.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Some of the images on the page do not have the alt attribute.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Keep all your images with descriptive, focused alt texts.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 11. E-E-A-T (llms / keyword)
            // ==========================================
            'eeat_date_visible' => [
                'name' => __( 'Visible publication or update date', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Detects whether dates are visible to confirm the content is fresh.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google and users value up-to-date content. Showing the publication or last update date visibly in the document shows transparency and topical freshness.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Quality Rater Guidelines - E-E-A-T',
                'source_url' => 'https://developers.google.com/search/docs/appearance/page-experience',
                'why_it_matters' => __( 'Outdated content, or content with no visible date, loses credibility with users and may be passed over by algorithms that prefer fresh, current information.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<span>Updated on June 5, 2026</span>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The article shows no visible publication or modification date]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Show the publication or last update date clearly at the start or end of your articles.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_author_visible' => [
                'name' => __( 'Identified author', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Looks for the author\'s name or link on the page.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Clearly identifying who wrote the content is a cornerstone of Trust in E-E-A-T. It provides transparency about where the information comes from and who is responsible for it.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google E-E-A-T Guidelines - Author Authority',
                'source_url' => 'https://static.googleusercontent.com/media/guidelines.raterhub.com/en//searchqualityevaluatorguidelines.pdf',
                'why_it_matters' => __( 'Anonymous posts create distrust among users and among search engines\' quality-assessment algorithms.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="/author/john-smith" rel="author">Written by John Smith</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The content\'s author is not mentioned on the page]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add the author\'s name in a prominent place in the article, preferably with a link to their bio or professional profile.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_about_linked' => [
                'name' => __( 'Link to the About Us page', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Detects whether there is a link to the About us or Who we are section.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The "About us" or "Who we are" page tells the story, mission and legitimacy behind the website or brand. Linking to it shows transparency and supports the site\'s overall authorship.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Quality Rater Guidelines - About Us Presence',
                'source_url' => 'https://developers.google.com/search/docs/appearance/page-experience',
                'why_it_matters' => __( 'A website without clear company information or a page about its creators is considered less trustworthy by quality raters.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://example.com/about-us">About us</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[No link in the menu or body leads to a company or biography page]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make sure you have a visible link (for example, in the navigation menu or the footer) that leads to your "About us" or "About me" page.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_credentials_mentioned' => [
                'name' => __( 'Mentions of credentials or certifications', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks whether degrees or certifications that validate expertise (Expertise) are mentioned.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Explicitly mentioning the author\'s or company\'s degrees, academic qualifications, certifications or track record validates the Expertise and Authoritativeness needed to cover the topic, especially for YMYL (Your Money or Your Life) topics.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Quality Rater Guidelines - YMYL & E-E-A-T',
                'source_url' => 'https://developers.google.com/search/docs/appearance/page-experience',
                'why_it_matters' => __( 'For sensitive topics such as health, finance or law, the lack of explicit author credentials can make the content less valuable and reliable in Google\'s algorithms.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<p>John Smith is a Software Engineer certified in Cybersecurity...</p>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<p>John Smith writes about how to protect your home network from attacks...</p> (Without mentioning credentials or experience)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Briefly mention your professional credentials, certifications or years of experience in the author bio or in the body of the article.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_content_decayed' => [
                'name' => __( 'Content obsolescence (Content Decay)', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Identifies whether the article has gone more than 180 days without updates.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google gives priority to updated, fresh content, especially on informational or fast-changing topics. Leaving an article unchanged for a long time reduces its freshness (Query Deserves Freshness).', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Freshness Algorithm Update',
                'source_url' => 'https://developers.google.com/search/docs/appearance/page-experience',
                'why_it_matters' => __( 'The gradual loss of rankings on Google (Content Decay) often happens when a post ages and competitors publish more up-to-date information.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The post was updated 15 days ago with fresh industry data]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The post was last modified more than 6 months ago]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add new data, check the links and save the post again to restore its freshness in search engines.', 'baloa-structure-auditor-seo' )
            ],
            'entities_coverage' => [
                'name' => __( 'Semantic entity coverage', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Measures the percentage of key topic entities covered in your article.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Compares the entities and concepts in the text with a topic dictionary for your niche to assess whether the content covers the topic thoroughly.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Relations - Entities & Knowledge Graph',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data/intro-structured-data',
                'why_it_matters' => __( 'Google and LLMs index information based on entities and semantic relationships. High topic coverage critically increases the content\'s relevance and authority.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The text about the service covers the key concepts that customers search for on that topic]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The text talks about the service but does not mention the topic\'s basic concepts]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add the recommended secondary terms and concepts from your niche to strengthen your page\'s topical authority.', 'baloa-structure-auditor-seo' )
            ],
            'entity_missing_critical' => [
                'name' => __( 'Missing critical entities', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Identifies highly relevant topic entities missing from the text.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Lists the niche\'s semantic concepts that are completely missing from the current content, but that search engines expect to find alongside it.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'SEMrush Topical Authority Guide',
                'source_url' => 'https://www.semrush.com/blog/topical-authority/',
                'why_it_matters' => __( 'Leaving out essential terms weakens the page\'s topical authority signal, reducing the chances of being listed as a main source.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The text mentions all the recommended secondary entities]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[Mentions of supporting concepts needed in the article\'s niche are missing]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Naturally add explanations or paragraphs that include the critical concepts missing from your article.', 'baloa-structure-auditor-seo' )
            ],
            'naturalness_score' => [
                'name' => __( 'Natural writing index', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Evaluates whether the content reads fluently and like a human, or whether it sounds AI-automated.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Analyzes redundancies, overly formal transition phrases and filler patterns typical of mass generation by LLMs.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Quality Evaluator Guidelines - Original Content',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Content that overuses AI filler is rated as low quality or "spam" by automated algorithms and tires human readers.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[The post is written in a direct way, with examples and a natural tone]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The post repeats filler phrases such as "in today\'s landscape" or "it is important to note"]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Rewrite the monotonous sections and remove the filler detected to give the text a unique, natural author\'s voice.', 'baloa-structure-auditor-seo' )
            ],
            'naturalness_cliches_detected' => [
                'name' => __( 'AI clichés identified', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'List of filler and robotic phrases found in the text.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Pinpoints the terms and n-grams detected that match AI writing templates, so they can be removed quickly.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Wired - How to spot AI writing',
                'source_url' => 'https://www.wired.com/',
                'why_it_matters' => __( 'Removing robotic filler substantially improves user engagement, reducing reading bounce and improving the brand\'s readability.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[No typical AI clichés were detected]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Multiple occurrences of empty phrases such as "it is worth noting" or "in summary".', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Replace these cliché phrases with more varied and direct connectors.', 'baloa-structure-auditor-seo' )
            ],
            'quality_trusted_citations' => [
                'name' => __( 'Authoritative external citations', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks for external links to authoritative domains (.edu, .gov, etc.).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Measures the number of references to reliable, impartial primary sources that support the article\'s claims.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google E-E-A-T Quality Guidelines',
                'source_url' => 'https://static.googleusercontent.com/media/guidelines.raterhub.com/en//searchqualityevaluatorguidelines.pdf',
                'why_it_matters' => __( 'Citing official and encyclopedic sources shows search engines and AI tools that the content is verifiable.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://official-body.example/report-2025">Report from the industry\'s official body</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'External links only to social networks or unreliable affiliate blogs.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add valuable links to authoritative educational or government sites.', 'baloa-structure-auditor-seo' )
            ],
            'quality_author_bio' => [
                'name' => __( 'Author byline and information', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks whether the article has an identified author and a linked profile.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Audits signals in the DOM that indicate human authorship and information about the content creator\'s experience and qualifications.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Author markup',
                'source_url' => 'https://developers.google.com/search/docs/appearance/structured-data/article#author-markup',
                'why_it_matters' => __( 'Transparency about who writes the content is one of the main pillars of E-E-A-T (Experience and Authority), which favors organic ranking.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<div class="author-bio"><a rel="author">By First Last, a specialist in the service</a></div>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Content published anonymously, with no bylines or bio mentions.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Set up a visible author bio box at the bottom of your articles.', 'baloa-structure-auditor-seo' )
            ],
            'quality_thin_content' => [
                'name' => __( 'Thin content', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Checks that the article has a minimum word count.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Measures the number of words in the main body. Articles under 300 words are usually not enough to give a thorough answer.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Thin Content',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Thin content adds no extra value and usually ranks worse after Google\'s helpful content updates.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Structured articles of more than 800 words with complete topic coverage.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '150-word texts with superficial, generic explanations.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Develop the topic further with original data and detailed explanations.', 'baloa-structure-auditor-seo' )
            ],
            'quality_heading_ratio' => [
                'name' => __( 'Wall-of-text structure', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Checks that headings are evenly distributed relative to the length of the text.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Measures how often subheadings (H2, H3) are used to structure the content visually.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C Reading & Scanning Guidelines',
                'source_url' => 'https://www.w3.org/WAI/tutorials/page-structure/headings/',
                'why_it_matters' => __( 'Continuous blocks of text without subheadings ("walls of text") hurt mobile readability and make scanning harder for LLMs.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'A topic heading every 250 words, organizing each subtopic.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Pages with more than 800 words without any supporting H2 or H3.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add intermediate headings to separate ideas and improve reader retention.', 'baloa-structure-auditor-seo' )
            ],
            'quality_ai_deep_audit' => [
                'name' => __( 'Advanced AI semantic audit', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks that the qualitative, semantic AI analysis is available.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Confirms that external AI providers are configured to run the advanced qualitative semantic audit.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Claude & GPT API Context Integration',
                'source_url' => 'https://api.anthropic.com/',
                'why_it_matters' => __( 'Enabling AI lets you receive personalized contextual recommendations and content rewrites instead of local heuristics.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'API key set in settings with Claude or OpenAI active.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Default dynamic engine (BSA Expert Engine) running without external credentials.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Enter your API key in settings to turn on the AI semantic analysis.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 12. CORE WEB VITALS — métricas adicionales
            // ==========================================
            'cwv_fcp' => [
                'name' => __( 'First Contentful Paint (FCP)', 'baloa-structure-auditor-seo' ),
                'category' => 'cwv',
                'short_definition' => __( 'Measures when the browser renders the first visible content (ideal: <1.8s).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'FCP marks the moment the first text, image or non-white element appears on screen, giving the user the first sign that the page is loading.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev FCP',
                'source_url' => 'https://web.dev/fcp/',
                'why_it_matters' => __( 'A slow FCP makes the user perceive the page as unresponsive, increasing bounce. Google considers it when assessing Page Experience.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[FCP of 1.2s — the text appears almost instantly]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[FCP of 3.5s — blank screen for more than 3 seconds]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Remove blocking resources from the <head>, use font-display:swap and minimize critical CSS.', 'baloa-structure-auditor-seo' )
            ],
            'cwv_ttfb' => [
                'name' => __( 'Time to First Byte (TTFB)', 'baloa-structure-auditor-seo' ),
                'category' => 'cwv',
                'short_definition' => __( 'Measures how fast the server responds to the first request (ideal: <800ms).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'TTFB measures the time between the browser\'s request and receiving the first byte of data from the server. It reflects the quality of the hosting and backend.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev TTFB',
                'source_url' => 'https://web.dev/ttfb/',
                'why_it_matters' => __( 'A high TTFB affects every subsequent load metric. It is the foundation the page\'s speed is built on.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[TTFB of 300ms — a server that responds well with active caching]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[TTFB of 2.1s — slow hosting or no page caching]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Set up page caching (WP Rocket, LiteSpeed), use a CDN and upgrade your hosting plan if needed.', 'baloa-structure-auditor-seo' )
            ],
            'cwv_inp' => [
                'name' => __( 'Interaction to Next Paint (INP)', 'baloa-structure-auditor-seo' ),
                'category' => 'cwv',
                'short_definition' => __( 'Measures how responsive the page is to user interactions (ideal: <200ms).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'INP evaluates the latency of all user interactions (clicks, taps, key presses) during the visit and reports the worst (or nearly worst) interaction.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'web.dev INP',
                'source_url' => 'https://web.dev/inp/',
                'why_it_matters' => __( 'It replaces FID as a Core Web Vital metric. A high INP means the page feels slow and unresponsive when you interact with it.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[INP of 120ms — the page responds instantly to clicks and taps]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[INP of 450ms — noticeable delay when clicking buttons or menus]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Break up long JavaScript tasks, avoid heavy event listeners and defer non-critical work with requestIdleCallback.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 13. EEAT — cobertura extendida
            // ==========================================
            'eeat_author_bio' => [
                'name' => __( 'Author bio', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks for a profile or bio block for the content\'s author.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'A visible author bio provides credentials, experience and transparency about who is writing, directly reinforcing the Expertise pillar of E-E-A-T.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Quality Rater Guidelines - Author Transparency',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Google values readers knowing who wrote the content, especially on YMYL topics (health, finance, law).', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<div class="author-bio">Written by <a href="/author/name">First Last</a>, a professional with 8 years of experience in the industry.</div>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The article shows no bio or author information]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add a bio block at the end of your articles with the author\'s name, photo, specialty and a link to their profile.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_first_hand' => [
                'name' => __( 'First-hand experience language', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Detects whether the content shows direct experience with the topic.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Analyzes the use of phrases and constructions that show personal experience and direct practical knowledge, not just recycled information.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Helpful Content System',
                'source_url' => 'https://developers.google.com/search/updates/helpful-content-update',
                'why_it_matters' => __( 'Google gives priority to content written by people with real experience in the topic. Impersonal or generic language can be a sign of content produced without expertise.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '"After 5 years providing this service, we have found that..."', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '"This service is important for many people and should be considered..." (vague, no experience)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include concrete examples from your experience, your own data and a personal tone that reflects real practical knowledge.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_review_signals' => [
                'name' => __( 'Review and testimonial signals', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Detects social proof such as testimonials, ratings or customer mentions.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Authentic reviews and verifiable testimonials strengthen the perceived credibility of the site and the content, with a positive impact on the Trust signal of E-E-A-T.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Quality Guidelines - Reputation & Trust',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Sites with evidence of real user or customer satisfaction are considered more trustworthy by Google\'s quality algorithms.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '"[Customer Name]: Excellent service, they solved my problem in two days."', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The article contains no testimonials, success stories or verifiable customer mentions]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Include verifiable customer reviews, concrete success stories with data or video testimonials.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_trusted_citations' => [
                'name' => __( 'Citations of trusted sources', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks for external links to authoritative domains and primary sources.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Citing official sources, academic studies and verifiable references shows rigor and backs the content\'s claims with objective external evidence.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google E-E-A-T Quality Evaluator Guidelines',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Backing your claims with quality external sources builds authority and reduces the perception of speculative or unverified content.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://official-body.example/report-2025">Report from the industry\'s official body</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The article contains no links to verifiable authoritative external sources]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add links to primary sources, official studies or technical documentation that support your key claims.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_content_depth' => [
                'name' => __( 'Content depth', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Measures whether the article has the length and substructure needed to cover the topic.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Evaluates the number of words and subheadings to determine whether the content offers thorough topic coverage or is superficial.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Backlinko - Content Depth Study',
                'source_url' => 'https://backlinko.com/long-form-content',
                'why_it_matters' => __( 'Deep, well-structured content tends to rank better because it covers the topic completely, answering more search intents.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[An article of 800+ words with 6 H2 subheadings covering every aspect of the topic]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[A 200-word article with a single generic paragraph and no structure]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Expand the article by adding sections with subheadings that cover related aspects of the main topic.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_author_schema' => [
                'name' => __( 'Authorship Schema', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks that the Schema markup includes author information (Person or Organization).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'A Person or Organization type within the structured data formally identifies the author or entity responsible for the content, reinforcing transparency and authorship.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Schema.org Person / Organization types',
                'source_url' => 'https://schema.org/Person',
                'why_it_matters' => __( 'Google uses author markup to connect content with verified entities in its Knowledge Graph, boosting topical authority.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '{"@type":"Person","name":"Mary Johnson","url":"/author/mary","sameAs":["https://linkedin.com/in/mary"]}', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The Schema includes no information about the author or the entity responsible for the content]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add the Person or Organization type to your JSON-LD with name, url and sameAs links to verified profiles.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_sameas_links' => [
                'name' => __( 'sameAs links in Schema', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks for sameAs links to verified social profiles in the Schema.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The sameAs property in Schema.org creates verifiable connections between the site\'s entity and its official profiles on social networks and authoritative platforms.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Schema.org sameAs property',
                'source_url' => 'https://schema.org/sameAs',
                'why_it_matters' => __( 'sameAs links help Google consolidate the entity\'s digital identity, reducing ambiguity and strengthening E-E-A-T signals.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '"sameAs":["https://linkedin.com/company/example","https://twitter.com/example"]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The Schema contains no sameAs links to social networks or verified platforms]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add sameAs links to your official LinkedIn, Twitter/X, YouTube, Wikipedia and other verified platform profiles.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_contact_linked' => [
                'name' => __( 'Link to the contact page', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks for a link to the site\'s contact page.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'An accessible contact page shows operational transparency and lets users and raters verify the site\'s legitimacy.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Quality Rater Guidelines - Contact Information',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Sites without clear contact information are considered less trustworthy, especially for businesses and YMYL content.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="/contact">Contact</a> or <a href="mailto:info@example.com">info@example.com</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[There is no visible link to a contact page or email address on the site]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add a link to your contact page in the main menu or the site\'s footer.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_privacy_linked' => [
                'name' => __( 'Link to the privacy policy', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks for a link to the privacy policy or legal notice.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'A privacy policy page is a legal requirement in most jurisdictions and shows a commitment to protecting user data.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'GDPR / CCPA Compliance Guidelines',
                'source_url' => 'https://gdpr.eu/privacy-notice/',
                'why_it_matters' => __( 'Google favors sites that comply with privacy and transparency regulations. Its absence can hurt algorithmic trust.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="/privacy-policy">Privacy Policy</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[No link to a privacy policy or legal notice was found on the site]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Create a privacy policy page and link to it from your site\'s footer.', 'baloa-structure-auditor-seo' )
            ],
            'eeat_https' => [
                'name' => __( 'Secure HTTPS connection', 'baloa-structure-auditor-seo' ),
                'category' => 'eeat',
                'short_definition' => __( 'Checks that the site is served over HTTPS with a valid SSL certificate.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'HTTPS encrypts communication between the browser and the server, protecting user data. Google has confirmed it as a ranking factor since 2014.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - HTTPS as ranking signal',
                'source_url' => 'https://developers.google.com/search/blog/2014/08/https-as-ranking-signal',
                'why_it_matters' => __( 'Sites without HTTPS are flagged as "Not secure" by browsers and may rank worse, besides losing user trust.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'https://example.com (padlock in the browser)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'http://example.com (flagged as "Not secure")', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Install an SSL certificate on your hosting and set up a 301 redirect from HTTP to HTTPS.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 14. ENLACES — cobertura extendida
            // ==========================================
            'links_internal_count' => [
                'name' => __( 'Number of internal links', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Measures the number of links pointing to other pages on the same domain.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Internal links connect your site\'s pages to each other, distributing page authority (link juice) and helping users and crawlers navigate your content.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Internal Links',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/links-crawlable',
                'why_it_matters' => __( 'A solid internal link network helps Google discover, crawl and index your pages, and establishes topic hierarchy.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="/services/main-service">See the main service</a> (contextual link to related content)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[Page without any internal links — isolated content]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add at least 3 contextual internal links to other relevant pages on your site.', 'baloa-structure-auditor-seo' )
            ],
            'links_internal_nofollow' => [
                'name' => __( 'Internal links with nofollow', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Detects internal links that have the rel="nofollow" attribute.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The nofollow attribute tells search engines not to follow or pass authority through that link. On internal links, using it widely can block the flow of link juice within the site.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Qualify outbound links',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/qualify-outbound-links',
                'why_it_matters' => __( 'Nofollow on internal links keeps Google from distributing authority across your pages, weakening the internal linking structure.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="/contact">Contact</a> (no nofollow)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="/contact" rel="nofollow">Contact</a> (unnecessary nofollow on an internal link)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Remove the nofollow attribute from internal links, unless they point to pages you do not want indexed.', 'baloa-structure-auditor-seo' )
            ],
            'links_external_count' => [
                'name' => __( 'External links', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Measures the presence of links to external domains as citations and references.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'External links to authoritative sources show that your content is backed by verifiable references, which is especially important for YMYL content.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Quality Guidelines - Citations',
                'source_url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content',
                'why_it_matters' => __( 'Citing quality external sources reinforces the content\'s credibility and can improve E-E-A-T signals.', 'baloa-structure-auditor-seo' ),
                'example_good' => '<a href="https://developers.google.com/search/docs" target="_blank" rel="nofollow noopener">Google Search Docs</a>',
                'example_bad' => __( '[Article without links to external sources — isolated content with no references]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add external links to authoritative sources that back your claims, using rel="nofollow noopener" or rel="noreferrer".', 'baloa-structure-auditor-seo' )
            ],
            'links_no_anchor_text' => [
                'name' => __( 'Links without anchor text', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Detects links without descriptive text (empty or generic anchor text).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Anchor text is the visible, clickable text of a link. It gives users and search engines context about the content of the destination page.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Link best practices',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/links-crawlable',
                'why_it_matters' => __( 'Links without anchor text or with generic text ("click here") give Google no semantic signals and hurt accessibility.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="/services">See all services</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="/services">click here</a> or <a href="/services"></a>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Replace generic anchor texts with precise descriptions of the destination content.', 'baloa-structure-auditor-seo' )
            ],
            'links_anchor_diversity' => [
                'name' => __( 'Repeated link text', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Detects the same link text of more than two words used more than 10 times on the page, not counting "read more" and similar.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google asks for descriptive, short and relevant link text, and warns that stuffing keywords into it is spam. It sets no number of repetitions: the limit of 10 is a criterion of this plugin to detect forced anchors.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: Link best practices', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/links-crawlable',
                'why_it_matters' => __( 'Descriptive link text tells Google and the visitor where it leads; repeating the same keyword phrase looks forced.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<a href=\"/health/\">compare health plans</a>\n<a href=\"/cars/\">requirements to insure your car</a>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="/health/">cheap insurance in Caracas</a>  (the same phrase on 15 links)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Write a short text on each link that says where it leads, in natural words and without repeating the same keyword phrase.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'links_equity_loss' => [
                'name' => __( 'Many external links', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Reports when the page has more than 50 followed external links and more external than internal links.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Google says that linking to other sites is nothing to fear, that citing sources can help trust and that nofollow should not be added to every external link. Paid links should carry sponsored and user-added links, ugc. This is informational: it does not lower the score.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central: Qualify your outbound links', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/qualify-outbound-links',
                'why_it_matters' => __( 'Linking with good judgment and marking paid or user links keeps Google from associating your site with pages you do not endorse.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "<a href=\"https://official-source.org/study\">according to the official study</a>\n<a href=\"https://advertiser.com\" rel=\"sponsored\">Sponsor</a>", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="https://advertiser.com">Sponsor</a>  (paid link without rel="sponsored")', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Link to other sites when it helps the reader and explain where the link leads. Mark paid links with rel="sponsored" and links from comments or forums with rel="ugc"; use nofollow only when you do not trust the linked page.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'links_canonical' => [
                'name' => __( 'Canonical tag on links', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Checks that the canonical link is correct and self-referencing.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The canonical tag tells search engines which canonical URL is preferred for indexing the page, preventing duplicate content problems.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Search Central - Canonicalization',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/canonicalization',
                'why_it_matters' => __( 'A misconfigured canonical (pointing to another URL) can cause Google to index the wrong URL or ignore your page.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<link rel="canonical" href="/sample-page/">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<link rel="canonical" href="/another-different-page/"> (canonical points to a different URL)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make sure each page has a self-referencing canonical that points to its own canonical URL.', 'baloa-structure-auditor-seo' )
            ],
            'links_redirect_check' => [
                'name' => __( 'Links with redirects', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Identifies external links that respond with HTTP 3xx redirects.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Redirects add latency and can confuse crawlers. Although they are sometimes necessary, it is better to link directly to the final URL.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'W3C HTTP Redirect Guidelines',
                'source_url' => 'https://www.w3.org/Protocols/rfc2616/rfc2616-sec10.html',
                'why_it_matters' => __( 'Links that go through redirects lose part of the link juice and slow down the user experience.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://example.com/final-page">Direct link</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="https://example.com/old-page">Link to a URL that redirects with a 301</a>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Update the links so they point directly to the final URL (after the redirect).', 'baloa-structure-auditor-seo' )
            ],
            'links_timeout_check' => [
                'name' => __( 'Links that time out', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Detects external links whose server does not respond within a reasonable time.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'When an external link takes too long to respond, it may mean the destination site has performance problems, is down or no longer exists.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Google Web Performance Guidelines',
                'source_url' => 'https://developers.google.com/speed/docs/insights/Server',
                'why_it_matters' => __( 'Links to sites that time out hurt the user experience and may point to unreliable or outdated sources.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://example.com">Link to an active, fast site</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<a href="https://example-down.com">Link to a server that does not respond</a>', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Check the link manually and replace it with an active source, or remove it if it no longer exists.', 'baloa-structure-auditor-seo' )
            ],
            'links_unverifiable_check' => [
                'name' => __( 'Links that could not be verified', 'baloa-structure-auditor-seo' ),
                'category' => 'links',
                'short_definition' => __( 'Links to sites that reject automated checks (LinkedIn, Instagram, etc.).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Some social networks and servers respond with 403, 429 or 999 to any request that does not come from a browser. That response does not mean the page does not exist.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'MDN HTTP response status codes',
                'source_url' => 'https://developer.mozilla.org/docs/Web/HTTP/Status',
                'why_it_matters' => __( 'They are shown separately so they are not counted as broken links without proof.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<a href="https://www.linkedin.com/in/your-profile/">My LinkedIn profile</a>', 'baloa-structure-auditor-seo' ),
                'example_bad' => '',
                'recommendation' => __( 'Open them in your browser if you want to confirm they still work.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 15. LLMS CHECKER — calidad del llms.txt
            // ==========================================
            'llms_has_h1' => [
                'name' => __( 'llms.txt: main title', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the llms.txt file contains a main title (H1 in Markdown).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The llms.txt standard requires the file to start with a level 1 title (# Title) that clearly identifies the site for AI agents.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org Specification',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'The H1 title is the first element LLMs process to understand your site\'s purpose and topic.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '# Technical Documentation and Tutorials Site', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The llms.txt has no H1 title — the line starting with # is missing]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add a line with # Site Name at the start of your llms.txt.', 'baloa-structure-auditor-seo' )
            ],
            'llms_has_description' => [
                'name' => __( 'llms.txt: site description', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the llms.txt includes a short description of the site.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The description in blockquote format (>) after the H1 gives LLMs a concise summary of the website\'s purpose and value.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org Specification',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'A clear description helps AI agents decide whether your content is relevant to users\' queries.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '> Technical documentation, hands-on tutorials and reference guides for web developers.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The description line with > after the H1 title is missing]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add a line with > site description after the H1 title in your llms.txt.', 'baloa-structure-auditor-seo' )
            ],
            'llms_has_sections' => [
                'name' => __( 'llms.txt: structured sections', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the llms.txt contains sections organized with H2 headings.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Sections with level 2 headings (## Section) organize the site map so LLMs can navigate the content structure efficiently.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org Specification',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'An llms.txt without sections lacks organization, which makes it harder for AI agents to find relevant information quickly.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "## Services\n- [Main service](/services/main)\n\n## Contact\n- [Request a quote](/contact)", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The llms.txt has no H2 sections — only loose, uncategorized links]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Organize your llms.txt into sections with ## Heading, grouping pages by topic.', 'baloa-structure-auditor-seo' )
            ],
            'llms_has_links' => [
                'name' => __( 'llms.txt: links to resources', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the llms.txt contains Markdown-format links to the site\'s pages.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Markdown-format links (- [Text](url)) let LLMs discover and access the site\'s main content in a structured way.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org Specification',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'Without links, the llms.txt is useless to AI agents because they cannot discover the site\'s actual content.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "- [Main service](/services/main)\n- [Frequently asked questions](/faq)\n- [Blog](/blog)", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[The llms.txt contains no Markdown-format links]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add links to your main pages using the format - [Descriptive text](url).', 'baloa-structure-auditor-seo' )
            ],
            'llms_length' => [
                'name' => __( 'llms.txt: content length', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks that the llms.txt has enough content (at least 50 words).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'An llms.txt with very little content does not give AI agents enough information to understand and navigate your site effectively.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'llms-txt.org Best Practices',
                'source_url' => 'https://llms-txt.org/',
                'why_it_matters' => __( 'An llms.txt that is too short is ignored by most AI agents, because it adds no value about the site\'s structure.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '[llms.txt with 200+ words covering all the site\'s main sections]', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '[llms.txt with only 10 words — not enough for LLMs to understand the site]', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Expand your llms.txt with more sections and links to reach at least 50 words of useful content.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 16. LEGIBILIDAD — cobertura extendida
            // ==========================================
            'readability_long_sentences' => [
                'name' => __( 'Overly long sentences', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Detects the percentage of sentences longer than 20 words.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Sentences of more than 20 words are harder for readers to process, especially on mobile devices. Keeping most sentences below this threshold is recommended.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Plain Language Guidelines - Sentence Length',
                'source_url' => 'https://www.plainlanguage.gov/guidelines/concise/write-short-sentences/',
                'why_it_matters' => __( 'Long sentences tire the reader, increase the bounce rate and make it harder for AI systems to extract passages.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '"The service saves time. It also reduces errors. That is why our customers choose it." (short, direct sentences)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '"Our service is a comprehensive solution that saves customers time and reduces everyday errors which in turn improves the results and the satisfaction of the people who hire it." (a single sentence of 30+ words)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Split sentences of more than 20 words into shorter ones with full stops.', 'baloa-structure-auditor-seo' )
            ],
            'readability_passive_voice' => [
                'name' => __( 'Excessive use of the passive voice', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Measures the percentage of sentences written in the passive voice (ideal: <10%).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The passive voice reverses the natural subject-action order, making the text less direct and harder to process. The active voice is clearer and more persuasive.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Plain Language Guidelines - Active Voice',
                'source_url' => 'https://www.plainlanguage.gov/guidelines/conversational/use-active-voice/',
                'why_it_matters' => __( 'Overusing the passive voice makes the text sound impersonal and bureaucratic, reducing reader engagement and retention.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '"The team reviewed the request." (active voice, direct)', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '"The request was reviewed by the team." (passive voice, indirect)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Rewrite passive sentences using the active subject + verb + object structure.', 'baloa-structure-auditor-seo' )
            ],
            'readability_transitions' => [
                'name' => __( 'Transition words', 'baloa-structure-auditor-seo' ),
                'category' => 'readability',
                'short_definition' => __( 'Measures the percentage of connectors and transition words in the text (ideal: >30%).', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Transition words (however, also, therefore, as a result) connect ideas and guide the reader through the text smoothly.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Yoast SEO - Transition Words Analysis',
                'source_url' => 'https://yoast.com/transition-words/',
                'why_it_matters' => __( 'A low percentage of transitions produces choppy text that is hard to follow. Readers and AI systems process content better with clear logical connectors.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '"The service is fast. However, speed is not enough. We also take care of every detail and serve you in person."', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '"The service is fast. We take care of details. We serve in person. We are cheap." (choppy text without logical connectors)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add logical connectors (however, therefore, also, first) between your ideas to improve the flow.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // 17. PRO INFO — checks informativos de extensión
            // ==========================================
            'aeo_advanced_suggestions' => [
                'name' => __( 'Advanced AEO suggestions (PRO)', 'baloa-structure-auditor-seo' ),
                'category' => 'aeo',
                'short_definition' => __( 'Indicates that the advanced Answer Engine Optimization suggestions module is active.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The AEO PRO module provides additional analysis of question-and-answer patterns, snippet structure and optimization for AI answer engines.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Baloa AEO Engine Documentation',
                'source_url' => 'https://tecnicoelho.com',
                'why_it_matters' => __( 'Advanced AEO suggestions analyze deeper patterns in your content to maximize the chances of appearing in generative AI answers.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Advanced AEO suggestions processed successfully with the PRO engine.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Basic AEO engine active — upgrade to PRO for advanced pattern analysis.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Review the additional AEO suggestions in the AEO/Content tab of the dashboard.', 'baloa-structure-auditor-seo' )
            ],
            'geo_generative_simulator' => [
                'name' => __( 'Generative visibility simulator (PRO)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Indicates that the visibility simulator for generative AI engines is active.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'The PRO simulator evaluates how generative engines (Google SGE/AI Overviews, ChatGPT, Claude) would interpret and present your content in their answers.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Baloa GEO Simulator Documentation',
                'source_url' => 'https://tecnicoelho.com',
                'why_it_matters' => __( 'Understanding how generative engines interpret your content lets you optimize it to maximize visibility in these new traffic channels.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'Generative simulator active — analyzing visibility in Google SGE, ChatGPT and Claude.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'Simulator not available in basic mode.', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Turn on the generative simulator in Settings > GEO / LLMs to evaluate your visibility in AI engines.', 'baloa-structure-auditor-seo' )
            ],
            'ai_token_efficiency' => [
                'name' => __( 'Token efficiency and content density for LLMs', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Measures the ratio of substantive text to the surrounding HTML code for ingestion by language models.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'AI crawlers pay a high computational cost for every token of redundant HTML (nested divs, inline styles, scripts and SVG). A useful-text ratio above 15% ensures the content is indexed without being cut off in the context window.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Cloudflare AI Readiness & Context Window Optimization',
                'source_url' => 'https://blog.cloudflare.com/ai-audit/',
                'why_it_matters' => __( 'Pages with too much token bloat are often ignored or truncated by AI agents because of context limits and inference costs.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'A page with 20% substantive text or with Markdown content negotiation enabled.', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( 'A 300KB HTML page with barely 100 words of useful content (<2% real text).', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Reduce the DOM depth or turn on the plugin\'s Markdown negotiation service to serve direct semantic responses to AI crawlers.', 'baloa-structure-auditor-seo' )
            ],
            'ai_entity_grounding' => [
                'name' => __( 'Entity disambiguation for AI (Knowledge Graph)', 'baloa-structure-auditor-seo' ),
                'category' => 'llms',
                'short_definition' => __( 'Checks for @id and sameAs links in the structured data to anchor the entity in the Knowledge Graph.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'For a generative model to cite your company, author or product unambiguously and without hallucinations, it needs a unique identifier (@id) and canonical links (sameAs to Wikidata, Wikipedia or official profiles).', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Schema.org & Google Knowledge Graph Guidelines',
                'source_url' => 'https://schema.org/sameAs',
                'why_it_matters' => __( 'Without entity disambiguation, LLMs may attribute citations to competitors or confuse your business with another entity of the same name.', 'baloa-structure-auditor-seo' ),
                'example_good' => '{"@context": "https://schema.org", "@type": "Organization", "@id": "https://example.com/#org", "sameAs": ["https://www.wikidata.org/wiki/Q12345"]}',
                'example_bad' => __( '{"@type": "Organization", "name": "My Company"}', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Set up sameAs links and a canonical @id in Baloa\'s JSON-LD Schema generator.', 'baloa-structure-auditor-seo' )
            ],

            // ==========================================
            // GOOGLE SEARCH CONSOLE — indexación confirmada por Google (GscIndexingAnalyzer)
            // ==========================================
            'gsc_fetch_status' => [
                'name' => __( 'URL response to Google', 'baloa-structure-auditor-seo' ),
                'category' => 'gsc',
                'short_definition' => __( 'Checks what Google got the last time it crawled the URL: the page, a 404/403/5xx error, a soft 404 or a redirect error.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Data from Search Console\'s URL inspection. If Google does not receive the page, it cannot index it even if the HTML is well built.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Console - URL Inspection', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://support.google.com/webmasters/answer/9012289',
                'why_it_matters' => __( 'A page that Google cannot fetch does not appear in the results, and the links pointing to it are lost.', 'baloa-structure-auditor-seo' ),
                'example_good' => 'HTTP/1.1 200 OK',
                'example_bad' => 'HTTP/1.1 404 Not Found',
                'recommendation' => __( 'Make the URL respond with 200 and its real content, or redirect it (301) to the equivalent page.', 'baloa-structure-auditor-seo' )
            ],
            'gsc_indexing_allowed' => [
                'name' => __( 'Indexing allowed (noindex and robots.txt)', 'baloa-structure-auditor-seo' ),
                'category' => 'gsc',
                'short_definition' => __( 'Checks that the page does not ask to be kept out of Google (noindex) and that robots.txt does not block it.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Data from Search Console\'s URL inspection: indexing status (meta robots or X-Robots-Tag header) and robots.txt status.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central - Block indexing with noindex', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/block-indexing',
                'why_it_matters' => __( 'With noindex or a robots.txt block, Google does not show the page even if everything else is fine.', 'baloa-structure-auditor-seo' ),
                'example_good' => '<meta name="robots" content="index, follow">',
                'example_bad' => '<meta name="robots" content="noindex">',
                'recommendation' => __( 'If the page should appear on Google, remove the noindex or the Disallow rule that blocks it.', 'baloa-structure-auditor-seo' )
            ],
            'gsc_canonical_match' => [
                'name' => __( 'Google-selected canonical', 'baloa-structure-auditor-seo' ),
                'category' => 'gsc',
                'short_definition' => __( 'Compares the canonical the page declares with the one Google chose.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'If Google chooses another URL as canonical, it treats this page as a duplicate and shows the other one in the results.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Central - Consolidate duplicate URLs', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls',
                'why_it_matters' => __( 'If Google chooses another canonical, the page you are working on may not appear in the results: the other one appears instead.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( '<link rel="canonical" href="https://example.com/main-service/">', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '<link rel="canonical" href="https://example.com/main-service/?utm_source=x">', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Make the canonical tag, internal links and sitemap consistent, and remove or redirect the duplicates.', 'baloa-structure-auditor-seo' )
            ],
            'gsc_not_indexed' => [
                'name' => __( 'Page not indexed on Google (Search Console)', 'baloa-structure-auditor-seo' ),
                'category' => 'gsc',
                'short_definition' => __( 'Shows the status Google reports when the page is not in its index.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Data from Search Console\'s URL inspection. Google states that it does not index every page on the web, so a status such as "Crawled - currently not indexed" is common and not always a problem. "Discovered - currently not indexed" means Google has not crawled it yet.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Console: Page indexing report', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://support.google.com/webmasters/answer/7440203',
                'why_it_matters' => __( 'A page that is not in the index cannot appear on Google. It only matters if it is a key page.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( 'URL Inspection: URL is on Google', 'baloa-structure-auditor-seo' ),
                'example_bad' => __( "URL Inspection: URL is not on Google\nStatus: Crawled - currently not indexed", 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'If it is an important page, inspect it in Search Console, fix whatever blocks it (noindex or robots.txt), run a live test and request indexing.', 'baloa-structure-auditor-seo' ),
                'data_first' => true
            ],
            'gsc_rich_results' => [
                'name' => __( 'Rich results on Google', 'baloa-structure-auditor-seo' ),
                'category' => 'gsc',
                'short_definition' => __( 'Checks whether Google finds problems in the structured data it uses for rich results.', 'baloa-structure-auditor-seo' ),
                'full_definition' => __( 'Data from the URL inspection: rich result types detected (product, article, breadcrumb…) and their problems. Error-level problems prevent the rich result from being shown; warnings do not.', 'baloa-structure-auditor-seo' ),
                'source_name' => __( 'Google Search Console: URL Inspection tool', 'baloa-structure-auditor-seo' ),
                'source_url' => 'https://support.google.com/webmasters/answer/9012289',
                'why_it_matters' => __( 'With errors, Google does not show the extra information (ratings, price, breadcrumb) next to your result.', 'baloa-structure-auditor-seo' ),
                'example_good' => __( "{\n  \"@type\": \"BreadcrumbList\",\n  \"itemListElement\": [\n    { \"@type\": \"ListItem\", \"position\": 1, \"name\": \"Insurance\", \"item\": \"https://yourdomain.com/insurance/\" },\n    { \"@type\": \"ListItem\", \"position\": 2, \"name\": \"Health insurance\" }\n  ]\n}", 'baloa-structure-auditor-seo' ),
                'example_bad' => __( '{ "@type": "ListItem", "name": "Insurance" }   (position is missing and there is only one item)', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Open the URL inspection in Search Console, review each problem and fix the corresponding JSON-LD.', 'baloa-structure-auditor-seo' )
            ]
        ];

        // Ensure we support the full list by auto-filling default representations for missing ones
        // or letting developers extend/filter the array using a WordPress filter.
        self::$terms = apply_filters( 'baloa_structure_auditor_seo_bookman_terms', $raw_terms );

        return self::$terms;
    }

    /**
     * Textos en lenguaje llano (informe ejecutivo) para los checks más frecuentes.
     * Formato: id => [ plain_title, plain_impact ]. Sin jerga ni etiquetas HTML.
     */
    private static function get_plain_language_map(): array {
        // Dividido en dos partes solo por longitud (máx. 100 líneas por función).
        return array_merge( self::get_plain_language_map_part1(), self::get_plain_language_map_part2() );
    }

    private static function get_plain_language_map_part1(): array {
        return [
            'single_body'                     => [ __( 'Your page\'s basic structure is duplicated', 'baloa-structure-auditor-seo' ), __( 'Search engines may misread your page and show it less well in the results.', 'baloa-structure-auditor-seo' ) ],
            'single_h1'                       => [ __( 'Your page\'s visible title is missing or repeated', 'baloa-structure-auditor-seo' ), __( 'Google and AI tools cannot be sure what your page is about.', 'baloa-structure-auditor-seo' ) ],
            'heading_hierarchy'               => [ __( 'The titles and subtitles do not follow a logical order', 'baloa-structure-auditor-seo' ), __( 'Your text is harder to understand, for your visitors and for search engines.', 'baloa-structure-auditor-seo' ) ],
            'heading_order'                   => [ __( 'The subtitles skip levels instead of following an order', 'baloa-structure-auditor-seo' ), __( 'Your content reads as less organized and is harder for a search engine to summarize.', 'baloa-structure-auditor-seo' ) ],
            'llms_txt_present'                => [ __( 'Your site is missing a profile designed for AI tools', 'baloa-structure-auditor-seo' ), __( 'AI tools have less information to present your business well.', 'baloa-structure-auditor-seo' ) ],
            'robots_txt_present'              => [ __( 'The file that tells search engines where to go is missing', 'baloa-structure-auditor-seo' ), __( 'Search engines may visit areas of your site they should not.', 'baloa-structure-auditor-seo' ) ],
            'sitemap_present'                 => [ __( 'Your site does not have the list of pages for search engines', 'baloa-structure-auditor-seo' ), __( 'Search engines and AI take longer to find your new pages.', 'baloa-structure-auditor-seo' ) ],
            'robots_sitemap_directive'        => [ __( 'Your robots.txt does not say where your list of pages is', 'baloa-structure-auditor-seo' ), __( 'Some search engines and AI tools cannot find your sitemap.', 'baloa-structure-auditor-seo' ) ],
            'crawler_allowed_gptbot'          => [ __( 'ChatGPT cannot read your site', 'baloa-structure-auditor-seo' ), __( 'ChatGPT is less likely to mention you in its answers.', 'baloa-structure-auditor-seo' ) ],
            'crawler_allowed_claudebot'       => [ __( 'Claude cannot read your site', 'baloa-structure-auditor-seo' ), __( 'Claude is less likely to mention you in its answers.', 'baloa-structure-auditor-seo' ) ],
            'crawler_allowed_google_extended' => [ __( 'Google\'s AI tools cannot read your site', 'baloa-structure-auditor-seo' ), __( 'You lose presence in the answers generated by Google\'s AI.', 'baloa-structure-auditor-seo' ) ],
            'aeo_question_headings'           => [ __( 'Your page does not answer questions people search for', 'baloa-structure-auditor-seo' ), __( 'You miss the chance to appear as a direct answer in search engines and assistants.', 'baloa-structure-auditor-seo' ) ],
            'aeo_faq_schema'                  => [ __( 'Your frequently asked questions are not marked up for search engines', 'baloa-structure-auditor-seo' ), __( 'Google cannot show your answers directly in the results.', 'baloa-structure-auditor-seo' ) ],
            'aeo_snippet_length'              => [ __( 'Your answers are too long or too short to stand out', 'baloa-structure-auditor-seo' ), __( 'It is harder for a search engine to use your text as a featured answer.', 'baloa-structure-auditor-seo' ) ],
            'cwv_lcp'                         => [ __( 'Your page is slow to show its main content', 'baloa-structure-auditor-seo' ), __( 'Visitors may leave before they see your page, and Google counts it against you.', 'baloa-structure-auditor-seo' ) ],
            'cwv_cls'                         => [ __( 'The content moves while the page loads', 'baloa-structure-auditor-seo' ), __( 'Visitors may tap where they do not mean to, and the experience gets worse.', 'baloa-structure-auditor-seo' ) ],
            'cwv_fcp'                         => [ __( 'Your page is slow to show anything on screen', 'baloa-structure-auditor-seo' ), __( 'Visitors may think your site is not working and leave.', 'baloa-structure-auditor-seo' ) ],
            'cwv_ttfb'                        => [ __( 'Your server is slow to respond', 'baloa-structure-auditor-seo' ), __( 'Your whole site feels slow from the very first moment.', 'baloa-structure-auditor-seo' ) ],
            'cwv_inp'                         => [ __( 'Your page responds slowly when people click', 'baloa-structure-auditor-seo' ), __( 'The experience is worse and visitors get frustrated.', 'baloa-structure-auditor-seo' ) ],
            'schema_present'                  => [ __( 'Your page does not explain to search engines what it offers', 'baloa-structure-auditor-seo' ), __( 'You lose the option of appearing with highlighted data in the results.', 'baloa-structure-auditor-seo' ) ],
            'schema_json_ld_valid'            => [ __( 'The information you give search engines has errors', 'baloa-structure-auditor-seo' ), __( 'Search engines may ignore that data and not show it.', 'baloa-structure-auditor-seo' ) ],
            'meta_title'                      => [ __( 'The title shown on Google could be better', 'baloa-structure-auditor-seo' ), __( 'It is the first thing a potential customer reads in the search results.', 'baloa-structure-auditor-seo' ) ],
            'meta_description'                => [ __( 'The text shown under your title on Google could be better', 'baloa-structure-auditor-seo' ), __( 'A good description encourages more people to visit your page.', 'baloa-structure-auditor-seo' ) ],
            'schema_duplicate_entities'       => [ __( 'Your page is described twice to search engines', 'baloa-structure-auditor-seo' ), __( 'Google may keep the wrong version or ignore the data you added.', 'baloa-structure-auditor-seo' ) ],
            'geo_tel_links'                   => [ __( 'The call button dials the wrong number', 'baloa-structure-auditor-seo' ), __( 'Customers who tap to call you from their phone cannot reach you.', 'baloa-structure-auditor-seo' ) ],
            'links_broken_check'              => [ __( 'There are links that lead nowhere', 'baloa-structure-auditor-seo' ), __( 'Visitors run into errors and search engines lose trust in your site.', 'baloa-structure-auditor-seo' ) ],
            'links_canonical'                 => [ __( 'Your page\'s official address is not stated', 'baloa-structure-auditor-seo' ), __( 'Google may confuse it with copies and split its value incorrectly.', 'baloa-structure-auditor-seo' ) ],
            'images_missing_alt'              => [ __( 'There are images without a description', 'baloa-structure-auditor-seo' ), __( 'Search engines and people with visual impairments do not know what they show.', 'baloa-structure-auditor-seo' ) ],
            'images_empty_alt'                => [ __( 'There are images with an empty description', 'baloa-structure-auditor-seo' ), __( 'Those images give search engines no information.', 'baloa-structure-auditor-seo' ) ],
            'images_generic_filename'         => [ __( 'There are images with names that are not descriptive', 'baloa-structure-auditor-seo' ), __( 'You miss the chance to appear in image searches.', 'baloa-structure-auditor-seo' ) ],
            'images_missing_lazy_loading'     => [ __( 'All the images load at once', 'baloa-structure-auditor-seo' ), __( 'Your page takes longer to appear, especially on mobile.', 'baloa-structure-auditor-seo' ) ],
            'images_webp_format'              => [ __( 'Your images are heavier than necessary', 'baloa-structure-auditor-seo' ), __( 'Your page loads more slowly and uses more of your visitors\' data.', 'baloa-structure-auditor-seo' ) ],
            'readability_flesch'              => [ __( 'Your text is hard to read', 'baloa-structure-auditor-seo' ), __( 'Fewer people understand your message and they spend less time on the page.', 'baloa-structure-auditor-seo' ) ],
            'readability_long_paragraphs'     => [ __( 'There are paragraphs that are too long', 'baloa-structure-auditor-seo' ), __( 'Very long blocks of text are tiring and visitors stop reading.', 'baloa-structure-auditor-seo' ) ],
            'readability_long_sentences'      => [ __( 'There are sentences that are too long', 'baloa-structure-auditor-seo' ), __( 'Long sentences are harder to follow.', 'baloa-structure-auditor-seo' ) ],
            'kw_in_title'                     => [ __( 'Your main topic does not appear in the title shown on Google', 'baloa-structure-auditor-seo' ), __( 'Google is less sure which searches it should connect you with.', 'baloa-structure-auditor-seo' ) ],
            'kw_in_h1'                        => [ __( 'Your main topic does not appear in the page\'s visible title', 'baloa-structure-auditor-seo' ), __( 'The page is less clearly connected with what your customers search for.', 'baloa-structure-auditor-seo' ) ],
            'kw_in_meta_description'          => [ __( 'Your main topic does not appear in the Google description', 'baloa-structure-auditor-seo' ), __( 'People searching for that topic do not see that your page is about it.', 'baloa-structure-auditor-seo' ) ],
            'kw_in_first_paragraph'           => [ __( 'Your main topic takes too long to appear in the text', 'baloa-structure-auditor-seo' ), __( 'It is harder for Google to understand right away what the page is about.', 'baloa-structure-auditor-seo' ) ],
            'kw_density'                      => [ __( 'Your main topic is mentioned too little or too much', 'baloa-structure-auditor-seo' ), __( 'Unbalanced use can reduce clarity or look forced.', 'baloa-structure-auditor-seo' ) ],
            'eeat_author_visible'             => [ __( 'It is not visible who writes the content', 'baloa-structure-auditor-seo' ), __( 'Without a visible author, readers and search engines trust the page less.', 'baloa-structure-auditor-seo' ) ],
            'eeat_date_visible'               => [ __( 'The content\'s date is not visible', 'baloa-structure-auditor-seo' ), __( 'Readers do not know whether the information is up to date.', 'baloa-structure-auditor-seo' ) ],
            'eeat_about_linked'               => [ __( 'There is no clear link to the "About us" page', 'baloa-structure-auditor-seo' ), __( 'Visitors have fewer reasons to trust your business.', 'baloa-structure-auditor-seo' ) ],
            'eeat_contact_linked'             => [ __( 'There is no clear link to the contact page', 'baloa-structure-auditor-seo' ), __( 'Customers may leave if they do not know how to contact you.', 'baloa-structure-auditor-seo' ) ],
            'eeat_privacy_linked'             => [ __( 'There is no clear link to the privacy policy', 'baloa-structure-auditor-seo' ), __( 'It conveys less trust and there may be legal problems.', 'baloa-structure-auditor-seo' ) ],
            'eeat_https'                      => [ __( 'Your site does not use a secure connection', 'baloa-structure-auditor-seo' ), __( 'Browsers warn your visitors that it is not secure.', 'baloa-structure-auditor-seo' ) ],
            'meta_viewport'                   => [ __( 'Your page is not set up to look good on mobile', 'baloa-structure-auditor-seo' ), __( 'On mobile it may look tiny or misaligned, and Google takes that into account.', 'baloa-structure-auditor-seo' ) ],
            'meta_canonical'                  => [ __( 'The official address is missing from the page header', 'baloa-structure-auditor-seo' ), __( 'Google may treat several versions of the same page as different pages.', 'baloa-structure-auditor-seo' ) ],
            'meta_robots'                     => [ __( 'Search engines are not told whether to show this page', 'baloa-structure-auditor-seo' ), __( 'By default they show it, but a clear instruction avoids mistakes when publishing.', 'baloa-structure-auditor-seo' ) ],
            'og_incomplete'                   => [ __( 'Your page does not look good when shared on social media', 'baloa-structure-auditor-seo' ), __( 'Without a prepared title, text and image, the shared link draws less attention.', 'baloa-structure-auditor-seo' ) ],
            'twitter_card'                    => [ __( 'Your page has no preview prepared for X (Twitter)', 'baloa-structure-auditor-seo' ), __( 'The shared link looks like plain text.', 'baloa-structure-auditor-seo' ) ],
            'twitter_incomplete'              => [ __( 'The preview for X (Twitter) is incomplete', 'baloa-structure-auditor-seo' ), __( 'When the link is shared, part of the title, text or image is missing.', 'baloa-structure-auditor-seo' ) ],
            'meta_intent_sync'                => [ __( 'The title shown on Google and the page\'s visible title do not match', 'baloa-structure-auditor-seo' ), __( 'Two different messages confuse people arriving from the search engine.', 'baloa-structure-auditor-seo' ) ],
            'meta_ctr_power_words'            => [ __( 'The title shown on Google draws little attention', 'baloa-structure-auditor-seo' ), __( 'A clearer, more specific title helps more people choose your page.', 'baloa-structure-auditor-seo' ) ],
            'readability_ai_chunking'         => [ __( 'Your text has no lists or tables that summarize the information', 'baloa-structure-auditor-seo' ), __( 'People and AI tools have a hard time finding the key data.', 'baloa-structure-auditor-seo' ) ],
            'readability_gunning_fog'         => [ __( 'Your text uses complicated words and sentences', 'baloa-structure-auditor-seo' ), __( 'The simpler it is, the more people read it to the end.', 'baloa-structure-auditor-seo' ) ],
            'has_footer'                      => [ __( 'Your page\'s footer is not properly identified', 'baloa-structure-auditor-seo' ), __( 'Search engines may mix the legal notices with your main content.', 'baloa-structure-auditor-seo' ) ],
            'has_main'                        => [ __( 'Where the main content is located is not marked', 'baloa-structure-auditor-seo' ), __( 'Search engines struggle to separate your content from the menu and sidebars.', 'baloa-structure-auditor-seo' ) ],
            'semantic_tags'                   => [ __( 'The parts of your page are not properly identified', 'baloa-structure-auditor-seo' ), __( 'It is harder to tell what is the menu, what is content and what is the footer.', 'baloa-structure-auditor-seo' ) ],
            'html_render_blocking'            => [ __( 'Some files delay the first thing visitors see on your page', 'baloa-structure-auditor-seo' ), __( 'Your visitors wait longer before they see anything on screen.', 'baloa-structure-auditor-seo' ) ],
            'image_cls_prevention'            => [ __( 'The images do not have their space reserved', 'baloa-structure-auditor-seo' ), __( 'The content moves while it loads and it is easy to tap the wrong place.', 'baloa-structure-auditor-seo' ) ],
            'llms_full_txt_present'           => [ __( 'The extended version of the AI tools profile is missing', 'baloa-structure-auditor-seo' ), __( 'It is optional, but it gives AI more information about your pages.', 'baloa-structure-auditor-seo' ) ],
            'agent_link_headers'              => [ __( 'Your server does not tell AI where your key information is', 'baloa-structure-auditor-seo' ), __( 'It is optional: it announces your site\'s resources, although no AI company documents that it uses it.', 'baloa-structure-auditor-seo' ) ],
            'agent_well_known_endpoints'      => [ __( 'Your site does not expose /.well-known/ discovery endpoints for AI agents', 'baloa-structure-auditor-seo' ), __( 'It is optional: /.well-known/api-catalog and /.well-known/search help AI agents discover your API and search your content directly.', 'baloa-structure-auditor-seo' ) ],
            'ai_pay_per_crawl_402'            => [ __( 'Your site requires payment from AI crawlers (HTTP 402)', 'baloa-structure-auditor-seo' ), __( 'Informational: an edge or server Pay Per Crawl policy is active.', 'baloa-structure-auditor-seo' ) ],
            'markdown_negotiation'            => [ __( 'Your site does not offer a simplified version for AI assistants', 'baloa-structure-auditor-seo' ), __( 'It is optional: according to Cloudflare, some AI agents request that shorter version.', 'baloa-structure-auditor-seo' ) ],
            'ai_entity_grounding'             => [ __( 'Your page does not link your business to its official profiles', 'baloa-structure-auditor-seo' ), __( 'AI has a hard time confirming who you are and not confusing you with others.', 'baloa-structure-auditor-seo' ) ],
            'geo_freshness_signals'           => [ __( 'It is not visible when the content was updated', 'baloa-structure-auditor-seo' ), __( 'Readers do not know whether the information is still current.', 'baloa-structure-auditor-seo' ) ],
            'geo_citation_readiness'          => [ __( 'Your content has little structure and little data', 'baloa-structure-auditor-seo' ), __( 'This is informational: lists, clear definitions and figures help people understand the text.', 'baloa-structure-auditor-seo' ) ],
            'geo_data_density'                => [ __( 'Your text has little concrete data', 'baloa-structure-auditor-seo' ), __( 'Verifiable figures and facts give readers and AI tools more confidence.', 'baloa-structure-auditor-seo' ) ],
            'kw_in_url'                       => [ __( 'Your main topic does not appear in the page\'s address', 'baloa-structure-auditor-seo' ), __( 'A clear address helps people know what the page is about before they open it.', 'baloa-structure-auditor-seo' ) ],
            'kw_prominence'                   => [ __( 'Your main topic appears late in the title shown on Google', 'baloa-structure-auditor-seo' ), __( 'The first words of the title are the most read on Google.', 'baloa-structure-auditor-seo' ) ],
            'links_internal_count'            => [ __( 'Your page links to few pages on your own site', 'baloa-structure-auditor-seo' ), __( 'Visitors and search engines discover less of your content.', 'baloa-structure-auditor-seo' ) ],
            'links_external_count'            => [ __( 'Your page does not link to any external source', 'baloa-structure-auditor-seo' ), __( 'Linking to reliable sources gives more credibility to what you explain.', 'baloa-structure-auditor-seo' ) ],
            'aeo_qa_pairs'                    => [ __( 'Your text does not ask questions and answer them', 'baloa-structure-auditor-seo' ), __( 'It is harder for a search engine or assistant to use your text as an answer.', 'baloa-structure-auditor-seo' ) ],
            'aeo_definitions'                 => [ __( 'Your text does not explain in one sentence what you offer', 'baloa-structure-auditor-seo' ), __( 'A sentence like "X is…" makes it easier for you to be cited as the answer.', 'baloa-structure-auditor-seo' ) ],
        ];
    }

    private static function get_plain_language_map_part2(): array {
        return [
            'aeo_answer_lists'                => [ __( 'Your answers are not supported by lists', 'baloa-structure-auditor-seo' ), __( 'Short lists are quick to read and easily shown as an answer.', 'baloa-structure-auditor-seo' ) ],
            'aeo_how_patterns'                => [ __( 'Your subtitles do not explain how to do things', 'baloa-structure-auditor-seo' ), __( '"How to…" subtitles answer very common searches.', 'baloa-structure-auditor-seo' ) ],
            'aeo_chunkability_score'          => [ __( 'Your sections do not start with the answer', 'baloa-structure-auditor-seo' ), __( 'People in a hurry, and AI too, look for the answer in the first sentence.', 'baloa-structure-auditor-seo' ) ],
            'entities_coverage'               => [ __( 'Your text mentions few key concepts from your industry', 'baloa-structure-auditor-seo' ), __( 'Search engines struggle to connect you with your business topics.', 'baloa-structure-auditor-seo' ) ],
            'entity_missing_critical'         => [ __( 'Important concepts from your industry are missing from the text', 'baloa-structure-auditor-seo' ), __( 'Your page may look incomplete compared with others on the same topic.', 'baloa-structure-auditor-seo' ) ],
            'quality_trusted_citations'       => [ __( 'You do not link to trusted sources', 'baloa-structure-auditor-seo' ), __( 'Citing recognized sources gives your content more credibility.', 'baloa-structure-auditor-seo' ) ],
            'quality_author_bio'              => [ __( 'The person who signs the content is not introduced', 'baloa-structure-auditor-seo' ), __( 'Readers and search engines trust more when they know who is writing.', 'baloa-structure-auditor-seo' ) ],
            'quality_thin_content'            => [ __( 'Your page has very little text', 'baloa-structure-auditor-seo' ), __( 'With little content it is hard to answer well what your customer is looking for.', 'baloa-structure-auditor-seo' ) ],
            'gsc_fetch_status'                => [ __( 'Google cannot open this page', 'baloa-structure-auditor-seo' ), __( 'Google got an error when visiting it, so it cannot show it in its results.', 'baloa-structure-auditor-seo' ) ],
            'gsc_indexing_allowed'            => [ __( 'Something prevents Google from showing this page', 'baloa-structure-auditor-seo' ), __( 'The page has an instruction not to appear on Google or a block on its visits. While that remains, it will not appear.', 'baloa-structure-auditor-seo' ) ],
            'gsc_canonical_match'             => [ __( 'Google shows another address instead of this page', 'baloa-structure-auditor-seo' ), __( 'Google considers it a copy of another page and shows the other one in the results.', 'baloa-structure-auditor-seo' ) ],
            'gsc_rich_results'                => [ __( 'Google finds errors in the extra information of your result', 'baloa-structure-auditor-seo' ), __( 'It may stop showing data such as price, ratings or questions next to your page.', 'baloa-structure-auditor-seo' ) ],
            'aeo_fact_tables'                 => [ __( 'Your comparisons are not presented in tables', 'baloa-structure-auditor-seo' ), __( 'A clear table is understood at a glance and AI cites it easily.', 'baloa-structure-auditor-seo' ) ],
            'aeo_speakable_schema'            => [ __( 'Your page does not indicate which parts assistants can read aloud', 'baloa-structure-auditor-seo' ), __( 'Voice assistants have a harder time using your text as an answer.', 'baloa-structure-auditor-seo' ) ],
            'aeo_unbacked_claims'             => [ __( 'There are figures or claims without a source to back them', 'baloa-structure-auditor-seo' ), __( 'Without a source, readers and AI tools trust that data less.', 'baloa-structure-auditor-seo' ) ],
            'ai_crawlers_wildcard_blocked'    => [ __( 'A general rule on your site keeps AI tools from reading it', 'baloa-structure-auditor-seo' ), __( 'ChatGPT, Claude and other tools cannot read your content or mention you.', 'baloa-structure-auditor-seo' ) ],
            'ai_crawlers_unlisted'            => [ __( 'Some AI crawlers follow the general rule in your robots.txt', 'baloa-structure-auditor-seo' ), __( 'They can read your content; a dedicated rule is only useful to treat them differently.', 'baloa-structure-auditor-seo' ) ],
            'ai_token_efficiency'             => [ __( 'AI has to read a lot of code to get to your text', 'baloa-structure-auditor-seo' ), __( 'AI tools struggle to find what matters among so much code.', 'baloa-structure-auditor-seo' ) ],
            'article_in_section'              => [ __( 'The parts of your content are not grouped properly', 'baloa-structure-auditor-seo' ), __( 'It is harder to tell which blocks of text belong together.', 'baloa-structure-auditor-seo' ) ],
            'content_signals_present'         => [ __( 'Your site does not say how AI may use your content', 'baloa-structure-auditor-seo' ), __( 'It is optional: a Cloudflare proposal to state whether you accept search, AI answers or training.', 'baloa-structure-auditor-seo' ) ],
            'eeat_author_bio'                 => [ __( 'There is no introduction of who is writing', 'baloa-structure-auditor-seo' ), __( 'Knowing who is behind the content gives readers and search engines confidence.', 'baloa-structure-auditor-seo' ) ],
            'eeat_author_schema'              => [ __( 'Search engines do not know who signs the content', 'baloa-structure-auditor-seo' ), __( 'Without that information, Google has a hard time recognizing the author\'s experience.', 'baloa-structure-auditor-seo' ) ],
            'eeat_content_decayed'            => [ __( 'The content has not been updated in a long time', 'baloa-structure-auditor-seo' ), __( 'Old information conveys less trust and may be out of date.', 'baloa-structure-auditor-seo' ) ],
            'eeat_content_depth'              => [ __( 'The content covers the topic superficially', 'baloa-structure-auditor-seo' ), __( 'A more complete explanation better answers what your customer is looking for.', 'baloa-structure-auditor-seo' ) ],
            'eeat_credentials_mentioned'      => [ __( 'No degrees, years of experience or certifications are mentioned', 'baloa-structure-auditor-seo' ), __( 'Showing your experience helps readers and search engines trust you.', 'baloa-structure-auditor-seo' ) ],
            'eeat_first_hand'                 => [ __( 'The text does not convey first-hand experience', 'baloa-structure-auditor-seo' ), __( 'Telling what you have done or seen yourself gives more credibility.', 'baloa-structure-auditor-seo' ) ],
            'eeat_review_signals'             => [ __( 'No customer reviews or testimonials are visible', 'baloa-structure-auditor-seo' ), __( 'Other customers\' opinions help visitors decide.', 'baloa-structure-auditor-seo' ) ],
            'eeat_sameas_links'               => [ __( 'Your business data does not link to its official profiles', 'baloa-structure-auditor-seo' ), __( 'Google and AI have a hard time confirming those profiles are yours.', 'baloa-structure-auditor-seo' ) ],
            'eeat_trusted_citations'          => [ __( 'You do not cite trusted sources', 'baloa-structure-auditor-seo' ), __( 'Backing what you say with recognized sources gives more credibility.', 'baloa-structure-auditor-seo' ) ],
            'geo_authoritative_citations'     => [ __( 'Your text is not backed by recognized sources', 'baloa-structure-auditor-seo' ), __( 'Citing reliable sources gives readers confidence and, according to an academic study (GEO, 2024), improves visibility in AI answers.', 'baloa-structure-auditor-seo' ) ],
            'geo_local_schema'                => [ __( 'Search engines do not have your local business profile', 'baloa-structure-auditor-seo' ), __( 'It is harder to appear in searches in your area and on maps.', 'baloa-structure-auditor-seo' ) ],
            'geo_meta_position'               => [ __( 'Your page does not show the exact location of your business', 'baloa-structure-auditor-seo' ), __( 'It is optional data that helps connect you with your area.', 'baloa-structure-auditor-seo' ) ],
            'geo_meta_region'                 => [ __( 'Your page does not show the region where you work', 'baloa-structure-auditor-seo' ), __( 'It is optional data that helps connect you with searches in your area.', 'baloa-structure-auditor-seo' ) ],
            'geo_nap_consistency'             => [ __( 'Your business name or phone number does not match across the page', 'baloa-structure-auditor-seo' ), __( 'Different data confuses Google and AI about how to contact you.', 'baloa-structure-auditor-seo' ) ],
            'geo_structured_tables'           => [ __( 'Your data is not organized in tables', 'baloa-structure-auditor-seo' ), __( 'A table with headers makes it easier to compare data, including with a screen reader.', 'baloa-structure-auditor-seo' ) ],
            'gsc_not_indexed'                 => [ __( 'Google does not show this page in its results yet', 'baloa-structure-auditor-seo' ), __( 'Until it is indexed, nobody will find it from Google.', 'baloa-structure-auditor-seo' ) ],
            'has_paragraphs'                  => [ __( 'Your text is not divided into paragraphs', 'baloa-structure-auditor-seo' ), __( 'A block of text without breaks is tiring and harder to read.', 'baloa-structure-auditor-seo' ) ],
            'html_dom_depth'                  => [ __( 'Your page has an internal structure that is too large', 'baloa-structure-auditor-seo' ), __( 'The browser takes longer to draw it, especially on basic phones.', 'baloa-structure-auditor-seo' ) ],
            'html_text_ratio'                 => [ __( 'Your page has a lot of design code and little text', 'baloa-structure-auditor-seo' ), __( 'This is a rough indicator: it can make the page heavier.', 'baloa-structure-auditor-seo' ) ],
            'image_semantic_alt'              => [ __( 'The descriptions of some images do not explain what they show', 'baloa-structure-auditor-seo' ), __( 'A clear description helps search engines and people with visual impairments.', 'baloa-structure-auditor-seo' ) ],
            'images_present'                  => [ __( 'Your page has no images', 'baloa-structure-auditor-seo' ), __( 'Images help explain things and make the content more appealing.', 'baloa-structure-auditor-seo' ) ],
            'images_with_alt'                 => [ __( 'Some images have no description', 'baloa-structure-auditor-seo' ), __( 'Search engines and people with visual impairments do not know what they show.', 'baloa-structure-auditor-seo' ) ],
            'kw_ai_prompt'                    => [ __( 'You have a suggested text to reinforce your main topic', 'baloa-structure-auditor-seo' ), __( 'You can use it as a starting point to rewrite the page.', 'baloa-structure-auditor-seo' ) ],
            'kw_cannibalization'              => [ __( 'Other pages on your site compete for the same topic', 'baloa-structure-auditor-seo' ), __( 'Google does not know which one to show and may show none of them well.', 'baloa-structure-auditor-seo' ) ],
            'kw_entity_link'                  => [ __( 'Your main topic is not connected with the text\'s key concepts', 'baloa-structure-auditor-seo' ), __( 'Search engines struggle to see what the page is about as a whole.', 'baloa-structure-auditor-seo' ) ],
            'kw_in_alt'                       => [ __( 'Your main topic does not appear in any image description', 'baloa-structure-auditor-seo' ), __( 'You miss the chance to appear in image searches for that topic.', 'baloa-structure-auditor-seo' ) ],
            'kw_lsi_coverage'                 => [ __( 'You use few variants and synonyms of your main topic', 'baloa-structure-auditor-seo' ), __( 'Variants help Google connect you with more similar searches.', 'baloa-structure-auditor-seo' ) ],
            'links_anchor_diversity'          => [ __( 'Many links use exactly the same text', 'baloa-structure-auditor-seo' ), __( 'Repeated text looks forced and explains less clearly where each link leads.', 'baloa-structure-auditor-seo' ) ],
            'links_equity_loss'               => [ __( 'Your page has many links to other sites', 'baloa-structure-auditor-seo' ), __( 'This is informational: linking to useful sources does no harm; it is a good idea to mark paid or user links.', 'baloa-structure-auditor-seo' ) ],
            'links_internal_nofollow'         => [ __( 'Some links to your own site ask Google not to follow them', 'baloa-structure-auditor-seo' ), __( 'Google discovers your other pages less well.', 'baloa-structure-auditor-seo' ) ],
            'links_no_anchor_text'            => [ __( 'There are links without text that says where they lead', 'baloa-structure-auditor-seo' ), __( 'Visitors and search engines do not know what they will find when they click.', 'baloa-structure-auditor-seo' ) ],
            'links_redirect_check'            => [ __( 'Some links go through an old address before arriving', 'baloa-structure-auditor-seo' ), __( 'Each detour makes the visit a bit slower; it is better to link the final address.', 'baloa-structure-auditor-seo' ) ],
            'links_timeout_check'             => [ __( 'Some links lead to sites that do not respond', 'baloa-structure-auditor-seo' ), __( 'Visitors may land on a page that does not load.', 'baloa-structure-auditor-seo' ) ],
            'links_unverifiable_check'        => [ __( 'There are links we could not check', 'baloa-structure-auditor-seo' ), __( 'Some sites block automated checks; it is a good idea to review them manually.', 'baloa-structure-auditor-seo' ) ],
            'llms_has_description'            => [ __( 'Your site\'s AI profile has no description', 'baloa-structure-auditor-seo' ), __( 'AI has less information to explain what you do.', 'baloa-structure-auditor-seo' ) ],
            'llms_has_h1'                     => [ __( 'Your site\'s AI profile has no title', 'baloa-structure-auditor-seo' ), __( 'AI may not correctly identify your site\'s name.', 'baloa-structure-auditor-seo' ) ],
            'llms_has_links'                  => [ __( 'Your site\'s AI profile does not link to your pages', 'baloa-structure-auditor-seo' ), __( 'AI does not know which of your pages are the most important.', 'baloa-structure-auditor-seo' ) ],
            'llms_has_sections'               => [ __( 'Your site\'s AI profile is not organized into sections', 'baloa-structure-auditor-seo' ), __( 'An organized profile is easier for AI to understand.', 'baloa-structure-auditor-seo' ) ],
            'llms_length'                     => [ __( 'Your site\'s AI profile is too short', 'baloa-structure-auditor-seo' ), __( 'With little information, AI cannot present your business well.', 'baloa-structure-auditor-seo' ) ],
            'meta_ctr_cta'                    => [ __( 'The text shown under your title on Google does not invite people in', 'baloa-structure-auditor-seo' ), __( 'A sentence that says what visitors gain encourages more people to click.', 'baloa-structure-auditor-seo' ) ],
            'narrative_intro_missing'         => [ __( 'Your page does not start by introducing the topic', 'baloa-structure-auditor-seo' ), __( 'Visitors do not understand right away what it is about or why it matters to them.', 'baloa-structure-auditor-seo' ) ],
            'naturalness_cliches_detected'    => [ __( 'Your text uses stock phrases that sound automated', 'baloa-structure-auditor-seo' ), __( 'Filler phrases reduce credibility and suggest the text was not reviewed.', 'baloa-structure-auditor-seo' ) ],
            'naturalness_score'               => [ __( 'Your text does not sound natural', 'baloa-structure-auditor-seo' ), __( 'Text that sounds automated conveys less trust.', 'baloa-structure-auditor-seo' ) ],
            'quality_ai_deep_audit'           => [ __( 'The advanced AI content review is not available', 'baloa-structure-auditor-seo' ), __( 'It is optional: it adds suggestions about the quality of the text.', 'baloa-structure-auditor-seo' ) ],
            'quality_heading_ratio'           => [ __( 'There are long stretches of text without subtitles', 'baloa-structure-auditor-seo' ), __( 'Without subtitles it is hard to find what matters, and people stop reading.', 'baloa-structure-auditor-seo' ) ],
            'readability_passive_voice'       => [ __( 'You use a lot of passive sentences', 'baloa-structure-auditor-seo' ), __( 'Direct sentences, such as "we do" or "we offer", are easier to understand.', 'baloa-structure-auditor-seo' ) ],
            'readability_transitions'         => [ __( 'Words that link the text\'s ideas are missing', 'baloa-structure-auditor-seo' ), __( 'Without connectors, the text reads in jumps and is hard to follow.', 'baloa-structure-auditor-seo' ) ],
            'schema_entity_graph'             => [ __( 'Your business data for search engines is not connected', 'baloa-structure-auditor-seo' ), __( 'Google may not understand that the website, the business and the page are the same thing.', 'baloa-structure-auditor-seo' ) ],
            'schema_microdata'                => [ __( 'Your page describes your business in an old format', 'baloa-structure-auditor-seo' ), __( 'It may duplicate or contradict the data you already give search engines.', 'baloa-structure-auditor-seo' ) ],
            'structure_single_h1'             => [ __( 'Your page\'s visible title is missing or repeated', 'baloa-structure-auditor-seo' ), __( 'Google and AI tools cannot be sure what your page is about.', 'baloa-structure-auditor-seo' ) ],
            'seogeoaeo_json_ld'               => [ __( 'Your page does not explain to search engines what it offers', 'baloa-structure-auditor-seo' ), __( 'You lose the option of appearing with highlighted data in the results.', 'baloa-structure-auditor-seo' ) ],
            'seogeoaeo_llms_txt'              => [ __( 'Your site is missing a profile designed for AI tools', 'baloa-structure-auditor-seo' ), __( 'AI tools have less information to present your business well.', 'baloa-structure-auditor-seo' ) ],
        ];
    }

    /**
     * Indica si un check tiene texto llano propio (sin recurrir al nombre técnico del término).
     */
    public static function has_plain_language( string $id ): bool {
        return isset( self::get_plain_language_map()[ $id ] ) || null !== self::get_dynamic_plain_language( $id );
    }

    /**
     * Texto llano para IDs con prefijo dinámico (crawler_*, schema_field_*, og_*, twitter_*, claim_*, rec_*…).
     *
     * @return array{0:string,1:string}|null [ título, impacto ]
     */
    /**
     * Título llano de schema_field_{tipo}_{campo}: dice qué ficha y qué dato, para que cuatro avisos
     * distintos no se lean igual («le falta un dato recomendado»).
     *
     * @return array{0:string,1:string}
     */
    private static function schema_field_plain( string $rest ): array {
        $parts  = explode( '_', $rest, 2 );
        $type   = $parts[0];
        $field  = $parts[1] ?? $parts[0];
        $types  = [
            'person'        => __( 'the person', 'baloa-structure-auditor-seo' ),
            'organization'  => __( 'your organization', 'baloa-structure-auditor-seo' ),
            'localbusiness' => __( 'your business', 'baloa-structure-auditor-seo' ),
            'webpage'       => __( 'the page', 'baloa-structure-auditor-seo' ),
            'website'       => __( 'the site', 'baloa-structure-auditor-seo' ),
            'article'       => __( 'the article', 'baloa-structure-auditor-seo' ),
            'blogposting'   => __( 'the article', 'baloa-structure-auditor-seo' ),
            'product'       => __( 'the product', 'baloa-structure-auditor-seo' ),
        ];
        $fields = [
            'url'         => __( 'its web address', 'baloa-structure-auditor-seo' ),
            'name'        => __( 'the name', 'baloa-structure-auditor-seo' ),
            'description' => __( 'the description', 'baloa-structure-auditor-seo' ),
            'telephone'   => __( 'the phone number', 'baloa-structure-auditor-seo' ),
            'address'     => __( 'the postal address', 'baloa-structure-auditor-seo' ),
            'image'       => __( 'the image', 'baloa-structure-auditor-seo' ),
            'logo'        => __( 'the logo', 'baloa-structure-auditor-seo' ),
            'author'      => __( 'the author', 'baloa-structure-auditor-seo' ),
            'headline'    => __( 'the headline', 'baloa-structure-auditor-seo' ),
        ];
        return [
            /* translators: 1: entidad (la persona, tu negocio…), 2: dato (el teléfono, su dirección web…) */
            sprintf( __( 'The search engine profile for %1$s is missing %2$s', 'baloa-structure-auditor-seo' ), $types[ $type ] ?? $type, $fields[ $field ] ?? '«' . $field . '»' ),
            __( 'With complete data it is easier to appear with highlighted information on Google.', 'baloa-structure-auditor-seo' ),
        ];
    }

    private static function get_dynamic_plain_language( string $id ): ?array {
        $crawlers = [
            'crawler_allowed_'  => [ __( '%s can read your site', 'baloa-structure-auditor-seo' ), __( 'That AI tool can read your content, to search or to train models depending on the bot.', 'baloa-structure-auditor-seo' ) ],
            'crawler_blocked_'  => [ __( 'Your site prevents %s from reading your content', 'baloa-structure-auditor-seo' ), __( 'If it is a search bot, that AI will not be able to mention you; if it only trains models, it does not affect your visibility.', 'baloa-structure-auditor-seo' ) ],
            'crawler_unlisted_' => [ __( 'Your site does not say whether %s can read your content', 'baloa-structure-auditor-seo' ), __( 'Without a clear instruction, that AI tool decides on its own.', 'baloa-structure-auditor-seo' ) ],
        ];
        foreach ( $crawlers as $prefix => $texts ) {
            if ( str_starts_with( $id, $prefix ) ) {
                $bot = CheckCatalog::crawler_bot_label( substr( $id, strlen( $prefix ) ) );
                return [ sprintf( $texts[0], $bot ), $texts[1] ];
            }
        }
        $map = self::get_plain_language_map();
        if ( str_starts_with( $id, 'heading_order_' ) && isset( $map['heading_order'] ) ) {
            return $map['heading_order'];
        }
        if ( str_starts_with( $id, 'rec_' ) && isset( $map[ substr( $id, 4 ) ] ) ) {
            return $map[ substr( $id, 4 ) ];
        }
        $lighthouse = [
            'cwv_cat_performance'    => [ __( 'Google gives your page\'s speed a low score', 'baloa-structure-auditor-seo' ), __( 'A slow page makes visitors leave before they see it.', 'baloa-structure-auditor-seo' ) ],
            'cwv_cat_accessibility'  => [ __( 'Your page is hard to use for people with disabilities', 'baloa-structure-auditor-seo' ), __( 'Poorly handled contrast, labels or sizes leave out some of your visitors.', 'baloa-structure-auditor-seo' ) ],
            'cwv_cat_best_practices' => [ __( 'Your page does not follow some of Google\'s technical best practices', 'baloa-structure-auditor-seo' ), __( 'Console errors, badly sized images or outdated libraries reduce quality and security.', 'baloa-structure-auditor-seo' ) ],
            'cwv_cat_seo'            => [ __( 'Google finds basic SEO details to improve', 'baloa-structure-auditor-seo' ), __( 'They are simple adjustments that help Google understand and show your page.', 'baloa-structure-auditor-seo' ) ],
        ];
        if ( isset( $lighthouse[ $id ] ) ) {
            return $lighthouse[ $id ];
        }
        if ( str_starts_with( $id, 'schema_field_' ) ) {
            return self::schema_field_plain( substr( $id, 13 ) );
        }
        $prefixes = [
            'schema_field_'    => [ __( 'Your page\'s search engine profile is missing a recommended item', 'baloa-structure-auditor-seo' ), __( 'With complete data it is easier to appear with highlighted information on Google.', 'baloa-structure-auditor-seo' ) ],
            'schema_complete_' => [ __( 'Your page\'s search engine profile is incomplete', 'baloa-structure-auditor-seo' ), __( 'With complete data it is easier to appear with highlighted information on Google.', 'baloa-structure-auditor-seo' ) ],
            'og_'              => [ __( 'An item of the social media sharing preview is missing', 'baloa-structure-auditor-seo' ), __( 'The shared link looks incomplete and draws less attention.', 'baloa-structure-auditor-seo' ) ],
            'twitter_'         => [ __( 'An item of the X (Twitter) preview is missing', 'baloa-structure-auditor-seo' ), __( 'When the link is shared, part of the title, text or image is missing.', 'baloa-structure-auditor-seo' ) ],
            'claim_'           => [ __( 'There is a claim without a source to back it', 'baloa-structure-auditor-seo' ), __( 'Without a source, readers and AI tools trust this data point less.', 'baloa-structure-auditor-seo' ) ],
        ];
        foreach ( $prefixes as $prefix => $texts ) {
            if ( str_starts_with( $id, $prefix ) || rtrim( $prefix, '_' ) === $id ) {
                return $texts;
            }
        }
        return null;
    }

    /**
     * Título e impacto en lenguaje llano para un check, con respaldo a name/short_definition.
     *
     * @return array{plain_title:string,plain_impact:string}
     */
    public static function get_plain_language( string $id ): array {
        $map = self::get_plain_language_map();
        if ( isset( $map[ $id ] ) ) {
            return [ 'plain_title' => $map[ $id ][0], 'plain_impact' => $map[ $id ][1] ];
        }
        $dynamic = self::get_dynamic_plain_language( $id );
        if ( null !== $dynamic ) {
            return [ 'plain_title' => $dynamic[0], 'plain_impact' => $dynamic[1] ];
        }

        $terms = self::get_terms();
        $term  = $terms[ $id ] ?? self::get_dynamic_term_fallback( $id ) ?? [];

        return [
            'plain_title'  => (string) ( $term['name'] ?? CheckCatalog::display_name( $id ) ),
            'plain_impact' => (string) ( $term['short_definition'] ?? '' ),
        ];
    }

    /**
     * Get details of a single term by ID.
     */
    public static function get_term( string $id ): ?array {
        $terms = self::get_terms();
        if ( isset( $terms[ $id ] ) ) {
            $term = $terms[ $id ];
            $term['id'] = $id;
            return $term + self::get_plain_language( $id );
        }

        return self::get_dynamic_term_fallback( $id );
    }

    /**
     * Resolve dynamic crawler, schema or heading fallback terms.
     */
    private static function resolve_crawler_or_schema_term( string $id ): ?array {
        if ( str_starts_with( $id, 'crawler_allowed_' ) ) {
            $bot = CheckCatalog::crawler_bot_label( substr( $id, 16 ) );
            return [
                'id' => $id,
                'name' => CheckCatalog::display_name( $id ),
                'category' => 'llms',
                'short_definition' => sprintf( __( 'Checks whether the AI crawler "%s" is allowed to index your site.', 'baloa-structure-auditor-seo' ), $bot ),
                'full_definition' => __( 'AI companies separate their bots: search bots decide whether you appear in their answers, and training bots only collect content to train models.', 'baloa-structure-auditor-seo' ),
                'source_name' => 'Robots.txt Specifications',
                'source_url' => 'https://developers.google.com/search/docs/crawling-indexing/robots/intro',
                'why_it_matters' => __( 'AI search bots need to read your site to cite you; training bots (GPTBot, ClaudeBot, Google-Extended) only collect content to train models.', 'baloa-structure-auditor-seo' ),
                'example_good' => "User-agent: *\nAllow: /",
                'example_bad' => sprintf( "User-agent: %s\nDisallow: /", $bot ),
                'recommendation' => __( 'Make sure you do not block this bot in your robots.txt directives.', 'baloa-structure-auditor-seo' )
            ];
        }

        if ( str_starts_with( $id, 'crawler_blocked_' ) ) {
            $label    = CheckCatalog::crawler_bot_label( substr( $id, 16 ) );
            $ua       = trim( (string) strtok( $label, '(' ) );
            $training = in_array( strtolower( $ua ), array_map( 'strtolower', \BaloaStructureAuditorSEO\Free\Analyzers\LLMsChecker::TRAINING_CRAWLERS ), true );
            $sources  = [
                'gptbot'          => [ 'OpenAI: Overview of OpenAI Crawlers', 'https://developers.openai.com/api/docs/bots', 'OAI-SearchBot' ],
                'claudebot'       => [ __( 'Anthropic: Claude\'s crawlers', 'baloa-structure-auditor-seo' ), 'https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler', 'Claude-SearchBot' ],
                'google-extended' => [ __( 'Google Search Central: Google\'s common crawlers', 'baloa-structure-auditor-seo' ), 'https://developers.google.com/search/docs/crawling-indexing/google-common-crawlers', 'Googlebot' ],
                'perplexitybot'   => [ 'Perplexity: Perplexity Crawlers', 'https://docs.perplexity.ai/guides/bots', '' ],
            ];
            $src = $sources[ strtolower( $ua ) ] ?? [ 'RFC 9309: Robots Exclusion Protocol', 'https://www.rfc-editor.org/rfc/rfc9309', '' ];
            return [
                'id'               => $id,
                'name'             => CheckCatalog::display_name( $id ),
                'category'         => 'llms',
                /* translators: %s: AI crawler name. */
                'short_definition' => sprintf( __( 'Checks whether robots.txt blocks the AI crawler "%s".', 'baloa-structure-auditor-seo' ), $label ),
                'full_definition'  => $training
                    ? __( 'It is a training bot: its company states that blocking it only prevents your content from being used to train models and does not affect appearing in its searches.', 'baloa-structure-auditor-seo' )
                    : __( 'According to the company, the bot is used to search, to answer its users or to train models. If it is used to search, blocking it removes you from its answers.', 'baloa-structure-auditor-seo' ),
                'source_name'      => $src[0],
                'source_url'       => $src[1],
                'why_it_matters'   => $training
                    ? __( 'Blocking it only prevents training on your content; it does not affect appearing in its searches.', 'baloa-structure-auditor-seo' )
                    : __( 'If the bot is used to search or answer, blocking it removes you from that AI\'s answers.', 'baloa-structure-auditor-seo' ),
                'example_good'     => ( $training && '' !== $src[2] )
                    ? sprintf( "User-agent: %s\nDisallow: /\n\nUser-agent: %s\nAllow: /", $ua, $src[2] )
                    : sprintf( "User-agent: %s\nAllow: /", $ua ),
                'example_bad'      => ( $training && '' !== $src[2] )
                    ? sprintf( "User-agent: %s\nDisallow: /", $src[2] )
                    : sprintf( "User-agent: %s\nDisallow: /", $ua ),
                'recommendation'   => $training
                    ? __( 'Nothing needs to change if you do not want it to train on your content. To appear in its answers, do not block its search bot.', 'baloa-structure-auditor-seo' )
                    : __( 'If you did not block it on purpose, remove or adjust that User-agent\'s Disallow rule in robots.txt.', 'baloa-structure-auditor-seo' ),
                'data_first'       => true,
            ];
        }

        if ( str_starts_with( $id, 'schema_field_' ) ) {
            $parts = explode( '_', $id );
            $field = end( $parts );
            $is_url = ( $field === 'url' );
            return [
                'id' => $id,
                'name' => sprintf( __( 'Recommended Schema property: %s', 'baloa-structure-auditor-seo' ), $field ),
                'category' => 'schema',
                'short_definition' => $is_url
                    ? __( 'Checks that the Schema entity includes the canonical URL of the analyzed page.', 'baloa-structure-auditor-seo' )
                    : sprintf( __( 'Checks whether your Schema markup block includes the recommended field "%s".', 'baloa-structure-auditor-seo' ), $field ),
                'full_definition' => $is_url
                    ? __( 'The "url" property is the canonical identifier in Schema.org. It links the structured entity to the official, accessible web address.', 'baloa-structure-auditor-seo' )
                    : sprintf( __( 'Schema.org defines recommended fields for each entity type. The "%s" property is recommended to enrich the object\'s context.', 'baloa-structure-auditor-seo' ), $field ),
                'source_name' => 'Schema.org Specifications',
                'source_url' => $is_url ? 'https://schema.org/url' : 'https://schema.org',
                'why_it_matters' => $is_url
                    ? __( 'Without the "url" property, search engines and AIs cannot uniquely link the entity to your website\'s URL.', 'baloa-structure-auditor-seo' )
                    : __( 'Complete schemas significantly increase eligibility for rich results on Google and prevent critical warnings in Search Console.', 'baloa-structure-auditor-seo' ),
                'example_good' => $is_url ? __( '"url": "https://yourdomain.com/page"', 'baloa-structure-auditor-seo' ) : sprintf( __( '"%s": "A valid, descriptive value"', 'baloa-structure-auditor-seo' ), $field ),
                'example_bad' => sprintf( __( '[The "%s" property is completely missing from the JSON-LD object]', 'baloa-structure-auditor-seo' ), $field ),
                'recommendation' => $is_url
                    ? __( 'Add `"url": "https://yourdomain.com/..."` inside the entity\'s JSON-LD block to formally link it to the website.', 'baloa-structure-auditor-seo' )
                    : __( 'Add this property with accurate information to your JSON-LD structured data.', 'baloa-structure-auditor-seo' )
            ];
        }

        if ( str_starts_with( $id, 'heading_order_' ) ) {
            $order_term = self::get_term( 'heading_order' );
            if ( $order_term ) {
                $order_term['name'] .= __( ' (Skip #', 'baloa-structure-auditor-seo' ) . substr( $id, 14 ) . ')';
                return $order_term;
            }
        }

        return null;
    }

    /**
     * Resolve dynamic meta tags, twitter or CWV fallback terms.
     */
    private static function resolve_meta_or_cwv_term( string $id ): ?array {
        if ( str_starts_with( $id, 'og_og_' ) ) {
            $prop_name = str_replace( 'og_og_', 'og:', $id );
            return [
                'id' => $id,
                'name' => sprintf( __( 'Open Graph property: %s', 'baloa-structure-auditor-seo' ), $prop_name ),
                'category' => 'metatags',
                'short_definition' => sprintf( __( 'Checks that the Open Graph meta tag "%s" is present with a valid value.', 'baloa-structure-auditor-seo' ), $prop_name ),
                'full_definition' => sprintf( __( 'The "%s" property is part of the Open Graph protocol, which controls how your page is displayed when shared on Facebook, LinkedIn, WhatsApp and other platforms.', 'baloa-structure-auditor-seo' ), $prop_name ),
                'source_name' => 'Open Graph Protocol',
                'source_url' => 'https://ogp.me/',
                'why_it_matters' => __( 'Each Open Graph property enriches the social preview of your content, improving CTR on social networks.', 'baloa-structure-auditor-seo' ),
                'example_good' => sprintf( __( '<meta property="%s" content="Title optimized for social media">', 'baloa-structure-auditor-seo' ), $prop_name ),
                'example_bad' => sprintf( __( '[The "%s" meta tag is missing from the <head>]', 'baloa-structure-auditor-seo' ), $prop_name ),
                'recommendation' => sprintf( __( 'Add <meta property="%s" content="..."> to the <head> of your page.', 'baloa-structure-auditor-seo' ), $prop_name ),
            ];
        }

        if ( preg_match( '/^twitter_(title|description|image)$/', $id ) ) {
            $prop_name = 'twitter:' . substr( $id, 8 );
            return [
                'id' => $id,
                'name' => sprintf( __( 'X/Twitter tag: %s', 'baloa-structure-auditor-seo' ), $prop_name ),
                'category' => 'metatags',
                'short_definition' => sprintf( __( 'Checks for the "%s" meta tag for Twitter Cards.', 'baloa-structure-auditor-seo' ), $prop_name ),
                'full_definition' => sprintf( __( 'The "%s" tag complements the Twitter Card and lets X/Twitter show an appealing preview of your content.', 'baloa-structure-auditor-seo' ), $prop_name ),
                'source_name' => 'Twitter Developer Docs',
                'source_url' => 'https://developer.twitter.com/en/docs/twitter-for-websites/cards/overview/markup',
                'why_it_matters' => __( 'Each additional Twitter tag enriches the preview and increases clicks from X/Twitter.', 'baloa-structure-auditor-seo' ),
                'example_good' => sprintf( __( '<meta name="%s" content="Title for X/Twitter">', 'baloa-structure-auditor-seo' ), $prop_name ),
                'example_bad' => sprintf( __( '[The "%s" meta tag is missing from the <head>]', 'baloa-structure-auditor-seo' ), $prop_name ),
                'recommendation' => sprintf( __( 'Add <meta name="%s" content="..."> to the <head>.', 'baloa-structure-auditor-seo' ), $prop_name ),
            ];
        }

        if ( str_starts_with( $id, 'cwv_cat_' ) ) {
            $cat_name = ucwords( str_replace( '_', ' ', substr( $id, 8 ) ) );
            return [
                'id' => $id,
                'name' => CheckCatalog::display_name( $id ),
                'category' => 'cwv',
                'short_definition' => sprintf( __( 'Lighthouse audit score in the "%s" category (0-100 scale).', 'baloa-structure-auditor-seo' ), $cat_name ),
                'full_definition' => sprintf( __( 'Google Lighthouse evaluates the page in the "%s" category by analyzing multiple metrics and best practices. A score of 90 or more is excellent.', 'baloa-structure-auditor-seo' ), $cat_name ),
                'source_name' => 'Google Lighthouse Documentation',
                'source_url' => 'https://developer.chrome.com/docs/lighthouse/overview/',
                'why_it_matters' => __( 'Lighthouse is not a ranking signal, but categories below 50 usually point to real speed, accessibility or best-practice problems.', 'baloa-structure-auditor-seo' ),
                'example_good' => sprintf( __( '%s: 95/100 (Excellent)', 'baloa-structure-auditor-seo' ), $cat_name ),
                'example_bad' => sprintf( '%s: 35/100 (Deficiente)', $cat_name ),
                'recommendation' => sprintf( __( 'Review Lighthouse\'s specific recommendations for the "%s" category and apply the suggested improvements.', 'baloa-structure-auditor-seo' ), $cat_name ),
            ];
        }

        return null;
    }

    /**
     * Fallback for dynamic keys (like crawler_allowed_*, schema_field_*, schema_complete_*).
     */
    private static function get_dynamic_term_fallback( string $id ): ?array {
        return self::resolve_crawler_or_schema_term( $id ) ?? self::resolve_meta_or_cwv_term( $id );
    }

    /**
     * Get Bookman data enriched for recommendation generation.
     * Returns only terms that match the given check IDs.
     *
     * @param string[] $check_ids Array of failed check IDs.
     * @return array Matching terms with full recommendation data.
     */
    public static function get_recommendations_for_checks( array $check_ids ): array {
        $result = [];
        foreach ( $check_ids as $id ) {
            $term = self::get_term( $id );
            if ( $term ) {
                $result[ $id ] = $term;
            }
        }
        return $result;
    }
}