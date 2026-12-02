<?php

namespace App\Support;

enum DirectorySection: string
{
    case Branches = 'branches';
    case Courses = 'courses';
    case Districts = 'districts';
    case Upazilas = 'upazilas';

    public function nameField(): string
    {
        return $this === self::Courses ? 'title' : 'name';
    }

    public function photoSection(): ?PortalSection
    {
        return match ($this) {
            self::Branches => PortalSection::BranchPhoto,
            self::Courses => PortalSection::CoursePhoto,
            default => null,
        };
    }
}
