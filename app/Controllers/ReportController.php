<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\PdfExporter;
use App\Helpers\Response;
use App\Helpers\SpreadsheetHelper;
use App\Helpers\Validation;
use App\Models\Alumni;
use App\Models\TracerResponse;
use App\Services\AuditService;
use App\Services\ReportService;
use App\Services\SettingsService;

final class ReportController
{
    public function index(): void
    {
        $type = Validation::clean($_GET['type'] ?? 'overall');
        if (!array_key_exists($type, ReportService::REPORT_TYPES)) {
            $type = 'overall';
        }

        $defaultYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $filters = [
            'survey_year' => Validation::clean($_GET['survey_year'] ?? (string) $defaultYear),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
        ];

        $report = ReportService::buildReport($type, $filters);
        $settings = SettingsService::all();
        $signatories = [
            'prepared_by' => $settings['report_prepared_by'] ?? 'Guidance / Career Coordinator',
            'reviewed_by' => $settings['report_reviewed_by'] ?? 'Senior High School Assistant Principal',
            'approved_by' => $settings['report_approved_by'] ?? 'School Principal IV',
        ];

        if (isset($_GET['print']) && $_GET['print'] === '1') {
            AuditService::log('PRINT_REPORT', 'reports', $type, $report['subtitle']);
            Response::view('reports/print_report', [
                'pageTitle' => $report['title'],
                'report' => $report,
                'signatories' => $signatories,
            ], 'layouts/print');
            return;
        }

        Response::view('reports/index', [
            'pageTitle' => 'SGC & Division Tracer Reports',
            'breadcrumbs' => [['label' => 'Reports & Exports']],
            'reportTypes' => ReportService::REPORT_TYPES,
            'selectedType' => $type,
            'filters' => $filters,
            'report' => $report,
            'signatories' => $signatories,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
        ]);
    }

    public function export(): void
    {
        $type = Validation::clean($_GET['type'] ?? 'overall');
        if (!array_key_exists($type, ReportService::REPORT_TYPES)) {
            $type = 'overall';
        }
        $format = strtolower(Validation::clean($_GET['format'] ?? 'csv'));

        $filters = [
            'survey_year' => Validation::clean($_GET['survey_year'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
        ];

        $report = ReportService::buildReport($type, $filters);
        $settings = SettingsService::all();
        $baseName = 'tracer_report_' . $type . '_' . date('Ymd_His');

        AuditService::log('EXPORT_REPORT', 'reports', "{$type}:{$format}", $report['subtitle']);

        if ($format === 'pdf') {
            $pdfBytes = PdfExporter::generateReportPdf(
                (string) ($settings['school_name'] ?? 'DTech Integrated Secondary School'),
                (string) ($settings['school_division'] ?? 'Schools Division Office'),
                (string) $report['title'],
                (string) $report['subtitle'],
                $report['summary'],
                $report['headers'],
                $report['rows'],
                [
                    'prepared_by' => $settings['report_prepared_by'] ?? 'Guidance Coordinator',
                    'reviewed_by' => $settings['report_reviewed_by'] ?? 'SHS Asst. Principal',
                    'approved_by' => $settings['report_approved_by'] ?? 'School Principal',
                ]
            );
            Response::downloadContent($baseName . '.pdf', 'application/pdf', $pdfBytes);
        }

        if ($format === 'xlsx' || $format === 'excel') {
            $excel = SpreadsheetHelper::toExcel($report['title'], $report['headers'], $report['rows']);
            Response::downloadContent($baseName . '.' . $excel['extension'], $excel['mime'], $excel['bytes']);
        }

        $csv = SpreadsheetHelper::toCsv($report['headers'], $report['rows']);
        Response::downloadContent($baseName . '.csv', 'text/csv; charset=UTF-8', $csv);
    }

    /**
     * Report F: Individual Alumni Tracer Record (Printable HTML & PDF).
     */
    public function individualRecord(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/reports', null, 'Graduate record not found.');
        }

        $history = TracerResponse::listByAlumni($alumniId);
        $settings = SettingsService::all();
        $signatories = [
            'prepared_by' => $settings['report_prepared_by'] ?? 'Guidance / Career Coordinator',
            'reviewed_by' => $settings['report_reviewed_by'] ?? 'SHS Assistant Principal',
            'approved_by' => $settings['report_approved_by'] ?? 'School Principal IV',
        ];

        $format = strtolower(Validation::clean($_GET['format'] ?? 'html'));
        AuditService::log('EXPORT_INDIVIDUAL_RECORD', 'reports', 'alumni:' . $alumniId, "Generated individual tracer report ({$format})");

        if ($format === 'pdf') {
            $headers = ['Survey Year', 'K-12 Outcome', 'Institution / Employer', 'Program / Position', 'Aligned', 'Updated'];
            $rows = [];
            foreach ($history as $h) {
                $rows[] = [
                    $h['survey_year'],
                    k12_exit_label($h['k12_exit']),
                    $h['institution_or_company'] ?? '-',
                    $h['course_or_job_title'] ?? '-',
                    $h['is_strand_aligned'] === null ? 'N/A' : ((int) $h['is_strand_aligned'] === 1 ? 'Yes' : 'No'),
                    substr((string) $h['updated_at'], 0, 10),
                ];
            }
            $pdf = PdfExporter::generateReportPdf(
                (string) ($settings['school_name'] ?? 'DTech Integrated Secondary School'),
                (string) ($settings['school_division'] ?? 'Schools Division Office'),
                'F. INDIVIDUAL ALUMNI TRACER RECORD',
                "Graduate: {$alumnus['full_name']} | Batch {$alumnus['batch_year']} | " . exit_level_label($alumnus['exit_level']),
                [
                    'Full Name' => $alumnus['full_name'],
                    'LRN' => $alumnus['lrn'],
                    'Batch / Strand' => $alumnus['batch_year'] . ' / ' . ($alumnus['shs_strand'] ?: 'JHS'),
                ],
                $headers,
                $rows,
                $signatories
            );
            Response::downloadContent('individual_tracer_' . $alumniId . '.pdf', 'application/pdf', $pdf);
        }

        Response::view('reports/print_individual', [
            'pageTitle' => 'Individual Tracer Record — ' . $alumnus['full_name'],
            'alumnus' => $alumnus,
            'history' => $history,
            'signatories' => $signatories,
        ], 'layouts/print');
    }
}
