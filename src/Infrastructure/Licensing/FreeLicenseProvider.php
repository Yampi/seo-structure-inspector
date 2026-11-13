<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Infrastructure\Licensing\FreeLicenseProvider
 *
 * Default license provider for the free plugin. Always reports Free status.
 * The PRO add-on overrides this via the `baloa_structure_auditor_seo_license_provider` filter.
 */

namespace BaloaStructureAuditorSEO\Infrastructure\Licensing;

use BaloaStructureAuditorSEO\Core\Contracts\LicenseProviderInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

class FreeLicenseProvider implements LicenseProviderInterface {

	public function is_premium(): bool {
		return false;
	}

	public function has_feature( string $feature_id ): bool {
		return false;
	}

	public function get_license_status(): array {
		return [
			'active'      => false,
			'license_key' => '',
			'type'        => 'Free',
			'expires'     => '',
			'provider'    => 'free',
		];
	}
}
