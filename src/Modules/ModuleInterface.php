<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules;

use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Interface ModuleInterface
 *
 * Master contract for all self-contained modules within Vertical Slice Architecture.
 */
interface ModuleInterface {

    /**
     * Unique module identifier (e.g. 'seo_structure', 'resumen', 'schema').
     */
    public function get_id(): string;

    /**
     * Human-readable module title/label.
     */
    public function get_label(): string;

    /**
     * Brief module description.
     */
    public function get_description(): string;

    /**
     * Tab/view rendering priority order (lower numbers rendered first).
     */
    public function get_order(): int;

    /**
     * Check if module is currently enabled.
     */
    public function is_enabled(): bool;

    /**
     * Get the Analyzer instance or class string associated with this module, if any.
     *
     * @return AnalyzerInterface|string|null
     */
    public function get_analyzer(): AnalyzerInterface|string|null;

    /**
     * Boot/register WP hooks, AJAX handlers, and actions for this module.
     */
    public function boot(): void;

    /**
     * Render the admin view template for this module.
     *
     * @param array<string, mixed> $data View context data.
     */
    public function render_view( array $data = [] ): void;

    /**
     * Enqueue JS scripts and CSS stylesheets specific to this module.
     */
    public function enqueue_assets(): void;
}
