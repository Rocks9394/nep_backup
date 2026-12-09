<?php

namespace App\Http\Controllers\NativeApi;

use App\Models\Sstudent;
use App\Helpers\SwitchUser;
use App\Http\Controllers\Controller;
use App\Models\TermMaster;
use App\Traits\ReportHelperTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PDF;

class ReportController extends Controller
{
    use ReportHelperTrait;

    private function resolveTermId(int $schoolId, mixed $rawTermId): array
    {
        $normalized = is_string($rawTermId) ? trim($rawTermId) : $rawTermId;

        if ($normalized === null || $normalized === '' || strtolower((string) $normalized) === 'null') {
            $activeTermId = $this->getTermId($schoolId);
            if ($activeTermId === null || $activeTermId === '') {
                return [null, 'Fitness report data not available for the selected term.'];
            }

            return [(int) $activeTermId, null];
        }

        if (!ctype_digit((string) $normalized) || (int) $normalized <= 0) {
            return [false, 'Selected term not found.'];
        }

        $termId = (int) $normalized;
        $exists = TermMaster::where('school_id', $schoolId)
            ->where('id', $termId)
            ->exists();

        if (!$exists) {
            return [false, 'Selected term not found.'];
        }

        return [$termId, null];
    }

    private function resolveAuthorizedStudentId(Request $request, bool $allowTrainer): array
    {
        $studentUser = Auth::guard('student-api')->user();
        if ($studentUser && $studentUser->tokenCan('student')) {
            return ['ok', (int) $studentUser->id, null];
        }

        $trainerUser = Auth::guard('user-api')->user();
        if ($trainerUser && $trainerUser->tokenCan('trainer')) {
            if (!$allowTrainer) {
                return ['forbidden', null, 'Trainers are not allowed to download student reports.'];
            }

            $requestedStudentId = $request->query('student_id');
            if (!ctype_digit((string) $requestedStudentId) || (int) $requestedStudentId <= 0) {
                return ['bad_request', null, 'Valid student_id is required.'];
            }

            $targetStudentId = (int) $requestedStudentId;
            $studentSchoolId = DB::table('students')->where('id', $targetStudentId)->value('school_id');
            if (!$studentSchoolId) {
                return ['not_found', null, 'Student record not found.'];
            }

            $isAssignedSchool = DB::table('school_trainers')
                ->where('trainer_id', $trainerUser->id)
                ->where('school_id', $studentSchoolId)
                ->where('status', 1)
                ->exists();

            if (!$isAssignedSchool) {
                return ['forbidden', null, 'You are not authorized to view this student report.'];
            }

            return ['ok', $targetStudentId, null];
        }

        return ['unauthenticated', null, 'Unauthenticated.'];
    }

    private function buildReportPayload(int $baseStudentId, mixed $rawTermId, string $format): array
    {
        $studentsData = $this->getStudentData($baseStudentId);
        if (!$studentsData) {
            return ['status' => 'student_not_found', 'message' => 'Student record not found.'];
        }

        [$selectedTermId, $termError] = $this->resolveTermId((int) $studentsData->schools_id, $rawTermId);
        if ($selectedTermId === false) {
            return ['status' => 'term_not_found', 'message' => $termError];
        }
        if ($selectedTermId === null) {
            return ['status' => 'no_term', 'message' => $termError];
        }

        $switchedUserId = SwitchUser::switchuser($studentsData->student_id, $selectedTermId);
        if (!$switchedUserId) {
            return [
                'status' => 'not_in_session',
                'message' => 'This student is not present in this session, so data is not available.',
            ];
        }

        $targetStudentId = (int) $switchedUserId;
        if ($targetStudentId !== (int) $studentsData->student_id) {
            $studentsData = $this->getStudentData($targetStudentId);
            if (!$studentsData) {
                return [
                    'status' => 'not_in_session',
                    'message' => 'This student is not present in this session, so data is not available.',
                ];
            }
        }

        $termIds = $this->getCurrentAndPreviousTermIds((int) $studentsData->schools_id, $selectedTermId);
        $currentTermId = $termIds[0] ?? null;
        $previousTermId = $termIds[1] ?? null;

        $dob = !empty($studentsData->dob) ? Carbon::parse($studentsData->dob) : null;
        $studentAge = $dob ? $dob->age : 0;
        $genderLower = strtolower((string) ($studentsData->gender ?? ''));
        $studentGender = $genderLower === 'male' ? 'Boys' : 'Girls';
        $ageGender = $studentAge . ($genderLower !== '' ? substr($genderLower, 0, 1) : 'm');

        $reportData = $this->getReportData($targetStudentId, $termIds);
        $academicYear = DB::table('term_masters')->where('id', $currentTermId)->value('academic_year') ?? 'N/A';

        $isCwsn = (string) ($studentsData->is_pwd ?? '0') === '1' && (int) $studentsData->class_id >= 5;
        $mappedReport = $isCwsn
            ? $this->mapCWSNReportData($reportData, $studentAge, $studentGender, $ageGender)
            : $this->mapReportData($reportData, $studentAge, $studentGender, $ageGender);

        $groupedReport = $mappedReport->groupBy('Category')
            ->map(function ($items) use ($currentTermId, $previousTermId) {
                return $items
                    ->filter(fn ($row) => in_array((int) $row['TermId'], [$currentTermId, $previousTermId]))
                    ->groupBy(fn ($row) => (int) $row['TermId'] === (int) $currentTermId
                        ? 'Current_Term'
                        : 'Previous_Term');
            });

        if ($isCwsn) {
            $getBmiBenchmark = $this->getCWSNBmiBenchmark($studentAge, $studentGender);
            $orderedReportData = $this->getCWSNReportData(
                $targetStudentId,
                $studentsData->pwd_cat_id,
                $studentAge,
                $studentGender,
                $groupedReport
            );

            $cwsnView = $format === 'pdf'
                ? 'reports.fitness.pdf.cwsn-pdf-report'
                : 'reports.fitness.html.cwsn-report';

            return [
                'status' => 'ok',
                'view' => $cwsnView,
                'data' => compact('studentsData', 'orderedReportData', 'getBmiBenchmark', 'academicYear'),
            ];
        }

        $getBmiBenchmark = $this->getBmiBenchmark($ageGender);
        $seniorClasses = [4, 5, 6, 7, 8, 9, 10, 11, 12];

        if (in_array((int) $studentsData->class_id, $seniorClasses, true)) {
            [$orderedReportData, $getFitnessBenchmark] = $this->getSeniorReportData(
                $targetStudentId,
                $studentAge,
                $studentGender,
                $groupedReport
            );

            return [
                'status' => 'ok',
                'view' => "reports.fitness.{$format}.senior-report",
                'data' => compact(
                    'studentsData',
                    'orderedReportData',
                    'getFitnessBenchmark',
                    'getBmiBenchmark',
                    'academicYear'
                ),
            ];
        }

        [$orderedReportData, $FmsReportData, $getFitnessBenchmark] = $this->getJuniorReportData(
            (int) $studentsData->class_id,
            $targetStudentId,
            $studentAge,
            $studentGender,
            $groupedReport,
            $termIds
        );

        return [
            'status' => 'ok',
            'view' => "reports.fitness.{$format}.junior-report",
            'data' => compact(
                'studentsData',
                'orderedReportData',
                'FmsReportData',
                'getFitnessBenchmark',
                'getBmiBenchmark',
                'academicYear'
            ),
        ];
    }

    public function viewFitnessReport(Request $request)
    {
        [$authStatus, $baseStudentId, $authError] = $this->resolveAuthorizedStudentId($request, true);
        if ($authStatus !== 'ok') {
            $httpCode = match ($authStatus) {
                'unauthenticated' => 401,
                'forbidden' => 403,
                'bad_request' => 422,
                default => 404,
            };
            return response()->json(['status' => false, 'message' => $authError], $httpCode);
        }

        $result = $this->buildReportPayload(
            $baseStudentId,
            $request->query('term_id'),
            'html'
        );

        if ($result['status'] !== 'ok') {
            $httpCode = in_array($result['status'], ['not_in_session', 'no_term'], true) ? 200 : 404;
            return response(
                '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:24px;text-align:center;color:#334155;">'
                . '<h3>No Data Available</h3><p>' . e($result['message'] ?? 'Report not available.') . '</p></body></html>',
                $httpCode
            );
        }

        $targetStudentId = (int) ($result['data']['studentsData']->student_id ?? $baseStudentId);
        $sstudentModel = Sstudent::find($targetStudentId);
        $previousStudentUser = Auth::guard('sstudent')->user();

        try {
            if ($sstudentModel) {
                Auth::guard('sstudent')->setUser($sstudentModel);
            }
            $html = view($result['view'], $result['data'])->render();
        } finally {
            if ($previousStudentUser) {
                Auth::guard('sstudent')->setUser($previousStudentUser);
            } else {
                Auth::guard('sstudent')->forgetUser();
            }
        }

        return response($html, 200)->header('Content-Type', 'text/html');
    }

    public function downloadFitnessReport(Request $request)
    {
        [$authStatus, $baseStudentId, $authError] = $this->resolveAuthorizedStudentId($request, false);
        if ($authStatus !== 'ok') {
            $httpCode = $authStatus === 'forbidden' ? 403 : 401;
            return response()->json(['status' => false, 'message' => $authError], $httpCode);
        }

        $result = $this->buildReportPayload(
            $baseStudentId,
            $request->query('term_id'),
            'pdf'
        );

        if ($result['status'] !== 'ok') {
            $httpCode = $result['status'] === 'not_in_session' ? 422 : 404;
            return response()->json([
                'status' => false,
                'message' => $result['message'] ?? 'Report not available.',
            ], $httpCode);
        }

        $pdf = Pdf::loadView($result['view'], $result['data']);
        $filename = 'Fitness_Report_Cards-' . date('d-m-Y_H-i-s') . '.pdf';
        return $pdf->download($filename);
    }
}