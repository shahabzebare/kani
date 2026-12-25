<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * What a column of an uploaded file can hold. The text is sis.upload.field.{value}, and in every language it is also
 * recognised as the title of the column.
 */
enum UploadField: string
{
    case StudentNumber = 'student_number';
    case StaffNumber = 'staff_number';
    case Username = 'username';
    case FullName = 'full_name';
    case GivenName = 'given_name';
    case FatherName = 'father_name';
    case GrandfatherName = 'grandfather_name';
    case FamilyName = 'family_name';
    case FullNameLatin = 'full_name_latin';
    case GivenNameLatin = 'given_name_latin';
    case FatherNameLatin = 'father_name_latin';
    case GrandfatherNameLatin = 'grandfather_name_latin';
    case FamilyNameLatin = 'family_name_latin';
    case Email = 'email';
    case Phone = 'phone';
    case Unit = 'unit';

    /**
     * Without one of these nobody knows who a row is about.
     *
     * @return list<self>
     */
    public static function identifying(): array
    {
        return [self::StudentNumber, self::StaffNumber, self::Username];
    }

    /**
     * @return list<self> the columns of the empty file to fill in
     */
    public static function template(): array
    {
        return [
            self::StudentNumber, self::StaffNumber, self::GivenName, self::FatherName, self::GrandfatherName, self::FamilyName,
            self::Email, self::Phone, self::Unit,
        ];
    }

    /**
     * Other titles that real files use, besides our own words for it.
     *
     * @return list<string>
     */
    public function titles(): array
    {
        return match ($this) {
            self::StudentNumber => [
                'student id', 'student no', 'student code', 'idnumber', 'id number', 'university id', 'university number', 'academic number', 'registration number',
                'الرقم الجامعي', 'رقم الطالب', 'رقم القيد', 'كود الطالب',
                'ژمارەی قوتابی', 'ژمارەی خوێندکار', 'کۆدی قوتابی', 'کۆدی خوێندکار', 'ژمارەی زانکۆیی',
                'ژمارا قوتابی', 'ژمارا خواندکاری', 'کۆدێ قوتابی', 'کۆدێ خواندکاری', 'hejmara xwendekar', 'koda xwendekar',
            ],
            self::StaffNumber => [
                'staff id', 'staff no', 'employee number', 'employee id', 'employee no', 'الرقم الوظيفي', 'رقم الموظف',
                'ژمارەی فەرمانبەر', 'ژمارەی کارمەند', 'کۆدی فەرمانبەر', 'ژمارا فەرمانبەری', 'ژمارا کارمەندی', 'hejmara karmend',
            ],
            self::Username => ['user name', 'login', 'login name', 'اسم المستخدم', 'ناوی بەکارهێنەر', 'ناڤێ بکارئینەری', 'navê bikarhêner'],
            self::FullName => [
                'name', 'student name', 'full student name', 'الاسم', 'اسم الطالب', 'الاسم الكامل', 'الاسم الثلاثي', 'الاسم الرباعي', 'الاسم الرباعي واللقب', 'الاسم الثلاثي واللقب',
                'ناو', 'ناوی تەواو', 'ناوی سیانی', 'ناوی چواری', 'ناوی قوتابی', 'ناوی خوێندکار',
                'ناڤ', 'ناڤێ تەمام', 'ناڤێ سیانی', 'ناڤێ چواری', 'ناڤێ قوتابی', 'ناڤێ خواندکاری', 'nav', 'navê tam', 'navê xwendekar',
            ],
            self::GivenName => ['first name', 'forename', 'الاسم الاول', 'ناوی یەکەم', 'ناڤێ ئێکێ', 'navê yekem'],
            self::FatherName => ['father', 'fathers name', 'middle name', 'second name', 'اسم الاب', 'الاسم الثاني', 'ناوی باوک', 'ناوی دووەم', 'ناڤێ بابی', 'navê bav'],
            self::GrandfatherName => ['grandfather', 'grandfathers name', 'third name', 'اسم الجد', 'الاسم الثالث', 'ناوی باپیر', 'ناوی سێیەم', 'ناڤێ باپیری', 'navê bapîr'],
            self::FamilyName => ['last name', 'surname', 'اللقب', 'لقب', 'اسم العائلة', 'الكنية', 'نازناو', 'ناوی خێزان', 'نازناڤ', 'ناڤێ خێزانێ', 'paşnav'],
            self::FullNameLatin => ['name en', 'name english', 'english name', 'name in english', 'full name english', 'full name en', 'الاسم بالانجليزي', 'الاسم بالانكليزي', 'الاسم بالانكليزية', 'ناوی ئینگلیزی', 'ناو بە ئینگلیزی', 'ناڤێ ئنگلیزی', 'ناڤ ب ئنگلیزی'],
            self::GivenNameLatin => ['first name en', 'first name english', 'first name latin', 'given name en', 'given name english'],
            self::FatherNameLatin => ['father name en', 'father name english'],
            self::GrandfatherNameLatin => ['grandfather name en', 'grandfather name english'],
            self::FamilyNameLatin => ['last name en', 'last name english', 'last name latin', 'family name en', 'family name english'],
            self::Email => ['mail', 'email address', 'البريد الالكتروني', 'الايميل', 'ايميل', 'ئیمەیل', 'ئیمێل', 'پۆستی ئەلیکترۆنی', 'e-peyam'],
            self::Phone => [
                'phone number', 'phone1', 'phone 1', 'mobile', 'mobile number', 'mobile no', 'telephone', 'رقم الهاتف', 'الهاتف', 'رقم الموبايل', 'الموبايل', 'موبايل',
                'ژمارەی مۆبایل', 'مۆبایل', 'ژمارەی تەلەفۆن', 'تەلەفۆن', 'ژمارا مۆبایلێ', 'ژمارا تەلەفۆنێ', 'telefon', 'hejmara telefonê',
            ],
            // Not the college. A list often has both, and the department says more.
            self::Unit => [
                'department', 'dept', 'department code', 'department name', 'unit code', 'home org unit code', 'القسم', 'قسم', 'اسم القسم', 'رمز القسم',
                'بەش', 'بەشی زانستی', 'کۆدی بەش', 'پشک', 'پشکا زانستی', 'beş',
            ],
        };
    }
}
