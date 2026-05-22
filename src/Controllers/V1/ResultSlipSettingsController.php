<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illimi\Academics\Models\AcademicClass;
use Illimi\Gradebook\Support\ResultSlipAutoCommentGenerator;
use Illimi\Gradebook\Services\StudentRatingService;

class ResultSlipSettingsController extends BaseController
{
    use SecureResponse;

    public function __construct(protected CoreJsonResponse $response)
    {
    }

    public function show(Request $request)
    {
        $org = function_exists('organization') ? organization() : null;
        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found', 400);
        }

        $ratingService = app(StudentRatingService::class);

        $settings = [
            'show_average' => (bool) $org->getArtifactValue('result_slip_show_average', true),
            'show_position' => (bool) $org->getArtifactValue('result_slip_show_position', true),
            'show_subject_position' => (bool) $org->getArtifactValue('result_slip_show_subject_position', true),
            'show_total_score' => (bool) $org->getArtifactValue('result_slip_show_total_score', true),
            'show_qrcode' => (bool) $org->getArtifactValue('result_slip_show_qrcode', true),
            'show_effective_traits' => (bool) $org->getArtifactValue('result_slip_show_effective_traits', true),
            'show_psychomotor_skills' => (bool) $org->getArtifactValue('result_slip_show_psychomotor_skills', true),
            'auto_generate_effective_traits' => (bool) $org->getArtifactValue('result_slip_auto_generate_effective_traits', true),
            'auto_generate_psychomotor_skills' => (bool) $org->getArtifactValue('result_slip_auto_generate_psychomotor_skills', true),
            'teacher_comment_mode' => (string) $org->getArtifactValue('result_slip_teacher_comment_mode', 'auto'),
            'principal_comment_mode' => (string) $org->getArtifactValue('result_slip_principal_comment_mode', 'manual'),
            'auto_comment_position_praise' => (bool) $org->getArtifactValue('result_slip_auto_comment_position_praise', true),
            'auto_comment_max_length' => (int) $org->getArtifactValue('result_slip_auto_comment_max_length', 220),
            'teacher_auto_comment_templates' => $org->getArtifactValue('result_slip_teacher_auto_comment_templates'),
            'principal_auto_comment_templates' => $org->getArtifactValue('result_slip_principal_auto_comment_templates'),
            'effective_traits_items' => $org->getArtifactValue('gradebook_effective_traits_items')
                ?? $ratingService->effectiveItems($org),
            'psychomotor_skills_items' => $org->getArtifactValue('gradebook_psychomotor_skills_items')
                ?? $ratingService->psychomotorItems($org),
        ];

        $classes = AcademicClass::query()
            ->when($org->id, fn ($q, $orgId) => $q->where('organization_id', $orgId))
            ->with(['section', 'attachments'])
            ->orderBy('level')
            ->orderBy('name')
            ->get(['id', 'name', 'level', 'section_id']);

        $classSignatures = $classes
            ->map(fn (AcademicClass $class) => [
                'class_id' => (string) $class->id,
                'class_name' => trim(($class->name ?? '') . ' ' . ($class->section?->name ? ('- ' . $class->section->name) : '')),
                'signature_url' => $class->getAttachmentUrl('class_teacher_signature'),
            ])
            ->values()
            ->all();

        return $this->respondWithSecurity([
            'settings' => $settings,
            'signatures' => [
                'principal_signature_url' => $org->getAttachmentUrl('principal_signature'),
                'class_teacher_signatures' => $classSignatures,
            ],
        ], 'Result slip settings retrieved successfully');
    }

    public function update(Request $request)
    {
        $org = function_exists('organization') ? organization() : null;
        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found', 400);
        }

        try {
            $data = Validator::make($request->all(), [
                'show_average' => ['required', 'boolean'],
                'show_position' => ['required', 'boolean'],
                'show_subject_position' => ['required', 'boolean'],
                'show_total_score' => ['required', 'boolean'],
                'show_qrcode' => ['required', 'boolean'],
                'show_effective_traits' => ['sometimes', 'boolean'],
                'show_psychomotor_skills' => ['sometimes', 'boolean'],
                'auto_generate_effective_traits' => ['sometimes', 'boolean'],
                'auto_generate_psychomotor_skills' => ['sometimes', 'boolean'],
                'teacher_comment_mode' => ['required', Rule::in(['auto', 'manual'])],
                'principal_comment_mode' => ['required', Rule::in(['auto', 'manual'])],
                'auto_comment_position_praise' => ['sometimes', 'boolean'],
                'auto_comment_max_length' => ['sometimes', 'integer', 'min:80', 'max:500'],
                'teacher_auto_comment_templates' => ['nullable'],
                'principal_auto_comment_templates' => ['nullable'],
                'effective_traits_items' => ['nullable'],
                'psychomotor_skills_items' => ['nullable'],
            ])->validate();
        } catch (ValidationException $e) {
            return $this->respondErrorWithSecurity('Validation failed', 422, $e->errors());
        }

        $org->setArtifactValue('result_slip_show_average', (bool) $data['show_average']);
        $org->setArtifactValue('result_slip_show_position', (bool) $data['show_position']);
        $org->setArtifactValue('result_slip_show_subject_position', (bool) $data['show_subject_position']);
        $org->setArtifactValue('result_slip_show_total_score', (bool) $data['show_total_score']);
        $org->setArtifactValue('result_slip_show_qrcode', (bool) $data['show_qrcode']);
        $org->setArtifactValue('result_slip_show_effective_traits', (bool) ($data['show_effective_traits'] ?? true));
        $org->setArtifactValue('result_slip_show_psychomotor_skills', (bool) ($data['show_psychomotor_skills'] ?? true));
        $org->setArtifactValue('result_slip_auto_generate_effective_traits', (bool) ($data['auto_generate_effective_traits'] ?? true));
        $org->setArtifactValue('result_slip_auto_generate_psychomotor_skills', (bool) ($data['auto_generate_psychomotor_skills'] ?? true));
        $org->setArtifactValue('result_slip_teacher_comment_mode', (string) $data['teacher_comment_mode']);
        $org->setArtifactValue('result_slip_principal_comment_mode', (string) $data['principal_comment_mode']);
        $org->setArtifactValue('result_slip_auto_comment_position_praise', (bool) ($data['auto_comment_position_praise'] ?? true));
        $org->setArtifactValue('result_slip_auto_comment_max_length', (int) ($data['auto_comment_max_length'] ?? 220));
        $org->setArtifactValue('result_slip_teacher_auto_comment_templates', $data['teacher_auto_comment_templates'] ?? null);
        $org->setArtifactValue('result_slip_principal_auto_comment_templates', $data['principal_auto_comment_templates'] ?? null);
        $org->setArtifactValue('gradebook_effective_traits_items', $data['effective_traits_items'] ?? null);
        $org->setArtifactValue('gradebook_psychomotor_skills_items', $data['psychomotor_skills_items'] ?? null);

        return $this->respondWithSecurity([
            'settings' => $data,
        ], 'Result slip settings updated successfully');
    }

    public function uploadPrincipalSignature(Request $request)
    {
        $org = function_exists('organization') ? organization() : null;
        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found', 400);
        }

        try {
            $payload = Validator::make($request->all(), [
                'file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            ])->validate();
        } catch (ValidationException $e) {
            return $this->respondErrorWithSecurity('Validation failed', 422, $e->errors());
        }

        $org->detach('principal_signature');
        $org->attach($payload['file'], 'principal_signature');

        return $this->respondWithSecurity([
            'principal_signature_url' => $org->getAttachmentUrl('principal_signature'),
        ], 'Principal signature uploaded successfully');
    }

    public function uploadClassTeacherSignature(Request $request, string $class)
    {
        $org = function_exists('organization') ? organization() : null;
        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found', 400);
        }

        try {
            $payload = Validator::make($request->all(), [
                'file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            ])->validate();
        } catch (ValidationException $e) {
            return $this->respondErrorWithSecurity('Validation failed', 422, $e->errors());
        }

        $record = AcademicClass::query()
            ->when($org->id, fn ($q, $orgId) => $q->where('organization_id', $orgId))
            ->whereKey($class)
            ->with('classTeacher')
            ->first();

        if (! $record) {
            return $this->respondErrorWithSecurity('Class not found', 404);
        }

        $user = $request->user();
        if ($user?->hasRole('teacher')) {
            abort_unless(
                (string) ($record->class_teacher_id ?? '') !== '' &&
                    (string) ($record->classTeacher?->user_id ?? '') === (string) $user->id,
                403
            );
        }

        $record->detach('class_teacher_signature');
        $record->attach($payload['file'], 'class_teacher_signature');

        return $this->respondWithSecurity([
            'class_id' => (string) $record->id,
            'signature_url' => $record->getAttachmentUrl('class_teacher_signature'),
        ], 'Class teacher signature uploaded successfully');
    }

    public function previewComment(Request $request)
    {
        $org = function_exists('organization') ? organization() : null;
        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found', 400);
        }

        try {
            $data = Validator::make($request->all(), [
                'role' => ['required', Rule::in(['teacher', 'principal'])],
                'average' => ['required', 'numeric', 'min:0', 'max:100'],
                'position' => ['nullable', 'integer', 'min:1'],
                'class_size' => ['nullable', 'integer', 'min:1'],
                'student_first_name' => ['nullable', 'string', 'max:50'],
                'top_subject' => ['nullable', 'string', 'max:80'],
                'weak_subject' => ['nullable', 'string', 'max:80'],
                'admission_number' => ['nullable', 'string', 'max:80'],
                'academic_year' => ['nullable', 'string', 'max:80'],
                'academic_term' => ['nullable', 'string', 'max:80'],
            ])->validate();
        } catch (ValidationException $e) {
            return $this->respondErrorWithSecurity('Validation failed', 422, $e->errors());
        }

        $generator = ResultSlipAutoCommentGenerator::make($org);
        $context = [
            'student_first_name' => $data['student_first_name'] ?? null,
            'student_name' => $data['student_first_name'] ?? null,
            'top_subject' => $data['top_subject'] ?? null,
            'weak_subject' => $data['weak_subject'] ?? null,
            'admission_number' => $data['admission_number'] ?? null,
            'academic_year' => $data['academic_year'] ?? null,
            'academic_term' => $data['academic_term'] ?? null,
        ];

        $average = (float) $data['average'];
        $position = array_key_exists('position', $data) ? ($data['position'] !== null ? (int) $data['position'] : null) : null;
        $classSize = array_key_exists('class_size', $data) ? ($data['class_size'] !== null ? (int) $data['class_size'] : null) : null;

        $comment = $data['role'] === 'principal'
            ? $generator->principal($average, $position, $classSize, $context)
            : $generator->teacher($average, $position, $classSize, $context);

        return $this->respondWithSecurity([
            'comment' => $comment,
        ], 'Preview generated successfully');
    }
}
