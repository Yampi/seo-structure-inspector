<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Services\HistoryService
 * 
 * Manages score history for posts.
 * Stores analysis snapshots in post meta for tracking SEO progress over time.
 *
 * @package SEO_Structure_Inspector
 * @since   2.5.0
 */

namespace BaloaStructureAuditorSEO\Services;

use BaloaStructureAuditorSEO\Core\DTO\AnalysisResult;

if ( ! defined( 'ABSPATH' ) ) exit;

class HistoryService {

	const META_KEY = '_baloa_history';
	const MAX_SNAPSHOTS = 30;

	/**
	 * Save a snapshot of analysis results to post or URL history.
	 *
	 * @param int $post_id Post ID.
	 * @param AnalysisResult $result Analysis result.
	 * @param string $keyword Target keyword.
	 * @return void
	 */
	public static function save_snapshot( int $post_id, AnalysisResult $result, string $keyword = '' ): void {
		if ( $post_id <= 0 ) return;

		$history = self::get_history( $post_id );

		$snapshot = [
			'timestamp'    => time(),
			'global_score' => $result->globalScore,
			'scores'       => self::extract_scores( $result ),
			'strategy'     => $result->strategy,
			'keyword'      => $keyword,
			'issues'       => self::extract_issues_from_dto( $result ),
			'passed'       => self::extract_passed_from_dto( $result ),
		];

		// Add new snapshot to beginning
		array_unshift( $history, $snapshot );

		// Keep only MAX_SNAPSHOTS
		if ( count( $history ) > self::MAX_SNAPSHOTS ) {
			$history = array_slice( $history, 0, self::MAX_SNAPSHOTS );
		}

		update_post_meta( $post_id, self::META_KEY, $history );
	}

	/**
	 * Save a snapshot from array payload (used by Ajax and external URLs).
	 *
	 * @param int $post_id Post ID (optional, 0 if external).
	 * @param string $url Analyzed URL.
	 * @param array $results Analysis results array.
	 * @param string $keyword Target keyword.
	 * @return void
	 */
	public static function save_snapshot_data( int $post_id, string $url, array $results, string $keyword = '' ): void {
		$global_score = isset( $results['global_score'] ) ? (int) $results['global_score'] : ( isset( $results['score'] ) ? (int) $results['score'] : 0 );
		$scores = self::extract_scores_from_array( $results );
		$issues = self::extract_issues_from_array( $results );
		$passed = self::extract_passed_from_array( $results );

		$snapshot = [
			'timestamp'    => time(),
			'global_score' => $global_score,
			'scores'       => $scores,
			'strategy'     => $results['strategy'] ?? 'direct',
			'keyword'      => $keyword ?: ( $results['keyword'] ?? '' ),
			'issues'       => $issues,
			'passed'       => $passed,
		];

		// If post_id > 0, store in post meta
		if ( $post_id > 0 ) {
			$history = self::get_history( $post_id );
			array_unshift( $history, $snapshot );
			if ( count( $history ) > self::MAX_SNAPSHOTS ) {
				$history = array_slice( $history, 0, self::MAX_SNAPSHOTS );
			}
			update_post_meta( $post_id, self::META_KEY, $history );
		}

		// Also persist in URL-based option if URL is provided
		if ( ! empty( $url ) ) {
			$norm = self::normalize_url( $url );
			$opt_key = 'baloa_hist_url_' . md5( $norm );
			$url_hist = get_option( $opt_key, [] );
			if ( ! is_array( $url_hist ) ) {
				$url_hist = [];
			}
			array_unshift( $url_hist, $snapshot );
			if ( count( $url_hist ) > self::MAX_SNAPSHOTS ) {
				$url_hist = array_slice( $url_hist, 0, self::MAX_SNAPSHOTS );
			}
			update_option( $opt_key, $url_hist );
		}
	}

	/**
	 * Get all history snapshots for a post or URL.
	 *
	 * @param int $post_id Post ID.
	 * @param string $url Optional URL fallback.
	 * @return array Array of snapshots ordered by timestamp DESC.
	 */
	public static function get_history( int $post_id, string $url = '' ): array {
		if ( $post_id > 0 ) {
			$history = get_post_meta( $post_id, self::META_KEY, true );
			if ( is_array( $history ) && ! empty( $history ) ) {
				return $history;
			}
		}

		if ( ! empty( $url ) ) {
			$norm = self::normalize_url( $url );
			$opt_key = 'baloa_hist_url_' . md5( $norm );
			$url_hist = get_option( $opt_key, [] );
			if ( is_array( $url_hist ) ) {
				return $url_hist;
			}
		}

		return [];
	}

	/**
	 * Get the latest snapshot for a post or URL.
	 *
	 * @param int $post_id Post ID.
	 * @param string $url Optional URL.
	 * @return array|null Latest snapshot or null if no history.
	 */
	public static function get_latest( int $post_id, string $url = '' ): ?array {
		$history = self::get_history( $post_id, $url );
		if ( empty( $history ) ) {
			return null;
		}
		return $history[0];
	}

	/**
	 * Clear all history for a post and/or URL.
	 *
	 * @param int $post_id Post ID.
	 * @param string $url Optional URL.
	 * @return void
	 */
	public static function clear_history( int $post_id, string $url = '' ): void {
		if ( $post_id > 0 ) {
			delete_post_meta( $post_id, self::META_KEY );
		}
		if ( ! empty( $url ) ) {
			$norm = self::normalize_url( $url );
			delete_option( 'baloa_hist_url_' . md5( $norm ) );
		}
	}

	/**
	 * Computes progress and proof of work comparing baseline (first scan) with latest scan.
	 *
	 * @param int $post_id Post ID.
	 * @param string $url Analyzed URL.
	 * @return array Proof of work summary.
	 */
	public static function get_progress_summary( int $post_id, string $url = '' ): array {
		$history = self::get_history( $post_id, $url );
		if ( empty( $history ) ) {
			return [
				'has_history'    => false,
				'initial_score'  => 0,
				'current_score'  => 0,
				'score_diff'     => 0,
				'initial_date'   => '',
				'current_date'   => '',
				'resolved_items' => [],
				'pending_items'  => [],
			];
		}

		$current = $history[0];
		// Baseline is the oldest recorded snapshot
		$baseline = $history[ count( $history ) - 1 ];

		$initial_score = (int) ( $baseline['global_score'] ?? 0 );
		$current_score = (int) ( $current['global_score'] ?? 0 );
		$score_diff    = $current_score - $initial_score;

		$initial_issues = $baseline['issues'] ?? [];
		$current_issues = $current['issues'] ?? [];
		$current_passed = $current['passed'] ?? [];

		// Resolution ledger from AutoFixService if available
		$resolved_ledger = [];
		if ( class_exists( '\BaloaStructureAuditorSEO\Pro\Services\AutoFixService' ) && ! empty( $url ) ) {
			$resolved_ledger = \BaloaStructureAuditorSEO\Pro\Services\AutoFixService::get_resolution_history( $url );
		}

		$resolved_items = [];
		$current_issue_ids = array_map( [ self::class, 'canonical_check_id' ], array_column( $current_issues, 'id' ) );
		$current_pass_ids  = array_map( [ self::class, 'canonical_check_id' ], (array) $current_passed );

		// 1. Items del análisis inicial que ahora aprueban. Si una revisión ya no se hace o dejó de
		// restar (pasó a info), no está "resuelta": no se cuenta (el informe explica el cambio aparte).
		foreach ( $initial_issues as $init_issue ) {
			$id = $init_issue['id'] ?? '';
			$canonical = self::canonical_check_id( $id );
			if ( ! in_array( $canonical, $current_issue_ids, true ) && ( in_array( $canonical, $current_pass_ids, true ) || isset( $resolved_ledger[ $id ] ) ) ) {
				$method = 'manual';
				$ts = $current['timestamp'] ?? time();
				if ( isset( $resolved_ledger[ $id ] ) ) {
					$method = $resolved_ledger[ $id ]['method'] ?? 'autofix';
					$ts     = $resolved_ledger[ $id ]['timestamp'] ?: $ts;
				}
				$resolved_items[] = [
					'id'        => $id,
					'module'    => $init_issue['module'] ?? 'general',
					'message'   => $init_issue['message'] ?? $id,
					'method'    => $method,
					'timestamp' => $ts,
				];
			}
		}

		// 2. Add any items in resolution ledger not already included
		foreach ( $resolved_ledger as $id => $meta ) {
			// Un Auto-Fix aplicado que la página publicada todavía no refleja sigue pendiente.
			if ( in_array( self::canonical_check_id( (string) $id ), $current_issue_ids, true ) ) {
				continue;
			}
			$already_added = false;
			foreach ( $resolved_items as $ri ) {
				if ( $ri['id'] === $id ) {
					$already_added = true;
					break;
				}
			}
			if ( ! $already_added ) {
				$resolved_items[] = [
					'id'        => $id,
					'module'    => $meta['meta']['module'] ?? 'general',
					'message'   => $meta['meta']['message'] ?? $id,
					'method'    => $meta['method'] ?? 'autofix',
					'timestamp' => $meta['timestamp'] ?? time(),
				];
			}
		}

		// 3. Pending issues (prioritizing autofix)
		$pending_items = $current_issues;
		usort( $pending_items, function( $a, $b ) {
			$af_a = ! empty( $a['supports_autofix'] ) ? 1 : 0;
			$af_b = ! empty( $b['supports_autofix'] ) ? 1 : 0;
			if ( $af_a !== $af_b ) {
				return $af_b <=> $af_a; // autofix first
			}
			$sev_map = [ 'critical' => 3, 'error' => 3, 'warning' => 2, 'info' => 1 ];
			$sa = $sev_map[ $a['severity'] ?? 'info' ] ?? 0;
			$sb = $sev_map[ $b['severity'] ?? 'info' ] ?? 0;
			return $sb <=> $sa;
		} );

		return [
			'has_history'    => count( $history ) > 1 || ! empty( $resolved_items ),
			'initial_score'  => $initial_score,
			'current_score'  => $current_score,
			'score_diff'     => $score_diff,
			'initial_date'   => ! empty( $baseline['timestamp'] ) ? wp_date( 'd/m/Y H:i', (int) $baseline['timestamp'] ) : '',
			'current_date'   => ! empty( $current['timestamp'] ) ? wp_date( 'd/m/Y H:i', (int) $current['timestamp'] ) : '',
			'resolved_items' => $resolved_items,
			'pending_items'  => $pending_items,
			'snapshots_count'=> count( $history ),
		];
	}

	/**
	 * ID comparable entre versiones: los de rastreadores terminaban en "_" hasta la 5.1.3.
	 */
	public static function canonical_check_id( string $id ): string {
		return str_starts_with( $id, 'crawler_' ) ? rtrim( $id, '_' ) : $id;
	}

	/**
	 * Normalize URL for cache and options key.
	 */
	private static function normalize_url( string $url ): string {
		$parts = wp_parse_url( $url );
		$host  = $parts['host'] ?? '';
		$path  = $parts['path'] ?? '';
		if ( str_starts_with( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		return strtolower( rtrim( $host . $path, '/' ) );
	}

	/**
	 * Extract module scores from array.
	 */
	private static function extract_scores_from_array( array $results ): array {
		$scores = [];
		$modules = [ 'html', 'keyword', 'schema', 'readability', 'metatags', 'llms', 'aeo', 'cwv', 'links', 'images', 'eeat', 'geo' ];
		foreach ( $modules as $mod ) {
			if ( isset( $results[$mod]['score'] ) && is_numeric( $results[$mod]['score'] ) ) {
				$scores[$mod] = (int) $results[$mod]['score'];
			} else {
				$scores[$mod] = null;
			}
		}
		return $scores;
	}

	/**
	 * Extract failed checks (issues) from array results.
	 */
	private static function extract_issues_from_array( array $results ): array {
		$issues = [];
		$seen   = [];
		$modules = [ 'html', 'keyword', 'schema', 'readability', 'metatags', 'llms', 'aeo', 'cwv', 'links', 'images', 'eeat', 'geo', 'gsc' ];
		foreach ( $modules as $mod ) {
			if ( empty( $results[$mod]['checks'] ) || ! is_array( $results[$mod]['checks'] ) ) {
				continue;
			}
			foreach ( $results[$mod]['checks'] as $c ) {
				if ( ! is_array( $c ) ) continue;
				$sev = $c['severity'] ?? 'info';
				if ( in_array( $sev, [ 'error', 'critical', 'warning' ], true ) ) {
					$id = (string) ( $c['id'] ?? ( $mod . '_issue' ) );
					if ( isset( $seen[ $id ] ) ) {
						continue;
					}
					$seen[ $id ] = true;
					$issues[] = [
						'id'               => $id,
						'module'           => $mod,
						'severity'         => $sev,
						'message'          => (string) ( $c['message'] ?? ( $c['title'] ?? '' ) ),
						'supports_autofix' => ! empty( $c['supports_autofix'] ),
					];
				}
			}
		}
		return $issues;
	}

	/**
	 * Extract passed check IDs from array results.
	 */
	private static function extract_passed_from_array( array $results ): array {
		$passed = [];
		$modules = [ 'html', 'keyword', 'schema', 'readability', 'metatags', 'llms', 'aeo', 'cwv', 'links', 'images', 'eeat', 'geo', 'gsc' ];
		foreach ( $modules as $mod ) {
			if ( empty( $results[$mod]['checks'] ) || ! is_array( $results[$mod]['checks'] ) ) {
				continue;
			}
			foreach ( $results[$mod]['checks'] as $c ) {
				if ( ! is_array( $c ) ) continue;
				if ( ( $c['severity'] ?? '' ) === 'pass' && ! empty( $c['id'] ) ) {
					$passed[] = (string) $c['id'];
				}
			}
		}
		return array_values( array_unique( $passed ) );
	}

	/**
	 * Extract failed issues from DTO.
	 */
	private static function extract_issues_from_dto( AnalysisResult $result ): array {
		$issues = [];
		$seen   = [];
		$modules = [
			'html'        => $result->html,
			'keyword'     => $result->keyword,
			'eeat'        => $result->eeat,
			'schema'      => $result->schema,
			'readability' => $result->readability,
			'metatags'    => $result->metatags,
			'llms'        => $result->llms,
			'aeo'         => $result->aeo,
			'geo'         => $result->geo,
			'cwv'         => $result->cwv,
			'links'       => $result->links,
			'images'      => $result->images,
			'gsc'         => $result->gsc,
		];
		foreach ( $modules as $mod => $mr ) {
			if ( ! $mr || empty( $mr->checks ) ) continue;
			foreach ( $mr->checks as $c ) {
				$sev = $c['severity'] ?? 'info';
				if ( in_array( $sev, [ 'error', 'critical', 'warning' ], true ) ) {
					$id = (string) ( $c['id'] ?? ( $mod . '_issue' ) );
					if ( isset( $seen[ $id ] ) ) {
						continue;
					}
					$seen[ $id ] = true;
					$issues[] = [
						'id'               => $id,
						'module'           => $mod,
						'severity'         => $sev,
						'message'          => (string) ( $c['message'] ?? '' ),
						'supports_autofix' => ! empty( $c['supports_autofix'] ),
					];
				}
			}
		}
		return $issues;
	}

	/**
	 * Extract passed checks from DTO.
	 */
	private static function extract_passed_from_dto( AnalysisResult $result ): array {
		$passed = [];
		$modules = [
			'html'        => $result->html,
			'keyword'     => $result->keyword,
			'eeat'        => $result->eeat,
			'schema'      => $result->schema,
			'readability' => $result->readability,
			'metatags'    => $result->metatags,
			'llms'        => $result->llms,
			'aeo'         => $result->aeo,
			'geo'         => $result->geo,
			'cwv'         => $result->cwv,
			'links'       => $result->links,
			'images'      => $result->images,
			'gsc'         => $result->gsc,
		];
		foreach ( $modules as $mod => $mr ) {
			if ( ! $mr || empty( $mr->checks ) ) continue;
			foreach ( $mr->checks as $c ) {
				if ( ( $c['severity'] ?? '' ) === 'pass' && ! empty( $c['id'] ) ) {
					$passed[] = (string) $c['id'];
				}
			}
		}
		return array_values( array_unique( $passed ) );
	}

	/**
	 * Extract scores from AnalysisResult.
	 *
	 * @param AnalysisResult $result Analysis result.
	 * @return array Scores array.
	 */
	private static function extract_scores( AnalysisResult $result ): array {
		$scores = [];
		$modules = [
			'html'        => $result->html,
			'keyword'     => $result->keyword,
			'eeat'        => $result->eeat,
			'schema'      => $result->schema,
			'readability' => $result->readability,
			'metatags'    => $result->metatags,
			'llms'        => $result->llms,
			'aeo'         => $result->aeo,
			'geo'         => $result->geo,
			'cwv'         => $result->cwv,
			'links'       => $result->links,
			'images'      => $result->images,
			'gsc'         => $result->gsc,
		];

		foreach ( $modules as $name => $module ) {
			if ( $module !== null && ! $module->skipped && $module->error === null ) {
				$scores[ $name ] = $module->score;
			} else {
				$scores[ $name ] = null;
			}
		}

		return $scores;
	}
}
