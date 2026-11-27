<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\AnalyzerRegistry
 * 
 * Central registry for dynamically registering and fetching SEO analyzers.
 * Ensures strict compliance with the Open/Closed Principle (OCP).
 */

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

class AnalyzerRegistry {

    /**
     * Map of analyzer keys to their instances or class names.
     *
     * @var array<string, AnalyzerInterface|string>
     */
    private static array $analyzers = [];

    /**
     * Register an analyzer.
     *
     * @param string $key   Unique identifier for the analyzer.
     * @param string|AnalyzerInterface $class Fully qualified class name or an instance.
     * @return void
     */
    public static function register( string $key, string|AnalyzerInterface $class ): void {
        if ( is_string( $class ) ) {
            if ( ! class_exists( $class ) ) {
                return;
            }

            if ( is_subclass_of( $class, AnalyzerInterface::class ) ) {
                self::$analyzers[ $key ] = $class;
            } else {
                Logger::error( sprintf( 'Class %s must implement AnalyzerInterface to be registered.', $class ) );
            }
        } elseif ( $class instanceof AnalyzerInterface ) {
            // If an instance is provided, use its intrinsic ID
            self::$analyzers[ $class->id() ] = $class;
        }
    }

    /**
     * Check whether an analyzer is registered under the given key.
     *
     * @param string $key
     * @return bool
     */
    public static function has( string $key ): bool {
        return isset( self::$analyzers[ $key ] );
    }

    /**
     * Retrieve all registered analyzers.
     *
     * @return array<string, AnalyzerInterface|string> Array of registered analyzers.
     */
    public static function get_all(): array {
        return self::$analyzers;
    }

    /**
     * Retrieve an instance of an analyzer by key.
     *
     * @param string $key
     * @return AnalyzerInterface|null
     */
    public static function get( string $key ): ?AnalyzerInterface {
        if ( ! isset( self::$analyzers[ $key ] ) ) {
            return null;
        }

        $analyzer = self::$analyzers[ $key ];
        
        if ( is_string( $analyzer ) ) {
            // Lazy instantiate
            self::$analyzers[ $key ] = new $analyzer();
            return self::$analyzers[ $key ];
        }

        return $analyzer;
    }
}