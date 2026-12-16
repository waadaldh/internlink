<?php
namespace InternLink\PL\Api;

use InternLink\Entities\User;
use InternLink\Entities\Student;
use InternLink\Entities\Opportunity;
use InternLink\Entities\Application;

/** Rebuilds the shared Business Entities from the JSON data sent by the Business tier. */
class Mapper
{
    public static function user(array $d): User
    {
        if (($d['role'] ?? '') === 'student' && isset($d['studentNumber'])) {
            return self::student($d);
        }
        return new User($d['userId'], $d['name'], $d['email'], '', $d['role']);
    }

    public static function student(array $d): Student
    {
        return new Student($d['userId'], $d['name'], $d['email'], '',
                           $d['studentNumber'], $d['major'], (float) $d['gpa']);
    }

    public static function opportunity(array $d): Opportunity
    {
        $o = new Opportunity($d['opportunityId'], $d['companyId'], $d['position'],
                             $d['city'], (float) $d['minGpa'], $d['deadline']);
        $o->companyName = $d['companyName'] ?? '';
        $o->applicationsCount = (int) ($d['applicationsCount'] ?? 0);
        $o->isOpen = (bool) ($d['isOpen'] ?? true);
        return $o;
    }

    public static function application(array $d): Application
    {
        $a = new Application($d['applicationId'], $d['opportunityId'], $d['studentId'],
                             $d['cvFile'], $d['note'], $d['status']);
        foreach (['companyNote', 'appliedAt', 'companyId', 'position', 'companyName',
                  'studentName', 'major', 'gpa'] as $field) {
            if (array_key_exists($field, $d) && $d[$field] !== null) {
                $a->$field = $field === 'gpa' ? (float) $d[$field] : $d[$field];
            }
        }
        if (array_key_exists('companyNote', $d)) {
            $a->companyNote = $d['companyNote'];
        }
        return $a;
    }

    /** Apply one of the functions above to a list. */
    public static function list(array $rows, string $type): array
    {
        return array_map([self::class, $type], $rows);
    }
}
