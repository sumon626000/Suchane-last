<?php

namespace App\Support;

enum PortalSection: string
{
    case About = 'about';
    case Services = 'services';
    case Notices = 'notices';
    case Downloads = 'downloads';
    case Policies = 'policies';
    case InformationOfficers = 'information-officers';
    case InformationForms = 'information-forms';
    case InformationRights = 'information-rights';
    case Laws = 'laws';
    case Regulations = 'regulations';
    case Gallery = 'gallery';
    case Partners = 'partners';
    case Research = 'research';
    case Charter = 'citizens-charter';
    case CertificateIssuance = 'certificate-issuance';
    case CertificateVerification = 'certificate-information';
    case Contact = 'contact';
    case Faq = 'faq';
    case Privacy = 'privacy';
    case Terms = 'terms';
    case Management = 'management';
    case Showcase = 'certificate-showcase';
    case Banner = 'banners';
    case HomeFeature = 'home-features';
    case HomepageLogo = 'homepage-logos';
    case Branding = 'branding';
    case CoursePhoto = 'course-photo';
    case BranchPhoto = 'branch-photo';

    /** @return list<string> */
    public static function publicPaths(): array
    {
        return array_values(array_map(
            fn (self $section): string => $section->value,
            array_filter(self::cases(), fn (self $section): bool => ! in_array($section, [self::Banner, self::HomeFeature, self::HomepageLogo, self::Branding, self::CoursePhoto, self::BranchPhoto], true)),
        ));
    }

    public function imageOnly(): bool
    {
        return in_array($this, [self::Banner, self::HomeFeature, self::HomepageLogo, self::Branding, self::Management, self::Gallery, self::Showcase, self::CoursePhoto, self::BranchPhoto], true);
    }

    /** @return list<string> */
    public function bilingualDetails(): array
    {
        return match ($this) {
            self::Management => ['role', 'organization'],
            self::Charter => ['service_documents', 'service_fees', 'service_timing', 'service_contact'],
            default => [],
        };
    }
}
