<?php

if (!function_exists('getPreviousAcademicYear')) {
    
    function getPreviousAcademicYear($academicYear) {

        if (empty($academicYear)) {
            return null;
        }

        // Expected format: 2023-2024
        if (!preg_match('/^(\d{4})-(\d{4})$/', $academicYear, $matches)) {
            return null;
        }

        $startYear = (int) $matches[1];
        $endYear   = (int) $matches[2];

        // Validate the academic year
        if ($endYear !== $startYear + 1) {
            return null;
        }

        return ($startYear - 1) . '-' . ($endYear - 1);


          $student = Sstudent::findOrFail($studentId);
            $school = $student->school()->first();

            $getTerms = School::with([
                'getTerms' => function ($query) {
                    $query->select('id', 'school_id', 'academic_year', 'term_name');
                }
            ])->select('id','school_name','school_code','school_principal','school_email','city','state','district','region')
            ->where('id', $school->id)
            ->first()
            ->toArray();
            
    }
}