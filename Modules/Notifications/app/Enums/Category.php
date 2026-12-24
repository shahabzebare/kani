<?php

declare(strict_types=1);

namespace Modules\Notifications\Enums;

/**
 * The rows of the preferences page, in this order.
 */
enum Category: string
{
    case Account = 'account';
    case Courses = 'courses';
    case Announcements = 'announcements';
    case Discussions = 'discussions';
    case Assignments = 'assignments';
    case Deadlines = 'deadlines';
    case Exams = 'exams';
    case Grades = 'grades';
    case Administration = 'administration';
}
