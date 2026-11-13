<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

if ( ! defined( 'ABSPATH' ) ) exit;

class JsonLdExtractor {

    public static function extract_from_dom( \DOMDocument $dom ): array {
        $xpath   = new \DOMXPath( $dom );
        $scripts = $xpath->query( '//script[@type="application/ld+json"]' );
        $items   = [];
        foreach ( $scripts as $script ) {
            $decoded = json_decode( trim( $script->textContent ), true );
            if ( $decoded ) {
                $items[] = $decoded;
            }
        }
        return $items;
    }

    public static function normalize_type( mixed $type ): string {
        return is_array( $type ) ? ( $type[0] ?? '' ) : (string) $type;
    }

    /** LocalBusiness y sus subtipos habituales de schema.org. Fuente única para GEO, E-E-A-T y AutoFix. */
    public const LOCAL_BUSINESS_TYPES = [
        'LocalBusiness', 'AnimalShelter', 'ArchiveOrganization', 'AutomotiveBusiness', 'ChildCare', 'Dentist',
        'DryCleaningOrLaundry', 'EmergencyService', 'EmploymentAgency', 'EntertainmentBusiness', 'FinancialService',
        'FoodEstablishment', 'GovernmentOffice', 'HealthAndBeautyBusiness', 'HomeAndConstructionBusiness', 'InternetCafe',
        'LegalService', 'Library', 'LodgingBusiness', 'MedicalBusiness', 'ProfessionalService', 'RadioStation',
        'RealEstateAgent', 'RecyclingCenter', 'SelfStorage', 'ShoppingCenter', 'SportsActivityLocation', 'Store',
        'TelevisionStation', 'TouristInformationCenter', 'TravelAgency',
        // Subtipos frecuentes de los anteriores.
        'AccountingService', 'AutomatedTeller', 'BankOrCreditUnion', 'InsuranceAgency', 'Attorney', 'Notary',
        'Physician', 'MedicalClinic', 'Pharmacy', 'Optician', 'Hospital', 'Restaurant', 'CafeOrCoffeeShop',
        'Hotel', 'AutoDealer', 'AutoRepair', 'Electrician', 'Plumber', 'GeneralContractor', 'HVACBusiness',
        'BeautySalon', 'DaySpa', 'HairSalon', 'ClothingStore', 'ElectronicsStore', 'GroceryStore',
    ];

    /** Organization y sus subtipos que no son LocalBusiness. */
    public const ORGANIZATION_TYPES = [
        'Organization', 'Airline', 'Consortium', 'Cooperative', 'Corporation', 'EducationalOrganization',
        'FundingScheme', 'GovernmentOrganization', 'LibrarySystem', 'MedicalOrganization', 'NGO',
        'NewsMediaOrganization', 'OnlineBusiness', 'OnlineStore', 'PerformingGroup', 'PoliticalParty', 'Project',
        'ResearchOrganization', 'SearchRescueOrganization', 'SportsOrganization', 'WorkersUnion',
        'CollegeOrUniversity', 'School', 'HighSchool', 'MiddleSchool', 'ElementarySchool', 'Preschool',
    ];

    /** ¿Alguno de los @type es LocalBusiness o un subtipo? */
    public static function is_local_business( mixed $type ): bool {
        foreach ( self::types( $type ) as $t ) {
            if ( in_array( $t, self::LOCAL_BUSINESS_TYPES, true ) || str_contains( $t, 'LocalBusiness' ) ) {
                return true;
            }
        }
        return false;
    }

    /** ¿Alguno de los @type es Organization o un subtipo (LocalBusiness incluido)? */
    public static function is_organization( mixed $type ): bool {
        return self::is_local_business( $type ) || [] !== array_intersect( self::types( $type ), self::ORGANIZATION_TYPES );
    }

    /**
     * Normaliza un valor @type (string o lista) a una lista de strings no vacíos.
     *
     * @return string[]
     */
    public static function types( mixed $type ): array {
        $list = is_array( $type ) ? $type : [ $type ];
        $out  = [];
        foreach ( $list as $t ) {
            if ( is_string( $t ) && '' !== trim( $t ) ) {
                $out[] = trim( $t );
            }
        }
        return $out;
    }
}
