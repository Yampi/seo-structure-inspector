<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\DTO\AnalysisResult
 * 
 * DTO for the complete analysis result.
 * Aggregates all module results with metadata.
 */

namespace BaloaStructureAuditorSEO\Core\DTO;

use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) exit;

class AnalysisResult {

	public string $url;
	public int $globalScore;
	public ?AnalyzerResult $html;
	public ?AnalyzerResult $keyword;
	public ?AnalyzerResult $eeat;
	public ?AnalyzerResult $schema;
	public ?AnalyzerResult $readability;
	public ?AnalyzerResult $metatags;
	public ?AnalyzerResult $llms;
	public ?AnalyzerResult $aeo;
	public ?AnalyzerResult $geo;
	public ?AnalyzerResult $cwv;
	public ?AnalyzerResult $cwvMobile;
	public ?AnalyzerResult $cwvDesktop;
	public ?AnalyzerResult $links;
	public ?AnalyzerResult $images;
	public string $strategy;
	public int $analyzedAt;
	/** Indexación confirmada por Google Search Console (Pro). Null si no hay datos. */
	public ?AnalyzerResult $gsc;

	public function __construct(
		string $url,
		int $globalScore,
		?AnalyzerResult $html,
		?AnalyzerResult $keyword,
		?AnalyzerResult $eeat,
		?AnalyzerResult $schema,
		?AnalyzerResult $readability,
		?AnalyzerResult $metatags,
		?AnalyzerResult $llms,
		?AnalyzerResult $aeo,
		?AnalyzerResult $geo,
		?AnalyzerResult $cwv,
		?AnalyzerResult $cwvMobile,
		?AnalyzerResult $cwvDesktop,
		?AnalyzerResult $links,
		?AnalyzerResult $images,
		string $strategy,
		int $analyzedAt,
		?AnalyzerResult $gsc = null
	) {
		$this->url         = $url;
		$this->globalScore = $globalScore;
		$this->html        = $html;
		$this->keyword     = $keyword;
		$this->eeat        = $eeat;
		$this->schema      = $schema;
		$this->readability = $readability;
		$this->metatags    = $metatags;
		$this->llms        = $llms;
		$this->aeo         = $aeo;
		$this->geo         = $geo;
		$this->cwv         = $cwv;
		$this->cwvMobile   = $cwvMobile;
		$this->cwvDesktop  = $cwvDesktop;
		$this->links       = $links;
		$this->images      = $images;
		$this->strategy    = $strategy;
		$this->analyzedAt = $analyzedAt;
		$this->gsc        = $gsc;
	}

    /**
     * Convert to array for compatibility with existing JS frontend.
     *
     * @return array
     */
    public function toArray(): array {
        $result = [
            'url'         => $this->url,
            'global_score' => $this->globalScore,
            'strategy'    => $this->strategy,
            'analyzed_at' => $this->analyzedAt,
        ];

        // Add module results (only if not null)
		if ( $this->html !== null ) {
			$result['html'] = $this->html->toArray();
		}
		if ( $this->keyword !== null ) {
			$result['keyword'] = $this->keyword->toArray();
		}
		if ( $this->eeat !== null ) {
			$result['eeat'] = $this->eeat->toArray();
		}
        if ( $this->schema !== null ) {
            $result['schema'] = $this->schema->toArray();
        }
        if ( $this->readability !== null ) {
            $result['readability'] = $this->readability->toArray();
        }
        if ( $this->metatags !== null ) {
            $result['metatags'] = $this->metatags->toArray();
        }
        if ( $this->llms !== null ) {
            $result['llms'] = $this->llms->toArray();
        }
        if ( $this->aeo !== null ) {
            $result['aeo'] = $this->aeo->toArray();
        }
        if ( $this->geo !== null ) {
            $result['geo'] = $this->geo->toArray();
        }
        if ( $this->cwv !== null ) {
            $result['cwv'] = $this->cwv->toArray();
        }
        if ( $this->cwvMobile !== null ) {
            $result['cwv_mobile'] = $this->cwvMobile->toArray();
        }
        if ( $this->cwvDesktop !== null ) {
            $result['cwv_desktop'] = $this->cwvDesktop->toArray();
        }
        if ( $this->links !== null ) {
            $result['links'] = $this->links->toArray();
        }
        if ( $this->images !== null ) {
            $result['images'] = $this->images->toArray();
        }
        if ( $this->gsc !== null ) {
            $result['gsc'] = $this->gsc->toArray();
        }

        return $result;
    }

    /**
     * Create AnalysisResult from array (for reconstruction from transients/post meta).
     *
     * @param array $data
     * @return self
     */
    public static function fromArray( array $data ): self {
		return new self(
			url:         $data['url'] ?? '',
			globalScore: $data['global_score'] ?? 0,
			html:        isset( $data['html'] ) ? AnalyzerResult::fromArray( $data['html'] ) : null,
			keyword:     isset( $data['keyword'] ) ? AnalyzerResult::fromArray( $data['keyword'] ) : null,
			eeat:        isset( $data['eeat'] ) ? AnalyzerResult::fromArray( $data['eeat'] ) : null,
            schema:      isset( $data['schema'] ) ? AnalyzerResult::fromArray( $data['schema'] ) : null,
            readability: isset( $data['readability'] ) ? AnalyzerResult::fromArray( $data['readability'] ) : null,
            metatags:    isset( $data['metatags'] ) ? AnalyzerResult::fromArray( $data['metatags'] ) : null,
            llms:        isset( $data['llms'] ) ? AnalyzerResult::fromArray( $data['llms'] ) : null,
            aeo:         isset( $data['aeo'] ) ? AnalyzerResult::fromArray( $data['aeo'] ) : null,
            geo:         isset( $data['geo'] ) ? AnalyzerResult::fromArray( $data['geo'] ) : null,
            cwv:         isset( $data['cwv'] ) ? AnalyzerResult::fromArray( $data['cwv'] ) : null,
            cwvMobile:   isset( $data['cwv_mobile'] ) ? AnalyzerResult::fromArray( $data['cwv_mobile'] ) : null,
            cwvDesktop:  isset( $data['cwv_desktop'] ) ? AnalyzerResult::fromArray( $data['cwv_desktop'] ) : null,
            links:       isset( $data['links'] ) ? AnalyzerResult::fromArray( $data['links'] ) : null,
            images:      isset( $data['images'] ) ? AnalyzerResult::fromArray( $data['images'] ) : null,
            strategy:    $data['strategy'] ?? 'direct',
            analyzedAt:  $data['analyzed_at'] ?? time(),
            gsc:         isset( $data['gsc'] ) ? AnalyzerResult::fromArray( $data['gsc'] ) : null,
        );
    }
}
